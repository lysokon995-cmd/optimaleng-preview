<?php
/**
 * Plugin Name: Optimaleng — антиспам Bricks
 * Description: Ограничение частоты заявок в дополнение к штатной ловушке Bricks.
 * Version: 1.0
 */
namespace Optimaleng\Guard;
defined('ABSPATH') || exit;

// Use only the immediate peer. Never trust forwarded headers or store raw addresses.
function allowed($scope, $key, $limit, $seconds = 600) {
    global $wpdb;
    $slot = intdiv(time(), $seconds);
    $bucket = hash_hmac('sha256', "$scope:$slot:$key", wp_salt('nonce'));
    $table = $wpdb->prefix.'optimal_limit';
    $result = $wpdb->query($wpdb->prepare(
        "INSERT INTO $table (bucket,expires,hits) VALUES (%s,%d,1)
         ON DUPLICATE KEY UPDATE hits=hits+1", $bucket, ($slot+1)*$seconds
    ));
    if (!$result) return false;
    $hits = (int)$wpdb->get_var($wpdb->prepare("SELECT hits FROM $table WHERE bucket=%s", $bucket));
    return $hits > 0 && $hits <= $limit;
}

add_filter('bricks/form/validate', static function ($errors, $form) {
    if (($form->get_settings()['_cssId'] ?? '') !== 'lead-form') return $errors;
    $data = $form->get_fields();
    if (($data['form-field-opturl'] ?? '') !== '') {
        $errors[] = 'Не удалось отправить форму. Обновите страницу.';
        return $errors;
    }
    if ($errors) return $errors;
    $number = substr(preg_replace('/\D/', '', $data['form-field-opttel'] ?? ''), -10);
    if (!allowed('network', $_SERVER['REMOTE_ADDR'] ?? '', 30) || !allowed('phone', $number, 4)) {
        $errors[] = 'Слишком много заявок. Повторите через 10 минут или позвоните нам.';
    }
    return $errors;
}, 99, 2);
