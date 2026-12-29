<?php
declare(strict_types=1);

function lead_telegram_api_base(): string
{
    $base = getenv('METRIKA_TELEGRAM_API_BASE') ?: 'https://api.telegram.org';
    return rtrim($base, '/');
}

function lead_telegram_api_call(string $botToken, string $method, array $payload): array
{
    $url = lead_telegram_api_base() . '/bot' . rawurlencode($botToken) . '/' . $method;
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);
    $body = curl_exec($curl);
    $curlError = curl_error($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    if ($body === false) {
        return ['ok' => false, 'description' => 'Ошибка сети: ' . $curlError];
    }
    $decoded = json_decode($body, true);
    if (!is_array($decoded)) {
        return ['ok' => false, 'description' => 'HTTP ' . $status];
    }
    return $decoded;
}

function lead_telegram_message_text(array $site, array $lead, array $settings): string
{
    $statusBadge = match ($lead['status']) {
        'qualified' => '✅ <b>Статус: Качественная</b>',
        'junk' => '❌ <b>Статус: Некачественная</b>',
        default => '🆕 <b>Статус: Новая заявка</b>',
    };

    $lines = [
        '📩 <b>Заявка #' . (int)$lead['id'] . ' — ' . e((string)$site['name']) . '</b>',
        $statusBadge,
        '',
    ];

    $fields = lead_sanitize_fields($lead['fields'] ?? [], $settings['allowed_fields']);
    if ($fields) {
        foreach ($fields as $label => $value) {
            $lines[] = '<b>' . e((string)$label) . ':</b> ' . e((string)$value);
        }
    } else {
        if ($lead['contact_name'] !== '') $lines[] = '<b>Имя:</b> ' . e($lead['contact_name']);
        if ($lead['contact_phone'] !== '') $lines[] = '<b>Телефон:</b> ' . e($lead['contact_phone']);
        if ($lead['contact_email'] !== '') $lines[] = '<b>Email:</b> ' . e($lead['contact_email']);
    }

    $meta = [];
    if ($lead['form_name'] !== '') $meta[] = 'Форма: ' . e($lead['form_name']);
    if ($lead['page_url'] !== '') $meta[] = 'Страница: ' . e(lead_url($lead['page_url']));
    $utm = array_filter([$lead['utm_source'], $lead['utm_medium'], $lead['utm_campaign']], static fn(string $v): bool => $v !== '');
    if ($utm && $settings['collect_attribution']) {
        $permit = db()->prepare('SELECT 1 FROM visible_leads AS leads WHERE site_id=? AND id=? AND ' . lead_grant_filter($site));
        $permit->execute([$site['id'],$lead['id']]);
        if ($permit->fetchColumn()) $meta[] = 'UTM: ' . e(implode(' / ', $utm));
    }
    if ($meta) {
        $lines[] = '';
        $lines = array_merge($lines, $meta);
    }

    if ($lead['comment'] !== '') {
        $lines[] = '';
        $lines[] = '💬 <b>Комментарий:</b> ' . e($lead['comment']);
    }

    if ($lead['price'] !== null && $lead['price'] > 0) {
        $lines[] = '💰 <b>Сумма:</b> ' . number_format((float)$lead['price'], 0, '.', ' ') . ' ' . e($lead['currency']);
    }

    if ($lead['ym_sync_status'] === 'synced') {
        $lines[] = '📊 <i>Передано в Яндекс.Метрику (' . e($lead['ym_sync_goal']) . ')</i>';
    } elseif ($lead['ym_sync_status'] === 'pending') {
        $lines[] = '⏳ <i>В очереди на отправку в Яндекс.Метрику</i>';
    }

    $lines[] = '';
    $lines[] = '<i>Ответьте (Reply) на это сообщение, чтобы добавить комментарий.</i>';

    $text = implode("\n", $lines);
    if (mb_strlen($text) <= 4000) return $text;
    return implode("\n", array_slice($lines, 0, 2)) . "\nСообщение сокращено. Откройте заявку в кабинете.";
}

function lead_telegram_keyboard(array $lead, ?string $portalUrl = null): array
{
    $id = (int)$lead['id'];
    $rows = [
        [
            [
                'text' => $lead['status'] === 'qualified' ? '✅ Качественная ✓' : '✅ Качественная',
                'callback_data' => 'lead:q:' . $id,
            ],
            [
                'text' => $lead['status'] === 'junk' ? '❌ Некачественная ✓' : '❌ Некачественная',
                'callback_data' => 'lead:j:' . $id,
            ],
        ],
    ];
    if ($portalUrl !== null && $portalUrl !== '') {
        $rows[] = [
            ['text' => 'Открыть кабинет заявок', 'url' => $portalUrl],
        ];
    }
    return ['inline_keyboard' => $rows];
}

function lead_portal_url(array $settings, string $baseUrl = '', string $siteId = ''): ?string
{
    if (!$settings['client_access_enabled'] || $baseUrl === '') {
        return null;
    }
    if ($settings['client_password_hash'] !== '' && $siteId !== '') {
        return rtrim($baseUrl, '/') . '/leads.php?site=' . rawurlencode($siteId);
    }
    if ($settings['client_access_token'] === '') {
        return null;
    }
    return rtrim($baseUrl, '/') . '/leads.php?token=' . rawurlencode($settings['client_access_token']);
}

