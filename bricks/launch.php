<?php
// WP-CLI only. Apply the checked page content before changing the front page.
if (!defined('WP_CLI') || !WP_CLI) {
    exit;
}
$page = get_page_by_path('optimaleng-bricks-review');
if (!$page || !get_post_meta($page->ID, '_optimaleng_bricks_review', true) || !current_user_can('edit_post', $page->ID)) {
    WP_CLI::error('Review page or editing permission missing');
}
$id = $page->ID;
$data = get_post_meta($id, '_bricks_page_content_2', true);
$settings = get_post_meta($id, '_bricks_page_settings', true);
$photoAlt = [
    'office.webp' => 'Офисное здание', 'retail.webp' => 'Вход в торговое помещение',
    'warehouse.webp' => 'Склад с погрузочными воротами', 'industrial.webp' => 'Производственное здание',
    'cases-illustration.webp' => 'Коммерческая недвижимость из примера оценки',
    'gallery-main.webp' => 'Объект оценки коммерческой недвижимости',
];
$replace = [
    'Проект для согласования.' => 'Редакция от 15 декабря 2026 года.',
    'Для расчёта стоимости и срока используются' => 'При отправке формы мы получаем ваш телефон, цель оценки и тип объекта, а также отметки согласия. Цель обработки — ответить на заявку, уточнить задачу и предложить стоимость и срок оценки. Основание — ваше согласие по пункту 1 части 1 статьи 6 Федерального закона № 152-ФЗ. Передача заявки происходит по HTTPS через сайт на хостинге Рег.ру. WordPress отправляет её оператору на info@optimalexpert.ru, почту обслуживает VK WorkSpace. Отдельная база заявок в форме не ведётся.',
    'Браузер хранит выбранный режим' => 'Сайт сохраняет ваш выбор в локальном хранилище браузера до его изменения или очистки. Изменить выбор можно в разделе «Настройки cookie». Счётчики аналитики не подключены. При обращении к сайту сервер может фиксировать IP-адрес, время, запрошенную страницу и данные браузера для доставки страниц, диагностики и защиты сайта. Основание — законные интересы оператора в обеспечении работы и безопасности сайта при соблюдении прав посетителей. Яндекс Карты загружаются по вашему запросу. При открытии карты браузер передаёт Яндексу сетевой адрес и технические параметры устройства.',
    'Заявки в этом предпросмотре' => 'Мы собираем, записываем, систематизируем, храним, уточняем, используем и удаляем данные с применением средств автоматизации и без них. Заявка поступает в рабочий почтовый ящик. Доступ к обращениям предоставляется по служебной необходимости. Для защиты используются HTTPS и авторизация в системах обработки. Обращения обрабатываются до завершения работы с запросом или отзыва согласия. При сборе данных граждан России через сайт оператор обязан использовать базы данных на территории Российской Федерации. Если иных законных оснований для обработки нет, данные уничтожаются в течение 30 дней после достижения цели или получения отзыва. При заключении договора документы хранятся в течение сроков, предусмотренных законодательством.',
    'Запросить сведения об обработке' => 'Чтобы получить сведения об обработке, запросить уточнение, блокирование или удаление данных либо отозвать согласие, напишите на info@optimalexpert.ru. Укажите, когда и как вы обращались, чтобы мы нашли заявку. Вы можете обжаловать действия оператора в Роскомнадзоре или в суде.',
    'В рабочей версии, отмечая' => 'Отмечая отдельный флажок согласия и отправляя форму, я добровольно разрешаю ООО «Оптимальный Стандарт» обработать данные для ответа на мою заявку, уточнения параметров объекта и сообщения предварительной стоимости и срока оценки.',
    'Цель оценки, тип объекта и номер телефона.' => 'Согласие охватывает номер телефона, цель оценки, тип объекта и отметки согласия. Разрешаю сбор, запись, систематизацию, хранение, уточнение, использование, передачу для доставки обращения оператору, блокирование, удаление и уничтожение с использованием средств автоматизации и без них. В доставке участвуют хостинг Рег.ру и почта VK WorkSpace. Согласие распространяется только на работу с заявкой.',
    'Как работает предпросмотр' => 'Отправка заявки',
    'В этой версии отметка' => 'После нажатия кнопки «Отправить заявку» данные передаются на сайт и направляются на электронную почту оператора info@optimalexpert.ru. Согласие на рекламные рассылки не запрашивается.',
    'Необходимые cookie запоминают' => 'Мы сохраняем ваш выбор в браузере. Счётчики аналитики сейчас отключены. Настройки можно изменить в любое время.',
    'Условия Яндекс Метрики' => 'Политика конфиденциальности Яндекса ↗',
];
$found = [];
$hero = null;
foreach ($data as &$row) {
    $s = &$row['settings'];
    if ($row['name'] === 'image') {
        $file = $s['image']['filename'];
        if (isset($photoAlt[$file]) && empty($s['altText'])) {
            $s['altText'] = $photoAlt[$file];
        }
        if (str_contains($s['_cssClasses'] ?? '', 'arch-scene')) {
            $hero = $s['image'];
        }
    }
    if ($row['name'] === 'form' && ($s['_cssId'] ?? '') === 'lead-form') {
        if (($s['emailToCustom'] ?? '') !== 'info@optimalexpert.ru' || $s['actions'] !== ['email']) {
            WP_CLI::error('Unexpected form configuration.');
        }
        unset($s['honeypot']);
        foreach ($s['fields'] as &$field) {
            if ($field['id'] === 'optprv') {
                $field['options'] = 'yes:С политикой конфиденциальности ознакомлен(а)';
            }
        }
        unset($field);
        if (!in_array('opturl', array_column($s['fields'], 'id'), true)) {
            $s['fields'][] = ['id'=>'opturl','type'=>'text','isHoneypot'=>true,'label'=>'Оставьте это поле пустым'];
        }
        $s['emailSubject'] = 'Оптимал — заявка на оценку недвижимости';
        $s['emailContent'] = "{{all_fields}}\n\nСогласие и политика от 15.12.2026. Источник — optimaleng.ru.";
    }
    foreach ($replace as $prefix => $new) {
        if (str_starts_with($s['text'] ?? '', $prefix)) {
            $s['text'] = $new;
            $row['label'] = mb_substr($new, 0, 60);
            if (isset($s['link'])) {
                $s['link']['url'] = 'https://yandex.ru/legal/confidential/ru/';
            }
            $found[] = $prefix;
        }
    }
    if (($s['_cssId'] ?? '') === 'doc-title') {
        $s['text'] = 'Документы';
    }
    if (($s['_cssId'] ?? '') === 'case-reading-title') {
        $s['text'] = 'Подробности оценки';
    }
    if (in_array($s['_cssId'] ?? '', ['document-privacy','document-consent'], true)) {
        $row['label'] = $s['_cssId'] === 'document-privacy' ? 'Политика конфиденциальности' : 'Согласие на обработку данных';
    }
    unset($s);
}
unset($row);
if (!$hero || array_diff(array_keys($replace), $found) || count($found) !== count($replace)+1) {
    WP_CLI::error('Check copy before launch: '.count($found).' hero='.(int)(bool)$hero.' '.json_encode(array_diff(array_keys($replace), $found), JSON_UNESCAPED_UNICODE));
}
$settings['documentTitle'] = 'Оценка коммерческой недвижимости в Москве и Московской области — Оптимал';
$settings['metaDescription'] = 'Оценка офисов, магазинов, складов и производственных зданий для суда, бухгалтерии и сделок. Отчёт от 2 рабочих дней. Стоимость и срок согласуем до заключения договора.';
$settings['sharingTitle'] = $settings['documentTitle'];
$settings['sharingDescription'] = $settings['metaDescription'];
$settings['sharingImage'] = $hero;
$settings['customCss'] = explode('.site-view[data-concept="architecture"] { display:block; }', $settings['customCss'])[0] . "\n" . file_get_contents(__DIR__.'/launch.css');
foreach (['_bricks_page_content_2'=>$data, '_bricks_page_settings'=>$settings] as $key=>$value) {
    update_post_meta($id, $key, wp_slash($value));
    if (get_post_meta($id, $key, true) !== $value) {
        WP_CLI::error('Check '.$key);
    }
}
foreach ($data as $row) {
    if ($row['name'] === 'image' && !empty($row['settings']['altText'])) {
        $attachment = $row['settings']['image']['id'];
        if (!get_post_meta($attachment, '_wp_attachment_image_alt', true)) {
            update_post_meta($attachment, '_wp_attachment_image_alt', $row['settings']['altText']);
        }
    }
}
$uploads = wp_get_upload_dir();
$js = $uploads['basedir'].'/optimaleng-bricks/behavior.js';
$script = str_replace("cookieChoice !== 'essential'", "cookieChoice === 'analytics'", file_get_contents($js));
$script .= "\n" . file_get_contents(__DIR__.'/documents.js');
if (file_put_contents($js.'.tmp', $script) === false || !rename($js.'.tmp', $js)) {
    WP_CLI::error('Script update failed');
}
$target = WP_CONTENT_DIR.'/mu-plugins/optimaleng-landing-behavior.php';
if (!copy(__DIR__.'/landing.php', $target.'.tmp') || !rename($target.'.tmp', $target)) {
    WP_CLI::error('Loader update failed');
}
WP_CLI::success('Prepared '.count($data).' elements and '.count($found).' document changes.');
