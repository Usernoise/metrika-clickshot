<?php
declare(strict_types=1);

// Lead capture, qualification, Yandex Metrika offline conversions and Telegram notifications.

function migrate_leads(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS site_lead_settings (
    site_id TEXT PRIMARY KEY,
    enabled INTEGER NOT NULL DEFAULT 0,
    ym_counter TEXT NOT NULL DEFAULT '',
    ym_oauth_token TEXT NOT NULL DEFAULT '',
    ym_qualified_goal TEXT NOT NULL DEFAULT 'qualified_lead',
    ym_junk_goal TEXT NOT NULL DEFAULT '',
    ym_auto_sync INTEGER NOT NULL DEFAULT 0,
    telegram_enabled INTEGER NOT NULL DEFAULT 0,
    telegram_bot_token TEXT NOT NULL DEFAULT '',
    telegram_chat_id TEXT NOT NULL DEFAULT '',
    telegram_webhook_secret TEXT NOT NULL DEFAULT '',
    client_access_enabled INTEGER NOT NULL DEFAULT 0,
    client_access_token TEXT NOT NULL DEFAULT '',
    webhook_token TEXT NOT NULL DEFAULT '',
    capture_selectors TEXT NOT NULL DEFAULT '',
    ignore_selectors TEXT NOT NULL DEFAULT '',
    updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS leads (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    site_id TEXT NOT NULL,
    created_at INTEGER NOT NULL,
    status TEXT NOT NULL DEFAULT 'new' CHECK(status IN ('new','qualified','junk')),
    status_updated_at INTEGER,
    price REAL,
    currency TEXT NOT NULL DEFAULT 'RUB',
    comment TEXT NOT NULL DEFAULT '',
    client_id TEXT NOT NULL DEFAULT '',
    yclid TEXT NOT NULL DEFAULT '',
    page_url TEXT NOT NULL DEFAULT '',
    referrer TEXT NOT NULL DEFAULT '',
    form_name TEXT NOT NULL DEFAULT '',
    source_type TEXT NOT NULL DEFAULT 'form',
    utm_source TEXT NOT NULL DEFAULT '',
    utm_medium TEXT NOT NULL DEFAULT '',
    utm_campaign TEXT NOT NULL DEFAULT '',
    utm_content TEXT NOT NULL DEFAULT '',
    utm_term TEXT NOT NULL DEFAULT '',
    contact_name TEXT NOT NULL DEFAULT '',
    contact_phone TEXT NOT NULL DEFAULT '',
    contact_email TEXT NOT NULL DEFAULT '',
    fields_json TEXT NOT NULL DEFAULT '{}',
    dedup_hash TEXT NOT NULL DEFAULT '',
    ym_sync_status TEXT NOT NULL DEFAULT 'none' CHECK(ym_sync_status IN ('none','pending','synced','error','skipped')),
    ym_sync_goal TEXT NOT NULL DEFAULT '',
    ym_upload_id TEXT NOT NULL DEFAULT '',
    ym_sync_error TEXT NOT NULL DEFAULT '',
    ym_synced_at INTEGER,
    telegram_chat_id TEXT NOT NULL DEFAULT '',
    telegram_message_id INTEGER NOT NULL DEFAULT 0
);

CREATE INDEX IF NOT EXISTS idx_leads_site_time ON leads(site_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_leads_site_status ON leads(site_id, status, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_leads_site_dedup ON leads(site_id, dedup_hash, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_leads_site_sync ON leads(site_id, ym_sync_status);
CREATE INDEX IF NOT EXISTS idx_leads_telegram_msg ON leads(site_id, telegram_chat_id, telegram_message_id);

CREATE TABLE IF NOT EXISTS lead_budget (
    site_id TEXT PRIMARY KEY,
    minute INTEGER NOT NULL,
    hits INTEGER NOT NULL
);
SQL);
}

function lead_settings_defaults(): array
{
    return [
        'enabled' => false,
        'ym_counter' => '',
        'ym_oauth_token' => '',
        'ym_qualified_goal' => 'qualified_lead',
        'ym_junk_goal' => '',
        'ym_auto_sync' => false,
        'telegram_enabled' => false,
        'telegram_bot_token' => '',
        'telegram_chat_id' => '',
        'telegram_webhook_secret' => '',
        'client_access_enabled' => false,
        'client_access_token' => '',
        'webhook_token' => '',
        'capture_selectors' => '',
        'ignore_selectors' => '',
    ];
}

function lead_random_token(int $bytes = 24): string
{
    return bin2hex(random_bytes($bytes));
}

function lead_settings_raw(string $siteId): array
{
    $stmt = db()->prepare('SELECT * FROM site_lead_settings WHERE site_id = ?');
    $stmt->execute([$siteId]);
    $row = $stmt->fetch();
    if (!$row) {
        return lead_settings_defaults();
    }
    return [
        'enabled' => (bool)$row['enabled'],
        'ym_counter' => (string)$row['ym_counter'],
        'ym_oauth_token' => (string)$row['ym_oauth_token'],
        'ym_qualified_goal' => (string)($row['ym_qualified_goal'] !== '' ? $row['ym_qualified_goal'] : 'qualified_lead'),
        'ym_junk_goal' => (string)$row['ym_junk_goal'],
        'ym_auto_sync' => (bool)$row['ym_auto_sync'],
        'telegram_enabled' => (bool)$row['telegram_enabled'],
        'telegram_bot_token' => (string)$row['telegram_bot_token'],
        'telegram_chat_id' => (string)$row['telegram_chat_id'],
        'telegram_webhook_secret' => (string)$row['telegram_webhook_secret'],
        'client_access_enabled' => (bool)$row['client_access_enabled'],
        'client_access_token' => (string)$row['client_access_token'],
        'webhook_token' => (string)$row['webhook_token'],
        'capture_selectors' => (string)$row['capture_selectors'],
        'ignore_selectors' => (string)$row['ignore_selectors'],
    ];
}

function lead_settings_for_admin(string $siteId, ?array $raw = null): array
{
    $s = $raw ?? lead_settings_raw($siteId);
    return [
        'enabled' => $s['enabled'],
        'ym_counter' => $s['ym_counter'],
        'ym_oauth_configured' => $s['ym_oauth_token'] !== '',
        'ym_qualified_goal' => $s['ym_qualified_goal'],
        'ym_junk_goal' => $s['ym_junk_goal'],
        'ym_auto_sync' => $s['ym_auto_sync'],
        'telegram_enabled' => $s['telegram_enabled'],
        'telegram_bot_configured' => $s['telegram_bot_token'] !== '',
        'telegram_chat_id' => $s['telegram_chat_id'],
        'client_access_enabled' => $s['client_access_enabled'],
        'client_access_token' => $s['client_access_token'],
        'webhook_token' => $s['webhook_token'],
        'capture_selectors' => $s['capture_selectors'],
        'ignore_selectors' => $s['ignore_selectors'],
    ];
}

function lead_settings_for_browser(array $site): array
{
    $s = lead_settings_raw($site['id']);
    $ymCounter = $s['ym_counter'] !== '' ? $s['ym_counter'] : (string)($site['slide_cookie']['ym_counter'] ?? '');
    return [
        'enabled' => $s['enabled'],
        'ym_counter' => $ymCounter !== '' ? $ymCounter : '',
        'capture_selectors' => $s['capture_selectors'],
        'ignore_selectors' => $s['ignore_selectors'],
    ];
}

function clean_lead_settings(mixed $value, ?array $fallback = null): array
{
    $settings = array_replace(lead_settings_defaults(), $fallback ?? []);
    if ($value === null) {
        return $settings;
    }
    if (!is_array($value)) {
        throw new InvalidArgumentException('Некорректные настройки модуля заявок');
    }

    $errors = [];

    foreach (['enabled', 'ym_auto_sync', 'telegram_enabled', 'client_access_enabled'] as $boolKey) {
        if (array_key_exists($boolKey, $value)) {
            $settings[$boolKey] = input_bool($value[$boolKey]);
        }
    }

    if (array_key_exists('ym_counter', $value)) {
        $counter = preg_replace('/\s+/', '', input_string($value['ym_counter'], 'ym_counter', 32));
        if ($counter !== '' && !preg_match('/^[1-9][0-9]{0,14}$/', $counter)) {
            $errors[] = 'номер счётчика Яндекс.Метрики — только цифры (без ведущего нуля)';
        } else {
            $settings['ym_counter'] = $counter;
        }
    }

    if (array_key_exists('ym_qualified_goal', $value)) {
        $goal = input_string($value['ym_qualified_goal'], 'ym_qualified_goal', 128);
        if ($goal === '') {
            $goal = 'qualified_lead';
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{1,128}$/', $goal)) {
            $errors[] = 'идентификатор цели качественной заявки: латиница, цифры, _, -, .';
        }
        $settings['ym_qualified_goal'] = $goal;
    }

    if (array_key_exists('ym_junk_goal', $value)) {
        $goal = input_string($value['ym_junk_goal'], 'ym_junk_goal', 128);
        if ($goal !== '' && !preg_match('/^[a-zA-Z0-9_.-]{1,128}$/', $goal)) {
            $errors[] = 'идентификатор цели некачественной заявки: латиница, цифры, _, -, .';
        } else {
            $settings['ym_junk_goal'] = $goal;
        }
    }

    if (($value['clear_ym_oauth_token'] ?? false) === true) {
        $settings['ym_oauth_token'] = '';
    } elseif (array_key_exists('ym_oauth_token', $value)) {
        $token = input_string($value['ym_oauth_token'], 'ym_oauth_token', 512);
        if ($token !== '') {
            $settings['ym_oauth_token'] = $token;
        }
    }

    if (($value['clear_telegram_bot_token'] ?? false) === true) {
        $settings['telegram_bot_token'] = '';
    } elseif (array_key_exists('telegram_bot_token', $value)) {
        $token = input_string($value['telegram_bot_token'], 'telegram_bot_token', 256);
        if ($token !== '') {
            if (!preg_match('/^\d{5,20}:[A-Za-z0-9_-]{20,128}$/', $token)) {
                $errors[] = 'некорректный формат токена Telegram-бота';
            } else {
                $settings['telegram_bot_token'] = $token;
            }
        }
    }

    if (array_key_exists('telegram_chat_id', $value)) {
        $rawChats = input_string($value['telegram_chat_id'], 'telegram_chat_id', 256);
        if ($rawChats === '') {
            $settings['telegram_chat_id'] = '';
        } else {
            $parts = array_values(array_filter(array_map('trim', explode(',', $rawChats)), static fn(string $v): bool => $v !== ''));
            $valid = [];
            foreach ($parts as $chatId) {
                if (!preg_match('/^-?\d{3,24}$/', $chatId)) {
                    $errors[] = 'Telegram Chat ID должен быть числом (можно несколько через запятую)';
                    break;
                }
                $valid[] = $chatId;
            }
            if ($valid) {
                $settings['telegram_chat_id'] = implode(',', array_unique($valid));
            }
        }
    }

    foreach (['capture_selectors' => 500, 'ignore_selectors' => 500] as $selKey => $limit) {
        if (array_key_exists($selKey, $value)) {
            $settings[$selKey] = input_string($value[$selKey], $selKey, $limit);
        }
    }

    if (($value['regenerate_client_token'] ?? false) === true || ($settings['client_access_enabled'] && $settings['client_access_token'] === '')) {
        $settings['client_access_token'] = lead_random_token(20);
    }
    if (($value['regenerate_webhook_token'] ?? false) === true || ($settings['enabled'] && $settings['webhook_token'] === '')) {
        $settings['webhook_token'] = lead_random_token(20);
    }
    if ($settings['telegram_webhook_secret'] === '' && ($settings['telegram_enabled'] || $settings['telegram_bot_token'] !== '')) {
        $settings['telegram_webhook_secret'] = lead_random_token(20);
    }

    if ($errors) {
        throw new InvalidArgumentException('Настройки заявок не сохранены: ' . implode('; ', array_unique($errors)));
    }

    return $settings;
}

function save_lead_settings(string $siteId, array $settings): void
{
    $stmt = db()->prepare(
        'INSERT INTO site_lead_settings(
            site_id, enabled, ym_counter, ym_oauth_token, ym_qualified_goal, ym_junk_goal, ym_auto_sync,
            telegram_enabled, telegram_bot_token, telegram_chat_id, telegram_webhook_secret,
            client_access_enabled, client_access_token, webhook_token, capture_selectors, ignore_selectors, updated_at
        ) VALUES(
            :site_id, :enabled, :ym_counter, :ym_oauth_token, :ym_qualified_goal, :ym_junk_goal, :ym_auto_sync,
            :telegram_enabled, :telegram_bot_token, :telegram_chat_id, :telegram_webhook_secret,
            :client_access_enabled, :client_access_token, :webhook_token, :capture_selectors, :ignore_selectors, :updated_at
        )
        ON CONFLICT(site_id) DO UPDATE SET
            enabled = excluded.enabled,
            ym_counter = excluded.ym_counter,
            ym_oauth_token = excluded.ym_oauth_token,
            ym_qualified_goal = excluded.ym_qualified_goal,
            ym_junk_goal = excluded.ym_junk_goal,
            ym_auto_sync = excluded.ym_auto_sync,
            telegram_enabled = excluded.telegram_enabled,
            telegram_bot_token = excluded.telegram_bot_token,
            telegram_chat_id = excluded.telegram_chat_id,
            telegram_webhook_secret = excluded.telegram_webhook_secret,
            client_access_enabled = excluded.client_access_enabled,
            client_access_token = excluded.client_access_token,
            webhook_token = excluded.webhook_token,
            capture_selectors = excluded.capture_selectors,
            ignore_selectors = excluded.ignore_selectors,
            updated_at = excluded.updated_at'
    );
    $stmt->execute([
        ':site_id' => $siteId,
        ':enabled' => (int)$settings['enabled'],
        ':ym_counter' => $settings['ym_counter'],
        ':ym_oauth_token' => $settings['ym_oauth_token'],
        ':ym_qualified_goal' => $settings['ym_qualified_goal'],
        ':ym_junk_goal' => $settings['ym_junk_goal'],
        ':ym_auto_sync' => (int)$settings['ym_auto_sync'],
        ':telegram_enabled' => (int)$settings['telegram_enabled'],
        ':telegram_bot_token' => $settings['telegram_bot_token'],
        ':telegram_chat_id' => $settings['telegram_chat_id'],
        ':telegram_webhook_secret' => $settings['telegram_webhook_secret'],
        ':client_access_enabled' => (int)$settings['client_access_enabled'],
        ':client_access_token' => $settings['client_access_token'],
        ':webhook_token' => $settings['webhook_token'],
        ':capture_selectors' => $settings['capture_selectors'],
        ':ignore_selectors' => $settings['ignore_selectors'],
        ':updated_at' => date(DATE_ATOM),
    ]);
}

function site_by_client_token(string $token): ?array
{
    $token = trim($token);
    if (!preg_match('/^[a-f0-9]{20,96}$/i', $token)) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT site_id FROM site_lead_settings WHERE client_access_enabled = 1 AND client_access_token = ?'
    );
    $stmt->execute([$token]);
    $siteId = $stmt->fetchColumn();
    if (!is_string($siteId) || $siteId === '') {
        return null;
    }
    return site_by_id($siteId);
}

function lead_clean_id(mixed $value, int $max = 128): string
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        return '';
    }
    $str = trim((string)$value);
    if ($str === '' || mb_strlen($str) > $max) {
        return '';
    }
    return preg_match('/^[A-Za-z0-9_.:-]{1,128}$/', $str) ? $str : '';
}

