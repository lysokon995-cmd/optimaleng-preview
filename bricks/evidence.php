<?php
/**
 * Plugin Name: Optimaleng — журнал заявок и настроек cookie
 * Version: 1.1
 */
namespace Optimaleng\Evidence;
defined('ABSPATH') || exit;
use Bricks\Integrations\Form\Submission_Database as Submissions;

const FORM = 'opaaio';
const PAGE = 20;
const VERSION = '16.12.2026';
const PREF = '__Host-opt_choice';

function counter() {
    $id = (string)get_option('optimal_counter', '');
    return preg_match('/^[1-9][0-9]{0,11}$/D', $id) ? (int)$id : 0;
}

function documents() {
    static $doc;
    if (isset($doc)) return $doc;
    $texts = [];
    foreach ((array)get_post_meta(PAGE, '_bricks_page_content_2', true) as $node) {
        $id = $node['id'];
        if ($id >= 'opaamz' && $id <= 'opaaod' || in_array($id,['opaalg','opaalh','opaamt'],true)) {
            $texts[$id] = $node['settings']['text'] ?? '';
        }
        if ($id === FORM) foreach ($node['settings']['fields'] as $field) {
            if (in_array($field['id'],['optcns','optprv'],true)) $texts[$field['id']] = $field['options'];
        }
    }
    $doc = ['text'=>$texts,'code'=>substr(hash('sha256', wp_json_encode($texts)),0,16)];
    return $doc;
}

function revision() {
    return documents()['code'].'-'.counter();
}

function archive_copy() {
    $doc = documents();
    add_option('optimal_docs_'.$doc['code'], $doc['text'], '', false);
}

function agent_family() {
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''),0,512);
    foreach (['YaBrowser'=>'Яндекс Браузер','Edg'=>'Edge','OPR'=>'Opera','Firefox'=>'Firefox',
              'FxiOS'=>'Firefox','Chrome'=>'Chrome','CriOS'=>'Chrome','Safari'=>'Safari'] as $key=>$name) {
        if (strpos($ua,$key)!==false) return $name;
    }
    return 'Другой';
}

function record($event, $ref) {
    global $wpdb;
    return $wpdb->insert($wpdb->prefix.'optimal_events', [
        'created'=>gmdate('Y-m-d H:i:s'), 'event'=>$event, 'browser'=>agent_family(),
        'ref'=>$ref, 'version'=>revision()
    ]);
}

function choice() {
    return ($_COOKIE[PREF] ?? '') === 'seen-'.revision() ? 'notice' : '';
}

function event_ref() {
    static $ref;
    return $ref ??= bin2hex(random_bytes(10));
}

add_action('template_redirect', static function () {
    if (!function_exists('optimaleng_page') || !optimaleng_page() || get_queried_object_id()!==PAGE) return;
    // Each uncached response gets its own visit code. No persistent visitor identifier.
    nocache_headers();
    if (($_SERVER['REQUEST_METHOD'] ?? '')==='GET' && !is_user_logged_in()) {
        record('view',event_ref());
    }
},20);

add_action('wp_enqueue_scripts',static function () {
    if (is_admin() || is_preview() || is_customize_preview() || is_404()
        || (function_exists('bricks_is_builder') && bricks_is_builder())) return;
    $landing=wp_script_is('optimaleng-landing-behavior','enqueued') && get_queried_object_id()===PAGE;
    if (!$landing && !counter()) return;
    $cfg = ['url'=>admin_url('admin-ajax.php'), 'ref'=>event_ref(), 'choice'=>choice(),
        'counter'=>counter(),'version'=>revision(),'nonce'=>wp_create_nonce('optimal_choice:'.event_ref().':'.revision())];
    if (!$landing) $cfg=['counter'=>counter()];
    $init='window.optimalConfig='.wp_json_encode($cfg, JSON_HEX_TAG).';';
    if (counter()) {
        $src=wp_get_upload_dir()['baseurl'].'/optimaleng-bricks/metrika.js';
        wp_enqueue_script('optimaleng-metrika',$src,[],'1.0',true);
        wp_add_inline_script('optimaleng-metrika',$init,'before');
    }
    if ($landing) wp_add_inline_script('optimaleng-landing-behavior',$init,'before');
},40);

