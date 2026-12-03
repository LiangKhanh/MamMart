<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || defined('ABSPATH')) { http_response_code(403); exit('Standalone CLI only'); }
require __DIR__ . '/support.php';

use MamMart\Marketing\Integration\YlProfileAdapter;
use MamMart\Marketing\Integration\Eligibility;
use MamMart\Marketing\Integration\Policy;
use MamMart\Marketing\Integration\WooProductAdapter;
use MamMart\Marketing\Integration\WooOrderAdapter;
use MamMart\Marketing\Integration\WooCouponAdapter;
use MamMart\Marketing\Integration\CouponValidation;
use MamMart\Marketing\Integration\PricingPreview;
use MamMart\Marketing\Integration\CouponService;
use MamMart\Marketing\Integration\SimulationIssueStore;
use MamMart\Marketing\FakeClock;
use MamMart\Marketing\FakeMailer;

$root = dirname(__DIR__, 2);
$temp = sys_get_temp_dir() . '/mammart-t3-' . bin2hex(random_bytes(8));
$results = []; $audit = [];
function profile(): array { return (new YlProfileAdapter())->read(201, 101)['profile']; }
function eligibility(string $time, array $changes = [], array $config = []): array
{
    $p = array_replace(profile(), $changes);
    return Eligibility::evaluate($p, new DateTimeImmutable($time, new DateTimeZone('Asia/Ho_Chi_Minh')),
        array_replace(trialConfig(), $config), $p['marketing_granted_at']);
}
function service(string $dir, ?SimulationCouponPort $port = null, string $time = '2026-11-06 09:00:00'): array
{
    $store = new SimulationIssueStore($dir . '/issues');
    $port = $port ?? new SimulationCouponPort($dir . '/coupons');
    return [new CouponService(new YlProfileAdapter(), $store, $port, new FakeClock($time), trialConfig()), $store, $port];
}
function coupon(): array { return ['code' => 't3-fake-code', 'issue_key' => 'fake-key', 'campaign_id' => 'FAKE',
    'customer_id' => 201, 'issued_at' => 1793926800, 'expires_at_exclusive' => 1796058000, 'usage_count' => 0]; }

