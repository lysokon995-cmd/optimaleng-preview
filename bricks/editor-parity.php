<?php
// One-time WP-CLI installation. Store this release outside the document root.
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
if (home_url()!=='https://optimaleng.ru'|| get_stylesheet()!=='bricks-child'|| (int)get_option('page_on_front')!==20) WP_CLI::error('Target mismatch');
$key='_bricks_page_content_2'; $set='_bricks_page_settings';
$prior=get_post_meta(20,$key,true); $settings=get_post_meta(20,$set,true);
$dir=get_stylesheet_directory().'/optimaleng/';
$files=['navigation.js'=>'81f45958b0cee2ef83d4b9a2e7d97181fc29dba28090eadf51049eaa420dd3f3',
'evidence.php'=>'e5a0d80054b928fa51da3e329ea87f416b2776ad58032c7f324152837b0a312e'];
$before=hash('sha256',serialize([$prior,$settings]));
if ($before!=='744045824e4655b237bae21323d82b17316c3baebf2553656233ec1d6ffadd2e') WP_CLI::error('Changed page, check changes first');
foreach($files as $f=>$sum) if (hash_file('sha256',$dir.$f)!==$sum || !is_readable(__DIR__.'/'.$f)) WP_CLI::error('Source changed '.$f);
$nodes=array_column($prior,null,'id');
$btn=$nodes['opaamw']; $btn['id']='opdecl'; $btn['label']=$btn['settings']['text']='Отказаться';
$btn['settings']['_attributes']=[['name'=>'data-cookie','value'=>'decline']];
$nodes['opdecl']=$btn;
$nodes['opaamu']['children'][]='opdecl';
$nodes['opaalk']['settings']['_attributes']=$btn['settings']['_attributes'];
$nodes['opaamo']['settings']['text']='Всегда включены. Запоминают выбор на 30 дней <br class="cookie-break">и защищают форму от спама в течение 24 часов.';
$nodes['opaaba']['settings']['text']=str_replace('До заключения','До заключения',$nodes['opaaba']['settings']['text']);
foreach($nodes as &$node) if(($node['settings']['_cssId']??'')==='doc-title'&&$node['settings']['text']==='Документы'){
    $node['label']=$node['settings']['text']='Настройки cookie';
}
unset($node);
$ordered=[];
$visit=function($id)use(&$visit,&$ordered,$nodes){
    if(isset($ordered[$id])||empty($nodes[$id])) throw new Exception('Bad tree '.$id);
    $ordered[$id]=$nodes[$id];
    foreach($nodes[$id]['children'] as $child){
        if(($nodes[$child]['parent']??0)!==$id) throw new Exception('Bad parent');
        $visit($child);
    }
};
foreach($nodes as $id=>$node) if(!$node['parent'])$visit($id);
if(count($ordered)!==363 || $ordered['opaaio']!==array_column($prior,null,'id')['opaaio']) WP_CLI::error('Incomplete tree');
$next=array_values($ordered); $new=$settings;
$css=file_get_contents(__DIR__.'/editor-parity.css');
if(!$css || substr_count($css,'{')!==substr_count($css,'}')) WP_CLI::error('Check CSS');
$new['customCss'].="\n".$css;
$backup=__DIR__.'/before';
if(!mkdir($backup,0700)|| !file_put_contents($backup.'/page.dat',serialize([$prior,$settings]))) WP_CLI::error('Backup');
foreach($files as $f=>$sum)if(!copy($dir.$f,$backup.'/'.$f)||hash_file('sha256',$backup.'/'.$f)!==$sum) WP_CLI::error('Backup '.$f);
function op_copy_checked($src,$path){
    $tmp=$path.'.new.php';
    if(!copy($src,$tmp)||!chmod($tmp,0644)||hash_file('sha256',$src)!==hash_file('sha256',$tmp)||!rename($tmp,$path))throw new Exception('Install '.$path);
    if(function_exists('opcache_invalidate'))opcache_invalidate($path,true);
}
try {
    foreach($files as $f=>$sum) op_copy_checked(__DIR__.'/'.$f,$dir.$f);
    if(!update_post_meta(20,$set,wp_slash($new),$settings))throw new Exception('Concurrent settings change');
    if(!update_post_meta(20,$key,wp_slash($next),$prior))throw new Exception('Concurrent content change');
    if(get_post_meta(20,$set,true)!==$new||get_post_meta(20,$key,true)!==$next)throw new Exception('Readback');
    clean_post_cache(20);
    WP_CLI::success('363 nodes, form unchanged, readback OK');
} catch(Throwable $e) {
    update_post_meta(20,$key,wp_slash($prior),$next);
    update_post_meta(20,$set,wp_slash($settings),$new);
    foreach($files as $f=>$sum)op_copy_checked($backup.'/'.$f,$dir.$f);
    WP_CLI::error($e->getMessage());
}