function save_choice() {
    $ref = $_POST['ref'] ?? '';
    $value = $_POST['choice'] ?? '';
    if (($_SERVER['REQUEST_METHOD'] ?? '')!=='POST' || !is_string($ref) || !preg_match('/^[a-f0-9]{20}$/D',$ref)
        || $value!=='notice'
        || ($_SERVER['HTTP_ORIGIN'] ?? '') !== untrailingslashit(home_url())
        || !check_ajax_referer('optimal_choice:'.$ref.':'.revision(),'nonce',false)) wp_send_json_error(null,403);
    if (!function_exists('Optimaleng\\Guard\\allowed') || !\Optimaleng\Guard\allowed('choices',$_SERVER['REMOTE_ADDR'] ?? '',60,60)) wp_send_json_error(null,429);
    $expires = time()+30*DAY_IN_SECONDS;
    $pref = 'seen-'.revision();
    $kind = 'notice';
    archive_copy();
    if (!record($kind,$ref)) wp_send_json_error(null,503);
    setcookie(PREF,$pref,['expires'=>$expires,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    wp_send_json_success();
}
add_action('wp_ajax_nopriv_optimal_choice',__NAMESPACE__.'\\save_choice');
add_action('wp_ajax_optimal_choice',__NAMESPACE__.'\\save_choice');

// Run even if a required checkbox is accidentally removed in the builder.
add_filter('bricks/form/validate',static function($errors,$form) {
    $settings = $form->get_settings();
    if (($settings['_cssId'] ?? '')!=='lead-form') return $errors;
    $fields = $form->get_fields();
    foreach (['optprv','optcns'] as $field) {
        if (!in_array($fields['form-field-'.$field] ?? null,['yes',['yes']],true)) {
            $errors[]='Ознакомьтесь с документами и подтвердите выбор.';
        }
    }
    if (!\Bricks\Database::get_setting('saveFormSubmissions',false)
        || ($settings['actions'][0] ?? '')!=='save-submission') {
        $errors[]='Запись заявок временно недоступна. Пожалуйста, позвоните нам.';
    }
    if (isset($_POST['op_version']) && $_POST['op_version']!==revision()) {
        $errors[]='Условия обновились. Обновите страницу и перечитайте документы.';
    }
    return array_values(array_unique($errors));
},20,2);

add_filter('bricks/form/save-submission/form_data',static function ($fields,$id,$page) {
    if ($id!==FORM || (int)$page!==PAGE) return $fields;
    archive_copy();
    $ref = $_POST['op_ref'] ?? '';
    $nonce = $_POST['op_proof'] ?? '';
    $linked = is_string($ref) && preg_match('/^[a-f0-9]{20}$/D',$ref) && is_string($nonce)
        && wp_verify_nonce($nonce,'optimal_choice:'.$ref.':'.revision());
    $ref = $linked ? $ref : event_ref();
    $fields['opvers']=['type'=>'text','value'=>VERSION.' '.revision()];
    $fields['oprefe']=['type'=>'text','value'=>$ref];
    $fields['opwhen']=['type'=>'text','value'=>gmdate('Y-m-d H:i:s').' UTC'];
    $fields['opbrow']=['type'=>'text','value'=>agent_family()];
    $fields['opperm']=['type'=>'text','value'=>choice() ?: 'unset'];
    // Submission is stored by Bricks. Keep only a random reference for mail diagnostics.
    $log = static function ($mail,$state) use ($ref) {
        if (in_array('info@optimalexpert.ru',(array)($mail['to'] ?? []),true)) record($state,$ref);
    };
    add_action('wp_mail_succeeded',static function ($mail) use ($log) { $log($mail,'sent'); });
    add_action('wp_mail_failed',static function ($error) use ($log) { $log($error->get_error_data(),'failed'); });
    return $fields;
},10,3);

add_action('optimal_cleanup',static function () {
    global $wpdb;
    $cutoff=gmdate('Y-m-d H:i:s',time()-29*DAY_IN_SECONDS);
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}optimal_limit WHERE expires<%d LIMIT 5000",time()));
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->prefix}optimal_events WHERE created<%s LIMIT 20000",$cutoff));
    if (class_exists(Submissions::class) && \Bricks\Database::get_setting('saveFormSubmissions',false)) {
        $table=Submissions::get_table_name();
        $wpdb->query($wpdb->prepare("DELETE FROM $table WHERE form_id=%s AND post_id=%d AND created_at<%s LIMIT 2000",FORM,PAGE,$cutoff));
    }
});

add_action('admin_menu',static function () {
    add_menu_page('Заявки и согласия','Заявки и согласия','manage_options','optimal-evidence',__NAMESPACE__.'\\admin','dashicons-clipboard',59);
});
add_action('admin_init',static function () {
    register_setting('optimal_options','optimal_counter',['sanitize_callback'=>static function ($v) {
        return is_string($v) && preg_match('/^[1-9][0-9]{0,11}$/D',$v) ? $v : '';
    }]);
});