function lead_clean_text(mixed $value, int $max = 500): string
{
    if (is_int($value) || is_float($value)) {
        $value = (string)$value;
    }
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
    if (mb_strlen($value) > $max) {
        $value = mb_substr($value, 0, $max);
    }
    return $value;
}

function lead_sanitize_fields(mixed $rawFields): array
{
    if (!is_array($rawFields)) {
        return [];
    }
    $clean = [];
    $count = 0;
    foreach ($rawFields as $key => $val) {
        if ($count >= 40) {
            break;
        }
        $name = lead_clean_text((string)$key, 120);
        if ($name === '') {
            continue;
        }
        // Skip passwords, payment cards and CSRF/captcha tokens defensively on the server too.
        if (preg_match('/(?:passw|pwd|cvv|cvc|card_?num|cc[_-]?|csrf|_token|nonce|recaptcha|hcaptcha|turnstile)/i', $name)) {
            continue;
        }
        if (is_array($val)) {
            $joined = implode(', ', array_filter(array_map(
                static fn($item): string => lead_clean_text($item, 300),
                array_slice($val, 0, 20)
            ), static fn(string $item): bool => $item !== ''));
            $text = lead_clean_text($joined, 2000);
        } elseif (is_bool($val)) {
            $text = $val ? 'Да' : 'Нет';
        } else {
            $text = lead_clean_text($val, 2000);
        }
        if ($text === '') {
            continue;
        }
        $clean[$name] = $text;
        $count++;
    }
    return $clean;
}

