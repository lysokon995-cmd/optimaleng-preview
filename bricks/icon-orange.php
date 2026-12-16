<?php
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
$id=(int)$args[0];
$meta = wp_get_attachment_metadata($id);
$file = get_attached_file($id);
if (!$file || basename($file)!=='optimaleng-orange.png' || $meta['width']!==512 || $meta['height']!==512) WP_CLI::error('Check source icon');
require_once ABSPATH.'wp-admin/includes/image.php';
foreach ([32,180,192,270] as $n) {
    $img = image_make_intermediate_size($file,$n,$n,true);
    if (!$img || $img['width']!==$n || $img['height']!==$n) WP_CLI::error('Icon generation failed');
    $meta['sizes']['site_icon-'.$n]=$img;
}
wp_update_attachment_metadata($id,$meta);
foreach ([32,180,192,270,512] as $n) {
    $info=wp_get_attachment_image_src($id,[$n,$n]);
    if (!$info || $info[1]!==$n || $info[2]!==$n) WP_CLI::error('Unexpected icon size');
}
WP_CLI::success('WordPress icon sizes verified');
update_option('site_icon',$id);
if((int)get_option('site_icon')!==$id || get_site_icon_url(512)!==wp_get_attachment_url($id)) WP_CLI::error('WordPress icon readback failed');
WP_CLI::success('Site icon '.get_option('site_icon').' '.get_site_icon_url(512));
