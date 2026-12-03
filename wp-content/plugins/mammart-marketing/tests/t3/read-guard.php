<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || defined('ABSPATH')) { http_response_code(403); exit('Standalone CLI only'); }
require dirname(__DIR__, 2) . '/src/Integration/bootstrap.php';
define('ABSPATH', dirname(__DIR__, 2) . '/');
final class ReadGuardStopped extends RuntimeException {}
$scenario = $argv[1] ?? '';
if (!in_array($scenario, ['denied','missing','invalid','valid','get'], true)) { fwrite(STDERR,'Choose guard scenario');exit(1); }
$hooks = []; $nonceCalls = 0;
function current_user_can($cap) { return $cap === 'manage_options' && $GLOBALS['scenario'] !== 'denied'; }
function add_management_page(...$args) { return 'tools_page_mammart-marketing-t3'; }
function add_action($hook,$callback) { $GLOBALS['hooks'][$hook]=$callback; }
function wp_die($message,$title='',$args=[]) { throw new ReadGuardStopped('denied',$args['response']??500); }
function check_admin_referer($action) { $GLOBALS['nonceCalls']++; if($action!=='mammart_ph_t3_read'||($_POST['_wpnonce']??'')!=='TEST-VALID'){throw new ReadGuardStopped('nonce',403);} return 1; }
function wp_timezone_string() { return '<script>unsafe</script>'; }
function esc_html($s) { return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
function esc_attr($s) { return esc_html($s); }
function wp_nonce_field($action) { echo '<input name="_wpnonce">'; }
function submit_button($text) { echo '<button>'.esc_html($text).'</button>'; }
function guardCheck($ok,$message) { if(!$ok){throw new RuntimeException($message);} }
$_SERVER['REQUEST_METHOD']=$scenario==='get'?'GET':'POST';
$_POST=[];
if($scenario==='valid'){$_POST['_wpnonce']='TEST-VALID';}
if($scenario==='invalid'){$_POST['_wpnonce']='BAD';}
\MamMart\Marketing\Integration\ReadOnlyPage::register();
try {
    $stopped=false;ob_start();
    try { $hooks['load-tools_page_mammart-marketing-t3'](); }
    catch(ReadGuardStopped $e){$stopped=true;guardCheck($e->getCode()===403,'Expected 403');}
    finally{$early=ob_get_clean();}
    guardCheck($early==='','Output before guard');
    guardCheck($stopped===in_array($scenario,['denied','missing','invalid'],true),'Unexpected access');
    guardCheck($nonceCalls===(in_array($scenario,['missing','invalid','valid'],true)?1:0),'Nonce order');
    if(!$stopped){
        ob_start();\MamMart\Marketing\Integration\ReadOnlyPage::render();$html=ob_get_clean();
        guardCheck(strpos($html,'<script>unsafe</script>')===false,'Unescaped output');
        if($scenario==='valid'){guardCheck(strpos($html,'&lt;script&gt;')!==false,'Escape probe missing');}
    }
    echo 'T3 GUARD STUB PASS: '.$scenario.'; NOT live browser evidence'.PHP_EOL;
} catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
