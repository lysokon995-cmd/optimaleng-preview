<?php
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
global $wpdb;
use Bricks\Integrations\Form\Submission_Database as DB;
use Bricks\Integrations\Form\Actions\Save_Submission;
$table=DB::get_table_name();
foreach ([$table,$wpdb->prefix.'optimal_limit',$wpdb->prefix.'optimal_events'] as $t) {
    if ($wpdb->get_row($wpdb->prepare("SHOW TABLE STATUS WHERE Name=%s",$t))->Engine!=='InnoDB') WP_CLI::error('Need transaction support');
}
$_SERVER['HTTP_USER_AGENT']='Mozilla/5.0 Chrome/130.0 Safari/537.36';
$_SERVER['REMOTE_ADDR']='192.0.2.44';
$wpdb->query('START TRANSACTION');
add_filter('pre_wp_mail',static function(){throw new Exception('Unexpected mail call');});
$check=static function($ok,$name) {
    if (!$ok) throw new Exception($name);
    WP_CLI::log('OK '.$name);
};
try {
    require __DIR__.'/verify.php';
    $test=new class($form->s,$valid) {
        function __construct(public $s, public $f) {}
        function get_fields(){return $this->f;}
        function get_settings(){return $this->s;}
        function get_submission_id(){return 'opaaio';}
        function get_post_id(){return 20;}
        function get_field_value($id){return $this->f['form-field-'.$id] ?? '';}
        function retain_uploaded_files($v){}
        function get_uploaded_files(){return [];}
        function set_result($v){if($v['type']==='error')throw new Exception('Save failed');}
    };
    $n=(int)$wpdb->get_var("SELECT COUNT(*) FROM $table");
    $test->f['form-field-opturl']='spam';
    $check(!empty(apply_filters('bricks/form/validate',[],$test)),'Spam rejected');
    $test->f=$valid;
    $_POST['op_version']='old';
    $check(!empty(apply_filters('bricks/form/validate',[],$test)),'Stale form rejected');
    $_POST['op_version']=\Optimaleng\Evidence\revision();
    $_POST['op_ref']=bin2hex(random_bytes(10));
    $_POST['op_proof']=wp_create_nonce('optimal_choice:'.$_POST['op_ref'].':'.$_POST['op_version']);
    for($i=2;$i<=5;$i++){
        $errors=apply_filters('bricks/form/validate',[],$test);
        $check(($i===5)===(bool)$errors,'Rate test '.$i);
    }
    $check((int)$wpdb->get_var("SELECT COUNT(*) FROM $table")===$n,'Rejected requests not stored');
    (new Save_Submission('save-submission'))->run($test);
    $row=$wpdb->get_row("SELECT * FROM $table WHERE id=".(int)$wpdb->insert_id);
    $fields=json_decode($row->form_data,true);
    $check($row->form_id==='opaaio' && !$row->ip && $row->created_at && $row->browser && !isset($fields['opturl']),'Native row, browser, timestamp, no IP');
    foreach(['optcns','optprv'] as $id) $check($fields[$id]['value']===['yes'],'Checkbox '.$id);
    $check($fields['oprefe']['value']===$_POST['op_ref'] && $fields['opbrow']['value']==='Chrome' && $fields['opvers']['value'],'Receipt');
    ob_start(); \Optimaleng\Evidence\admin(); $html=ob_get_clean();
    $check(str_contains($html,$_POST['op_ref']) && str_contains($html,'Ознакомлен'),'Admin readback');
    foreach (['wordpress-seo','seo-by-rank-math','all-in-one-seo-pack','wp-seopress','autodescription','slim-seo'] as $plugin) {
        $stub=static fn()=>[$plugin.'/plugin.php'];
        add_filter('pre_option_active_plugins',$stub);
        $check(optimaleng_external_seo() && apply_filters('bricks/frontend/disable_seo',false) && apply_filters('bricks/frontend/disable_opengraph',false),'SEO handoff '.$plugin);
        remove_filter('pre_option_active_plugins',$stub);
    }
    $check(!optimaleng_external_seo() && wp_next_scheduled('optimal_cleanup'),'Default SEO and cleanup');
} finally {
    $wpdb->query('ROLLBACK');
}
$check(!$wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE id=%d",$row->id)),'Test rolled back');
