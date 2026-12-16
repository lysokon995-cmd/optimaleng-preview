<?php
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
$home=(int)get_option('page_on_front');
if ($home!==20) WP_CLI::error('Check front page.');
$ck='_bricks_page_content_2';
$sk='_bricks_page_settings';
$get=function($id)use($ck,$sk){return [get_post_meta($id,$ck,true),get_post_meta($id,$sk,true)];};
$save=function($id,$d,$s)use($ck,$sk,$get){
    update_post_meta($id,$ck,wp_slash($d));
    update_post_meta($id,$sk,wp_slash($s));
    if ($get($id)!==[$d,$s]) WP_CLI::error('Readback mismatch');
};
$backup=__DIR__.'/original.json';
$source=$get($home);
if (!file_exists($backup)) file_put_contents($backup,wp_json_encode($source));
if ($source!==json_decode(file_get_contents($backup),true)) WP_CLI::error('Homepage was modified. Reconcile manually.');
$draft=(int)@file_get_contents(__DIR__.'/draft.id');
if (!$draft) {
    $draft=wp_insert_post(['post_type'=>'page','post_title'=>'Проверка навигации','post_status'=>'draft','comment_status'=>'closed','ping_status'=>'closed']);
    if (!$draft) WP_CLI::error('Draft creation failed');
    file_put_contents(__DIR__.'/draft.id',$draft);
    update_post_meta($draft,'_bricks_editor_mode','bricks');
    update_post_meta($draft,'_optimaleng_bricks_review',true);
}
if (get_post_status($draft)!=='draft') WP_CLI::error('Unexpected status');
if (in_array('publish',$args,true)) {
    [$d,$s]=$get($draft);
    if (count($d)!==367 || empty(get_post_meta($draft,'_optimaleng_native_nav',true))) WP_CLI::error('Invalid draft');
    $save($home,$d,$s);
    update_post_meta($home,'_optimaleng_native_nav',true);
    wp_trash_post($draft);
    WP_CLI::success('Published native navigation. Draft in trash.');
    return;
}
[$data,$settings]=$source;
$by=array_column($data,null,'id');
if(count($data)!==365 || $by['opaaah']['settings']['_cssId']!=='main-nav') WP_CLI::error('Unexpected structure');
$defaults=(new \Bricks\Element_Nav_Nested())->get_nestable_children();
$links=$by['opaaah']['children'];
$by['opaaah']=array_replace($by['opaaah'],['name'=>'nav-nested','label'=>'Главное меню','children'=>['opnavs','opaaap'],'settings'=>['_cssId'=>'main-nav','ariaLabel'=>'Разделы лендинга','mobileMenu'=>'custom','mobileMenuCustomBreakpoint'=>'950']]);
$by['opaaae']['children']=array_values(array_diff($by['opaaae']['children'],['opaaap']));
$by['opaaae']['label']='Логотип, меню и контакты';
$by['opnavs']=['id'=>'opnavs','name'=>'block','label'=>'Пункты меню','parent'=>'opaaah','children'=>array_merge($links,['opclos']),'settings'=>$defaults[0]['settings'],'deletable'=>false,'cloneable'=>false];
$by['opaaap']=['id'=>'opaaap','name'=>'toggle','label'=>'Открыть меню','parent'=>'opaaah','children'=>[],'settings'=>['ariaLabel'=>'Открыть меню','_cssClasses'=>'op-open']];
$by['opclos']=['id'=>'opclos','name'=>'toggle','label'=>'Закрыть меню','parent'=>'opnavs','children'=>[],'settings'=>array_merge(end($defaults[0]['children'])['settings'],['ariaLabel'=>'Закрыть меню','_cssClasses'=>'op-close'])];
foreach($links as $id) $by[$id]['parent']='opnavs';
foreach($by as &$row) {
    $s=&$row['settings'];
    $c=$s['_cssClasses']??'';
    if($row['name']==='button' && isset($s['link']) && !preg_match('/(?:^| )button(?: |$)/',$c)){
        unset($s['tag']); $row['name']='text-link';
    }
    if ($row['id']==='opaaeg') $row['label']='Предыдущий кейс';
    if ($row['id']==='opaaeh') $row['label']='Следующий кейс';
    if ($row['id']==='opaaao') $row['label']='Предпросмотр на телефоне';
    if ($c==='case-controls architecture-only') $s['_attributes']=array_values(array_filter($s['_attributes']??[],fn($a)=>$a['name']!=='hidden'));
    if (str_contains($c,'op-document-source') && empty($s['_cssId'])) $row['label']='Подробности кейса';
    if ($c==='case') $row['label']='Кейс '.(array_search($row['id'],$by['opaaej']['children'])+1);
    if ($c==='brand-logo') $logo=$s['image']['url'];
    unset($s);
}
unset($row);
foreach($by as $id=>$row) foreach($row['children']??[] as $child) if(($by[$child]['parent']??null)!==$id) WP_CLI::error('Invalid child '.$child);
$settings["customCss"]=str_replace("[data-concept] .site-view ",".site-view[data-concept] ",$settings["customCss"]);
$css=file_get_contents(__DIR__.'/native.css');
$settings['customCss'].="\n".str_replace('LOGO_SRC',esc_url_raw($logo),$css);
$up=wp_get_upload_dir()['basedir'].'/optimaleng-bricks/';
$js=file_get_contents($up.'behavior.js');
$start=strpos($js,"  const menu = byId('main-nav');");
$end=strpos($js,"  compactNav.addEventListener('change', () => setMenu(false));");
if(!$start || !$end) WP_CLI::error('Unknown navigation code');
$js=substr($js,0,$start).file_get_contents(__DIR__.'/native.js').substr($js,strpos($js,"\n",$end));
$js=str_replace(["#main-nav.is-open","if (menu.classList.contains('is-open')) { clearTimeout(menuTimer); finishMenu(false); }","menuToggle.getAttribute('aria-expanded') === 'true'"],["#main-nav.brx-open","closeNavigation();","menu.classList.contains('brx-open')"],$js);
if(str_contains($js,'menuTimer') || str_contains($js,'compactNav')) WP_CLI::error('Stale behavior');
file_put_contents($up.'navigation.js.tmp',$js);
rename($up.'navigation.js.tmp',$up.'navigation.js');
$loader=WP_CONTENT_DIR.'/mu-plugins/optimaleng-landing-behavior.php';
copy(__DIR__.'/landing.php',$loader.'.tmp');
rename($loader.'.tmp',$loader);
$save($draft,array_values($by),$settings);
update_post_meta($draft,'_optimaleng_native_nav',true);
WP_CLI::success("Draft $draft, ".count($by).' nodes, '.count($links).' links.');
