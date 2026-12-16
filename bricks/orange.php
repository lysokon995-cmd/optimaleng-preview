<?php
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
$nav=wp_get_upload_dir()['basedir'].'/optimaleng-bricks/navigation.js';
$script=file_get_contents($nav);
$a=strpos($script,'  const cfg = window.optimalConfig');
$b=strpos($script,'  const titles =');
if (!$a || !$b || $b<$a || substr_count($script,'window.optimalConfig')!==1) WP_CLI::error('Check nav');
$new=substr($script,0,$a).file_get_contents(__DIR__.'/evidence.js').substr($script,$b);
$new=preg_replace('~^.*(?:const cookieExtra =|if \\(isCookies\\) cookieExtra.checked|const action = button.dataset.cookie|const next = cfg.counter).*\n~m','',$new);
$new=str_replace(['Настройки cookie','rememberChoice(next)',"cookieChoice === 'essential' || cookieChoice === 'analytics'"],['О файлах cookie','rememberChoice()', "cookieChoice === 'notice'"],$new);
if(str_contains($new,'cookieExtra') || !str_contains($new,"banner.hidden = cookieChoice === 'notice'")) WP_CLI::error('Notice mismatch');
file_put_contents(__DIR__.'/next.js',$new);
$ck='_bricks_page_content_2';
$old=get_post_meta(20,$ck,true);
$by=array_column($old,null,'id');
if(!isset($by['opaaio'],$by['opaalj'],$by['opaamr'],$by['opaamm'],$by['opaamw']) || (int)get_option('page_on_front')!==20 || get_option('optimal_counter')) WP_CLI::error('Check current page');
$copy=[
'opaalh'=>'Сайт запоминает закрытие уведомления на 30 дней. После подключения Яндекс.Метрика запускается автоматически при открытии страницы.',
'opaalc'=>'О файлах cookie','opaalk'=>'Понятно','opaall'=>'Подробнее','opaamv'=>'Понятно',
'opaamo'=>'Нужны для работы сайта. Закрытие уведомления запоминается на 30 дней.',
'opaams'=>'Яндекс.Метрика',
'opaamt'=>'Счётчик запускается при открытии страницы независимо от закрытия уведомления. Отключить его можно блокировщиком Яндекса. Вебвизор выключен.',
'opaank'=>'При открытии страницы мы фиксируем время, семейство браузера и случайный код открытия. При закрытии уведомления о cookie записываем это действие и редакцию уведомления. Закрытие уведомления не является согласием. Технический cookie запоминает закрытие на 30 дней. Для защиты формы от спама сайт проверяет время заполнения, служебные поля и краткосрочные коды на основе сетевого адреса и телефона. Хостинг может журналировать IP-адрес, время, адрес страницы и данные браузера. Это нужно для работы и защиты сайта на основании законных интересов оператора при соблюдении прав посетителя. После подключения Яндекс.Метрика автоматически запускается при открытии страниц для оценки посещаемости и количества заявок. Яндекс может использовать cookie и обрабатывать сетевой адрес, сведения об устройстве и браузере, просмотр страницы и факт успешной отправки заявки. Значения полей в счётчик не передаются, Вебвизор выключен. Управлять cookie можно в браузере, отключить счётчик — через блокировщик Яндекса по ссылке в разделе «О файлах cookie». Отправка заявки от счётчика не зависит. При открытии карты по вашему запросу Яндекс получает сетевой адрес и параметры браузера.',
'opaang'=>str_replace('выбор cookie','состояние уведомления о cookie',$by['opaang']['settings']['text']),
'opaanz'=>str_replace(['настройки cookie','подтверждения моего выбора'],['состояние уведомления о cookie','фиксации отметок формы'],$by['opaanz']['settings']['text']),
'opaanm'=>str_replace('Журнал посещений, настройки и заявки','Журнал посещений, отметки о закрытии уведомления и заявки',$by['opaanm']['settings']['text']),
'opaamz'=>'Редакция 2 от 16 декабря 2026 года.','opaans'=>'Редакция 2 от 16 декабря 2026 года.'
];
foreach ($copy as $id=>$value) {
    if (!isset($by[$id]['settings']['text'])) WP_CLI::error('Missing '.$id);
    $by[$id]['settings']['text']=$value;
    $by[$id]['label']=mb_substr($value,0,58);
}
foreach (['opaalj','opaamm','opaamr'] as $id) {
    $parent=$by[$id]['parent'];
    $by[$parent]['children']=array_values(array_diff($by[$parent]['children'],[$id]));
    unset($by[$id]);
}
foreach (['opaamn','opaams'] as $id) $by[$id]['settings']=['tag'=>'strong','text'=>$by[$id]['settings']['text']];
foreach (['opaalk','opaamv'] as $id) $by[$id]['settings']['_attributes']=[['name'=>'data-cookie','value'=>'notice']];
$by['opaamw']['name']='text-link';
$by['opaamw']['label']='Блокировщик Яндекс.Метрики';
$by['opaamw']['settings']=['text'=>'Блокировщик Яндекса ↗','_cssClasses'=>'text-button','link'=>['type'=>'external','url'=>'https://yandex.ru/support/metrica/ru/general/opt-out','newTab'=>true,'rel'=>'noopener noreferrer']];
foreach ($by as $node) foreach ($node['children'] as $child) if (!isset($by[$child]) || $by[$child]['parent']!==$node['id']) WP_CLI::error('Broken child '.$child);
if(!in_array('publish',$args,true)) {WP_CLI::success('Ready');return;}
if(get_post_meta(20,$ck,true)!==$old || file_get_contents($nav)!==$script) WP_CLI::error('Concurrent edit');
foreach (['metrika.js'=>dirname($nav).'/metrika.js','evidence.php'=>WPMU_PLUGIN_DIR.'/optimaleng-evidence.php','next.js'=>$nav] as $src=>$dest) {
    if(!copy(__DIR__.'/'.$src,$dest.'.new') || !rename($dest.'.new',$dest)) WP_CLI::error('Install failed');
}
update_post_meta(20,$ck,wp_slash(array_values($by)));
if(get_post_meta(20,$ck,true)!==array_values($by)) WP_CLI::error('Readback');
WP_CLI::success('Updated page and notification');
