<?php
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
$page = get_page_by_path('optimaleng-bricks-review');
if (!$page || !get_post_meta($page->ID, '_optimaleng_bricks_review', true) || !current_user_can('edit_post', $page->ID)) {
    WP_CLI::error('Review page missing');
}
$id = $page->ID;
$settings = get_post_meta($id, '_bricks_page_settings', true);
if (!isset($settings['sharingImage']) || !get_option('site_icon') || !function_exists('optimaleng_page')) {
    WP_CLI::error('Prepare the page and icon first.');
}
unset($settings['metaRobots']);
update_post_meta($id, '_bricks_page_settings', wp_slash($settings));
foreach (['sample-page','hello-world'] as $slug) {
    $demo = get_page_by_path($slug, OBJECT, ['page','post']);
    if ($demo && in_array((int)$demo->ID,[1,2],true) && $demo->post_status === 'publish') {
        wp_update_post(['ID'=>$demo->ID,'post_status'=>'draft']);
    }
}
update_option('blogname', 'Оптимал');
update_option('blogdescription', 'Оценка коммерческой недвижимости в Москве и Московской области');
update_option('page_on_front', $id);
update_option('show_on_front', 'page');
$result = wp_update_post(['ID'=>$id,'post_title'=>'Оценка коммерческой недвижимости','post_password'=>''], true);
if (is_wp_error($result) || get_post($id)->post_password || get_permalink($id) !== home_url('/') ||
    get_option('show_on_front') !== 'page' || (int)get_option('page_on_front') !== $id ||
    get_post_meta($id, '_bricks_page_settings', true) !== $settings) {
    WP_CLI::error('Front page checks failed');
}
WP_CLI::success('Home ready at '.get_permalink($id));