function lead_extract_contacts(array $fields, array $explicit = []): array
{
    $name = lead_clean_text($explicit['contact_name'] ?? '', 200);
    $phone = lead_clean_text($explicit['contact_phone'] ?? '', 100);
    $email = lead_clean_text($explicit['contact_email'] ?? '', 200);

    foreach ($fields as $label => $value) {
        $lower = mb_strtolower($label, 'UTF-8');
        if ($email === '' && (filter_var($value, FILTER_VALIDATE_EMAIL) !== false || preg_match('/(?:email|e-mail|mail|почт)/iu', $lower))) {
            if (filter_var($value, FILTER_VALIDATE_EMAIL) !== false) {
                $email = mb_substr($value, 0, 200);
            }
        }
        if ($phone === '' && (preg_match('/(?:phone|tel|телефон|мобил|номер|whatsapp|ватсап)/iu', $lower) || (preg_match('/^\+?[\d\s().-]{7,25}$/', $value) && strlen(preg_replace('/\D/', '', $value)) >= 7))) {
            $digits = preg_replace('/\D/', '', $value);
            if (strlen($digits) >= 7 && strlen($digits) <= 16) {
                $phone = mb_substr($value, 0, 100);
            }
        }
        if ($name === '' && preg_match('/(?:^|\b)(?:name|fio|fullname|first_?name|your-?name|имя|фио|фамил|контакт|как вас)/iu', $lower)) {
            if (filter_var($value, FILTER_VALIDATE_EMAIL) === false && !preg_match('/^\+?[\d\s().-]{7,}$/', $value)) {
                $name = mb_substr($value, 0, 200);
            }
        }
    }

    return [
        'contact_name' => $name,
        'contact_phone' => $phone,
        'contact_email' => $email,
    ];
}

