<?php
if(!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options') || home_url()!=='https://optimaleng.ru') exit;
$target=getenv('OPT_TEST_RECIPIENT');
if(!is_email($target)) WP_CLI::error('Recipient required');
$site='site@optimaleng.ru';
$confirmed=false;
add_action('phpmailer_init',static function($mailer)use($site,&$confirmed){
    $confirmed=$mailer->Mailer==='smtp' && $mailer->Host==='mail.hosting.reg.ru' && (int)$mailer->Port===465 && $mailer->SMTPSecure==='ssl' && $mailer->SMTPAuth && $mailer->From===$site;
    if(!$confirmed)WP_CLI::error('Unexpected transport. Not sending.');
},PHP_INT_MAX);
add_action('wp_mail_failed',static function($err){WP_CLI::log('Mail failed: '.$err->get_error_code());});
$ok=wp_mail($target,'Оптимал — проверка SMTP optimaleng.ru','Тестовое письмо с сайта optimaleng.ru. Отправлено через отдельный ящик сайта. Это не заявка клиента. Отвечать не нужно.');
if(!$ok || !$confirmed)WP_CLI::error('No verified SMTP handoff');
WP_CLI::success('Accepted by SMTP for '.substr(strrchr($target,'@'),1));
