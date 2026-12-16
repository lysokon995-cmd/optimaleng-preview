<?php
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
$nav=wp_get_upload_dir()['basedir'].'/optimaleng-bricks/navigation.js';
$script=file_get_contents($nav);
$a=strpos($script,'  const cfg = window.optimalConfig');
$b=strpos($script,'  const titles =');
if (!$a || !$b || $b<$a || substr_count($script,'window.optimalConfig')!==1) WP_CLI::error('Check nav');
$new=substr($script,0,$a).file_get_contents(__DIR__.'/evidence.js').substr($script,$b);
file_put_contents(__DIR__.'/next.js',$new);
if (!in_array('publish',$args,true)) return;
foreach (['landing.php'=>WPMU_PLUGIN_DIR.'/optimaleng-landing-behavior.php','evidence.php'=>WPMU_PLUGIN_DIR.'/optimaleng-evidence.php','next.js'=>$nav] as $src=>$dest) {
    if(!copy(__DIR__.'/'.$src,$dest.'.new') || !rename($dest.'.new',$dest)) WP_CLI::error('Patch failed');
}
WP_CLI::success('Receipt improvements applied');
