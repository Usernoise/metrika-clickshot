<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/lib.php';

header('Cache-Control: no-store');

$method = $_SERVER['REQUEST_METHOD'];
$clientToken = trim((string)($_GET['token'] ?? ($_SERVER['HTTP_X_LEADS_TOKEN'] ?? '')));
$clientFlag = (string)($_GET['client'] ?? ($_SERVER['HTTP_X_LEADS_CLIENT'] ?? '')) === '1';
$isClientMode = $clientToken !== '' || $clientFlag;

$site = null;
if ($isClientMode) {
    if ($clientToken !== '') {
        $site = site_by_client_token($clientToken);
        if (!$site) {
            respond_json(403, ['ok' => false, 'error' => 'Неверная или отключённая ссылка доступа']);
        }
        $clientSettings = lead_settings_raw($site['id']);
        if ($clientSettings['client_password_hash'] !== '' && !lead_client_session_site($site['id'])) {
            respond_json(401, ['ok' => false, 'error' => 'Требуется вход по паролю']);
        }
    } else {
        $requestedSite = clean_site_id($_GET['site'] ?? '');
        $site = lead_client_session_site($requestedSite !== '' ? $requestedSite : null);
        if (!$site) {
            respond_json(401, ['ok' => false, 'error' => 'Сессия истекла, войдите заново']);
        }
    }
    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        require_admin_origin();
    }
} else {
    require_auth();
    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        require_admin_origin();
    }
}

