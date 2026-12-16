<?php
// WP-CLI only, from a protected directory outside the web root.
if (!defined('WP_CLI') || !WP_CLI || !current_user_can('manage_options')) exit;
if(home_url()!=='https://optimaleng.ru'||get_stylesheet()!=='bricks-child'||(int)get_option('page_on_front')!==20)WP_CLI::error('Target');
$mode=getenv('MODE');
$id=(int)getenv('QA_ID');
$k='_bricks_page_content_2';$s='_bricks_page_settings';
$read=static fn($i)=>[get_post_meta($i,$k,true),get_post_meta($i,$s,true)];
[$p,$v]=$read(20);
$src=get_post_meta($id,'_optimal_qa_source',true);
$dir=get_stylesheet_directory().'/optimaleng/';
$nav=$dir.'navigation.js';
$stage=$dir.'navigation-qa-'. $id .'.js';
$mu=WPMU_PLUGIN_DIR.'/optimal-private-review-'.$id.'.php';
if($id<=0||$id===20||get_post_status($id)!=='private'||!$src||count($p)!==363)WP_CLI::error('Copy required');
$write=static function($id,$old,$new)use($read,$k,$s){
    foreach([$s=>1,$k=>0] as $key=>$j)if($old[$j]!==$new[$j]&&!update_post_meta($id,$key,wp_slash($new[$j]),$old[$j]))throw new Exception('Concurrent edit');
    clean_post_cache($id);
    if($read($id)!==$new)throw new Exception('Readback');
};
$atomic=static function($file,$data){
    if(file_exists($file.'.new')||file_put_contents($file.'.new',$data)!==strlen($data)||!chmod($file.'.new',0644)||!rename($file.'.new',$file))throw new Exception('Write');
};
$script=file_get_contents(__DIR__.'/navigation.js');
$style=file_get_contents(__DIR__.'/form-choices.css');
$edits=json_decode(file_get_contents(__DIR__.'/policy-choices.json'),true,512,JSON_THROW_ON_ERROR);
if(!$script||!$style||count($edits)!==12)WP_CLI::error('Incomplete release');
$plan=static function($page,$cfg,$test)use($style,$edits){
    $hits=0;
    foreach($page as &$n){
        if(isset($edits[$n['id']])){$n['settings']['text']=$edits[$n['id']];$hits++;}
        if($test&&$n['name']==='form')$n['settings']['actions']=[];
    }
    unset($n);
    if($hits!==count($edits))throw new Exception('Missing document blocks');
    $cfg['customCss'].="\n".$style;
    return [$page,$cfg];
};
if($mode==='finish'){
    if(is_file($mu)&&str_contains(file_get_contents($mu),'// Optimal private QA only'))unlink($mu);
    if(is_file($stage)&&file_get_contents($stage)===$script)unlink($stage);
    if(is_file($stage)||is_file($mu))WP_CLI::error('Staged files remain');
    if(!wp_trash_post($id)||get_post_status($id)!=='trash')WP_CLI::error('Could not trash QA');
    WP_CLI::success('Private test moved to trash, staged assets removed');
    return;
}
if(hash('sha256',serialize([$p,$v]))!==$src||hash_file('sha256',$nav)!==getenv('OLD_JS'))WP_CLI::error('Source changed');
$orig=$read($id);
if($mode==='test'){
    if(is_file($mu)||is_file($stage))WP_CLI::error('Already staged');
    $atomic($stage,$script);
    $loader=<<<'CODE'
<?php
// Optimal private QA only
if (!defined('ABSPATH')) exit;
add_filter('script_loader_src',static function($src,$handle){
    if($handle!=='optimaleng-landing-behavior'||get_queried_object_id()!==QA_ID||get_post_status(QA_ID)!=='private'||!current_user_can('manage_options'))return $src;
    return get_stylesheet_directory_uri().'/optimaleng/navigation-qa-QA_ID.js';
},100,2);
CODE;
    if(!is_dir(WPMU_PLUGIN_DIR))wp_mkdir_p(WPMU_PLUGIN_DIR);
    $code=str_replace('QA_ID',(string)$id,$loader);
    token_get_all($code,TOKEN_PARSE);
    $atomic($mu,$code);
    $cfg=$v;$cfg['customCss'].="\n".$style;
    $write($id,$orig,[$orig[0],$cfg]);
    WP_CLI::success('Private QA script active');
    return;
}
$target=$plan($p,$v,true);
if($mode==='preview'){
    $write($id,$orig,$target);
    WP_CLI::success('Preview restored with production images and proposed text');
    return;
}
if($mode!=='ship'||$orig!==$target||file_get_contents($stage)!==$script||!is_file($mu))WP_CLI::error('Preview mismatch');
$before=__DIR__.'/before';
if(!mkdir($before,0700)||!file_put_contents($before.'/page.dat',serialize([$p,$v]))||!copy($nav,$before.'/navigation.js'))WP_CLI::error('Backup');
$updated=$plan($p,$v,false);
if(array_column($updated[0],null,'id')['opaaio']!==array_column($p,null,'id')['opaaio']||str_contains(serialize($updated),'oq-opaa'))WP_CLI::error('QA leakage');
try{
    if(!function_exists('Optimaleng\Evidence\archive_copy'))throw new Exception('Consent archive');
    Optimaleng\Evidence\archive_copy();
    $atomic($nav,$script);
    $write(20,[$p,$v],$updated);
    WP_CLI::success('Live readback verified');
}catch(Throwable $ex){
    foreach([$k=>0,$s=>1] as $key=>$j)update_post_meta(20,$key,wp_slash([$p,$v][$j]),$updated[$j]);
    $atomic($nav,file_get_contents($before.'/navigation.js'));
    throw $ex;
}
