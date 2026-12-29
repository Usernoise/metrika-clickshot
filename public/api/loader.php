<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/lib.php';

$siteId = clean_site_id($_GET['id'] ?? '');
$site = site_by_id($siteId);
if (!$site) {
    http_response_code(404);
    exit;
}

$payload = [
    'site' => $siteId,
    'collection' => $site['collection'],
    'timezone' => app_config()['timezone'],
    'slide_cookie' => $site['slide_cookie'],
];

header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
echo 'window.__clickShotBootstrap=' . json_encode(
    $payload,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
) . ';';

if ($site['slide_cookie']['enabled']) {
    echo 'window.__clickShotSlideCookieConfig=' . json_encode([
        'COOKIE_ENABLED' => $site['slide_cookie']['cookie_enabled'],
        'REJECT_ACTION' => $site['slide_cookie']['reject_action'],
        'CHALLENGE_TITLE' => $site['slide_cookie']['challenge_title'],
        'UTM_PARAM' => $site['slide_cookie']['param'],
        'UTM_KEY' => $site['slide_cookie']['key'],
        'YM_COUNTER' => $site['slide_cookie']['ym_counter'] !== '' ? (int)$site['slide_cookie']['ym_counter'] : null,
        'POLICY_URL' => $site['slide_cookie']['policy_url'],
        'BLOCK_METRIKA' => $site['slide_cookie']['block_metrika'],
        'ACCENT_COLOR' => $site['slide_cookie']['accent_color'],
        'DARK_COLOR' => $site['slide_cookie']['dark_color'],
        'ACCENT_TEXT_COLOR' => $site['slide_cookie']['accent_text_color'],
        'STORAGE_KEY' => 'clickshot:cookie-choice:' . $siteId,
        'SITE_ID' => $siteId,
        'DOCUMENT' => consent_document($site['slide_cookie']),
        'READY' => consent_ready($site['slide_cookie']),
        'STRICT_PRECONSENT' => $site['slide_cookie']['strict_preconsent'],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';';
    readfile(dirname(__DIR__) . '/slide-cookie.js');
}

readfile(dirname(__DIR__) . '/counter.js');

$leadConfig = lead_settings_for_browser($site);
if ($leadConfig['enabled']) {
    echo 'window.__clickShotLeadsConfig=' . json_encode([
        'site' => $siteId,
        'consent_required' => $site['slide_cookie']['enabled'],
        'collect_attribution' => $leadConfig['collect_attribution'],
        'collect_telemetry' => $leadConfig['collect_telemetry'],
        'allowed_fields' => lead_allowed_fields($leadConfig['allowed_fields']),
        'ym_counter' => $leadConfig['ym_counter'],
        'capture_selectors' => $leadConfig['capture_selectors'],
        'ignore_selectors' => $leadConfig['ignore_selectors'],
        'exclusions' => lead_exclusions($siteId),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';';
    readfile(dirname(__DIR__) . '/leads.js');
}