$tests = [
    'I01' => ['YL maps child and owner; minimizes profile', function () { $p = profile(); same($p['baby_id'], 101); same($p['customer_id'], 201); same(isset($p['name']), false); }],
    'I02' => ['YL rejects cross-account and anonymous IDs', function () { $s = new YlProfileAdapter(); same($s->read(202,101)['status'],'WRONG_OWNER'); same($s->read(0,101)['status'],'WRONG_OWNER'); }],
    'I03' => ['Consent defaults false and refreshes after opt-out', function () { $s = new YlProfileAdapter(); same($s->consent(999),false); same($s->consent(201),true); $GLOBALS['consent'][201]=false; same($s->consent(201),false); same(eligibility('2026-11-06')['status'],'NO_CONSENT'); }],
    'I04' => ['Audience scoped to requested parent', function () { $r=(new YlProfileAdapter())->audience(201,new DateTimeImmutable()); same(count($r['rows']),1); same($r['rows'][0]['child_id'],101); }],
    'I05' => ['Pending DOB does not replace current date', function () { $GLOBALS['reviews'][101]=['status'=>'pending','new_birth_date'=>'2026-06-06']; same(profile()['birth_date'],'2026-05-06'); }],
    'I06' => ['Approved DOB and fingerprint, mismatch blocked', function () { $GLOBALS['fixture']['profiles'][0]['birth_date']='2026-06-06'; $GLOBALS['reviews'][101]=['status'=>'approved','new_birth_date'=>'2026-06-06','request_id'=>8,'reviewed_at'=>'2026-11-05 09:00:00']; same(profile()['source_revision'],'CURRENT_DOB:2026-06-06'); same(profile()['approval_request_id'],8); same(eligibility('2026-11-06')['status'],'NOT_DUE'); $GLOBALS['reviews'][101]['new_birth_date']='2026-07-06'; same((new YlProfileAdapter())->read(201,101)['reason'],'YL_APPROVAL_SOURCE_MISMATCH'); }],
    'I07' => ['Milestone and month-exclusive expiry', function () { same(eligibility('2026-11-05 23:59:59')['status'],'NOT_DUE'); $e=eligibility('2026-11-06 00:00:00'); same($e['status'],'ELIGIBLE'); same($e['expires_at_exclusive'],(new DateTimeImmutable('2026-12-01 00:00:00+07:00'))->getTimestamp()); }],
    'I08' => ['Invalid, impossible and future DOB rejected', function () { foreach (['','2026-02-30','2026-12-01'] as $dob) { same(eligibility('2026-11-06',['birth_date'=>$dob])['status'],'INVALID_DOB'); } same(eligibility('2026-11-06',['dob_consent_at'=>null])['status'],'NO_DOB_CONSENT'); }],
    'I09' => ['29/30/31 unresolved, including leap February', function () { foreach (['2026-08-29','2026-08-30','2026-08-31'] as $dob) { same(eligibility('2027-02-28',['birth_date'=>$dob])['reason'],'DOB_DAY_29_31'); } same(eligibility('2028-02-29',['birth_date'=>'2027-08-31'])['status'],'PENDING_POLICY'); return 'PENDING_POLICY'; }],
    'I10' => ['Late signup requires policy; trial next-day and no catch-up', function () { $p=['registered_at'=>'2026-11-20 18:00:00']; same(eligibility('2026-11-20 19:00:00',$p,['late_registration_confirmed'=>false])['status'],'PENDING_POLICY'); same(eligibility('2026-11-20 19:00:00',$p)['status'],'WAIT_NEXT_DAY'); same(eligibility('2026-11-21 00:00:00',$p)['status'],'ELIGIBLE'); same(eligibility('2026-11-30 23:00:00',['registered_at'=>'2026-11-30 09:00:00'])['status'],'OUTSIDE_CAMPAIGN_MONTH'); return 'PENDING_POLICY'; }],
    'I11' => ['Source timezone and missing timestamps do not get guessed', function () { same(eligibility('2026-11-06',[],['source_timezone'=>null])['status'],'PENDING_POLICY'); same(eligibility('2026-11-06',['registered_at'=>null])['status'],'BLOCKED'); return 'PENDING_POLICY'; }],
    'I12' => ['Products use Woo source price and exact variation SKU', function () { $s=new WooProductAdapter(); same($s->read('T3-FAKE-BOWL')['product']['price_vnd'],'200000'); $p=$s->read('T3-FAKE-VARIATION')['product']; same($p['variation_id'],304); same(WooProductAdapter::eligible($p,trialConfig()),false); same($s->read('missing')['status'],'PRODUCT_NOT_FOUND'); }],
    'I13' => ['Food excluded even if SKU erroneously listed', function () { $c=trialConfig(); $c['approved_skus'][]='T3-FAKE-FOOD'; $c['approved_gear_category_ids'][]=12; $p=(new WooProductAdapter())->read('T3-FAKE-FOOD')['product']; same(WooProductAdapter::eligible($p,$c),false); }],
    'I14' => ['No official whitelist: native writes and pricing blocked', function () use ($root) { $c=require $root.'/config/integration.php'; same(Policy::readiness($c)['status'],'PENDING_POLICY'); same((new WooCouponAdapter($c))->ensure([])['status'],'PENDING_POLICY'); same((new PricingPreview(new WooProductAdapter(),$c))->quote([['sku'=>'T3-FAKE-BOWL','quantity'=>1]],'20000')['status'],'PENDING_POLICY'); return 'PENDING_POLICY'; }],
    'I15' => ['Mixed server-price preview; client price ignored; ship unchanged', function () { $s=new PricingPreview(new WooProductAdapter(),trialConfig()); $v=$s->quote([['sku'=>'T3-FAKE-BOWL','quantity'=>2,'price'=>1],['sku'=>'T3-FAKE-FOOD','quantity'=>1]],'20000'); same($v['discount_vnd'],60000); same($v['total_vnd'],480000); same($v['shipping_vnd'],20000); same($v['applied_to_woo_cart'],false); same($s->quote([['sku'=>'T3-FAKE-FOOD','quantity'=>1]],'30000')['status'],'NO_ELIGIBLE_ITEMS'); same($s->quote([['sku'=>'T3-FAKE-BOWL','quantity'=>-1]],'20000')['status'],'INVALID_DATA'); }],
    'I16' => ['Sale server price, trial minimum/cap/rounding', function () { $GLOBALS['fixture']['products'][0]['price']='101'; $GLOBALS['fixture']['products'][0]['sale']=true; $c=trialConfig(); $s=new PricingPreview(new WooProductAdapter(),$c); same($s->quote([['sku'=>'T3-FAKE-BOWL','quantity'=>1]],'30000')['discount_vnd'],15); $c['minimum_vnd']=102; same((new PricingPreview(new WooProductAdapter(),$c))->quote([['sku'=>'T3-FAKE-BOWL','quantity'=>1]],'30000')['status'],'MINIMUM_NOT_MET'); $c['minimum_vnd']=0; $c['cap_vnd']=10; same((new PricingPreview(new WooProductAdapter(),$c))->quote([['sku'=>'T3-FAKE-BOWL','quantity'=>1]],'30000')['discount_vnd'],10); }],
    'I17' => ['Owner, not-before, expired and one-code validation', function () use (&$audit) { $c=coupon(); $observed=CouponValidation::check($c,202,$c['issued_at'],[]); $audit[]=\MamMart\Marketing\Integration\Audit::entry('validation',$observed+['customer_id'=>202]); same(CouponValidation::check($c,202,$c['issued_at'],[])['status'],'WRONG_OWNER'); same(CouponValidation::check($c,0,$c['issued_at'],[])['status'],'WRONG_OWNER'); same(CouponValidation::check($c,201,$c['issued_at']-1,[])['status'],'NOT_YET_ISSUED'); same(CouponValidation::check($c,201,$c['expires_at_exclusive']-1,[])['status'],'IDENTITY_VALID'); same(CouponValidation::check($c,201,$c['expires_at_exclusive'],[])['status'],'EXPIRED'); foreach ([['other'],['other',$c['code']],[$c['code'],'other']] as $codes) { same(CouponValidation::check($c,201,$c['issued_at'],$codes)['status'],'ONE_COUPON_PER_ORDER'); } }],
    'I18' => ['Repeated issue remains one benefit and coupon', function () use ($temp,&$audit) { [$s,$r,$p]=service($temp.'/repeat'); same($s->issue(201,101)['status'],'ISSUED'); same($s->issue(201,101)['status'],'ALREADY_ISSUED'); same($p->count(),1); same(count($r->snapshot()['issues']),1); $audit=array_merge($audit,$r->snapshot()['logs']); }],
    'I19' => ['Crash after coupon save recovers same code and coupon', function () use ($temp,&$audit) { $port=new SimulationCouponPort($temp.'/crash/coupons'); $port->failAfterSave=true; [$s,$r]=service($temp.'/crash',$port); same($s->issue(201,101)['reason'],'COUPON_LINK_RETRY_REQUIRED'); $code=$r->find('PH-SIX-MONTHS',101)['code']; same($port->count(),1); $port->failAfterSave=false; [$s]=service($temp.'/crash',$port); same($s->issue(201,101)['status'],'ISSUED'); same($r->find('PH-SIX-MONTHS',101)['code'],$code); same($port->count(),1); $audit=array_merge($audit,$r->snapshot()['logs']); }],
    'I20' => ['DOB after issue never rewrites or creates another coupon', function () use ($temp) { [$s,$r,$p]=service($temp.'/dob'); $s->issue(201,101); $old=$r->find('PH-SIX-MONTHS',101); $GLOBALS['fixture']['profiles'][0]['birth_date']='2026-06-06'; $a=$s->issue(201,101); same($a['status'],'ALREADY_ISSUED'); same($a['existing_expiry_policy'],'PENDING_POLICY'); same($r->find('PH-SIX-MONTHS',101),$old); same($p->count(),1); return 'PENDING_POLICY'; }],
    'I21' => ['Fake mail retry same code; opt-out stops resend only', function () use ($temp,&$audit) { [$s,$r,$p]=service($temp.'/mail'); $s->issue(201,101); $a=$s->retryNotification(201,101,new FakeMailer(true)); same($a['status'],'FAILED'); $b=$s->retryNotification(201,101,new FakeMailer()); same($b['coupon_code'],$a['coupon_code']); same($b['status'],'SIMULATED_SENT'); $GLOBALS['consent'][201]=false; same($s->retryNotification(201,101,new FakeMailer())['status'],'NO_CONSENT'); same($s->issue(201,101)['status'],'ALREADY_ISSUED'); same($p->count(),1); $audit=array_merge($audit,$r->snapshot()['logs']); }],
    'I22' => ['Order CRUD preserves owner, totals and historical coupon identity', function () {
        $reader = new WooOrderAdapter();
        same($reader->read(401, 202)['status'], 'WRONG_OWNER');
        same($reader->read(401, 0)['status'], 'WRONG_OWNER');
        $GLOBALS['wooCoupons']['t3-fake-code'] = ['coupon_id' => 999];
        $GLOBALS['order']['coupon_meta'] = ['coupon_info' => '[701,"t3-fake-code","percent",15]'];
        $order = $reader->read(401, 201)['order'];
        same($order['discount_total'], '60000');
        same($order['shipping_total'], '20000');
        same($order['lines'][0]['subtotal_before_discount'], '400000');
        same($order['lines'][0]['total_after_discount'], '340000');
        same($order['coupons'][0]['discount'], '60000');
        same($order['coupons'][0]['coupon_id'], 701);
        same($order['payment_status'], 'Paid');
        $GLOBALS['order']['coupon_meta'] = ['coupon_data' => (object) ['id' => '702']];
        same($reader->read(401, 201)['order']['coupons'][0]['coupon_id'], 702);
        $GLOBALS['order']['coupon_meta'] = [];
        same($reader->read(401, 201)['order']['coupons'][0]['coupon_id'], null);
    }],
    'I23' => ['Cancel/refund/paid observed without changing order or coupon use', function () use (&$audit) { $s=new WooOrderAdapter(); foreach (['cancelled','refund-pending','refunded','processing','confirmed','completed'] as $status) { $GLOBALS['order']['status']=$status; $before=$GLOBALS['order']; $r=$s->observeEvent(['event_id'=>'FAKE-'.$status,'event_name'=>'OrderCancelled','woo_order_id'=>401,'customer_id'=>201],201); same($r['status'],'PENDING_POLICY'); $audit[]=\MamMart\Marketing\Integration\Audit::entry('order-observation',['status'=>$r['status'],'reason'=>$r['reason'],'order_id'=>$r['order']['order_id']]); same($GLOBALS['order'],$before); } foreach (['150000','360000'] as $refund) { $GLOBALS['order']['refunded_total']=$refund; same($s->read(401,201)['order']['refunded_total'],$refund); same($s->read(401,201)['order']['usage_decision'],'PENDING_POLICY'); } return 'PENDING_POLICY'; }],
    'I24' => ['Two PHP processes contend on same issue (simulation storage)', function () use ($temp) { if (!function_exists('proc_open')) { return 'BLOCKED'; } $dir=$temp.'/parallel'; mkdir($dir,0700,true); $processes=[]; for($i=0;$i<2;$i++){ $pipes=[]; $p=proc_open([PHP_BINARY,__DIR__.'/worker.php',$dir],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes); if(!is_resource($p)){throw new RuntimeException('Cannot spawn worker');} fclose($pipes[0]); $processes[]=[$p,$pipes]; } $statuses=[];$ids=[]; foreach($processes as [$p,$pipes]) { $out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);same(proc_close($p),0);same($err,'');$r=json_decode($out,true,512,JSON_THROW_ON_ERROR);$statuses[]=$r['status'];$ids[]=$r['coupon_id']; } sort($statuses);same($statuses,['ALREADY_ISSUED','ISSUED']);same($ids[0],$ids[1]);same((new SimulationCouponPort($dir.'/coupons'))->count(),1); }],
    'I25' => ['Native writer remains disabled even under trial-ready policy', function () { same((new WooCouponAdapter(trialConfig()))->ensure([])['reason'],'LIVE_COUPON_WRITES_DISABLED'); }],
    'I26' => ['Audit omits code, email and phone', function () { $e=\MamMart\Marketing\Integration\Audit::entry('test',['status'=>'OK','code'=>'secret','email'=>'fake@example.invalid','phone'=>'fake']); same(array_keys($e['data']),['status']); }],
    'I27' => ['MySQL DDL contains own unique key; construction executes no SQL', function () { $db=new class {public string $prefix='wp_'; public function get_charset_collate(){return 'DEFAULT CHARACTER SET utf8mb4';}}; $sql=(new \MamMart\Marketing\Integration\WpIssueStore($db))->schema(); same(strpos($sql[0],'PRIMARY KEY  (campaign_id,baby_id)')!==false,true); same(strpos(implode('\n',$sql),'mm_child_profile'),false); }],
    'I28' => ['Woo coupon reader reads owner/expiry/ledger metadata', function () { $GLOBALS['wooCoupons']['t3-fake-code']=['coupon_id'=>901,'code'=>'t3-fake-code','meta'=>['_mm_ph_campaign'=>'FAKE','_mm_ph_baby_id'=>101,'_mm_ph_customer_id'=>201,'_mm_ph_issue_key'=>'fake-key','_mm_ph_source_revision'=>'CURRENT_DOB:2026-05-06','_mm_ph_issued_at'=>1793926800,'_mm_ph_expires_exclusive'=>1796058000]]; $a=new WooCouponAdapter(trialConfig()); same($a->read('unknown')['status'],'NOT_FOUND'); $r=$a->read('t3-fake-code')['coupon']; same($r['customer_id'],201); same($r['baby_id'],101); same(CouponValidation::check($r,202,$r['issued_at'],[])['status'],'WRONG_OWNER'); }],
    'I29' => ['New pending DOB request does not change current fingerprint', function () { $GLOBALS['reviews'][101]=['status'=>'approved','new_birth_date'=>'2026-05-06','request_id'=>8,'reviewed_at'=>'2026-11-05 09:00:00']; $before=profile()['source_revision']; $GLOBALS['reviews'][101]=['status'=>'pending','new_birth_date'=>'2026-06-06']; same(profile()['source_revision'],$before); }],
    'I30' => ['Opt-out before first issue creates no reservation', function () use ($temp) { [$s,$r,$p]=service($temp.'/no-consent'); $GLOBALS['consent'][201]=false; same($s->issue(201,101)['status'],'NO_CONSENT'); same($r->find('PH-SIX-MONTHS',101),null); same($p->count(),0); }],
    'I31' => ['DOB changes during orphan recovery: quarantine, no replacement', function () use ($temp) { $p=new SimulationCouponPort($temp.'/dob-recovery/coupons'); $p->failAfterSave=true; [$s,$r]=service($temp.'/dob-recovery',$p); $s->issue(201,101); $old=$r->find('PH-SIX-MONTHS',101); $GLOBALS['fixture']['profiles'][0]['birth_date']='2026-05-05'; $p->failAfterSave=false; same($s->issue(201,101)['reason'],'DOB_CHANGED_DURING_RECOVERY'); same($p->count(),1); same($r->find('PH-SIX-MONTHS',101),$old); return 'PENDING_POLICY'; }],
    'I32' => ['Two babies same parent receive distinct once-only benefits', function () use ($temp) { $GLOBALS['fixture']['profiles'][1]['customer_id']=201; [$s,$r,$p]=service($temp.'/siblings'); same($s->issue(201,101)['status'],'ISSUED'); same($s->issue(201,102)['status'],'ISSUED'); same($p->count(),2); same(count($r->snapshot()['issues']),2); same($s->issue(202,101)['status'],'WRONG_OWNER'); }],
    'I33' => ['Variable parent cannot grant eligibility to every variation', function () { $GLOBALS['fixture']['products'][0]['type']='variable'; same((new WooProductAdapter())->read('T3-FAKE-BOWL')['reason'],'EXPLICIT_VARIATION_REQUIRED'); same(WooProductAdapter::eligible((new WooProductAdapter())->read('T3-FAKE-VARIATION')['product'],trialConfig()),false); }],
];
foreach ($tests as $id => [$name,$test]) {
    resetFixture(); $status='PASS';$assertions=false;$detail='Executed against contract doubles; not a live WordPress result.';
    try { $observed=$test(); $status=is_string($observed)?$observed:'PASS'; $assertions=$status!=='BLOCKED'; }
    catch(Throwable $e){$status='FAIL';$detail=$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine();}
    $results[]=compact('id','name','status','assertions','detail')+['execution'=>'SIMULATED_ADAPTER_CONTRACT'];
    echo "$id $status — $name\n";
}
foreach (['L01'=>'Real YL/Woo database, two customer sessions and source DOB approval',
    'L02'=>'MySQL issue unique constraint, cross-process lock and Woo save recovery',
    'L03'=>'Classic/Block checkout, HPOS and LI rendered order comparisons',
    'L04'=>'Official SKU/pricing/calendar/usage policy and 16-Nov approved input manifest'] as $id=>$name) {
    $results[]=['id'=>$id,'name'=>$name,'status'=>'BLOCKED','assertions'=>false,
        'execution'=>'LIVE_NOT_EXECUTED','detail'=>'No verified live runtime/approved policies. Contract doubles do not establish live integration.'];
}
$counts=array_fill_keys(['PASS','FAIL','BLOCKED','PENDING_POLICY'],0);
foreach($results as $r){$counts[$r['status']]++;}
$report=['label'=>'T3 partial integration; SIMULATION ONLY tests','executed_at_utc'=>gmdate('c'),
    'php_version'=>PHP_VERSION,'candidate_base'=>'bf4e8c0','baseline_16nov_approved'=>false,
    'counts'=>$counts,'results'=>$results,'live_coupon_created'=>false,'real_email_sent'=>false];
$output=$root.'/reports/t3';if(!is_dir($output)){mkdir($output,0700,true);}
file_put_contents($output.'/test-results.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL);
file_put_contents($output.'/audit-log.json',json_encode(['label'=>'SIMULATION ONLY','entries'=>$audit],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL);
$md="# T3 test execution\n\nSIMULATION ONLY contract tests. Live checks remain BLOCKED.\n\n".json_encode($counts)."\n\n| ID | Case | Status | Assertions executed |\n|---|---|---|---|\n";
foreach($results as $r){$md.='| '.$r['id'].' | '.$r['name'].' | '.$r['status'].' | '.($r['assertions']?'yes':'no')." |\n";}
file_put_contents($output.'/test-results.md',$md);
echo json_encode($counts).PHP_EOL;
exit($counts['FAIL']?1:0);
