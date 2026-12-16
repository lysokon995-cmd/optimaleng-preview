<?php
/**
 * Plugin Name: Optimaleng — лимиты авторизации и почты
 * Description: Лимиты WordPress и защита формы регистрации. Счётчики в optimal_limit, сырые адреса не сохраняются.
 * Version: 1.0
 */
namespace Optimaleng\Limits;
defined('ABSPATH') || exit;

// Scope, IP, account, window (seconds). Separate public entry points.
const RULES=[
    'login'=>[30,10,900],
    'reset'=>[10,3,3600],
    'signup'=>[8,3,3600],
    'mail'=>[30,20,3600],
];

function bucket($scope,$id,$max,$period) {
    return function_exists('Optimaleng\\Guard\\allowed') && \Optimaleng\Guard\allowed('rl-'.$scope,(string)$id,$max,$period);
}
function identity($name) {
    $name=is_string($name)?strtolower(trim(wp_unslash($name))):'';
    if ($name==='') return 'missing';
    $user=get_user_by(is_email($name)?'email':'login',$name);
    return $user?'user:'.$user->ID:'name:'.substr($name,0,254);
}
function permit($scope,$actor) {
    [$ipMax,$userMax,$window]=RULES[$scope];
    $ip=$_SERVER['REMOTE_ADDR']??'local';
    if(!bucket($scope.'-ip',$ip,$ipMax,$window)) return false;
    return bucket($scope.'-account',$actor,$userMax,$window);
}
function error($scope) {
    $window=RULES[$scope][2];
    $wait=$window-time()%$window;
    if(!headers_sent() && !defined('WP_CLI')) {
        status_header(429);
        header('Retry-After: '.$wait);
        nocache_headers();
    }
    return new \WP_Error('optimal_rate_limit',sprintf('Слишком много запросов. Повторите через %d мин.',(int)ceil($wait/60)));
}
function is_post() {return ($_SERVER['REQUEST_METHOD']??'')==='POST';}
function login_gate() {
    if(!is_post()) return;
    $name=$_POST['log']??'';
    if(!permit('login',identity($name))) wp_die(error('login'),'', ['response'=>429]);
    // Do not count the following authenticate callback twice.
    remove_filter('authenticate',__NAMESPACE__.'\\other_login',PHP_INT_MAX);
}
function other_login($result,$name) {
    if(!is_post() || !is_string($name) || $name==='') return $result;
    return permit('login',identity($name))?$result:error('login');
}
add_action('login_form_login',__NAMESPACE__.'\\login_gate',1);
add_filter('authenticate',__NAMESPACE__.'\\other_login',PHP_INT_MAX,2);
add_filter('lostpassword_errors',static function($errors,$user) {
    $id=$user instanceof \WP_User?'user:'.$user->ID:identity($_POST['user_login']??'');
    return permit('reset',$id)?$errors:error('reset');
},1,2);

// Standard WP signup requires setting the password via the email link.
// Also require a signed form and leave a trap for bots if registration is enabled later.
function stamp($at) {return hash_hmac('sha256','signup:'.$at,wp_salt('nonce'));}
add_action('register_form',static function() {
    $now=time();
    echo '<input type="hidden" name="opt_started" value="'.esc_attr($now).'"><input type="hidden" name="opt_check" value="'.esc_attr(stamp($now)).'">';
    echo '<div hidden aria-hidden="true"><input name="opt_website" type="text" tabindex="-1" autocomplete="off"></div>';
});
function valid_signup($post) {
    $at=$post['opt_started']??'';
    return is_string($at) && preg_match('/^[0-9]{10}$/D',$at) && time()-(int)$at>=2 && time()-(int)$at<=7200
        && ($post['opt_website']??'')==='' && is_string($post['opt_check']??null)
        && hash_equals(stamp($at),$post['opt_check']);
}
add_filter('registration_errors',static function($errors,$login,$email) {
    if(!permit('signup',identity($email))) return error('signup');
    if(!get_option('users_can_register') || !valid_signup($_POST)) {
        $errors->add('optimal_signup','Регистрация недоступна. Обновите страницу и проверьте форму.');
    }
    return $errors;
},1,3);

function allow_mail($args) {
    $uid=get_current_user_id();
    $ip=$_SERVER['REMOTE_ADDR']??'local';
    $who=$uid?'user:'.$uid:'guest:'.$ip;
    if(!permit('mail',$who)) return false;
    $recipients=[];
    $targets=(array)($args['to']??[]);
    foreach((array)($args['headers']??[]) as $line) {
        foreach(preg_split('/\R/',(string)$line) as $h) {
            if(preg_match('/^(?:cc|bcc)\s*:\s*(.+)$/i',$h,$m)) $targets[]=$m[1];
        }
    }
    foreach($targets as $raw) foreach(explode(',',(string)$raw) as $part) {
        if(preg_match('/<([^>]+)>/',$part,$match)) $part=$match[1];
        $addr=strtolower(trim($part));
        if($addr!=='') $recipients[$addr]=true;
    }
    if(!$recipients || count($recipients)>10) return false;
    foreach(array_keys($recipients) as $addr) {
        if(!bucket('dest',$addr,60,3600) || !bucket('daily','site',200,86400)) return false;
    }
    return true;
}
add_filter('pre_wp_mail',static function($pre,$args) {
    if($pre!==null || allow_mail($args)) return $pre;
    do_action('wp_mail_failed',new \WP_Error('optimal_mail_limit','Лимит отправки почты исчерпан.',['to'=>$args['to']??[]]));
    return false;
},-1000,2);
