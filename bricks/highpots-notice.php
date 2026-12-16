<?php
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
if (!is_plugin_active('highpots-spam-protection/highpots-spam-protection.php')) WP_CLI::error('HighPots inactive');
$key='_bricks_page_content_2';
$old=get_post_meta(20,$key,true);
$next=$old;
$found=0;
foreach($next as &$node) {
    $id=$node['id'];
    if(!in_array($id,['opaamo','opaank','opaamz'],true)) continue;
    $text=$node['settings']['text'];
    if($id==='opaamz') $text=str_replace('Редакция 2','Редакция 3',$text);
    else {
        $before='на 30 дней.';
        if (substr_count($text,$before)!==1 || str_contains($text,'hpsp_uid')) WP_CLI::error('Check notice');
        $text=str_replace($before,$before.' Для защиты формы от спама используется технический cookie hpsp_uid со случайным кодом сроком на 24 часа.',$text);
    }
    $node['settings']['text']=$text;
    $node['label']=mb_substr($text,0,58);
    $found++;
}
unset($node);
if($found!==3 || get_post_meta(20,$key,true)!==$old) WP_CLI::error('Check documents');
update_post_meta(20,$key,wp_slash($next));
if(get_post_meta(20,$key,true)!==$next) WP_CLI::error('Readback');
WP_CLI::success('HighPots cookie notice and policy');