function lead_create(string $siteId, array $input, string $sourceType = 'form'): array
{
    $fields = lead_sanitize_fields($input['fields'] ?? []);
    $contacts = lead_extract_contacts($fields, $input);

    $clientId = lead_clean_id($input['client_id'] ?? $input['clientId'] ?? '', 128);
    $yclid = lead_clean_id($input['yclid'] ?? '', 128);
    $pageUrl = lead_clean_text($input['page_url'] ?? $input['pageUrl'] ?? '', 2048);
    $referrer = lead_clean_text($input['referrer'] ?? '', 1024);
    $formName = lead_clean_text($input['form_name'] ?? $input['formName'] ?? '', 200);

    $utmSource = clean_utm($input['utm_source'] ?? '');
    $utmMedium = clean_utm($input['utm_medium'] ?? '');
    $utmCampaign = clean_utm($input['utm_campaign'] ?? '');
    $utmContent = clean_utm($input['utm_content'] ?? '');
    $utmTerm = clean_utm($input['utm_term'] ?? '');

    if ($fields === [] && $contacts['contact_name'] === '' && $contacts['contact_phone'] === '' && $contacts['contact_email'] === '') {
        throw new InvalidArgumentException('Пустая заявка: не найдены поля формы');
    }

    $fieldsJson = json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $dedupPayload = implode('|', [
        $siteId,
        mb_strtolower($formName, 'UTF-8'),
        mb_strtolower($contacts['contact_phone'], 'UTF-8'),
        mb_strtolower($contacts['contact_email'], 'UTF-8'),
        $fieldsJson,
    ]);
    $dedupHash = hash('sha256', $dedupPayload);
    $now = time();

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $budget = $pdo->prepare('INSERT INTO lead_budget(site_id,minute,hits) VALUES(?,?,1)
            ON CONFLICT(site_id) DO UPDATE SET minute=excluded.minute,
            hits=CASE WHEN minute=excluded.minute THEN hits+1 ELSE 1 END');
        $budget->execute([$siteId, intdiv($now, 60)]);
        $hitsStmt = $pdo->prepare('SELECT hits FROM lead_budget WHERE site_id=?');
        $hitsStmt->execute([$siteId]);
        if ((int)$hitsStmt->fetchColumn() > 120) {
            throw new OverflowException();
        }

        // Deduplicate identical submissions within 15 seconds (e.g. submit + Tilda/CF7 adapter firing together).
        $dupStmt = $pdo->prepare(
            'SELECT * FROM leads WHERE site_id = ? AND dedup_hash = ? AND created_at >= ? ORDER BY id DESC LIMIT 1'
        );
        $dupStmt->execute([$siteId, $dedupHash, $now - 15]);
        $existing = $dupStmt->fetch();
        if ($existing) {
            // Backfill client_id or yclid if the second event captured them.
            $updated = false;
            $newCid = $existing['client_id'] !== '' ? $existing['client_id'] : $clientId;
            $newYclid = $existing['yclid'] !== '' ? $existing['yclid'] : $yclid;
            if ($newCid !== $existing['client_id'] || $newYclid !== $existing['yclid']) {
                $pdo->prepare('UPDATE leads SET client_id = ?, yclid = ? WHERE id = ?')
                    ->execute([$newCid, $newYclid, $existing['id']]);
                $existing['client_id'] = $newCid;
                $existing['yclid'] = $newYclid;
                $updated = true;
            }
            $pdo->commit();
            return ['lead' => lead_format_row($existing), 'duplicate' => true, 'updated' => $updated];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO leads(
                site_id, created_at, status, comment, client_id, yclid, page_url, referrer, form_name, source_type,
                utm_source, utm_medium, utm_campaign, utm_content, utm_term,
                contact_name, contact_phone, contact_email, fields_json, dedup_hash
            ) VALUES(
                :site_id, :created_at, \'new\', \'\', :client_id, :yclid, :page_url, :referrer, :form_name, :source_type,
                :utm_source, :utm_medium, :utm_campaign, :utm_content, :utm_term,
                :contact_name, :contact_phone, :contact_email, :fields_json, :dedup_hash
            )'
        );
        $stmt->execute([
            ':site_id' => $siteId,
            ':created_at' => $now,
            ':client_id' => $clientId,
            ':yclid' => $yclid,
            ':page_url' => $pageUrl,
            ':referrer' => $referrer,
            ':form_name' => $formName,
            ':source_type' => in_array($sourceType, ['form', 'manual', 'webhook'], true) ? $sourceType : 'form',
            ':utm_source' => $utmSource,
            ':utm_medium' => $utmMedium,
            ':utm_campaign' => $utmCampaign,
            ':utm_content' => $utmContent,
            ':utm_term' => $utmTerm,
            ':contact_name' => $contacts['contact_name'],
            ':contact_phone' => $contacts['contact_phone'],
            ':contact_email' => $contacts['contact_email'],
            ':fields_json' => $fieldsJson,
            ':dedup_hash' => $dedupHash,
        ]);
        $leadId = (int)$pdo->lastInsertId();
        $pdo->commit();

        $lead = lead_by_id($siteId, $leadId);
        return ['lead' => $lead, 'duplicate' => false, 'updated' => false];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function lead_format_row(array $row): array
{
    $fields = json_decode((string)($row['fields_json'] ?? '{}'), true);
    if (!is_array($fields)) {
        $fields = [];
    }
    return [
        'id' => (int)$row['id'],
        'site_id' => (string)$row['site_id'],
        'created_at' => (int)$row['created_at'],
        'created_at_iso' => date(DATE_ATOM, (int)$row['created_at']),
        'status' => (string)$row['status'],
        'status_updated_at' => $row['status_updated_at'] !== null ? (int)$row['status_updated_at'] : null,
        'price' => $row['price'] !== null ? (float)$row['price'] : null,
        'currency' => (string)($row['currency'] ?: 'RUB'),
        'comment' => (string)($row['comment'] ?? ''),
        'client_id' => (string)($row['client_id'] ?? ''),
        'yclid' => (string)($row['yclid'] ?? ''),
        'page_url' => (string)($row['page_url'] ?? ''),
        'referrer' => (string)($row['referrer'] ?? ''),
        'form_name' => (string)($row['form_name'] ?? ''),
        'source_type' => (string)($row['source_type'] ?? 'form'),
        'utm_source' => (string)($row['utm_source'] ?? ''),
        'utm_medium' => (string)($row['utm_medium'] ?? ''),
        'utm_campaign' => (string)($row['utm_campaign'] ?? ''),
        'utm_content' => (string)($row['utm_content'] ?? ''),
        'utm_term' => (string)($row['utm_term'] ?? ''),
        'contact_name' => (string)($row['contact_name'] ?? ''),
        'contact_phone' => (string)($row['contact_phone'] ?? ''),
        'contact_email' => (string)($row['contact_email'] ?? ''),
        'fields' => $fields,
        'ym_sync_status' => (string)($row['ym_sync_status'] ?? 'none'),
        'ym_sync_goal' => (string)($row['ym_sync_goal'] ?? ''),
        'ym_upload_id' => (string)($row['ym_upload_id'] ?? ''),
        'ym_sync_error' => (string)($row['ym_sync_error'] ?? ''),
        'ym_synced_at' => $row['ym_synced_at'] !== null ? (int)$row['ym_synced_at'] : null,
        'telegram_chat_id' => (string)($row['telegram_chat_id'] ?? ''),
        'telegram_message_id' => (int)($row['telegram_message_id'] ?? 0),
    ];
}

function lead_by_id(string $siteId, int $leadId): ?array
{
    $stmt = db()->prepare('SELECT * FROM leads WHERE site_id = ? AND id = ?');
    $stmt->execute([$siteId, $leadId]);
    $row = $stmt->fetch();
    return $row ? lead_format_row($row) : null;
}

function leads_list(string $siteId, array $filters = []): array
{
    $where = ['site_id = :site_id'];
    $params = [':site_id' => $siteId];

    $status = (string)($filters['status'] ?? '');
    if (in_array($status, ['new', 'qualified', 'junk'], true)) {
        $where[] = 'status = :status';
        $params[':status'] = $status;
    }

    $search = trim((string)($filters['q'] ?? ''));
    if ($search !== '') {
        $where[] = '(contact_name LIKE :q OR contact_phone LIKE :q OR contact_email LIKE :q OR comment LIKE :q OR fields_json LIKE :q OR client_id LIKE :q OR yclid LIKE :q OR page_url LIKE :q OR form_name LIKE :q)';
        $params[':q'] = '%' . $search . '%';
    }

    $limit = max(1, min(500, (int)($filters['limit'] ?? 200)));
    $offset = max(0, (int)($filters['offset'] ?? 0));

    $sql = 'SELECT * FROM leads WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset';
    $stmt = db()->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue($key, $val);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = array_map('lead_format_row', $stmt->fetchAll());

    $summaryStmt = db()->prepare(
        "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) AS new_count,
            SUM(CASE WHEN status = 'qualified' THEN 1 ELSE 0 END) AS qualified_count,
            SUM(CASE WHEN status = 'junk' THEN 1 ELSE 0 END) AS junk_count,
            SUM(CASE WHEN ym_sync_status = 'pending' THEN 1 ELSE 0 END) AS pending_sync,
            SUM(CASE WHEN ym_sync_status = 'synced' THEN 1 ELSE 0 END) AS synced_count,
            SUM(CASE WHEN ym_sync_status = 'error' THEN 1 ELSE 0 END) AS error_count
         FROM leads WHERE site_id = ?"
    );
    $summaryStmt->execute([$siteId]);
    $rawSummary = $summaryStmt->fetch() ?: [];
    $summary = [
        'total' => (int)($rawSummary['total'] ?? 0),
        'new' => (int)($rawSummary['new_count'] ?? 0),
        'qualified' => (int)($rawSummary['qualified_count'] ?? 0),
        'junk' => (int)($rawSummary['junk_count'] ?? 0),
        'pending_sync' => (int)($rawSummary['pending_sync'] ?? 0),
        'synced' => (int)($rawSummary['synced_count'] ?? 0),
        'error' => (int)($rawSummary['error_count'] ?? 0),
    ];

    return ['leads' => $rows, 'summary' => $summary];
}

function lead_update(string $siteId, int $leadId, array $input): array
{
    $existing = lead_by_id($siteId, $leadId);
    if (!$existing) {
        throw new InvalidArgumentException('Заявка не найдена');
    }

    $settings = lead_settings_raw($siteId);
    $status = $existing['status'];
    $statusChanged = false;
    $statusUpdatedAt = $existing['status_updated_at'];

    if (array_key_exists('status', $input)) {
        $nextStatus = (string)$input['status'];
        if (!in_array($nextStatus, ['new', 'qualified', 'junk'], true)) {
            throw new InvalidArgumentException('Некорректный статус заявки');
        }
        if ($nextStatus !== $status) {
            $status = $nextStatus;
            $statusChanged = true;
            $statusUpdatedAt = time();
        }
    }

    $comment = $existing['comment'];
    if (array_key_exists('comment', $input)) {
        $comment = lead_clean_text($input['comment'], 2000);
    }

    $price = $existing['price'];
    $priceChanged = false;
    if (array_key_exists('price', $input)) {
        $rawPrice = $input['price'];
        if ($rawPrice === null || $rawPrice === '') {
            $nextPrice = null;
        } else {
            $normalized = str_replace([' ', ','], ['', '.'], (string)$rawPrice);
            if (!is_numeric($normalized) || (float)$normalized < 0 || (float)$normalized > 999999999) {
                throw new InvalidArgumentException('Некорректная сумма сделки');
            }
            $nextPrice = round((float)$normalized, 2);
        }
        if ($nextPrice !== $price) {
            $price = $nextPrice;
            $priceChanged = true;
        }
    }

    $syncStatus = $existing['ym_sync_status'];
    $syncGoal = $existing['ym_sync_goal'];
    $syncError = $existing['ym_sync_error'];
    $syncedAt = $existing['ym_synced_at'];
    $uploadId = $existing['ym_upload_id'];

    if ($statusChanged || ($priceChanged && $status !== 'new')) {
        if ($status === 'qualified') {
            $goal = $settings['ym_qualified_goal'] !== '' ? $settings['ym_qualified_goal'] : 'qualified_lead';
            $syncGoal = $goal;
            if ($existing['client_id'] === '' && $existing['yclid'] === '') {
                $syncStatus = 'skipped';
                $syncError = 'Нет ClientID и yclid для передачи в Метрику';
            } else {
                $syncStatus = 'pending';
                $syncError = '';
            }
        } elseif ($status === 'junk') {
            if ($settings['ym_junk_goal'] !== '') {
                $syncGoal = $settings['ym_junk_goal'];
                if ($existing['client_id'] === '' && $existing['yclid'] === '') {
                    $syncStatus = 'skipped';
                    $syncError = 'Нет ClientID и yclid для передачи в Метрику';
                } else {
                    $syncStatus = 'pending';
                    $syncError = '';
                }
            } else {
                $syncStatus = 'none';
                $syncGoal = '';
                $syncError = '';
            }
        } else {
            $syncStatus = 'none';
            $syncGoal = '';
            $syncError = '';
        }
    }

    $stmt = db()->prepare(
        'UPDATE leads
         SET status = :status,
             status_updated_at = :status_updated_at,
             price = :price,
             comment = :comment,
             ym_sync_status = :ym_sync_status,
             ym_sync_goal = :ym_sync_goal,
             ym_sync_error = :ym_sync_error,
             ym_synced_at = :ym_synced_at,
             ym_upload_id = :ym_upload_id
         WHERE site_id = :site_id AND id = :id'
    );
    $stmt->execute([
        ':status' => $status,
        ':status_updated_at' => $statusUpdatedAt,
        ':price' => $price,
        ':comment' => $comment,
        ':ym_sync_status' => $syncStatus,
        ':ym_sync_goal' => $syncGoal,
        ':ym_sync_error' => $syncError,
        ':ym_synced_at' => $syncedAt,
        ':ym_upload_id' => $uploadId,
        ':site_id' => $siteId,
        ':id' => $leadId,
    ]);

    $updatedLead = lead_by_id($siteId, $leadId);

    // Optional instant sync when auto-sync is enabled and a lead becomes pending.
    if ($updatedLead && $updatedLead['ym_sync_status'] === 'pending' && $settings['ym_auto_sync']) {
        $site = site_by_id($siteId);
        if ($site && lead_effective_ym_counter($site, $settings) !== '' && $settings['ym_oauth_token'] !== '') {
            try {
                lead_sync_metrika($siteId, [$leadId]);
                $updatedLead = lead_by_id($siteId, $leadId) ?: $updatedLead;
            } catch (Throwable $_) {
                // Keep status updated even if external API is temporarily unreachable.
            }
        }
    }

    return $updatedLead;
}

function lead_delete(string $siteId, int $leadId): bool
{
    $stmt = db()->prepare('DELETE FROM leads WHERE site_id = ? AND id = ?');
    $stmt->execute([$siteId, $leadId]);
    return $stmt->rowCount() > 0;
}

function lead_effective_ym_counter(array $site, array $settings): string
{
    if ($settings['ym_counter'] !== '') {
        return $settings['ym_counter'];
    }
    return (string)($site['slide_cookie']['ym_counter'] ?? '');
}

function lead_build_metrika_csv(array $leads, string $idType): string
{
    $header = $idType === 'YCLID'
        ? 'Yclid,Target,DateTime,Price,Currency'
        : 'ClientId,Target,DateTime,Price,Currency';
    $lines = [$header];
    foreach ($leads as $lead) {
        $idValue = $idType === 'YCLID' ? (string)$lead['yclid'] : (string)$lead['client_id'];
        $target = (string)($lead['ym_sync_goal'] ?: 'qualified_lead');
        if ($idValue === '' || $target === '') {
            continue;
        }
        $ts = (int)$lead['created_at'];
        $price = ($lead['price'] !== null && (float)$lead['price'] > 0)
            ? number_format((float)$lead['price'], 2, '.', '')
            : '';
        $currency = $price !== '' ? (string)($lead['currency'] ?: 'RUB') : '';
        // Only technical IDs, goal name, timestamp and optional price are sent — never PII.
        $lines[] = implode(',', [$idValue, $target, (string)$ts, $price, $currency]);
    }
    return implode("\n", $lines) . "\n";
}

function lead_metrika_api_base(): string
{
    $base = getenv('METRIKA_YANDEX_API_BASE') ?: 'https://api-metrika.yandex.net';
    return rtrim($base, '/');
}

function lead_telegram_api_base(): string
{
    $base = getenv('METRIKA_TELEGRAM_API_BASE') ?: 'https://api.telegram.org';
    return rtrim($base, '/');
}

function lead_upload_metrika_batch(string $counterId, string $oauthToken, string $idType, string $csv, string $comment): array
{
    $url = lead_metrika_api_base() . '/management/v1/counter/' . rawurlencode($counterId)
        . '/offline_conversions/upload?client_id_type=' . rawurlencode($idType)
        . '&comment=' . rawurlencode($comment);

    $tmp = tempnam(sys_get_temp_dir(), 'cs_ym_');
    if ($tmp === false) {
        throw new RuntimeException('Не удалось создать временный CSV-файл');
    }
    file_put_contents($tmp, $csv);

    try {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Authorization: OAuth ' . $oauthToken,
            ],
            CURLOPT_POSTFIELDS => [
                'file' => new CURLFile($tmp, 'text/csv', 'offline_conversions.csv'),
            ],
        ]);
        $body = curl_exec($curl);
        $curlError = curl_error($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);
    } finally {
        @unlink($tmp);
    }

    if ($body === false) {
        return ['ok' => false, 'status' => 0, 'error' => 'Ошибка сети: ' . $curlError, 'upload_id' => ''];
    }

    $decoded = json_decode($body, true);
    if ($status >= 200 && $status < 300) {
        $uploadId = (string)($decoded['uploading']['id'] ?? '');
        return ['ok' => true, 'status' => $status, 'error' => '', 'upload_id' => $uploadId];
    }

    $message = (string)($decoded['message'] ?? $decoded['errors'][0]['message'] ?? ('HTTP ' . $status));
    return ['ok' => false, 'status' => $status, 'error' => mb_substr($message, 0, 400), 'upload_id' => ''];
}

