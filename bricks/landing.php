<?php
/**
 * Plugin Name: Optimaleng — landing page
 */
defined('ABSPATH') || exit;

function optimaleng_page() {
    return is_page() && get_post_meta(get_queried_object_id(), '_optimaleng_bricks_review', true)
        && !post_password_required() && !(function_exists('bricks_is_builder') && bricks_is_builder());
}

add_action('wp_enqueue_scripts', static function () {
    if (!optimaleng_page()) {
        return;
    }
    $uploads = wp_get_upload_dir();
    $file = get_post_meta(get_queried_object_id(), '_optimaleng_native_nav', true)
        ? '/optimaleng-bricks/navigation.js' : '/optimaleng-bricks/behavior.js';
    wp_enqueue_script('optimaleng-landing-behavior', $uploads['baseurl'] . $file, [], filemtime($uploads['basedir'] . $file), true);
}, 30);

add_filter('bricks/form/validate', static function ($errors, $form) {
    $settings = $form->get_settings();
    if (($settings['_cssId'] ?? '') !== 'lead-form') {
        return $errors;
    }
    $fields = $form->get_fields();
    $phone = $fields['form-field-opttel'] ?? null;
    if (!is_string($phone) || strlen($phone) > 32 || !preg_match('/^[+0-9 ().-]+$/D', $phone)
        || !preg_match('/^(?:[78])?[0-9]{10}$/D', preg_replace('/[^0-9]/', '', $phone))) {
        $errors[] = 'Введите 10 цифр номера или номер с +7 либо 8.';
    }
    foreach ($settings['fields'] as $field) {
        $id = $field['id'];
        $value = $fields['form-field-' . $id] ?? null;
        if (in_array($id, ['optgol', 'optobj'], true)) {
            $allowed = [];
            foreach (preg_split('/\R/', trim($field['options'])) as $option) {
                $allowed[] = trim(explode(':', $option, 2)[0]);
            }
            if (!is_string($value) || $value === '' || !in_array($value, $allowed, true)) {
                $errors[] = 'Выберите цель оценки и тип объекта из списка.';
            }
        }
        if (in_array($id, ['optcns', 'optprv'], true) && $value !== 'yes' && $value !== ['yes']) {
            $errors[] = 'Ознакомьтесь с документами и подтвердите выбор.';
        }
    }
    return array_unique($errors);
}, 10, 2);

add_action('wp_head', static function () {
    if (!optimaleng_page()) {
        return;
    }
    $url = get_permalink();
    $org = $url . '#organization';
    $website = $url . '#website';
    $service = $url . '#appraisal';
    $schema = [
        '@context' => 'https://schema.org',
        '@graph' => [
            ['@type' => 'Organization', '@id' => $org, 'name' => 'Оптимал',
             'legalName' => 'ООО «Оптимальный Стандарт»', 'taxID' => '5047325660',
             'url' => $url, 'logo' => get_site_icon_url(512),
             'telephone' => '+79161877308', 'email' => 'info@optimalexpert.ru',
             'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'RU', 'addressLocality' => 'Москва',
                'streetAddress' => 'Строительный проезд, 7А, корпус 28, офис 112']],
            ['@type' => 'WebSite', '@id' => $website, 'name' => 'Оптимал', 'url' => $url,
             'publisher' => ['@id' => $org], 'inLanguage' => 'ru-RU'],
            ['@type' => 'Service', '@id' => $service, 'url' => $url,
             'name' => 'Независимая оценка коммерческой недвижимости',
             'areaServed' => ['Москва', 'Московская область'], 'provider' => ['@id' => $org]],
            ['@type' => 'WebPage', '@id' => $url . '#webpage', 'url' => $url, 'name' => wp_get_document_title(),
             'isPartOf' => ['@id' => $website], 'mainEntity' => ['@id' => $service], 'inLanguage' => 'ru-RU'],
        ],
    ];
    echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>' . PHP_EOL;
}, 25);

add_action('template_redirect', static function () {
    if (optimaleng_page()) {
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'");
    }
});

// This is a one-page service site. Only publish URL lists with real content.
add_filter('wp_sitemaps_add_provider', static function ($provider, $name) {
    return in_array($name, ['users', 'taxonomies'], true) ? false : $provider;
}, 10, 2);

add_filter('pre_get_document_title', static function ($title) {
    if (!optimaleng_page()) {
        return $title;
    }
    $settings = get_post_meta(get_queried_object_id(), '_bricks_page_settings', true);
    return esc_html($settings['documentTitle'] ?? $title);
}, 30);
add_action('wp_head', static function () {
    if (optimaleng_page()) {
        echo '<noscript><style>#document-privacy,#document-consent{display:block!important;padding:24px;max-width:850px;margin:auto}</style></noscript>';
    }
});

// Keep historic bookmarks working when the static home page is retired.
add_action('template_redirect', static function () {
    if (is_404() && in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)
            && wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) === '/index.html') {
        wp_safe_redirect(home_url('/'), 301);
        exit;
    }
}, 1);

// The landing ships its own WOFF2 files. Skip third-party requests and resource hints.
add_action('wp', static function () {
    if (optimaleng_page()) {
        add_filter('bricks/assets/load_webfonts', '__return_false');
        add_action('wp_enqueue_scripts', static function () {
            wp_dequeue_style('bricks-google-fonts');
            remove_action('wp_head', ['Bricks\\Assets', 'render_google_fonts_preconnect'], 1);
            remove_action('wp_head', ['Bricks\\Assets', 'render_google_fonts_preconnect']);
        }, 999);
    }
});
