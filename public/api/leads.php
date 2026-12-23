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

            $where = ['site_id = ?'];
            if ($scope === 'pending') {
                $where[] = "ym_sync_status IN ('pending','error')";
            } else {
                $where[] = "status = 'qualified'";
            }
            $stmt = db()->prepare('SELECT * FROM leads WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC LIMIT 2000');
            $stmt->execute([$site['id']]);
            $rows = array_map(static function (array $row) use ($settings): array {
                $lead = lead_format_row($row);
                if ($lead['ym_sync_goal'] === '') {
                    $lead['ym_sync_goal'] = $lead['status'] === 'junk'
                        ? $settings['ym_junk_goal']
                        : ($settings['ym_qualified_goal'] ?: 'qualified_lead');
                }
                return $lead;
            }, $stmt->fetchAll());

            $csv = lead_build_metrika_csv($rows, $idType);
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="metrika-offline-' . $site['id'] . '-' . strtolower($idType) . '.csv"');
            echo $csv;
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
            'patterns' => leads_patterns($site['id'], $patternScope),
        ];
        if (!$isClientMode) {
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
        $lead = lead_update($site['id'], $leadId, $input);

        // Update linked Telegram message if one exists.
        if ($lead['telegram_chat_id'] !== '' && $lead['telegram_message_id'] > 0) {
            $settings = lead_settings_raw($site['id']);
            if ($settings['telegram_enabled'] && $settings['telegram_bot_token'] !== '') {
                try {
                    lead_telegram_api_call($settings['telegram_bot_token'], 'editMessageText', [
                        'chat_id' => $lead['telegram_chat_id'],
                        'message_id' => $lead['telegram_message_id'],
                        'text' => lead_telegram_message_text($site, $lead),
                        'parse_mode' => 'HTML',
                        'disable_web_page_preview' => true,
                        'reply_markup' => lead_telegram_keyboard($lead, lead_portal_url($settings, lead_public_base_url(), $site['id'])),
                    ]);
                } catch (Throwable $_) {
                }
            }
        }

        $summary = leads_list($site['id'], ['limit' => 1])['summary'];
        respond_json(200, ['ok' => true, 'lead' => $lead, 'summary' => $summary]);
    }

    if ($method === 'POST') {
        if ($isClientMode) {
            respond_json(403, ['ok' => false, 'error' => 'Действие доступно только администратору']);
        }
        $input = json_input(16384);
        $siteId = clean_site_id($input['site'] ?? '');
        $site = site_by_id($siteId);
        if (!$site) {
            throw new InvalidArgumentException('Сайт не найден');
        }
        $action = (string)($input['action'] ?? '');

        if ($action === 'sync_metrika') {
            $onlyIds = is_array($input['lead_ids'] ?? null) ? array_map('intval', $input['lead_ids']) : null;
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