function lead_check_bot_owner(string $siteId, string $token): void
{
    $other = db()->prepare('SELECT 1 FROM site_lead_settings WHERE telegram_enabled=1 AND telegram_bot_token=? AND site_id<>?');
    $other->execute([$token,$siteId]);
    if ($other->fetchColumn()) throw new InvalidArgumentException('Для каждого сайта нужен отдельный бот Telegram');
}

function lead_telegram_chats(array $settings): array
{
    if (!$settings['enabled'] || !$settings['telegram_enabled'] || $settings['telegram_bot_token'] === '') return [];
    return array_values(array_filter(array_map('trim', explode(',', $settings['telegram_chat_id']))));
}

function lead_queue_telegram(string $siteId, int $leadId, array $settings): void
{
    foreach (lead_telegram_chats($settings) as $chat) {
        db()->prepare('INSERT OR IGNORE INTO lead_messages(site_id,lead_id,chat_id) VALUES(?,?,?)')
            ->execute([$siteId,$leadId,$chat]);
    }
}

function lead_notify_telegram(array $site, array $lead, bool $edit = false): void
{
    $settings = lead_settings_raw($site['id']);
    $chats = lead_telegram_chats($settings);
    if (!$chats) return;
    $pdo = db();
    if ($edit) {
        $pdo->prepare("UPDATE lead_messages SET attempts=0,retry_at=?,error='' WHERE site_id=? AND lead_id=? AND message_id>0")
            ->execute([time(),$site['id'],$lead['id']]);
    }
    $stmt = $pdo->prepare('SELECT * FROM lead_messages WHERE site_id=? AND lead_id=?');
    $stmt->execute([$site['id'],$lead['id']]);
    foreach ($stmt->fetchAll() as $row) {
        $chat = $row['chat_id'];
        $editing = (int)$row['message_id'] > 0;
        if (!in_array($chat,$chats,true) || ($edit && !$editing)) continue;
        $key = [$site['id'],$lead['id'],$chat];
        $claim = $pdo->prepare('UPDATE lead_messages SET retry_at=?,attempts=attempts+1
            WHERE site_id=? AND lead_id=? AND chat_id=? AND message_id=? AND (message_id=0 OR retry_at>0 OR length(error)>0)
            AND retry_at<=? AND attempts<5 AND EXISTS (SELECT 1 FROM visible_leads WHERE id=lead_messages.lead_id)');
        $claim->execute([time()+120,...$key,$row['message_id'],time()]);
        if (!$claim->rowCount()) continue;
        $site = site_by_id($site['id']);
        if (!$site) return;
        $settings = lead_settings_raw($site['id']);
        if (!in_array($chat,lead_telegram_chats($settings),true)) continue;
        $current = lead_by_id($site['id'], $lead['id']);
        if (!$current) return;
        $payload = [
            'chat_id'=>$chat, 'text'=>lead_telegram_message_text($site, $current, $settings),
            'parse_mode'=>'HTML', 'disable_web_page_preview'=>true,
            'reply_markup'=>lead_telegram_keyboard($current,lead_portal_url($settings,lead_public_base_url(),$site['id'])),
        ];
        if ($editing) $payload['message_id'] = (int)$row['message_id'];
        $res = lead_telegram_api_call($settings['telegram_bot_token'], $editing ? 'editMessageText' : 'sendMessage', $payload);
        $id = (int)($res['result']['message_id'] ?? $row['message_id']);
        $ok = (($res['ok'] ?? false) && $id > 0) || ($editing && str_contains($res['description'] ?? '', 'message is not modified'));
        $error = $ok ? '' : mb_substr($res['description'] ?? 'Telegram не подтвердил отправку', 0, 300);
        $pdo->prepare('UPDATE lead_messages SET message_id=?,error=?,retry_at=? WHERE site_id=? AND lead_id=? AND chat_id=?')
            ->execute([$id,$error,$ok ? 0 : time()+60*(2 ** min(5,$row['attempts'])),...$key]);
        if (!$ok) error_log('ClickShot Telegram: failed for lead #' . $lead['id']);
    }
}

function lead_telegram_retries(array $site): void
{
    $chats = lead_telegram_chats(lead_settings_raw($site['id']));
    if (!$chats) return;
    $in = implode(',', array_fill(0, count($chats), '?'));
    $stmt = db()->prepare("SELECT DISTINCT lead_id FROM lead_messages WHERE site_id=? AND (message_id=0 OR retry_at>0 OR length(error)>0)
        AND EXISTS (SELECT 1 FROM visible_leads WHERE id=lead_messages.lead_id)
        AND attempts<5 AND retry_at<=? AND chat_id IN ($in) ORDER BY lead_id LIMIT 50");
    $stmt->execute([$site['id'],time(),...$chats]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $lead = lead_by_id($site['id'], (int)$id);
        if ($lead) lead_notify_telegram($site,$lead);
    }
}

function lead_public_base_url(): string
{
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') {
        return '';
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($isHttps ? 'https' : 'http') . '://' . $host;
}

function lead_schedule_notification(array $site, array $result): void
{
    if (!$result['duplicate'] && $result['lead']) {
        $notify = static function () use ($site,$result): void {
            try { lead_notify_telegram($site,$result['lead']); }
            catch (Throwable $_) { error_log('ClickShot Telegram: delivery deferred'); }
        };
        if (function_exists('fastcgi_finish_request')) {
            register_shutdown_function(static function () use ($notify): void {
                fastcgi_finish_request();
                $notify();
            });
        } else $notify();
    }
}