try {
    if ($method === 'GET') {
        if (!$isClientMode) {
            $siteId = clean_site_id($_GET['site'] ?? '');
            $site = site_by_id($siteId);
            if (!$site) {
                respond_json(404, ['ok' => false, 'error' => 'Сайт не найден']);
            }
        }

        $action = (string)($_GET['action'] ?? 'list');
        if ($action === 'export_metrika') {
            if ($isClientMode) {
                respond_json(403, ['ok' => false, 'error' => 'Экспорт для Метрики доступен только администратору']);
            }
            $idType = strtoupper((string)($_GET['id_type'] ?? 'CLIENT_ID')) === 'YCLID' ? 'YCLID' : 'CLIENT_ID';
            $scope = (string)($_GET['scope'] ?? 'qualified');
            $settings = lead_settings_raw($site['id']);

            if (!$settings['enabled'] || !$settings['collect_attribution']) {
                respond_json(409, ['ok' => false, 'error' => 'Атрибуция заявок выключена']);
            }
            $where = ['site_id=?', lead_grant_filter($site), "(ym_counter_id='' OR ym_counter_id=?)"];
            $where[] = $scope === 'pending' ? "ym_sync_status IN ('pending','error') AND ym_job=''" : "status='qualified'";
            $where[] = $idType === 'YCLID' ? "client_id='' AND yclid<>''" : "client_id<>''";
            $stmt = db()->prepare('SELECT client_id,yclid,created_at,ym_sync_goal,price,currency FROM visible_leads AS leads WHERE '
                . implode(' AND ', $where) . ' ORDER BY created_at DESC,id DESC');
            $stmt->execute([$site['id'], lead_effective_ym_counter($site, $settings)]);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="metrika-offline-' . $site['id'] . '-' . strtolower($idType) . '.csv"');
            foreach (lead_metrika_csv($stmt, $idType, $settings['ym_qualified_goal']) as $line) echo $line;
            exit;
        }

        $result = leads_list($site['id'], [
            'status' => (string)($_GET['status'] ?? ''),
            'q' => (string)($_GET['q'] ?? ''),
            'filter_field' => (string)($_GET['filter_field'] ?? ''),
            'filter_value' => (string)($_GET['filter_value'] ?? ''),
            'limit' => (int)($_GET['limit'] ?? 200),
            'offset' => (int)($_GET['offset'] ?? 0),
        ]);

        $patternScope = (string)($_GET['pattern_scope'] ?? 'all');
        $response = [
            'ok' => true,
            'site' => ['id' => $site['id'], 'name' => $site['name']],
            'leads' => $result['leads'],
            'summary' => $result['summary'],
            'page' => $result['page'],
            'exclusions' => lead_exclusions($site['id']),
            'patterns' => ($_GET['patterns'] ?? '') === '0' ? null : leads_patterns($site['id'], $patternScope),
        ];
        if (!$isClientMode) {
            $failures = db()->prepare("SELECT COUNT(*) FROM lead_messages m JOIN visible_leads l ON l.id=m.lead_id AND l.site_id=m.site_id WHERE m.site_id=? AND m.error<>''");
            $failures->execute([$site['id']]);
            $response['telegram_errors'] = (int)$failures->fetchColumn();
            $response['settings'] = lead_settings_for_admin($site['id']);
            $response['effective_ym_counter'] = lead_effective_ym_counter($site, lead_settings_raw($site['id']));
            $response['yandex_oauth_client_id'] = (string)(app_config()['yandex_oauth_client_id'] ?? '');
        }
        respond_json(200, $response);
    }

    if ($method === 'PUT' || $method === 'PATCH') {
        $input = json_input(16384);
        if (!$isClientMode) {
            $siteId = clean_site_id($input['site'] ?? '');
            $site = site_by_id($siteId);
            if (!$site) {
                throw new InvalidArgumentException('Сайт не найден');
            }
        }
        $leadId = (int)($input['id'] ?? 0);
        if ($leadId <= 0) {
            throw new InvalidArgumentException('Укажите ID заявки');
        }
        if (!isset($input['version']) || !is_int($input['version'])) {
            throw new LeadConflict('Для сохранения нужна актуальная версия заявки. Обновите страницу.');
        }
        $lead = lead_update($site['id'], $leadId, $input);

        try { lead_notify_telegram($site, $lead, true); }
        catch (Throwable $_) { error_log('ClickShot Telegram: update failed'); }

        $summary = leads_list($site['id'], ['limit' => 1])['summary'];
        respond_json(200, ['ok' => true, 'lead' => $lead, 'summary' => $summary]);
    }

    if ($method === 'POST') {
        $input = json_input(16384);
        if (($input['action'] ?? '') === 'form_exclusion') {
            $target = $isClientMode ? $site : site_by_id(clean_site_id($input['site'] ?? ''));
            if (!$target || (isset($input['site']) && $input['site'] !== $target['id'])) respond_json(403, ['ok'=>false]);
            lead_set_exclusion($target['id'], $input);
            respond_json(200, ['ok'=>true,'exclusions'=>lead_exclusions($target['id'])]);
        }
        if ($isClientMode) {
            respond_json(403, ['ok' => false, 'error' => 'Действие доступно только администратору']);
        }
        $siteId = clean_site_id($input['site'] ?? '');
        $site = site_by_id($siteId);
        if (!$site) {
            throw new InvalidArgumentException('Сайт не найден');
        }
        $action = (string)($input['action'] ?? '');

        if ($action === 'sync_metrika') {
            $onlyIds = array_key_exists('lead_ids', $input) ? $input['lead_ids'] : null;
            if (array_key_exists('lead_ids', $input) && (!is_array($onlyIds) || !array_is_list($onlyIds)
                || count($onlyIds) > 500 || array_filter($onlyIds, static fn($v) => !is_int($v) || $v < 1))) {
                throw new InvalidArgumentException('Некорректный список заявок');
            }
            $syncResult = lead_sync_metrika($siteId, $onlyIds);
            respond_json(200, $syncResult);
        }

        if ($action === 'metrika_check') {
            $check = lead_check_metrika_token($siteId);
            respond_json($check['ok'] ? 200 : 400, $check);
        }

        if ($action === 'telegram_setup_webhook') {
            $settings = lead_settings_raw($siteId);
            if ($settings['telegram_bot_token'] === '') {
                throw new InvalidArgumentException('Сначала сохраните токен Telegram-бота');
            }
            if ($settings['telegram_webhook_secret'] === '') {
                $settings['telegram_webhook_secret'] = lead_random_token(20);
                save_lead_settings($siteId, $settings);
            }
            lead_check_bot_owner($siteId, $settings['telegram_bot_token']);
            $baseUrl = lead_public_base_url();
            if ($baseUrl === '' || !str_starts_with($baseUrl, 'https://')) {
                $customUrl = trim((string)($input['base_url'] ?? ''));
                if ($customUrl !== '' && str_starts_with($customUrl, 'https://')) {
                    $baseUrl = rtrim($customUrl, '/');
                }
            }
            if ($baseUrl === '') {
                throw new InvalidArgumentException('Не удалось определить адрес сервера для webhook');
            }
            $webhookUrl = $baseUrl . '/api/telegram-webhook.php?site=' . rawurlencode($siteId);
            $me = lead_telegram_api_call($settings['telegram_bot_token'], 'getMe', []);
            if (($me['ok'] ?? false) !== true) {
                respond_json(400, ['ok' => false, 'error' => 'Telegram getMe: ' . (string)($me['description'] ?? 'ошибка токена')]);
            }
            $res = lead_telegram_api_call($settings['telegram_bot_token'], 'setWebhook', [
                'url' => $webhookUrl,
                'secret_token' => $settings['telegram_webhook_secret'],
                'allowed_updates' => ['message', 'callback_query'],
            ]);
            if (($res['ok'] ?? false) !== true) {
                respond_json(400, ['ok' => false, 'error' => 'Telegram setWebhook: ' . (string)($res['description'] ?? 'не удалось подключить webhook')]);
            }
            respond_json(200, [
                'ok' => true,
                'bot_username' => (string)($me['result']['username'] ?? ''),
                'webhook_url' => $webhookUrl,
            ]);
        }

        if ($action === 'telegram_test') {
            $settings = lead_settings_raw($siteId);
            if ($settings['telegram_bot_token'] === '' || $settings['telegram_chat_id'] === '') {
                throw new InvalidArgumentException('Сохраните токен бота и Chat ID перед отправкой теста');
            }
            $chats = array_values(array_filter(array_map('trim', explode(',', $settings['telegram_chat_id']))));
            $sent = 0;
            $lastErr = '';
            foreach ($chats as $chatId) {
                $res = lead_telegram_api_call($settings['telegram_bot_token'], 'sendMessage', [
                    'chat_id' => $chatId,
                    'text' => "✅ <b>ClickShot Metrika — тест уведомлений</b>\nСайт: " . e($site['name']) . "\nБот подключён и готов присылать заявки с кнопками оценки качества.",
                    'parse_mode' => 'HTML',
                ]);
                if (($res['ok'] ?? false) === true) {
                    $sent++;
                } else {
                    $lastErr = (string)($res['description'] ?? 'ошибка отправки');
                }
            }
            if ($sent === 0) {
                respond_json(400, ['ok' => false, 'error' => 'Telegram: ' . ($lastErr ?: 'не удалось отправить сообщение')]);
            }
            respond_json(200, ['ok' => true, 'sent' => $sent]);
        }

        throw new InvalidArgumentException('Неизвестное действие');
    }

    if ($method === 'DELETE') {
        if ($isClientMode) {
            respond_json(403, ['ok' => false, 'error' => 'Удаление заявок доступно только администратору']);
        }
        $input = json_input(4096);
        $siteId = clean_site_id($input['site'] ?? '');
        $leadId = (int)($input['id'] ?? 0);
        if ($siteId === '' || $leadId <= 0) {
            throw new InvalidArgumentException('Укажите сайт и ID заявки');
        }
        $deleted = lead_delete($siteId, $leadId);
        respond_json(200, ['ok' => true, 'deleted' => $deleted]);
    }

    respond_json(405, ['ok' => false]);
} catch (Throwable $e) {
    api_error($e);
}
