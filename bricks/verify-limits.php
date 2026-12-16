<?php
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
global $wpdb;
use function Optimaleng\Limits\permit;
use function Optimaleng\Limits\stamp;
use function Optimaleng\Limits\valid_signup;
use function Optimaleng\Limits\allow_mail;
function expect_opt($ok,$label){ if(!$ok)throw new Exception($label); WP_CLI::log('OK '.$label); }
if($wpdb->get_var("SHOW TABLE STATUS WHERE Name='".$wpdb->prefix."optimal_limit'",1)!=='InnoDB')WP_CLI::error('Missing transactional table');
$wpdb->query('START TRANSACTION');
try {
    $seed=wp_generate_password(18,false);
    foreach(\Optimaleng\Limits\RULES as $id=>[$ip,$user,$time]) {
        $_SERVER['REMOTE_ADDR']='192.0.2.101';
        for($i=0;$i<$user;$i++) if(!permit($id,$seed))throw new Exception('Early account limit');
        $_SERVER['REMOTE_ADDR']='192.0.2.102';
        expect_opt(!permit($id,$seed),$id.' account '.($user+1));
        $_SERVER['REMOTE_ADDR']='192.0.2.103';
        for($i=0;$i<$ip;$i++) if(!permit($id,$seed.$i))throw new Exception('Early IP limit');
        expect_opt(!permit($id,$seed.'final'),$id.' IP '.($ip+1));
    }
    $a=(string)(time()-5);
    $form=['opt_started'=>$a,'opt_check'=>stamp($a),'opt_website'=>''];
    expect_opt(valid_signup($form) && !valid_signup([]) && !valid_signup(array_merge($form,['opt_website'=>'spam'])),'registration trap and signed form');
    expect_opt(!get_option('users_can_register'),'signup stays closed');
    $_SERVER['REMOTE_ADDR']='192.0.2.105';
    wp_set_current_user(0);
    $args=['to'=>['test@example.invalid']];
    for($i=0;$i<20;$i++) if(!allow_mail($args)) throw new Exception('Early mail limit');
    expect_opt(false===apply_filters('pre_wp_mail',null,$args),'pre_wp_mail rejected before transport');
    expect_opt(has_filter('authenticate','Optimaleng\\Limits\\other_login')===PHP_INT_MAX,'login hook');
    for($i=0;$i<200;$i++) if(!\Optimaleng\Limits\bucket('daily',$seed,200,86400)) throw new Exception('Daily cap too early');
    expect_opt(!\Optimaleng\Limits\bucket('daily',$seed,200,86400),'200 per UTC day');
} finally { $wpdb->query('ROLLBACK'); }
WP_CLI::success('Only synthetic counters, rolled back. No login, signup or mail sent.');
