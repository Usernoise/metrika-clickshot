<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/lib.php';

header('Cache-Control: no-store');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if (request_origin_host() === '') {
        respond_json(403, ['ok' => false]);
    }
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_json(405, ['ok' => false]);
}

try {
    $input = json_input(65536);
    $siteId = clean_site_id($input['site'] ?? '');
    $site = site_by_id($siteId);
    if (!$site) {
        throw new InvalidArgumentException('Неизвестный сайт');
    }

    $domains = array_map('strtolower', $site['domains']);
    require_site_origin($domains);
    if ($origin !== '') {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    }

    $settings = lead_settings_raw($siteId);
    if (!$settings['enabled']) {
        respond_json(200, ['ok' => true, 'captured' => false]);
    }

    $sourceType = ($input['source_type'] ?? 'form') === 'manual' ? 'manual' : 'form';
    $result = lead_create($siteId, $input, $sourceType);

    if (!$result['duplicate'] && $result['lead']) {
        try {
            lead_notify_telegram($site, $result['lead'], lead_public_base_url());
        } catch (Throwable $_) {
            // Never fail lead capture because of external notification errors.
        }
    }

    respond_json(201, [
        'ok' => true,
        'captured' => true,
        'duplicate' => $result['duplicate'],
        'id' => $result['lead']['id'] ?? null,
    ]);
} catch (Throwable $e) {
    api_error($e);
}