function admin() {
    global $wpdb;
    if (!current_user_can('manage_options')) return;
    $events=$wpdb->prefix.'optimal_events';
    $page=max(1,min(100000,absint($_GET['paged'] ?? 1)));
    $mode=isset($_GET['events']);
    $url=admin_url('admin.php?page=optimal-evidence');
    $version=$_GET['revision'] ?? '';
    if (is_string($version) && preg_match('/^[0-9a-f]{16}$/D',$version)) {
        $archive=get_option('optimal_docs_'.$version,[]);
        echo '<div class="wrap"><h1>Редакция документов '.esc_html($version).'</h1>';
        foreach ($archive as $item) echo '<p>'.esc_html($item).'</p>';
        echo '<a href="'.esc_url($url).'">Назад к заявкам</a></div>';
        return;
    }
    echo '<div class="wrap"><h1>Заявки и согласия</h1><p><a href="'.esc_url($url).'">Заявки</a> · <a href="'.esc_url($url.'&events=1').'">Посещения и уведомления cookie</a></p>';
    echo '<p>Время московское. Отметки фиксируются при получении формы. Код относится к открытию страницы, а не к личности посетителя. Передача письма почтовой службе не подтверждает доставку в ящик.</p>';
    $labels=['view'=>'Открытие страницы','notice'=>'Уведомление закрыто','essential'=>'Только необходимые','analytics'=>'Аналитика разрешена','revoke'=>'Отзыв аналитики','sent'=>'Передано почте','failed'=>'Ошибка почты','unset'=>'Нет отметки'];
    $cols=$mode?['Время','Событие','Браузер','Код открытия','Редакция и счётчик']:['Получена','Телефон','Цель / объект','Согласие','Политика','Браузер','Cookie','Редакция','Код открытия','Письмо'];
    echo '<div style="overflow:auto"><table class="widefat striped"><thead><tr>';
    foreach ($cols as $c) echo '<th>'.esc_html($c).'</th>';
    echo '</tr></thead><tbody>';
    $rows=[];
    if ($mode) {
        $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM $events ORDER BY id DESC LIMIT 51 OFFSET %d",($page-1)*50));
    } elseif (class_exists(Submissions::class) && \Bricks\Database::get_setting('saveFormSubmissions',false)) {
        $t=Submissions::get_table_name();
        $rows=$wpdb->get_results($wpdb->prepare("SELECT created_at AS created,form_data,browser FROM $t WHERE form_id=%s AND post_id=%d ORDER BY id DESC LIMIT 51 OFFSET %d",FORM,PAGE,($page-1)*50));
    }
    foreach (array_slice($rows,0,50) as $row) {
        $date=wp_date('d.m.Y H:i:s',strtotime($row->created.' UTC'),new \DateTimeZone('Europe/Moscow'));
        if ($mode) $values=[$date,$labels[$row->event] ?? '—',$row->browser,$row->ref,$row->version];
        else {
            $f=json_decode($row->form_data,true);
            $v=static function($key)use($f){return implode(', ',array_filter((array)($f[$key]['value'] ?? ''),'is_scalar'));};
            $ref=$v('oprefe');
            $status=$wpdb->get_var($wpdb->prepare("SELECT event FROM $events WHERE ref=%s AND event IN ('sent','failed') ORDER BY id DESC LIMIT 1",$ref));
            $values=[$date,$v('opttel'),$v('optgol').' / '.$v('optobj'),$v('optcns')==='yes'?'Да':'—',$v('optprv')==='yes'?'Ознакомлен':'—',$v('opbrow')?:$row->browser,$labels[$v('opperm')]??'—',$v('opvers'),$ref,$labels[$status]??'Нет подтверждения'];
        }
        echo '<tr>';
        foreach ($values as $idx=>$value) {
            $cell=esc_html($value);
            if ($idx===($mode?4:7) && preg_match('/([a-f0-9]{16})-/', $value, $matches) && get_option('optimal_docs_'.$matches[1])) {
                $cell='<a href="'.esc_url($url.'&revision='.$matches[1]).'">'.$cell.'</a>';
            }
            echo '<td style="overflow-wrap:anywhere">'.$cell.'</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div><p>';
    if ($mode) $url.='&events=1';
    if ($page>1) echo '<a href="'.esc_url($url.'&paged='.($page-1)).'">Назад</a> ';
    if (count($rows)>50) echo '<a href="'.esc_url($url.'&paged='.($page+1)).'">Дальше</a>';
    echo '</p><details><summary>Настройки Яндекс.Метрики</summary><form method="post" action="options.php">';
    settings_fields('optimal_options');
    echo '<label>Номер счётчика <input type="text" name="optimal_counter" pattern="[1-9][0-9]{0,11}" value="'.esc_attr(counter()?:'').'"></label><p>Пустое поле отключает счётчик. После сохранения номера счётчик запускается автоматически на публичных страницах при их открытии. До подключения проверьте правовое основание обработки. Цель успешной заявки — lead_sent.</p>';
    submit_button();
    echo '</form></details></div>';
}