function lead_sync_metrika(string $siteId, ?array $onlyLeadIds = null): array
{
    $site = site_by_id($siteId);
    if (!$site) {
        throw new InvalidArgumentException('Сайт не найден');
    }
    $settings = lead_settings_raw($siteId);
    $counterId = lead_effective_ym_counter($site, $settings);
    $token = $settings['ym_oauth_token'];

    if ($counterId === '') {
        throw new InvalidArgumentException('Укажите номер счётчика Яндекс.Метрики в настройках модуля заявок');
    }
    if ($token === '') {
        throw new InvalidArgumentException('Укажите OAuth-токен Яндекс.Метрики в настройках модуля заявок');
    }

    $sql = "SELECT * FROM leads WHERE site_id = ? AND ym_sync_status IN ('pending', 'error')";
    $params = [$siteId];
    if ($onlyLeadIds !== null && $onlyLeadIds !== []) {
        $placeholders = implode(',', array_fill(0, count($onlyLeadIds), '?'));
        $sql .= " AND id IN ({$placeholders})";
        foreach ($onlyLeadIds as $id) {
            $params[] = (int)$id;
        }
    }
    $sql .= ' ORDER BY created_at ASC LIMIT 500';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = array_map('lead_format_row', $stmt->fetchAll());

    $byClientId = [];
    $byYclid = [];
    $skippedIds = [];

    foreach ($rows as $lead) {
        $goal = $lead['ym_sync_goal'];
        if ($goal === '') {
            if ($lead['status'] === 'qualified') {
                $goal = $settings['ym_qualified_goal'] ?: 'qualified_lead';
                $lead['ym_sync_goal'] = $goal;
            } elseif ($lead['status'] === 'junk' && $settings['ym_junk_goal'] !== '') {
                $goal = $settings['ym_junk_goal'];
                $lead['ym_sync_goal'] = $goal;
            } else {
                continue;
            }
        }
        if ($lead['client_id'] !== '') {
            $byClientId[] = $lead;
        } elseif ($lead['yclid'] !== '') {
            $byYclid[] = $lead;
        } else {
            $skippedIds[] = $lead['id'];
        }
    }

    $pdo = db();
    if ($skippedIds) {
        $in = implode(',', array_fill(0, count($skippedIds), '?'));
        $pdo->prepare("UPDATE leads SET ym_sync_status = 'skipped', ym_sync_error = 'Нет ClientID и yclid' WHERE site_id = ? AND id IN ({$in})")
            ->execute(array_merge([$siteId], $skippedIds));
    }

    $synced = 0;
    $failed = 0;
    $errors = [];
    $uploads = [];

    foreach ([['CLIENT_ID', $byClientId], ['YCLID', $byYclid]] as [$idType, $batch]) {
        if (!$batch) {
            continue;
        }
        $csv = lead_build_metrika_csv($batch, $idType);
        $comment = 'ClickShot Metrika leads ' . date('Y-m-d H:i');
        $res = lead_upload_metrika_batch($counterId, $token, $idType, $csv, $comment);
        $ids = array_map(static fn(array $l): int => (int)$l['id'], $batch);
        $in = implode(',', array_fill(0, count($ids), '?'));

        if ($res['ok']) {
            $synced += count($ids);
            $uploads[] = ['type' => $idType, 'count' => count($ids), 'upload_id' => $res['upload_id']];
            $pdo->prepare("UPDATE leads SET ym_sync_status = 'synced', ym_upload_id = ?, ym_sync_error = '', ym_synced_at = ? WHERE site_id = ? AND id IN ({$in})")
                ->execute(array_merge([$res['upload_id'], time(), $siteId], $ids));
        } else {
            $failed += count($ids);
            $errors[] = $idType . ': ' . $res['error'];
            $pdo->prepare("UPDATE leads SET ym_sync_status = 'error', ym_sync_error = ? WHERE site_id = ? AND id IN ({$in})")
                ->execute(array_merge([$res['error'], $siteId], $ids));
        }
    }

    return [
        'ok' => $failed === 0,
        'synced' => $synced,
        'failed' => $failed,
        'skipped' => count($skippedIds),
        'uploads' => $uploads,
        'errors' => $errors,
    ];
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

function lead_telegram_message_text(array $site, array $lead): string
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

    $fields = is_array($lead['fields']) ? $lead['fields'] : [];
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
    if ($lead['page_url'] !== '') $meta[] = 'Страница: ' . e($lead['page_url']);
    $utm = array_filter([$lead['utm_source'], $lead['utm_medium'], $lead['utm_campaign']], static fn(string $v): bool => $v !== '');
    if ($utm) $meta[] = 'UTM: ' . e(implode(' / ', $utm));
    if ($lead['client_id'] !== '') $meta[] = 'ClientID: <code>' . e($lead['client_id']) . '</code>';
    if ($lead['yclid'] !== '') $meta[] = 'yclid: <code>' . e($lead['yclid']) . '</code>';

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

    return mb_substr(implode("\n", $lines), 0, 4000);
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

function lead_portal_url(array $settings, string $baseUrl = ''): ?string
{
    if (!$settings['client_access_enabled'] || $settings['client_access_token'] === '' || $baseUrl === '') {
        return null;
    }
    return rtrim($baseUrl, '/') . '/leads.php?token=' . rawurlencode($settings['client_access_token']);
}

function lead_notify_telegram(array $site, array $lead, string $baseUrl = ''): void
{
    $settings = lead_settings_raw($site['id']);
    if (!$settings['telegram_enabled'] || $settings['telegram_bot_token'] === '' || $settings['telegram_chat_id'] === '') {
        return;
    }

    $chats = array_values(array_filter(array_map('trim', explode(',', $settings['telegram_chat_id']))));
    if (!$chats) {
        return;
    }

    $text = lead_telegram_message_text($site, $lead);
    $keyboard = lead_telegram_keyboard($lead, lead_portal_url($settings, $baseUrl));

    $savedMsg = false;
    foreach ($chats as $chatId) {
        $res = lead_telegram_api_call($settings['telegram_bot_token'], 'sendMessage', [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
            'reply_markup' => $keyboard,
        ]);
        if (!$savedMsg && ($res['ok'] ?? false) === true && isset($res['result']['message_id'])) {
            db()->prepare('UPDATE leads SET telegram_chat_id = ?, telegram_message_id = ? WHERE site_id = ? AND id = ?')
                ->execute([$chatId, (int)$res['result']['message_id'], $site['id'], (int)$lead['id']]);
            $savedMsg = true;
        }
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
