<?php
/**
 * API tests, no framework. Needs a MySQL database whose name contains "test": the script DROPS every table in it.
 *
 *   KHA_LOCAL_DEV=1 KHA_DB_HOST=127.0.0.1 KHA_DB_PORT=3306 KHA_DB_USER=root KHA_DB_PASS= KHA_DB_NAME=athath_test php tests/run.php
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
chdir($root);

if (getenv('KHA_LOCAL_DEV') !== '1' || !preg_match('/test/i', (string) getenv('KHA_DB_NAME'))) {
    fwrite(STDERR, "Refusing to run: set KHA_LOCAL_DEV=1 and KHA_DB_NAME to a database whose name contains 'test'.\n");
    exit(2);
}

$created = [];
foreach ([['admin_user_pass.example.php', 'admin_user_pass.php'], ['admin/config.default.php', 'admin/config.php']] as [$from, $to]) {
    if (!is_file("$root/$to")) { copy("$root/$from", "$root/$to"); $created[] = "$root/$to"; }
}
$private = sys_get_temp_dir().'/kha-test-'.bin2hex(random_bytes(4));
mkdir($private, 0700);
putenv('KHA_SETTINGS_PRIVATE_DIR='.$private);
register_shutdown_function(static function () use ($created, $private) {
    foreach ($created as $file) @unlink($file);
    foreach (glob($private.'/*') ?: [] as $file) @unlink($file);
    @rmdir($private);
});

require_once "$root/site-settings-setup.php";
require_once "$root/site-panel-api.php";

$db = site_store_db();
$db->query('SET FOREIGN_KEY_CHECKS=0');
foreach ($db->query('SHOW TABLES')->fetch_all() as [$table]) $db->query('DROP TABLE `'.$table.'`');
$db->close();
site_store_initialize();

$passed = 0; $failed = 0;
function check($label, $condition, $detail = '') {
    global $passed, $failed;
    if ($condition) { $passed++; return; }
    $failed++;
    fwrite(STDOUT, "FAIL: $label".($detail !== '' ? " — $detail" : '')."\n");
}

$key = bin2hex(random_bytes(32));
$token = 'mntsher.'.rtrim(strtr(base64_encode(json_encode(['u' => 'http://panel.test', 'k' => $key])), '+/', '-_'), '=');
$now = 1800000000;
$seq = 0;

function signed($method, $query, $body, $key, $now, $nonce = null, $timestamp = null, $signature = null) {
    global $seq;
    $nonce = $nonce ?? substr(hash('sha256', 'n'.(++$seq).microtime()), 0, 32);
    $timestamp = (string) ($timestamp ?? $now);
    return [
        'REQUEST_METHOD' => $method, 'QUERY_STRING' => $query, 'HTTP_HOST' => 'site.test',
        'HTTP_X_MNTSHER_TIMESTAMP' => $timestamp, 'HTTP_X_MNTSHER_NONCE' => $nonce,
        'HTTP_X_MNTSHER_SIGNATURE' => $signature ?? panel_signature($key, $method, $query, $timestamp, $nonce, $body),
    ];
}

// --- not linked: everything is a 404
[$s] = panel_api_dispatch(signed('GET', 'r=status', '', $key, $now), '', $now);
check('unlinked site answers 404', $s === 404, (string) $s);

// --- linking token
[$bad, $err] = panel_parse_link_token('hello');
check('rejects a token without prefix', $bad === null && $err !== null);
[$bad] = panel_parse_link_token('mntsher.'.rtrim(strtr(base64_encode(json_encode(['u' => 'http://evil.test', 'k' => 'zz'])), '+/', '-_'), '='));
check('rejects a malformed key', $bad === null);
[$link, $err] = panel_parse_link_token($token);
check('accepts a valid token', $link !== null && $link['key'] === $key, (string) $err);
panel_link_save($link);
check('link is stored', panel_link()['url'] === 'http://panel.test');
check('google endpoint follows the linked panel', central_google_endpoint_test() === 'http://panel.test/api/v1/google-site-settings');
function central_google_endpoint_test() { require_once __DIR__.'/../site-central-google.php'; return central_google_endpoint(); }

// --- authentication
[$s, $p] = panel_api_dispatch(signed('GET', 'r=status', '', $key, $now), '', $now);
check('valid signature is accepted', $s === 200, json_encode($p));
check('status carries the code version and storage health', ($p['api_version'] ?? 0) === 1 && ($p['storage'] ?? '') === 'verified' && ($p['revision'] ?? 0) >= 1, json_encode($p));

$server = signed('GET', 'r=status', '', $key, $now, str_repeat('a', 32));
[$s] = panel_api_dispatch($server, '', $now);
[$replay] = panel_api_dispatch($server, '', $now);
check('replaying a nonce is refused', $s === 200 && $replay === 401);

[$s] = panel_api_dispatch(signed('GET', 'r=status', '', bin2hex(random_bytes(32)), $now), '', $now);
check('wrong key is refused', $s === 401);
[$s] = panel_api_dispatch(signed('GET', 'r=status', '', $key, $now, null, $now - 301), '', $now);
check('stale timestamp is refused', $s === 401);
[$s] = panel_api_dispatch(signed('GET', 'r=status', '', $key, $now, null, $now + 301), '', $now);
check('future timestamp is refused', $s === 401);
$server = signed('GET', 'r=status', '', $key, $now);
$server['QUERY_STRING'] = 'r=catalogue';
[$s] = panel_api_dispatch($server, '', $now);
check('signature covers the query', $s === 401);
$server = signed('PUT', 'r=settings', '{}', $key, $now);
[$s] = panel_api_dispatch($server, '{"a":1}', $now);
check('signature covers the body', $s === 401);
[$s] = panel_api_dispatch(signed('GET', 'r=status', '', $key, $now, null, null, str_repeat('0', 64)), '', $now);
check('garbage signature is refused', $s === 401);
[$s] = panel_api_dispatch(signed('GET', 'r=nothing', '', $key, $now), '', $now);
check('unknown route is 404', $s === 404);

// --- catalogue
[$s, $p] = panel_api_dispatch(signed('GET', 'r=catalogue', '', $key, $now), '', $now);
$ids = array_column($p['activities'] ?? [], 'id');
check('catalogue lists activities including custom_service', $s === 200 && in_array('custom_service', $ids, true) && in_array('used_furniture', $ids, true), json_encode($ids));
$custom = array_values(array_filter($p['activities'] ?? [], static fn ($a) => $a['id'] === 'custom_service'))[0] ?? [];
check('custom_service has ten dynamic slots', ($custom['dynamic_groups'] ?? false) === true && count($custom['groups'] ?? []) === 10);

// --- settings
function put($payload, $key, $now) {
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
    return panel_api_dispatch(signed('PUT', 'r=settings', $body, $key, $now), $body, $now);
}
$good = [
    'activity_type' => 'custom_service', 'selected_groups' => ['g1', 'g2'], 'primary_group' => 'g1',
    'client_name' => 'مكتب الوفاء', 'phone_number' => '0555123456', 'cities' => ['الرياض'],
    'about' => 'نساعدك في ترتيب سداد قروضك ومديونياتك في الرياض مع مراجعة التفاصيل قبل أي اتفاق.',
    'address' => 'سداد قروض ومديونيات في الرياض', 'meta_name' => 'سداد قروض، سداد مديونيات',
    'custom_groups' => [
        'g1' => ['label' => 'سداد قروض بنكية', 'keywords' => ['سداد قروض بنكية', 'تسوية قرض']],
        'g2' => ['label' => 'سداد مديونيات', 'keywords' => ['سداد مديونيات']],
    ],
    'page_edits' => [
        'index' => ['title' => 'مكتب الوفاء | سداد قروض ومديونيات في الرياض', 'headline' => 'سداد قروض ومديونيات في الرياض', 'meta_description' => 'مكتب الوفاء يرتب سداد القروض والمديونيات في الرياض.'],
        'g1' => ['title' => 'سداد قروض بنكية في الرياض | مكتب الوفاء', 'headline' => 'سداد قروض بنكية في الرياض', 'meta_description' => 'ترتيب سداد قروض بنكية في الرياض لدى مكتب الوفاء.', 'about' => 'نراجع قرضك البنكي ونرتب خطة سداد مناسبة في الرياض.'],
        'g2' => ['title' => 'سداد مديونيات في الرياض | مكتب الوفاء', 'headline' => 'سداد مديونيات في الرياض', 'meta_description' => 'ترتيب سداد مديونيات في الرياض لدى مكتب الوفاء.', 'about' => 'نرتب سداد مديونياتك في الرياض بعد مراجعة التفاصيل.'],
    ],
];
[$s, $p] = put($good, $key, $now);
check('valid custom_service settings are saved', $s === 200 && ($p['revision'] ?? 0) >= 2, json_encode($p, JSON_UNESCAPED_UNICODE));
$paths = array_column($p['pages'] ?? [], 'path', 'slug');
check('response lists a page per group', ($paths['g1'] ?? '') === 'service.php?activity=custom_service&group=g1' && isset($paths['index'], $paths['g2'], $paths['privacy']), json_encode($paths));
$revision = $p['revision'] ?? 0;

[$s, $p] = panel_api_dispatch(signed('GET', 'r=status', '', $key, $now), '', $now);
check('status reflects the new revision, source and name', ($p['revision'] ?? 0) === $revision && ($p['last_source'] ?? '') === 'panel' && ($p['client_name'] ?? '') === 'مكتب الوفاء' && ($p['activity_type'] ?? '') === 'custom_service', json_encode($p, JSON_UNESCAPED_UNICODE));

$settings = site_load_settings();
$html = site_render($settings, 'g1');
check('saved site renders the group page with its own text', strpos($html, 'سداد قروض بنكية') !== false || strpos($html, '&#1587;&#1583;&#1575;&#1583; &#1602;&#1585;&#1608;&#1590; &#1576;&#1606;&#1603;&#1610;&#1577;') !== false);
check('rendered page has the advertiser phone', strpos($html, '0555123456') !== false);

[$s, $p] = put($good + ['expected_revision' => $revision - 1], $key, $now);
check('stale expected_revision is a conflict', $s === 409 && ($p['revision'] ?? 0) === $revision, json_encode($p));
[$s] = put($good + ['expected_revision' => $revision], $key, $now);
check('matching expected_revision is accepted', $s === 200);

$bad = $good; $bad['selected_groups'] = ['g1', 'g11'];
[$s, $p] = put($bad, $key, $now);
check('unknown group is rejected', $s === 422 && ($p['error'] ?? '') === 'invalid_settings', json_encode($p, JSON_UNESCAPED_UNICODE));
$bad = $good; $bad['custom_groups']['g2']['label'] = '';
[$s] = put($bad, $key, $now);
check('custom group without a name is rejected', $s === 422);
$bad = $good; $bad['phone_number'] = '12345';
[$s] = put($bad, $key, $now);
check('invalid phone is rejected', $s === 422);
$bad = $good; $bad['page_edits']['g1']['headline'] = 'عنوان {{service}} غير مستبدل';
[$s, $p] = put($bad, $key, $now);
check('placeholder text blocks publishing', $s === 422 && ($p['error'] ?? '') === 'content_audit_failed', json_encode($p, JSON_UNESCAPED_UNICODE));
$bad = $good; $bad['page_edits']['nope'] = ['title' => 'x'];
[$s] = put($bad, $key, $now);
check('edit for an unknown page is rejected', $s === 422);
[$s] = panel_api_dispatch(signed('PUT', 'r=settings', 'not json', $key, $now), 'not json', $now);
check('invalid JSON is a 400', $s === 400);
$unchanged = panel_state()['revision'];
check('rejected requests do not create revisions', (int) $unchanged === $revision + 1);

// --- switching activity clears custom groups, and an existing activity still validates
$furniture = [
    'activity_type' => 'used_furniture', 'selected_groups' => ['air_conditioners'], 'primary_group' => 'air_conditioners',
    'activity_options' => ['ad_intent' => 'buy'], 'client_name' => 'مؤسسة النخبة', 'phone_number' => '0555000111', 'cities' => ['جدة'],
    'about' => 'شراء المكيفات المستعملة في جدة مع معاينة وتقييم عادل.', 'address' => 'شراء مكيفات مستعملة في جدة', 'meta_name' => 'شراء مكيفات مستعملة',
    'page_edits' => [
        'index' => ['title' => 'شراء مكيفات مستعملة في جدة | مؤسسة النخبة', 'headline' => 'شراء مكيفات مستعملة في جدة', 'meta_description' => 'مؤسسة النخبة تشتري المكيفات المستعملة في جدة.', 'about' => 'نشتري المكيفات المستعملة في جدة بعد المعاينة.'],
        'air_conditioners' => ['title' => 'شراء المكيفات المستعملة في جدة — مؤسسة النخبة', 'headline' => 'مكيفات مستعملة نشتريها في جدة', 'meta_description' => 'معاينة وتقييم مكيفات مستعملة في جدة.', 'about' => 'حدّد نوع المكيف وعمره وحالته وسنراجع الطلب.'],
    ],
];
[$s, $p] = put($furniture, $key, $now);
check('an existing activity can be set by the panel', $s === 200, json_encode($p, JSON_UNESCAPED_UNICODE));
check('custom groups are cleared when the activity changes', (site_load_settings()['custom_groups'] ?? null) === []);

// --- stats
$db = traffic_db();
$db->query("INSERT INTO traffic_visits(visited_at,visitor_ip,session_key,view_token_hash,click_id,click_kind,user_agent,landing_path,referrer_host) VALUES
  ('2026-12-01 09:10:00','1.1.1.1','".str_repeat('a', 64)."','".str_repeat('1', 64)."','abc123','gclid','ua','/index.php',''),
  ('2026-12-01 09:40:00','1.1.1.2','".str_repeat('b', 64)."','".str_repeat('2', 64)."','','','ua','/index.php',''),
  ('2026-12-01 10:05:00','1.1.1.3','".str_repeat('c', 64)."','".str_repeat('3', 64)."','','','ua','/index.php',''),
  ('2026-11-30 23:59:00','1.1.1.4','".str_repeat('d', 64)."','".str_repeat('4', 64)."','','','ua','/index.php','')");
$ids = array_column($db->query("SELECT id, view_token_hash FROM traffic_visits")->fetch_all(MYSQLI_ASSOC), 'id', 'view_token_hash');
$db->query("INSERT INTO traffic_actions(visit_id,click_record_id,action_type,clicked_at,is_excluded) VALUES
  (".$ids[str_repeat('1', 64)].",9001,'call_normal','2026-12-01 09:12:00',0),
  (".$ids[str_repeat('1', 64)].",9002,'whatsapp_fab','2026-12-01 09:13:00',0),
  (".$ids[str_repeat('2', 64)].",9003,'call_fab','2026-12-01 09:41:00',0),
  (".$ids[str_repeat('2', 64)].",9004,'call_fab','2026-12-01 09:41:30',1)");
$db->close();
[$s, $p] = panel_api_dispatch(signed('GET', 'r=stats&from=2026-12-01T00:00:00Z&to=2026-12-02T00:00:00Z', '', $key, $now), '', $now);
$rows = array_column($p['rows'] ?? [], null, 'hour');
check('stats responds', $s === 200, json_encode($p));
check('stats totals exclude the day before the range', ($p['totals']['visits'] ?? -1) === 3 && ($p['totals']['calls'] ?? -1) === 2 && ($p['totals']['whatsapp'] ?? -1) === 1, json_encode($p['totals'] ?? null));
$hour = $rows['2026-12-01 09:00:00'] ?? [];
check('stats group by UTC hour with click-id counts and exclusions', ($hour['visits'] ?? 0) === 2 && ($hour['visits_with_click_id'] ?? 0) === 1 && ($hour['calls'] ?? 0) === 2 && ($hour['whatsapp'] ?? 0) === 1 && ($hour['excluded'] ?? 0) === 1 && ($hour['taps_with_click_id'] ?? 0) === 2, json_encode($hour));
[$s] = panel_api_dispatch(signed('GET', 'r=stats&from=2026-12-02T00:00:00Z&to=2026-12-01T00:00:00Z', '', $key, $now), '', $now);
check('reversed range is rejected', $s === 422);
[$s] = panel_api_dispatch(signed('GET', 'r=stats&from=2026-01-01T00:00:00Z&to=2026-12-01T00:00:00Z', '', $key, $now), '', $now);
check('range over 62 days is rejected', $s === 422);
[$s] = panel_api_dispatch(signed('GET', 'r=stats&from=nonsense&to=2026-12-01T00:00:00Z', '', $key, $now), '', $now);
check('unparseable range is rejected', $s === 422);

// --- loan designs: one page per site, copied from the owner's own loan and advance sites
$loans = ['product' => 'loans', 'title' => 'حلول لتنظيم المديونيات بخطوات مدروسة', 'lines' => [
    'نسبة مرابحة سنوية تبدأ من 2% (حسب البنك والملف الائتماني للعميل)', 'مدة سداد مرنة من 12 إلى 60 شهر',
    'مثال توضيحي: قرض بمبلغ 50,000 ريال لمدة 12 شهراً بنسبة 2%', 'ملاحظة: خدماتنا لا تشمل القطاع الخاص',
]];
$advance = ['product' => 'cash-advance', 'amount_min' => 30000, 'amount_max' => 200000];
$dataOf = static fn ($design) => site_finance_designs()[$design]['product'] === 'loans' ? $loans : $advance;
$loan = ['selected_design' => 'loan_card', 'colorpage' => 'blue', 'finance' => $loans, 'cities' => ['الرياض', 'الخرج']] + $good;
$refused = [
    'without its data' => ['finance' => null],
    'with the data of an advance' => ['finance' => $advance],
    'without a title' => ['finance' => ['title' => ''] + $loans],
    'with a phone number in a line' => ['finance' => ['lines' => [...$loans['lines'], 'راسلنا على 0500000000']] + $loans],
    'with a colour of another design' => ['colorpage' => 'purple'],
    'for another activity' => $furniture,
    'as an advance without amounts' => ['selected_design' => 'loan_compact', 'finance' => ['product' => 'cash-advance']],
];
foreach ($refused as $label => $change) {
    [$s, $p] = put($change + $loan, $key, $now);
    if ($label === 'for another activity') [$s, $p] = put(['selected_design' => 'loan_card', 'colorpage' => 'blue', 'finance' => $loans] + $furniture, $key, $now);
    check("a loan page $label is rejected", $s === 422 && ($p['error'] ?? '') === 'invalid_settings', json_encode($p, JSON_UNESCAPED_UNICODE));
}

$text = static function ($html) {
    $doc = new DOMDocument(); $previous = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
    libxml_clear_errors(); libxml_use_internal_errors($previous);
    foreach (iterator_to_array((new DOMXPath($doc))->query('//style | //script')) as $node) $node->parentNode->removeChild($node);
    return [new DOMXPath($doc), $doc->textContent];
};
$invented = '/APR\) في المثال|التكلفة والشروط|خطوات الطلب|القروض|سريع|مضمون/u';
foreach (site_finance_designs() as $design => $definition) {
    foreach (array_keys($definition['colors']) as $color) {
        [$s, $p] = put(['selected_design' => $design, 'colorpage' => $color, 'finance' => $dataOf($design)] + $loan, $key, $now);
        check("$design/$color is published", $s === 200, json_encode($p, JSON_UNESCAPED_UNICODE));
    }
    check("$design has a home page only", array_column($p['pages'] ?? [], 'slug') === ['index', 'privacy'], json_encode($p['pages'] ?? null));
    check("$design passes the content audit", ($p['audit']['issue_count'] ?? -1) === 0, json_encode($p['audit'] ?? null, JSON_UNESCAPED_UNICODE));
    [$xp, $body] = $text(site_render(site_load_settings(), 'index'));
    check("$design has one heading", $xp->query('//h1')->length === 1);
    check("$design has inline and floating call and WhatsApp buttons", $xp->query('//a[starts-with(@href,"tel:") and contains(@class,"floating-btn")]')->length === 1
        && $xp->query('//a[contains(@href,"wa.me/966") and contains(@class,"floating-btn")]')->length === 1
        && $xp->query('//a[starts-with(@href,"tel:")]')->length >= 2 && $xp->query('//a[contains(@href,"wa.me/966")]')->length === 2);
    check("$design adds no section the owner's page does not have", !preg_match($invented, $body), $body);
    check("$design loads nothing from another host", $xp->query('//link[@rel="stylesheet" and contains(@href,"//")] | //img[contains(@src,"//")]')->length === 0);
}
[$s] = put($loan, $key, $now);
[$xp, $body] = $text(site_render(site_load_settings(), 'index'));
check('the card lists every covered city as a branch', $xp->query('//*[contains(@class,"city-badge")]')->length === 2 && strpos($body, 'الخرج') !== false);
check('the card prints the checklist it was sent', $xp->query('//ul[contains(@class,"checklist")]/li')->length === 4 && strpos($body, '50,000') !== false);
[$s] = put(['all_cities' => true, 'cities' => []] + $loan, $key, $now);
check('the whole country is one branch', $s === 200 && strpos($text(site_render(site_load_settings(), 'index'))[1], 'جميع مدن السعودية') !== false);
[$s] = put(['selected_design' => 'loan_compact', 'finance' => $advance] + $loan, $key, $now);
[$xp, $body] = $text(site_render(site_load_settings(), 'index'));
check('the advance card shows the amounts and no cost', strpos($body, 'نعطي سلف من 300 لـ 2,000 ريال') !== false && !preg_match('/%|مرابحة|سداد/u', $body), $body);
[$s] = put(['selected_design' => 'loan_guide', 'finance' => $advance] + $loan, $key, $now);
[$xp, $body] = $text(site_render(site_load_settings(), 'index'));
check('the advance guide links to the finance companies', $xp->query('//a[@data-provider]')->length === 3 && !preg_match('/\{[a-z]+\}|\{\{|\$/', $body));

// Saving from the site's own admin form, which does not send the page data, keeps it.
$form = site_load_settings();
[$saved, $errors] = site_validate_settings(['activity_type' => 'custom_service', 'selected_groups' => $form['selected_groups'], 'primary_group' => $form['primary_group'],
    'custom_groups' => $form['custom_groups'], 'client_name' => $form['client_name'], 'phone_number' => $form['phone_number'], 'cities' => $form['cities'],
    'selected_design' => $form['selected_design'], 'colorpage' => $form['colorpage'], 'content_mode' => 'manual', 'about' => $form['about'], 'address' => $form['address']], $form);
check('the admin form keeps the page data', !$errors && $saved['finance'] === $form['finance'], implode(' | ', $errors));
[$s, $p] = put(['selected_design' => 'newdesign', 'colorpage' => 'brown'] + $good, $key, $now);
check('leaving the loan design drops the page data', $s === 200 && site_load_settings()['finance'] === [], json_encode($p, JSON_UNESCAPED_UNICODE));

// --- one-click sign-in from the panel
putenv('KHA_ADMIN_CREDENTIALS='.$private.'/admin-credentials.json');
$login = static fn () => panel_api_dispatch(signed('POST', 'r=login', '', $key, $now), '', $now);
[$s, $p] = $login();
check('no token without an administrator login', $s === 409 && ($p['error'] ?? '') === 'no_admin_login', json_encode($p));
file_put_contents($private.'/admin-credentials.json', json_encode(['username_hash' => password_hash('admin', PASSWORD_DEFAULT), 'password_hash' => password_hash('invented-password', PASSWORD_DEFAULT)]));
[$s] = panel_api_dispatch(signed('POST', 'r=login', '', bin2hex(random_bytes(32)), $now), '', $now);
check('a stranger gets no token', $s === 401);
[$s] = panel_api_dispatch(signed('GET', 'r=login', '', $key, $now), '', $now);
check('a token is asked for with POST only', $s === 404);
[$s, $p] = $login();
check('the panel gets a token', $s === 200 && preg_match('/^[a-f0-9]{64}$/D', $p['token'] ?? ''), json_encode($p));
check('a wrong token signs nobody in', !panel_login_consume(str_repeat('0', 64)) && !panel_login_consume(null) && !panel_login_consume(['x']));
check('the token works once', panel_login_consume($p['token']) && !panel_login_consume($p['token']));
[, $p] = $login();
check('the token expires after a minute', !panel_login_consume($p['token'], time() + PANEL_LOGIN_SECONDS + 1));

echo "\n".($failed === 0 ? 'OK' : 'FAILED').": $passed passed, $failed failed\n";
exit($failed === 0 ? 0 : 1);
