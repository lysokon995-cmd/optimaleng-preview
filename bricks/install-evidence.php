<?php
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
global $wpdb;
$ck='_bricks_page_content_2';
$sk='_bricks_page_settings';
$data=get_post_meta(20,$ck,true);
$settings=get_post_meta(20,$sk,true);
if ((int)get_option('page_on_front')!==20 || count($data)!==367 || (int)get_option('site_icon')!==23) WP_CLI::error('Recheck homepage');
$old=$data;
$oldSettings=$settings;
$copy=[
'opaagz'=>'Оценщики состоят в СРО и имеют квалификационные аттестаты по направлению «Оценка недвижимости». Сведения об аттестатах и страховании можно проверить в реестре СРО.',
'opaalh'=>'Сохраняем выбор на 30 дней. Яндекс.Метрика работает только после подключения и с вашего согласия.',
'opaamt'=>'После подключения Яндекс.Метрика поможет оценить посещаемость и число заявок. Вебвизор выключен. Выбор можно изменить в подвале сайта.',
'opaamo'=>'Запоминают ваш выбор на 30 дней. Без аналитики форма работает так же.',
'opaamz'=>'Редакция от 16 декабря 2026 года.',
'opaans'=>'Редакция от 16 декабря 2026 года.',
'opaang'=>'ООО «Оптимальный Стандарт» получает номер телефона, цель оценки, тип объекта, отметку согласия на обработку персональных данных и отметку об ознакомлении с политикой. Заявка нужна, чтобы ответить вам, уточнить задачу, сообщить стоимость и срок. Основание — ваше согласие по пункту 1 части 1 статьи 6 Федерального закона № 152-ФЗ. В момент отправки мы фиксируем дату и время, редакцию документов, браузер, операционную систему, адрес страницы, код открытия и выбор cookie. Для авторизованных пользователей WordPress может сохранять идентификатор учётной записи. Эти сведения помогают подтвердить получение согласия и разобраться в ошибках. Заявка сохраняется в WordPress на хостинге Рег.ру и направляется на info@optimalexpert.ru в VK WorkSpace. Данные формы не используются для рекламы.',
'opaank'=>'При открытии страницы мы фиксируем время, семейство браузера и случайный код этого открытия. При выборе или изменении настроек cookie записываем решение и редакцию условий. Сайт не устанавливает личность посетителя по браузеру. Для защиты от спама используются краткосрочные коды на основе сетевого адреса и телефона. Сервер хостинга может журналировать IP-адрес, время, адрес страницы и данные браузера. Это нужно для работы и защиты сайта и подтверждения выбора посетителя на основании законных интересов оператора при соблюдении прав посетителя. Необходимый cookie запоминает настройки на 30 дней. При ошибке отзыва браузер может хранить запрет аналитики до повторного сохранения выбора или очистки хранилища. Изменить решение можно в разделе «Настройки cookie» в подвале. После подключения счётчика только с вашего отдельного согласия Яндекс.Метрика будет получать технические сведения об устройстве, IP-адрес, идентификаторы cookie, факт просмотра и успешной отправки заявки для анализа посещаемости и конверсий. Вебвизор не используется, значения полей не передаются. Отказ не влияет на заявку. При открытии карты по вашему запросу Яндекс получает сетевой адрес и параметры браузера.',
'opaanm'=>'Данные собираются, записываются, систематизируются, хранятся, уточняются, используются и удаляются с применением средств автоматизации и без них. Передача на сайт защищена HTTPS, доступ в админку и почту ограничен. Журнал посещений, настройки и заявки в WordPress очищаются автоматически по истечении 29 дней при запуске планировщика. Коды антиспама действуют до 10 минут и удаляются при очередной плановой очистке. Обращения в почте обрабатываются до ответа или отзыва согласия. При отсутствии иных оснований данные подлежат уничтожению в течение 30 дней после достижения цели или получения отзыва. При заключении договора действуют сроки хранения, установленные законодательством. Для первичной записи и хранения данных граждан России оператор обязан использовать базы на территории России.',
'opaanz'=>'Согласие охватывает номер телефона, цель оценки, тип объекта, обе отметки формы, время отправки, редакцию документов, код открытия страницы, адрес страницы, браузер, операционную систему, настройки cookie и идентификатор учётной записи при входе в WordPress. Разрешаю сбор, запись, систематизацию, накопление, хранение, уточнение, использование, передачу для доставки заявки, блокирование, удаление и уничтожение с применением средств автоматизации и без них. В обработке участвуют хостинг Рег.ру и почта VK WorkSpace. Согласие касается работы с заявкой и подтверждения моего выбора. Оно не разрешает рекламные рассылки или подключение аналитики.',
'opaaod'=>'После нажатия кнопки «Отправить заявку» обращение и отметки сохраняются в WordPress и направляются оператору на info@optimalexpert.ru. Плановая очистка заявок в WordPress выполняется по истечении 29 дней.'
];
$todo=$copy;
$button=null;$form=false;
foreach($data as &$e) {
    $id=$e['id'];
    $s=&$e['settings'];
    if(isset($copy[$id])) {
        $s['text']=$copy[$id];
        $e['label']=mb_substr($copy[$id],0,58);
        unset($todo[$id]);
    }
    if($id==='opaaio' && $e['name']==='form' && $s['_cssId']==='lead-form' && $s['actions']===['email'] && $s['emailToCustom']==='info@optimalexpert.ru') {
        $s['actions']=['save-submission','email'];
        unset($s['submissionSaveIp']);
        $s['emailContent']="{{all_fields}}\n\nИсточник — optimaleng.ru. Отметки и редакция документов сохранены в разделе «Заявки и согласия».";
        $form=true;
    }
    if($id==='opaalj') $s['_cssClasses']='button';
    if($id==='opaalf') $e['children'][]='opclnk';
    if($id==='opaamx') {
        $button=$e;
        $button['parent']='opaalf';
        $button['id']='opclnk';
        $button['settings']['text']=$button['label']='Политика конфиденциальности';
    }
    unset($s);
}
unset($e);
if($todo || !$button || !$form || in_array('opclnk',array_column($data,'id'),true)) WP_CLI::error('Preflight failed');
$data[]=$button;
$settings['customCss'].="\n#cookie-banner .cookie-explainer p{display:block;font-size:13px;line-height:1.3} #cookie-banner .cookie-explainer .text-button{display:inline-flex;min-height:24px;padding:0;text-decoration:underline;font-size:13px} #cookie-banner [hidden]{display:none!important} #cookie-banner .cookie-row{max-height:42dvh;overflow:auto} #cookie-banner .cookie-buttons{flex-wrap:wrap} @media(max-width:600px){#cookie-banner .cookie-row{display:grid;gap:3px;padding-block:6px} #cookie-banner .cookie-buttons .button{min-height:40px}}";
$nav=wp_get_upload_dir()['basedir'].'/optimaleng-bricks/navigation.js';
$js=file_get_contents($nav);
$a=strpos($js,'  const cookieKey =');
$b=strpos($js,'  const titles =');
$c=strpos($js,"  document.querySelectorAll('[data-cookie]').forEach");
$d=strpos($js,'      const focusWasInBanner');
if(!$a || !$b || !$c || !$d || !($a<$b && $b<$c && $c<$d)) WP_CLI::error('Navigation mismatch');
$js=substr($js,0,$a).file_get_contents(__DIR__.'/evidence.js').substr($js,$b,$c-$b).<<<'JS'
  choiceButtons.forEach(button => {
    button.addEventListener('click', async () => {
      const action = button.dataset.cookie;
      const next = cfg.counter && (action === 'analytics' || (action === 'save' && cookieExtra.checked)) ? 'analytics' : 'essential';
      if (!await rememberChoice(next)) return;

JS
.substr($js,$d);
if(!in_array('publish',$args,true)) {
    file_put_contents(__DIR__.'/next.js',$js);
    WP_CLI::success('Preflight OK');
    return;
}
require_once ABSPATH.'wp-admin/includes/upgrade.php';
foreach (['optimal_events'=>'id bigint unsigned NOT NULL AUTO_INCREMENT,
created datetime NOT NULL,
event varchar(16) NOT NULL,
browser varchar(40) NOT NULL,
ref char(20) NOT NULL,
version varchar(40) NOT NULL,
PRIMARY KEY  (id),
KEY created (created),
KEY ref (ref)','optimal_limit'=>'bucket char(64) NOT NULL,
expires bigint NOT NULL,
hits bigint unsigned NOT NULL,
PRIMARY KEY  (bucket),
KEY expires (expires)'] as $suffix=>$cols) {
    $t=$wpdb->prefix.$suffix;
    dbDelta("CREATE TABLE $t (\n$cols\n) ".$wpdb->get_charset_collate().";");
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($t)))!==$t) WP_CLI::error('Missing '.$suffix);
}
$opt=get_option('bricks_global_settings',[]);
$opt['saveFormSubmissions']=true;
update_option('bricks_global_settings',$opt);
\Bricks\Integrations\Form\Submission_Database::maybe_create_table();
$table=\Bricks\Integrations\Form\Submission_Database::get_table_name();
if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))!==$table) WP_CLI::error('Bricks table missing');
if (!wp_next_scheduled('optimal_cleanup') && !wp_schedule_event(time()+600,'hourly','optimal_cleanup')) WP_CLI::error('Cron error');
if ($old!==get_post_meta(20,$ck,true) || $oldSettings!==get_post_meta(20,$sk,true)) WP_CLI::error('Concurrent edits');
update_post_meta(20,$ck,wp_slash($data));
update_post_meta(20,$sk,wp_slash($settings));
if (get_post_meta(20,$ck,true)!==$data || get_post_meta(20,$sk,true)!==$settings) WP_CLI::error('Readback failed');
foreach (['landing.php'=>WPMU_PLUGIN_DIR.'/optimaleng-landing-behavior.php','anti-spam.php'=>WPMU_PLUGIN_DIR.'/optimaleng-antispam.php','evidence.php'=>WPMU_PLUGIN_DIR.'/optimaleng-evidence.php','next.js'=>$nav] as $src=>$dest) {
    if(!copy(__DIR__.'/'.$src,$dest.'.new') || !rename($dest.'.new',$dest)) WP_CLI::error('Install failed');
}
WP_CLI::success('Form, copy and scripts installed');
