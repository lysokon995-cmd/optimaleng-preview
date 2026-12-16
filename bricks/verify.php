<?php
if (!defined('WP_CLI') || !WP_CLI) exit;
$form = new class {
    public $f;
    public $s;
    function get_fields() {return $this->f;}
    function get_settings() {return $this->s;}
};
foreach (get_post_meta(20, '_bricks_page_content_2', true) as $el) {
    if ($el['name']==='form') $form->s = $el['settings'];
}
if (($form->s['_cssId'] ?? '') !== 'lead-form' || $form->s['emailToCustom']!=='info@optimalexpert.ru' || $form->s['actions']!==['save-submission','email']) WP_CLI::error('Form mismatch');
$valid=['form-field-optgol'=>'court','form-field-optobj'=>'office','form-field-opttel'=>'+7 (900) 000-00-00','form-field-optprv'=>['yes'],'form-field-optcns'=>['yes']];
foreach (['valid'=>null,'opttel'=>'123','optprv'=>[],'optcns'=>[],'optobj'=>'bad','optgol'=>'bad'] as $key=>$value) {
    $form->f=$valid;
    if ($key!=='valid') $form->f['form-field-'.$key]=$value;
    $errors=apply_filters('bricks/form/validate', [], $form);
    if (($key==='valid')!==empty($errors)) WP_CLI::error('Validation failed '.$key.' '.implode(' ', $errors));
}
WP_CLI::success('Form recipient, actions and 6 validation tests passed.');
