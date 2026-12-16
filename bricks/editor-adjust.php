<?php
// Apply a reviewed revision over a known CSS suffix and script, retaining all other edits.
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
if (home_url()!=='https://optimaleng.ru'||get_stylesheet()!=='bricks-child'||(int)get_option('page_on_front')!==20) WP_CLI::error('Target mismatch');
$key='_bricks_page_content_2'; $set='_bricks_page_settings';
$page=get_post_meta(20,$key,true); $settings=get_post_meta(20,$set,true);
$script=get_stylesheet_directory().'/optimaleng/navigation.js';
$marker='/* Shared rules for Bricks canvas and frontend. */';
$css=$settings['customCss'];
$start=strpos($css,$marker);
if ($start===false || hash('sha256',substr($css,$start))!==getenv('OLD_CSS') || hash_file('sha256',$script)!==getenv('OLD_JS')) WP_CLI::error('Check previous release');
$new=$settings; $style=file_get_contents(__DIR__.'/editor-parity.css');
if(strpos($style,$marker)!==0||substr_count($style,'{')!==substr_count($style,'}')) WP_CLI::error('Stylesheet');
$new['customCss']=substr($css,0,$start).$style;
$next=$page;
foreach($next as &$node) if(($node['settings']['_cssId']??'')==='doc-title'&&$node['settings']['text']==='Документы'){
    $node['label']=$node['settings']['text']='Настройки cookie';
}
unset($node);
if(count($next)!==363 || !mkdir(__DIR__.'/before',0700)||!file_put_contents(__DIR__.'/before/page.dat',serialize([$page,$settings]))||!copy($script,__DIR__.'/before/navigation.js')) WP_CLI::error('Backup');
function parity_js($src,$dest) {
    if(!copy($src,$dest.'.new')||!chmod($dest.'.new',0644)||!rename($dest.'.new',$dest))throw new Exception('Script');
}
try {
    if($next!==$page && !update_post_meta(20,$key,wp_slash($next),$page))throw new Exception('Page changed');
    if($settings!==$new && !update_post_meta(20,$set,wp_slash($new),$settings))throw new Exception('Styles changed');
    parity_js(__DIR__.'/navigation.js',$script);
    if(get_post_meta(20,$set,true)!==$new||get_post_meta(20,$key,true)!==$next)throw new Exception('Readback');
    clean_post_cache(20);
    WP_CLI::success('Readback OK');
} catch(Throwable $e) {
    update_post_meta(20,$key,wp_slash($page),$next);
    update_post_meta(20,$set,wp_slash($settings),$new);
    parity_js(__DIR__.'/before/navigation.js',$script);
    WP_CLI::error($e->getMessage());
}
