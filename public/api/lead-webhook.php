<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/lib.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_json(405, ['ok' => false, 'error' => 'Ожидался POST']);
}

try {
    $siteId = clean_site_id($_GET['site'] ?? '');
    $token = trim((string)($_GET['token'] ?? ($_SERVER['HTTP_X_WEBHOOK_TOKEN'] ?? '')));
    $site = site_by_id($siteId);
    if (!$site) {
        respond_json(404, ['ok' => false, 'error' => 'Сайт не найден']);
    }

    $settings = lead_settings_raw($siteId);
    if (!$settings['enabled'] || $settings['webhook_token'] === '' || !hash_equals($settings['webhook_token'], $token)) {
        respond_json(403, ['ok' => false, 'error' => 'Неверный токен вебхука или модуль заявок выключен']);
    }

    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType === 'application/json') {
        $payload = json_input(65536);
    } else {
        $payload = $_POST;
        if (!$payload) {
            $raw = file_get_contents('php://input', false, null, 0, 65537);
            if (is_string($raw) && $raw !== '' && strlen($raw) <= 65536) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $payload = $decoded;
                } else {
                    parse_str($raw, $payload);
                }
            }
        }
    }

    if (!is_array($payload) || !$payload) {
        throw new InvalidArgumentException('Пустое тело вебхука');
    }

    // Allow both structured {fields: {...}, client_id, yclid} and flat form payloads (Tilda/Marquiz/Bitrix).
    $metaKeys = [
        'client_id', 'clientId', 'yclid', 'page_url', 'pageUrl', 'referrer', 'form_name', 'formName',
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term',
        'contact_name', 'contact_phone', 'contact_email', 'fields', 'form_id', 'formId', 'form_classes', 'formClasses', 'submission_id', 'lead_key', '_ym_uid', '_ym_yclid', 'url', 'formname',
    ];
    $fields = is_array($payload['fields'] ?? null) ? $payload['fields'] : [];
    foreach ($payload as $k => $v) {
        if (in_array((string)$k, $metaKeys, true)) {
            continue;
        }
        $fields[(string)$k] = $v;
    }

    $input = [
        'submission_id' => $payload['submission_id'] ?? '',
        'lead_key' => $payload['lead_key'] ?? '',
        'client_id' => $payload['client_id'] ?? $payload['clientId'] ?? $payload['_ym_uid'] ?? '',
        'yclid' => $payload['yclid'] ?? $payload['_ym_yclid'] ?? '',
        'page_url' => $payload['page_url'] ?? $payload['pageUrl'] ?? $payload['url'] ?? '',
        'referrer' => $payload['referrer'] ?? '',
        'form_id' => $payload['form_id'] ?? $payload['formId'] ?? '',
        'form_classes' => $payload['form_classes'] ?? $payload['formClasses'] ?? '',
        'form_name' => $payload['form_name'] ?? $payload['formName'] ?? $payload['formname'] ?? 'Webhook',
        'utm_source' => $payload['utm_source'] ?? '',
        'utm_medium' => $payload['utm_medium'] ?? '',
        'utm_campaign' => $payload['utm_campaign'] ?? '',
        'utm_content' => $payload['utm_content'] ?? '',
        'utm_term' => $payload['utm_term'] ?? '',
        'contact_name' => $payload['contact_name'] ?? '',
        'contact_phone' => $payload['contact_phone'] ?? '',
        'contact_email' => $payload['contact_email'] ?? '',
        'fields' => $fields,
    ];

    $result = lead_create($siteId, $input, 'webhook');
    if (!empty($result['excluded'])) respond_json(200, ['ok'=>true,'captured'=>false,'excluded'=>true]);
    lead_schedule_notification($site, $result);

    respond_json(201, [
        'ok' => true,
        'duplicate' => $result['duplicate'],
        'id' => $result['lead']['id'] ?? null,
    ]);
} catch (Throwable $e) {
    error_log('ClickShot lead webhook: ' . $e::class);
    api_error($e);
}
