<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/lib.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond_json(405, ['ok' => false]);
}

try {
    $siteId = clean_site_id($_GET['site'] ?? '');
    $site = site_by_id($siteId);
    if (!$site) {
        respond_json(404, ['ok' => false]);
    }

    $settings = lead_settings_raw($siteId);
    $secret = (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
    if (
        !$settings['telegram_enabled']
        || $settings['telegram_bot_token'] === ''
        || $settings['telegram_webhook_secret'] === ''
        || !hash_equals($settings['telegram_webhook_secret'], $secret)
    ) {
        respond_json(403, ['ok' => false]);
    }

    $update = json_input(65536);
    $botToken = $settings['telegram_bot_token'];
    $portalUrl = lead_portal_url($settings, lead_public_base_url(), $siteId);

    // 1. Inline button click: lead:q:{id} / lead:j:{id} / lead:n:{id}
    if (isset($update['callback_query']) && is_array($update['callback_query'])) {
        $cq = $update['callback_query'];
        $cqId = (string)($cq['id'] ?? '');
        $data = (string)($cq['data'] ?? '');
        if (preg_match('/^lead:(q|j|n):(\d+)$/', $data, $m)) {
            $statusMap = ['q' => 'qualified', 'j' => 'junk', 'n' => 'new'];
            $nextStatus = $statusMap[$m[1]];
            $leadId = (int)$m[2];
            $existing = lead_by_id($siteId, $leadId);
            if ($existing) {
                $lead = lead_update($siteId, $leadId, ['status' => $nextStatus]);
                $toast = match ($nextStatus) {
                    'qualified' => '✅ Отмечено как качественная',
                    'junk' => '❌ Отмечено как некачественная',
                    default => 'Статус сброшен',
                };
                if ($cqId !== '') {
                    lead_telegram_api_call($botToken, 'answerCallbackQuery', [
                        'callback_query_id' => $cqId,
                        'text' => $toast,
                    ]);
                }
                $chatId = (string)($cq['message']['chat']['id'] ?? '');
                $msgId = (int)($cq['message']['message_id'] ?? 0);
                if ($chatId !== '' && $msgId > 0) {
                    lead_telegram_api_call($botToken, 'editMessageText', [
                        'chat_id' => $chatId,
                        'message_id' => $msgId,
                        'text' => lead_telegram_message_text($site, $lead),
                        'parse_mode' => 'HTML',
                        'disable_web_page_preview' => true,
                        'reply_markup' => lead_telegram_keyboard($lead, $portalUrl),
                    ]);
                }
            } elseif ($cqId !== '') {
                lead_telegram_api_call($botToken, 'answerCallbackQuery', [
                    'callback_query_id' => $cqId,
                    'text' => 'Заявка не найдена',
                    'show_alert' => true,
                ]);
            }
        }
        respond_json(200, ['ok' => true]);
    }

    // 2. Reply to a lead notification message -> attach text as comment.
    if (isset($update['message']) && is_array($update['message'])) {
        $msg = $update['message'];
        $replyToId = (int)($msg['reply_to_message']['message_id'] ?? 0);
        $chatId = (string)($msg['chat']['id'] ?? '');
        $text = lead_clean_text($msg['text'] ?? '', 2000);
        if ($replyToId > 0 && $chatId !== '' && $text !== '') {
            $stmt = db()->prepare('SELECT id, comment FROM leads WHERE site_id = ? AND telegram_chat_id = ? AND telegram_message_id = ? LIMIT 1');
            $stmt->execute([$siteId, $chatId, $replyToId]);
            $row = $stmt->fetch();
            if ($row) {
                $existingComment = trim((string)$row['comment']);
                $merged = $existingComment === '' ? $text : ($existingComment . "\n" . $text);
                $lead = lead_update($siteId, (int)$row['id'], ['comment' => $merged]);
                lead_telegram_api_call($botToken, 'editMessageText', [
                    'chat_id' => $chatId,
                    'message_id' => $replyToId,
                    'text' => lead_telegram_message_text($site, $lead),
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                    'reply_markup' => lead_telegram_keyboard($lead, $portalUrl),
                ]);
                lead_telegram_api_call($botToken, 'sendMessage', [
                    'chat_id' => $chatId,
                    'reply_to_message_id' => (int)($msg['message_id'] ?? 0),
                    'text' => '💬 Комментарий сохранён к заявке #' . (int)$row['id'],
                ]);
            }
        }
    }

    respond_json(200, ['ok' => true]);
} catch (Throwable $e) {
    api_error($e);
}
