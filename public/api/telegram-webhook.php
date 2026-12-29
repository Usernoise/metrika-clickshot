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
    $cq = $update['callback_query'] ?? [];
    $message = $cq['message'] ?? $update['message'] ?? [];
    $chat = (string)($message['chat']['id'] ?? '');
    $messageId = (int)($cq ? ($message['message_id'] ?? 0) : ($message['reply_to_message']['message_id'] ?? 0));
    $comment = lead_clean_text($message['text'] ?? '', 2001);
    if (!$messageId || !in_array($chat, lead_telegram_chats($settings), true)) respond_json(200, ['ok'=>true]);
    if ($cq) {
        if (!preg_match('/^lead:(q|j|n):(\d+)$/', (string)($cq['data'] ?? ''), $matches)) respond_json(200, ['ok'=>true]);
    } elseif ($comment === '') respond_json(200, ['ok'=>true]);

    $pdo = db();
    $pdo->beginTransaction();
    $updateId = (string)($update['update_id'] ?? ($cq ? 'button:'.($cq['id'] ?? '') : $chat.':'.$message['message_id']));
    $mark = $pdo->prepare('INSERT OR IGNORE INTO lead_updates(site_id,update_id,created_at) VALUES(?,?,?)');
    $mark->execute([$siteId,$updateId,time()]);
    if (!$mark->rowCount()) {
        $pdo->commit();
        respond_json(200, ['ok'=>true]);
    }
    $stmt = $pdo->prepare('SELECT lead_id FROM lead_messages WHERE site_id=? AND chat_id=? AND message_id=?');
    $stmt->execute([$siteId,$chat,$messageId]);
    $id = (int)$stmt->fetchColumn();
    $existing = lead_by_id($siteId,$id);
    if (!$existing || ($cq && $id !== (int)$matches[2])) {
        $pdo->rollBack();
        respond_json(200,['ok'=>true]);
    }
    if ($cq) {
        $patch = ['status'=>['q'=>'qualified','j'=>'junk','n'=>'new'][$matches[1]]];
    } else {
        $patch = ['comment'=>trim($existing['comment'] . "\n" . $comment)];
        if (mb_strlen($patch['comment']) > 2000) {
            $pdo->commit();
            lead_telegram_api_call($botToken,'sendMessage',['chat_id'=>$chat,'text'=>'Комментарий не добавлен. Лимит 2000 символов.']);
            respond_json(200,['ok'=>true]);
        }
    }
    $lead = lead_update($siteId,$id,$patch);
    $pdo->commit();

    if ($cq) {
        lead_telegram_api_call($botToken,'answerCallbackQuery',['callback_query_id'=>$cq['id'],'text'=>'Оценка сохранена']);
    } else {
        lead_telegram_api_call($botToken,'sendMessage',['chat_id'=>$chat,'reply_to_message_id'=>$message['message_id'],
            'text'=>'Комментарий сохранён к заявке #'.$id]);
    }
    $lead = lead_auto_sync($lead,$settings);
    lead_notify_telegram($site,$lead,true);
    respond_json(200, ['ok'=>true]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    api_error($e);
}
