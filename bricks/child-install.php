<?php
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
if (get_stylesheet()!=='bricks-child' || get_template()!=='bricks' || (int)get_option('page_on_front')!==20) WP_CLI::error('Wrong target');
$theme=get_stylesheet_directory();
$path=$theme.'/functions.php';
$loader=file_get_contents($path);
$key='_bricks_page_content_2';
$old=get_post_meta(20,$key,true);
$settings=get_post_meta(20,'_bricks_page_settings',true);
if (hash('sha256',serialize($old))!=='ecd38f8f39ce00a3c4460db821f5a5bcf8404f6641593b85dab129aa1ac4a575' || file_exists($theme.'/optimaleng') || get_option('optimal_counter')) WP_CLI::error('Concurrent change');
$by=array_column($old,null,'id');
$remove=['opaaao','opaaln','opaalo','opaalp','opaalq','opaalr'];
foreach ($remove as $id) unset($by[$id]);
foreach ($by as &$node) $node['children']=array_values(array_diff($node['children'],$remove));
unset($node);
function op_button($id,$parent,$label,$action,$primary=false) {
    return ['id'=>$id,'name'=>'button','parent'=>$parent,'children'=>[],'label'=>$label,
        'settings'=>['tag'=>'button','text'=>$label,'_cssClasses'=>$primary?'button primary':'button',
        '_attributes'=>[['name'=>'data-cookie','value'=>$action]]]];
}
$by['opaalj']=op_button('opaalj','opaali','Принять','analytics',true);
$by['opaalk']=op_button('opaalk','opaali','Отказаться','essential');
$by['opaali']['children']=['opaalj','opaalk','opaall'];
$by['opaamv']=op_button('opaamv','opaamu','Сохранить выбор','save',true);
$by['opaamw']=op_button('opaamw','opaamu','Только необходимые','essential');
foreach ([['opaamm','opaaml','opaamn','cookie-essential','essential-note'],['opaamr','opaamq','opaams','cookie-extra','analytics-note']] as [$id,$parent,$label,$name,$note]) {
    $attributes=[['name'=>'type','value'=>'checkbox'],['name'=>'data-op-tag','value'=>'input'],['name'=>'aria-describedby','value'=>$note]];
    if ($id==='opaamm') foreach (['disabled','checked'] as $a) $attributes[]=['name'=>$a,'value'=>$a];
    $by[$id]=['id'=>$id,'name'=>'div','parent'=>$parent,'children'=>[],'label'=>'Переключатель cookie','settings'=>['_cssId'=>$name,'_attributes'=>$attributes]];
    $by[$parent]['children']=[$id,$label];
    $by[$label]['settings']=array_merge($by[$label]['settings'],['tag'=>'custom','customTag'=>'label','_attributes'=>[['name'=>'for','value'=>$name]]]);
}
$texts=[
 'opaalc'=>'Настройки cookie','opaall'=>'Настроить',
 'opaalh'=>'Необходимые cookie обеспечивают работу формы. С вашего разрешения мы также собираем статистику кликов.',
 'opaamo'=>'Всегда включены. Запоминают выбор на 30 дней и защищают форму от спама в течение 24 часов.',
 'opaams'=>'Статистика кликов',
 'opaamt'=>'Помогает понять, какие кнопки и разделы вы используете. Значения полей формы в историю кликов не попадают. Выбор можно изменить в подвале сайта.',
 'opaamz'=>'Редакция 4 от 16 декабря 2026 года.', 'opaans'=>'Редакция 3 от 16 декабря 2026 года.',
 'opaank'=>'При открытии страницы мы записываем время, семейство браузера и случайный код открытия. Также фиксируем открытие настроек cookie, ваш выбор и редакцию условий. Технический cookie запоминает выбор на 30 дней. С вашего разрешения сайт сохраняет статистику кликов по основным кнопкам, ссылкам и отметкам формы без значений её полей. Изменить решение можно в разделе «Настройки cookie» внизу страницы. Отказ не влияет на отправку заявки. Для защиты от спама сайт использует технический cookie hpsp_uid со случайным кодом на 24 часа, проверяет время заполнения и служебные поля, а также ограничивает частоту отправок с помощью краткосрочных кодов на основе сетевого адреса и телефона. Хостинг может журналировать IP-адрес, время, адрес страницы и данные браузера. При открытии карты по вашему запросу Яндекс получает сетевой адрес и параметры браузера.',
];
foreach (['opaang','opaanz','opaanm'] as $id) $texts[$id]=str_replace(['состояние уведомления о cookie','отметки о закрытии уведомления'],['выбор настроек cookie','решения по cookie, история кликов'],$by[$id]['settings']['text']);
foreach ($texts as $id=>$value) {
    if (!isset($by[$id]['settings']['text'])) WP_CLI::error('No text '.$id);
    $by[$id]['settings']['text']=$value;
    $by[$id]['label']=mb_substr($value,0,58);
}
// Preserve the same order in the Bricks navigator and the rendered document.
$next=[];
$walk=function($id) use (&$walk,&$next,$by) {
    if(!isset($by[$id]) || isset($next[$id])) WP_CLI::error('Invalid tree '.$id);
    $next[$id]=$by[$id];
    foreach ($by[$id]['children'] as $child) {
        if (($by[$child]['parent']??null)!==$id) WP_CLI::error('Broken parent '.$child);
        $walk($child);
    }
};
foreach ($by as $id=>$node) if (!$node['parent']) $walk($id);
if (count($next)!==count($by) || $next['opaaio']!==$by['opaaio']) WP_CLI::error('Tree size');
$next=array_values($next);
$newSettings=$settings;
$newSettings['customCss'].="\n".file_get_contents(__DIR__.'/cookie.css');
$loader=rtrim($loader);
if(str_ends_with($loader,'?>')) $loader=substr($loader,0,-2);
$loader.="\n\n".file_get_contents(__DIR__.'/child-loader.inc');
file_put_contents(__DIR__.'/functions.check.php',$loader);
if (!in_array('publish',$args,true)) {WP_CLI::success('Preflight OK '.count($next));return;}
if ($loader!==file_get_contents(__DIR__.'/functions.linted.php') || $old!==get_post_meta(20,$key,true) || $settings!==get_post_meta(20,'_bricks_page_settings',true)) WP_CLI::error('Concurrent change');
$backup=getenv('OPT_BACKUP');
if (!$backup || !is_dir($backup) || !file_exists($backup.'/db.sql')) WP_CLI::error('Missing backup');
$files=['optimaleng-evidence.php'=>'3b3a3c33079dbe881693830d48c708b178e30ff715e0a9ecc1aa190219fc8780','optimaleng-landing-behavior.php'=>'33840b40d4de5e2dbcf68ac59b78ff09d05abd57a15a9e0c36d5d3dd3fcd330c','optimaleng-antispam.php'=>'6cd48146275d2e75f22f98ef9229baa58304516f172d0a74fcbaa6116bb5fe1f'];
foreach ($files as $f=>$hash) if(hash_file('sha256',WPMU_PLUGIN_DIR.'/'.$f)!==$hash) WP_CLI::error('Changed plugin '.$f);
if(!copy($path,$backup.'/functions.php') || !file_put_contents($backup.'/page.dat',serialize([$old,$settings]))) WP_CLI::error('Backup failed');
try {
    if(!mkdir($theme.'/optimaleng',0755)) throw new Exception('Directory');
    foreach(['landing.php','evidence.php','anti-spam.php','limits.php','navigation.js'] as $f) {
        if (!copy(__DIR__.'/'.$f,$theme.'/optimaleng/'.$f)) throw new Exception('Copy '.$f);
    }
    if (!copy(__DIR__.'/functions.linted.php',$theme.'/functions.opt.php') || !rename($theme.'/functions.opt.php',$path)) throw new Exception('Install');
    if(function_exists('opcache_invalidate')) opcache_invalidate($path,true);
    foreach($files as $f=>$hash) if(!rename(WPMU_PLUGIN_DIR.'/'.$f,$backup.'/'.$f)) throw new Exception('Move '.$f);
    update_post_meta(20,$key,wp_slash($next));
    update_post_meta(20,'_bricks_page_settings',wp_slash($newSettings));
    if(get_post_meta(20,$key,true)!==$next || get_post_meta(20,'_bricks_page_settings',true)!==$newSettings) throw new Exception('Readback');
    delete_option('optimal_counter');
    WP_CLI::success('Child deployed, form intact, '.count($next).' nodes');
} catch (Throwable $e) {
    foreach ($files as $f=>$hash) if (file_exists($backup.'/'.$f)) copy($backup.'/'.$f,WPMU_PLUGIN_DIR.'/'.$f);
    copy($backup.'/functions.php',$path);
    update_post_meta(20,$key,wp_slash($old));
    update_post_meta(20,'_bricks_page_settings',wp_slash($settings));
    WP_CLI::error($e->getMessage());
}
