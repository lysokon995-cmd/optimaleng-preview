<?php
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
global $wpdb;
$found=false;
foreach ($GLOBALS['wp_filter']['bricks/form/validate']->callbacks as $actions) foreach ($actions as $action) {
    $callback=$action['function'];
    if(is_array($callback) && is_object($callback[0]) && str_contains(get_class($callback[0]),'HPSP_Bricks_Forms')) $found=true;
}
if(!$found) WP_CLI::error('No Bricks protection hook');
$source=wp_remote_get(home_url('/'),['timeout'=>15,'user-agent'=>'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130.0 Safari/537.36']);
if(wp_remote_retrieve_response_code($source)!==200) WP_CLI::error('No page');
// Replay the public page as its anonymous visitor, not as the CLI administrator.
$uid=wp_remote_retrieve_cookie_value($source,'hpsp_uid');
if(!is_string($uid) || !preg_match('/^[a-f0-9]{32}$/D',$uid)) WP_CLI::error('Missing guest cookie');
wp_set_current_user(0);
$_COOKIE['hpsp_uid']=$uid;
$_POST=[];
$doc=new DOMDocument();
@$doc->loadHTML(wp_remote_retrieve_body($source));
$path=new DOMXPath($doc);
foreach ($path->query('//form[@id="lead-form"]//input[@name]') as $input) {
    if(!str_starts_with($input->getAttribute('name'),'form-field-')) $_POST[$input->getAttribute('name')]=$input->getAttribute('value');
}
if(empty($_POST['hpsp_form_id'])) WP_CLI::error('No fields on native form');
WP_CLI::log('OK live Bricks form with HighPots');
sleep(4);
$_SERVER['HTTP_USER_AGENT']='Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130.0 Safari/537.36';
$_SERVER['REMOTE_ADDR']='192.0.2.44';
$wpdb->query('START TRANSACTION');
try {
    $unit=new class {
        function get_fields(){return $_POST;}
        function get_settings(){return $this->settings;}
        public $settings;
    };
    foreach(get_post_meta(20,'_bricks_page_content_2',true) as $e) if($e['name']==='form') $unit->settings=$e['settings'];
    $_POST+=['form-field-optgol'=>'court','form-field-optobj'=>'office','form-field-opttel'=>'123','form-field-optprv'=>['yes'],'form-field-optcns'=>['yes']];
    $check=static function($pass,$msg){if(!$pass)throw new Exception($msg);WP_CLI::log('OK '.$msg);};
    $valid=static function()use($unit){
        $errors=apply_filters('bricks/form/validate',[],$unit);
        foreach($errors as $error) WP_CLI::log(is_string($error)?mb_substr(wp_strip_all_tags($error),0,130):'Field validation error');
        return empty($errors);
    };
    $check(!$valid(),'invalid phone rejected');
    $_POST['form-field-opttel']='+7 (900) 000-00-00';
    $check($valid(),'corrected phone accepted');
    $saved=$_POST;
    $_POST=array_filter($_POST,static fn($name)=>!str_starts_with($name,'hpsp_'),ARRAY_FILTER_USE_KEY);
    $check(!$valid(),'missing HighPots fields rejected');
    $_POST=$saved;
    foreach (['optprv','optcns'] as $field) {
        $_POST['form-field-'.$field]=[];
        $check(!$valid(),'required '.$field);
        $_POST=$saved;
    }
    $check($valid(),'complete form accepted');
} finally {
    $wpdb->query('ROLLBACK');
}
WP_CLI::success('HighPots validated without email or stored lead');
