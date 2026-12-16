<?php
/**
 * Plugin Name: Optimaleng — журнал заявок и настроек cookie
 * Version: 2.0
 */
namespace Optimaleng\Evidence;
defined('ABSPATH') || exit;
use Bricks\Integrations\Form\Submission_Database as Submissions;

const FORM = 'opaaio';
const PAGE = 20;
const VERSION = '16.12.2026';
const PREF = '__Host-opt_choice';

const CLICKS = [
    'cta' => 'Перейти к заявке', 'call' => 'Позвонить', 'email' => 'Написать на почту',
    'nav' => 'Переход по меню', 'case' => 'Подробнее о кейсе', 'map' => 'Открыть карту',
    'goal' => 'Выбор цели', 'object' => 'Выбор объекта', 'faq' => 'Вопрос и ответ',
    'submit' => 'Нажатие «Отправить заявку»', 'privacy' => 'Открыть политику',
    'consent' => 'Открыть согласие', 'check_priv' => 'Политика отмечена', 'check_cns' => 'Согласие отмечено',
    'uncheck_priv' => 'Отметка политики снята', 'uncheck_cns' => 'Отметка согласия снята',
];

function documents() {
    static $doc;
    if (isset($doc)) return $doc;
    $texts = [];
    foreach ((array)get_post_meta(PAGE, '_bricks_page_content_2', true) as $node) {
        $id = $node['id'];
        if ($id >= 'opaamz' && $id <= 'opaaod' || in_array($id,['opaalg','opaalh','opaamo','opaams','opaamt'],true)) {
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
    return documents()['code'];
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
    foreach (['essential','analytics'] as $value) {
        if (($_COOKIE[PREF] ?? '') === $value.'-'.revision()) return $value;
    }
    return '';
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
    if (!$landing) return;
    $cfg = ['url'=>admin_url('admin-ajax.php'), 'ref'=>event_ref(), 'choice'=>choice(),
        'version'=>revision(),'nonce'=>wp_create_nonce('optimal_choice:'.event_ref().':'.revision())];
    wp_add_inline_script('optimaleng-landing-behavior','window.optimalConfig='.wp_json_encode($cfg, JSON_HEX_TAG).';','before');
},40);

function save_choice() {
    $ref = $_POST['ref'] ?? '';
    $value = $_POST['choice'] ?? '';
    if (($_SERVER['REQUEST_METHOD'] ?? '')!=='POST' || !is_string($ref) || !preg_match('/^[a-f0-9]{20}$/D',$ref)
        || !is_string($value) || !is_string($_POST['nonce'] ?? null)
        || ($_SERVER['HTTP_ORIGIN'] ?? '') !== untrailingslashit(home_url())
        || !check_ajax_referer('optimal_choice:'.$ref.':'.revision(),'nonce',false)) wp_send_json_error(null,403);
    $bucket=isset(CLICKS[$value])?'clicks':'choices';
    if (!function_exists('Optimaleng\\Guard\\allowed') || !\Optimaleng\Guard\allowed($bucket,$_SERVER['REMOTE_ADDR'] ?? '',60,60)) wp_send_json_error(null,429);
    if (isset(CLICKS[$value])) {
        if (choice()!=='analytics') wp_send_json_error(null,403);
        if (!record($value,$ref)) wp_send_json_error(null,503);
        wp_send_json_success();
    }
    if ($value==='settings') {
        if (!record('settings',$ref)) wp_send_json_error(null,503);
        wp_send_json_success();
    }
    $modes=['decline'=>'essential','essential'=>'essential','analytics'=>'analytics','save_on'=>'analytics','save_off'=>'essential'];
    if (!isset($modes[$value])) wp_send_json_error(null,400);
    $pref = $modes[$value].'-'.revision();
    archive_copy();
    if (!record($value,$ref)) wp_send_json_error(null,503);
    setcookie(PREF,$pref,['expires'=>time()+30*DAY_IN_SECONDS,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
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
function option_labels() {
    $labels=[];
    foreach ((array)get_post_meta(PAGE,'_bricks_page_content_2',true) as $node) {
        if ($node['id']!==FORM) continue;
        foreach ($node['settings']['fields'] as $field) {
            $key=$field['id']??'';
            if (!in_array($key,['optgol','optobj'],true)) continue;
            foreach (preg_split('/\R/',trim($field['options']??'')) as $pair) {
                $option=explode(':',$pair,2);
                if (count($option)===2) $labels[$key][trim($option[0])]=trim($option[1]);
            }
        }
    }
    return $labels;
}

function admin() {
    global $wpdb;
    if (!current_user_can('manage_options')) return;
    $events=$wpdb->prefix.'optimal_events';
    $page=max(1,min(100000,absint($_GET['paged'] ?? 1)));
    $mode=isset($_GET['events']);
    $clicks=$mode && isset($_GET['clicks']);
    $filter=$_GET['ref'] ?? '';
    if (!is_string($filter) || !preg_match('/^[a-f0-9]{20}$/D',$filter)) $filter='';
    $url=admin_url('admin.php?page=optimal-evidence');
    $version=$_GET['revision'] ?? '';
    if (is_string($version) && preg_match('/^[0-9a-f]{16}$/D',$version)) {
        $archive=get_option('optimal_docs_'.$version,[]);
        echo '<div class="wrap"><h1>Редакция документов '.esc_html($version).'</h1>';
        foreach ($archive as $item) echo '<p>'.esc_html($item).'</p>';
        echo '<a href="'.esc_url($url).'">Назад к заявкам</a></div>';
        return;
    }
    echo '<div class="wrap"><h1>Заявки и согласия</h1><p><a href="'.esc_url($url).'">Заявки</a> · <a href="'.esc_url($url.'&events=1').'">Посещения и выбор cookie</a> · <a href="'.esc_url($url.'&events=1&clicks=1').'">История кликов</a></p>';
    echo '<p>Время московское. Отметки фиксируются при получении формы. Код относится к открытию страницы, а не к личности посетителя. Передача письма почтовой службе не подтверждает доставку в ящик.</p>';
    if ($mode) echo '<p>История кликов включает ключевые действия после разрешения локальной статистики. Нажмите на код открытия для просмотра событий одного посещения.</p>';
    $labels=CLICKS+['settings'=>'Настроить cookie','save_on'=>'Сохранено со статистикой','save_off'=>'Сохранено без статистики','view'=>'Открытие страницы','notice'=>'Уведомление закрыто','decline'=>'Отказаться','essential'=>'Только необходимые','analytics'=>'Статистика разрешена','revoke'=>'Отзыв аналитики','sent'=>'Передано почте','failed'=>'Ошибка почты','unset'=>'Нет отметки'];
    $cols=$mode?['Время','Событие','Браузер','Код открытия','Редакция']:['Получена','Телефон','Цель / объект','Согласие','Политика','Браузер','Cookie','Редакция','Код открытия','Письмо'];
    echo '<div style="overflow:auto"><table class="widefat striped"><thead><tr>';
    foreach ($cols as $c) echo '<th>'.esc_html($c).'</th>';
    echo '</tr></thead><tbody>';
    $rows=[];
    if ($mode) {
        $conditions=['1=1'];
        $params=[];
        if ($clicks) {
            $conditions[]='event IN ('.implode(',',array_fill(0,count(CLICKS),'%s')).')';
            $params=array_keys(CLICKS);
        }
        if ($filter) {
            $conditions[]='ref=%s';
            $params[]=$filter;
        }
        $params[]=($page-1)*50;
        $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM $events WHERE ".implode(' AND ',$conditions)." ORDER BY id DESC LIMIT 51 OFFSET %d",$params));
    } elseif (class_exists(Submissions::class) && \Bricks\Database::get_setting('saveFormSubmissions',false)) {
        $options=option_labels();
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
            $values=[$date,$v('opttel'),($options['optgol'][$v('optgol')]??$v('optgol')).' / '.($options['optobj'][$v('optobj')]??$v('optobj')),$v('optcns')==='yes'?'Да':'—',$v('optprv')==='yes'?'Ознакомлен':'—',$v('opbrow')?:$row->browser,$labels[$v('opperm')]??'—',$v('opvers'),$ref,$labels[$status]??'Нет подтверждения'];
        }
        echo '<tr>';
        foreach ($values as $idx=>$value) {
            $cell=esc_html($value);
            if ($idx===($mode?3:8) && preg_match('/^[a-f0-9]{20}$/D',$value)) {
                $cell='<a href="'.esc_url($url.'&events=1&ref='.$value).'">'.$cell.'</a>';
            }
            if ($idx===($mode?4:7) && preg_match('/([a-f0-9]{16})(?:-[0-9]+)?$/D', $value, $matches) && get_option('optimal_docs_'.$matches[1])) {
                $cell='<a href="'.esc_url($url.'&revision='.$matches[1]).'">'.esc_html(preg_replace('/-[0-9]+$/','',$value)).'</a>';
            }
            echo '<td style="overflow-wrap:anywhere">'.$cell.'</td>';
        }
        echo '</tr>';
    }
    if (!$rows) echo '<tr><td colspan="'.count($cols).'">Записей пока нет.</td></tr>';
    echo '</tbody></table></div><p>';
    if ($mode) $url.='&events=1'.($clicks?'&clicks=1':'').($filter?'&ref='.$filter:'');
    if ($page>1) echo '<a href="'.esc_url($url.'&paged='.($page-1)).'">Назад</a> ';
    if (count($rows)>50) echo '<a href="'.esc_url($url.'&paged='.($page+1)).'">Дальше</a>';
    echo '</p></div>';
}
