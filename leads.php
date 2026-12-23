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
    client_password_hash TEXT NOT NULL DEFAULT '',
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
    telegram_message_id INTEGER NOT NULL DEFAULT 0,
    visitor_ip TEXT NOT NULL DEFAULT '',
    ip_subnet TEXT NOT NULL DEFAULT '',
    user_agent TEXT NOT NULL DEFAULT '',
    browser TEXT NOT NULL DEFAULT '',
    os TEXT NOT NULL DEFAULT '',
    device TEXT NOT NULL DEFAULT '',
    language TEXT NOT NULL DEFAULT '',
    timezone TEXT NOT NULL DEFAULT '',
    screen_res TEXT NOT NULL DEFAULT '',
    gpu_renderer TEXT NOT NULL DEFAULT '',
    fingerprint_hash TEXT NOT NULL DEFAULT '',
    time_on_site INTEGER,
    time_on_page INTEGER,
    pages_viewed INTEGER NOT NULL DEFAULT 1,
    is_webdriver INTEGER NOT NULL DEFAULT 0,
    risk_score INTEGER NOT NULL DEFAULT 0,
    risk_flags_json TEXT NOT NULL DEFAULT '[]',
    visitor_json TEXT NOT NULL DEFAULT '{}'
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

CREATE TABLE IF NOT EXISTS lead_auth_budget (
    site_id TEXT PRIMARY KEY,
    minute INTEGER NOT NULL,
    hits INTEGER NOT NULL
);
SQL);

    $existingSettingsCols = array_column($pdo->query('PRAGMA table_info(site_lead_settings)')->fetchAll(), 'name');
    if (!in_array('client_password_hash', $existingSettingsCols, true)) {
        $pdo->exec("ALTER TABLE site_lead_settings ADD COLUMN client_password_hash TEXT NOT NULL DEFAULT ''");
    }

    $existingCols = array_column($pdo->query('PRAGMA table_info(leads)')->fetchAll(), 'name');
    $v5Columns = [
        'visitor_ip' => "TEXT NOT NULL DEFAULT ''",
        'ip_subnet' => "TEXT NOT NULL DEFAULT ''",
        'user_agent' => "TEXT NOT NULL DEFAULT ''",
        'browser' => "TEXT NOT NULL DEFAULT ''",
        'os' => "TEXT NOT NULL DEFAULT ''",
        'device' => "TEXT NOT NULL DEFAULT ''",
        'language' => "TEXT NOT NULL DEFAULT ''",
        'timezone' => "TEXT NOT NULL DEFAULT ''",
        'screen_res' => "TEXT NOT NULL DEFAULT ''",
        'gpu_renderer' => "TEXT NOT NULL DEFAULT ''",
        'fingerprint_hash' => "TEXT NOT NULL DEFAULT ''",
        'time_on_site' => 'INTEGER',
        'time_on_page' => 'INTEGER',
        'pages_viewed' => 'INTEGER NOT NULL DEFAULT 1',
        'is_webdriver' => 'INTEGER NOT NULL DEFAULT 0',
        'risk_score' => 'INTEGER NOT NULL DEFAULT 0',
        'risk_flags_json' => "TEXT NOT NULL DEFAULT '[]'",
        'visitor_json' => "TEXT NOT NULL DEFAULT '{}'",
    ];
    foreach ($v5Columns as $col => $def) {
        if (!in_array($col, $existingCols, true)) {
            $pdo->exec("ALTER TABLE leads ADD COLUMN {$col} {$def}");
        }
    }
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_leads_site_ip ON leads(site_id, visitor_ip, created_at DESC)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_leads_site_subnet ON leads(site_id, ip_subnet)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_leads_site_fp ON leads(site_id, fingerprint_hash, created_at DESC)');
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
        'client_password_hash' => '',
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
        'client_password_hash' => (string)($row['client_password_hash'] ?? ''),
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
        'client_password_configured' => $s['client_password_hash'] !== '',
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

    if (($value['clear_client_password'] ?? false) === true) {
        $settings['client_password_hash'] = '';
    } elseif (array_key_exists('client_password', $value)) {
        $pwd = input_string($value['client_password'], 'client_password', 128);
        if ($pwd !== '') {
            if (mb_strlen($pwd) < 4) {
                $errors[] = 'пароль клиента должен содержать минимум 4 символа';
            } else {
                $settings['client_password_hash'] = password_hash($pwd, PASSWORD_DEFAULT);
            }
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
            client_access_enabled, client_access_token, client_password_hash, webhook_token, capture_selectors, ignore_selectors, updated_at
        ) VALUES(
            :site_id, :enabled, :ym_counter, :ym_oauth_token, :ym_qualified_goal, :ym_junk_goal, :ym_auto_sync,
            :telegram_enabled, :telegram_bot_token, :telegram_chat_id, :telegram_webhook_secret,
            :client_access_enabled, :client_access_token, :client_password_hash, :webhook_token, :capture_selectors, :ignore_selectors, :updated_at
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
            client_password_hash = excluded.client_password_hash,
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
        ':client_password_hash' => $settings['client_password_hash'],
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

const LEAD_CLIENT_COOKIE = 'cs_lead_session';

function lead_client_signing_key(array $settings): string
{
    $secret = (string)(app_config()['dashboard_password'] ?? 'clickshot');
    return hash('sha256', $secret . '|' . $settings['client_access_token'] . '|' . $settings['client_password_hash']);
}

function lead_b64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function lead_b64url_decode(string $data): string
{
    $pad = strlen($data) % 4;
    if ($pad > 0) $data .= str_repeat('=', 4 - $pad);
    $decoded = base64_decode(strtr($data, '-_', '+/'), true);
    return $decoded === false ? '' : $decoded;
}

function lead_client_issue_cookie(string $siteId, array $settings): void
{
    $exp = time() + 30 * 86400;
    $payload = lead_b64url_encode(json_encode(['site' => $siteId, 'exp' => $exp], JSON_THROW_ON_ERROR));
    $sig = hash_hmac('sha256', $payload, lead_client_signing_key($settings));
    $value = $payload . '.' . $sig;
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    setcookie(LEAD_CLIENT_COOKIE, $value, [
        'expires' => $exp,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[LEAD_CLIENT_COOKIE] = $value;
}

function lead_client_clear_cookie(): void
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    setcookie(LEAD_CLIENT_COOKIE, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($_COOKIE[LEAD_CLIENT_COOKIE]);
}

function lead_client_session_site(?string $expectedSiteId = null): ?array
{
    $raw = (string)($_COOKIE[LEAD_CLIENT_COOKIE] ?? '');
    if ($raw === '' || !str_contains($raw, '.')) {
        return null;
    }
    [$payloadB64, $sig] = explode('.', $raw, 2);
    if ($payloadB64 === '' || !preg_match('/^[a-f0-9]{64}$/', $sig)) {
        return null;
    }
    $decoded = json_decode(lead_b64url_decode($payloadB64), true);
    if (!is_array($decoded)) {
        return null;
    }
    $siteId = clean_site_id($decoded['site'] ?? '');
    $exp = (int)($decoded['exp'] ?? 0);
    if ($siteId === '' || $exp < time()) {
        return null;
    }
    if ($expectedSiteId !== null && $expectedSiteId !== '' && $siteId !== $expectedSiteId) {
        return null;
    }
    $site = site_by_id($siteId);
    if (!$site) {
        return null;
    }
    $settings = lead_settings_raw($siteId);
    if (!$settings['client_access_enabled'] || $settings['client_access_token'] === '') {
        return null;
    }
    $expectedSig = hash_hmac('sha256', $payloadB64, lead_client_signing_key($settings));
    if (!hash_equals($expectedSig, $sig)) {
        return null;
    }
    return $site;
}

function lead_client_verify_password(string $siteId, string $password): bool
{
    $pdo = db();
    $nowMin = intdiv(time(), 60);
    $pdo->prepare('INSERT INTO lead_auth_budget(site_id,minute,hits) VALUES(?,?,1)
        ON CONFLICT(site_id) DO UPDATE SET minute=excluded.minute,
        hits=CASE WHEN minute=excluded.minute THEN hits+1 ELSE 1 END')->execute([$siteId, $nowMin]);
    $hitsStmt = $pdo->prepare('SELECT hits FROM lead_auth_budget WHERE site_id=?');
    $hitsStmt->execute([$siteId]);
    if ((int)$hitsStmt->fetchColumn() > 10) {
        throw new OverflowException();
    }

    $settings = lead_settings_raw($siteId);
    if (!$settings['client_access_enabled'] || $settings['client_password_hash'] === '') {
        return false;
    }
    return password_verify($password, $settings['client_password_hash']);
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

function lead_request_ip(): string
{
    $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    $isPrivateProxy = $remote !== '' && filter_var($remote, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;

    $candidates = [];
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        $candidates[] = trim((string)$_SERVER['HTTP_CF_CONNECTING_IP']);
    }
    if ($isPrivateProxy) {
        if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
            $candidates[] = trim((string)$_SERVER['HTTP_X_REAL_IP']);
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            foreach (explode(',', (string)$_SERVER['HTTP_X_FORWARDED_FOR']) as $part) {
                $candidates[] = trim($part);
            }
        }
    }
    if ($remote !== '') {
        $candidates[] = $remote;
    }

    foreach ($candidates as $ip) {
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            return $ip;
        }
    }
    return '';
}

function lead_ip_subnet(string $ip): string
{
    if ($ip === '') {
        return '';
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
        $parts = explode('.', $ip);
        return $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
    }
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
        $packed = @inet_pton($ip);
        if ($packed !== false && strlen($packed) === 16) {
            $prefix = substr($packed, 0, 8) . str_repeat("\0", 8);
            $net = @inet_ntop($prefix);
            if ($net !== false) {
                return $net . '/64';
            }
        }
    }
    return '';
}

function lead_parse_ua_detailed(string $ua): array
{
    $browser = 'Другой';
    if (preg_match('/YaBrowser\/(\d+)/i', $ua, $m)) {
        $browser = 'Яндекс Браузер ' . $m[1];
    } elseif (preg_match('/Edg(?:e|A|iOS)?\/(\d+)/i', $ua, $m)) {
        $browser = 'Edge ' . $m[1];
    } elseif (preg_match('/(?:OPR|Opera|OPiOS)\/(\d+)/i', $ua, $m)) {
        $browser = 'Opera ' . $m[1];
    } elseif (preg_match('/SamsungBrowser\/(\d+)/i', $ua, $m)) {
        $browser = 'Samsung Browser ' . $m[1];
    } elseif (preg_match('/HeadlessChrome\/(\d+)/i', $ua, $m)) {
        $browser = 'HeadlessChrome ' . $m[1];
    } elseif (preg_match('/(?:Firefox|FxiOS)\/(\d+)/i', $ua, $m)) {
        $browser = 'Firefox ' . $m[1];
    } elseif (preg_match('/(?:Chrome|CriOS)\/(\d+)/i', $ua, $m)) {
        $browser = 'Chrome ' . $m[1];
    } elseif (preg_match('/Version\/(\d+).*Safari\//i', $ua, $m)) {
        $browser = 'Safari ' . $m[1];
    } elseif (preg_match('/Safari\//i', $ua)) {
        $browser = 'Safari';
    }

    $os = 'Другая';
    if (preg_match('/Android\s*(\d+(?:\.\d+)?)/i', $ua, $m)) {
        $os = 'Android ' . $m[1];
    } elseif (preg_match('/Android/i', $ua)) {
        $os = 'Android';
    } elseif (preg_match('/(?:iPhone|iPad|iPod).*OS\s*(\d+)[_.](\d+)/i', $ua, $m)) {
        $os = 'iOS ' . $m[1] . '.' . $m[2];
    } elseif (preg_match('/iPhone|iPad|iPod/i', $ua)) {
        $os = 'iOS';
    } elseif (preg_match('/Windows NT 10\.0/i', $ua)) {
        $os = 'Windows 10/11';
    } elseif (preg_match('/Windows NT 6\.3/i', $ua)) {
        $os = 'Windows 8.1';
    } elseif (preg_match('/Windows NT 6\.1/i', $ua)) {
        $os = 'Windows 7';
    } elseif (preg_match('/Windows/i', $ua)) {
        $os = 'Windows';
    } elseif (preg_match('/Mac OS X (\d+)[_.](\d+)/i', $ua, $m)) {
        $os = 'macOS ' . $m[1] . '.' . $m[2];
    } elseif (preg_match('/Mac OS X|Macintosh/i', $ua)) {
        $os = 'macOS';
    } elseif (preg_match('/Linux/i', $ua)) {
        $os = 'Linux';
    }

    $device = 'Компьютер';
    if (preg_match('/iPad|Tablet|PlayBook|Silk\//i', $ua)
        || (preg_match('/Android/i', $ua) && !preg_match('/Mobile/i', $ua))) {
        $device = 'Планшет';
    } elseif (preg_match('/Mobi|iPhone|iPod|Android/i', $ua)) {
        $device = 'Смартфон';
    }

    return compact('browser', 'os', 'device');
}

function lead_int_or_null(mixed $v, int $min = 0, int $max = 8640000): ?int
{
    if ($v === null || $v === '' || !is_numeric($v)) {
        return null;
    }
    $n = (int)round((float)$v);
    if ($n < $min) return $min;
    if ($n > $max) return $max;
    return $n;
}

function lead_collect_visitor_info(array $input, bool $fromBrowser = true): array
{
    $raw = is_array($input['visitor'] ?? null) ? $input['visitor'] : [];
    $ip = $fromBrowser ? lead_request_ip() : lead_clean_text($raw['ip'] ?? ($input['visitor_ip'] ?? ''), 64);
    if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP) === false) {
        $ip = '';
    }
    $subnet = lead_ip_subnet($ip);

    $ua = $fromBrowser
        ? lead_clean_text((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 600)
        : lead_clean_text($raw['user_agent'] ?? ($input['user_agent'] ?? ''), 600);
    $parsedUa = $ua !== '' ? lead_parse_ua_detailed($ua) : ['browser' => '', 'os' => '', 'device' => ''];

    $acceptLang = $fromBrowser ? lead_clean_text((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''), 200) : '';
    $language = lead_clean_text($raw['language'] ?? '', 40);
    if ($language === '' && $acceptLang !== '') {
        $language = lead_clean_text(explode(',', $acceptLang)[0] ?? '', 40);
        $language = lead_clean_text(explode(';', $language)[0] ?? '', 40);
    }

    $languages = [];
    if (is_array($raw['languages'] ?? null)) {
        foreach (array_slice($raw['languages'], 0, 8) as $lang) {
            $clean = lead_clean_text($lang, 32);
            if ($clean !== '') $languages[] = $clean;
        }
    }

    $timezone = lead_clean_text($raw['timezone'] ?? '', 80);
    $tzOffset = lead_int_or_null($raw['tz_offset'] ?? null, -900, 900);
    $screenW = lead_int_or_null($raw['screen_w'] ?? null, 0, 20000);
    $screenH = lead_int_or_null($raw['screen_h'] ?? null, 0, 20000);
    $screenRes = ($screenW && $screenH) ? ($screenW . 'x' . $screenH) : lead_clean_text($raw['screen_res'] ?? '', 32);
    $viewportW = lead_int_or_null($raw['viewport_w'] ?? null, 0, 20000);
    $viewportH = lead_int_or_null($raw['viewport_h'] ?? null, 0, 20000);
    $dpr = is_numeric($raw['dpr'] ?? null) ? round(max(0.25, min(8.0, (float)$raw['dpr'])), 2) : null;
    $colorDepth = lead_int_or_null($raw['color_depth'] ?? null, 0, 64);

    $platform = lead_clean_text($raw['platform'] ?? '', 80);
    $cpuCores = lead_int_or_null($raw['cpu_cores'] ?? null, 0, 256);
    $ramGb = is_numeric($raw['ram_gb'] ?? null) ? round(max(0, min(512, (float)$raw['ram_gb'])), 1) : null;
    $touchPoints = lead_int_or_null($raw['touch_points'] ?? null, 0, 64);
    $pluginsCount = lead_int_or_null($raw['plugins_count'] ?? null, 0, 200);
    $cookieEnabled = array_key_exists('cookie_enabled', $raw) ? (bool)$raw['cookie_enabled'] : null;
    $doNotTrack = lead_clean_text($raw['do_not_track'] ?? '', 16);
    $isWebdriver = !empty($raw['webdriver']) ? 1 : 0;

    $gpuVendor = lead_clean_text($raw['gpu_vendor'] ?? '', 160);
    $gpuRenderer = lead_clean_text($raw['gpu_renderer'] ?? '', 240);

    $connectionType = lead_clean_text($raw['connection_type'] ?? '', 32);
    $connectionRtt = lead_int_or_null($raw['connection_rtt'] ?? null, 0, 60000);
    $connectionDownlink = is_numeric($raw['connection_downlink'] ?? null) ? round(max(0, min(10000, (float)$raw['connection_downlink'])), 2) : null;

    $timeOnSite = lead_int_or_null($raw['time_on_site'] ?? null, 0, 864000);
    $timeOnPage = lead_int_or_null($raw['time_on_page'] ?? null, 0, 864000);
    $pagesViewed = max(1, (int)(lead_int_or_null($raw['pages_viewed'] ?? 1, 1, 1000) ?? 1));
    $landingUrl = lead_clean_text($raw['landing_url'] ?? '', 2048);

    $mouseMoves = lead_int_or_null($raw['mouse_moves'] ?? null, 0, 1000000);
    $scrollEvents = lead_int_or_null($raw['scroll_events'] ?? null, 0, 1000000);
    $maxScrollPct = lead_int_or_null($raw['max_scroll_pct'] ?? null, 0, 100);
    $keyStrokes = lead_int_or_null($raw['key_strokes'] ?? null, 0, 1000000);
    $touchEvents = lead_int_or_null($raw['touch_events'] ?? null, 0, 1000000);
    $slideCookiePassed = array_key_exists('slide_cookie_passed', $raw) ? (bool)$raw['slide_cookie_passed'] : null;

    $secChUa = $fromBrowser ? lead_clean_text((string)($_SERVER['HTTP_SEC_CH_UA'] ?? ''), 300) : '';
    $secChPlatform = $fromBrowser ? lead_clean_text((string)($_SERVER['HTTP_SEC_CH_UA_PLATFORM'] ?? ''), 80) : '';
    $secChMobile = $fromBrowser ? lead_clean_text((string)($_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? ''), 16) : '';
    $cfCountry = $fromBrowser ? lead_clean_text((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''), 8) : '';

    // Build a compact deterministic environment fingerprint to catch repeat bots across rotating IPs.
    $fpComponents = [
        $parsedUa['browser'],
        $parsedUa['os'],
        $screenRes,
        (string)($dpr ?? ''),
        $timezone,
        $language,
        $platform,
        (string)($cpuCores ?? ''),
        (string)($ramGb ?? ''),
        (string)($touchPoints ?? ''),
        $gpuRenderer,
    ];
    $hasFpSignal = implode('', $fpComponents) !== '';
    $fingerprintHash = $hasFpSignal ? substr(hash('sha256', implode('|', $fpComponents)), 0, 12) : '';

    $visitorData = array_filter([
        'ip' => $ip,
        'ip_subnet' => $subnet,
        'cf_country' => $cfCountry,
        'user_agent' => $ua,
        'browser' => $parsedUa['browser'],
        'os' => $parsedUa['os'],
        'device' => $parsedUa['device'],
        'language' => $language,
        'languages' => $languages,
        'accept_language' => $acceptLang,
        'timezone' => $timezone,
        'tz_offset' => $tzOffset,
        'screen_res' => $screenRes,
        'viewport' => ($viewportW && $viewportH) ? ($viewportW . 'x' . $viewportH) : '',
        'dpr' => $dpr,
        'color_depth' => $colorDepth,
        'platform' => $platform,
        'cpu_cores' => $cpuCores,
        'ram_gb' => $ramGb,
        'touch_points' => $touchPoints,
        'plugins_count' => $pluginsCount,
        'cookie_enabled' => $cookieEnabled,
        'do_not_track' => $doNotTrack,
        'webdriver' => (bool)$isWebdriver,
        'gpu_vendor' => $gpuVendor,
        'gpu_renderer' => $gpuRenderer,
        'connection_type' => $connectionType,
        'connection_rtt' => $connectionRtt,
        'connection_downlink' => $connectionDownlink,
        'time_on_site' => $timeOnSite,
        'time_on_page' => $timeOnPage,
        'pages_viewed' => $pagesViewed,
        'landing_url' => $landingUrl,
        'mouse_moves' => $mouseMoves,
        'scroll_events' => $scrollEvents,
        'max_scroll_pct' => $maxScrollPct,
        'key_strokes' => $keyStrokes,
        'touch_events' => $touchEvents,
        'slide_cookie_passed' => $slideCookiePassed,
        'sec_ch_ua' => $secChUa,
        'sec_ch_platform' => $secChPlatform,
        'sec_ch_mobile' => $secChMobile,
        'fingerprint' => $fingerprintHash,
    ], static fn($v): bool => $v !== '' && $v !== null && $v !== []);

    return [
        'visitor_ip' => $ip,
        'ip_subnet' => $subnet,
        'user_agent' => $ua,
        'browser' => $parsedUa['browser'],
        'os' => $parsedUa['os'],
        'device' => $parsedUa['device'],
        'language' => $language,
        'timezone' => $timezone,
        'screen_res' => $screenRes,
        'gpu_renderer' => $gpuRenderer,
        'fingerprint_hash' => $fingerprintHash,
        'time_on_site' => $timeOnSite,
        'time_on_page' => $timeOnPage,
        'pages_viewed' => $pagesViewed,
        'is_webdriver' => $isWebdriver,
        'visitor_data' => $visitorData,
    ];
}

function lead_compute_risk_signals(PDO $pdo, string $siteId, array $info, string $clientId, string $yclid, int $now): array
{
    $flags = [];
    $score = 0;
    $v = $info['visitor_data'];

    if ($info['is_webdriver'] === 1 || preg_match('/HeadlessChrome|PhantomJS|Playwright|Puppeteer|Selenium/i', $info['user_agent'])) {
        $flags[] = 'webdriver';
        $score += 45;
    }

    if ($info['gpu_renderer'] !== '' && preg_match('/SwiftShader|llvmpipe|Mesa OffScreen|Software Rasterizer|Basic Render Driver/i', $info['gpu_renderer'])) {
        $flags[] = 'headless_gpu';
        $score += 35;
    }

    if ($info['time_on_page'] !== null && $info['time_on_page'] <= 2) {
        $flags[] = 'instant_submit';
        $score += 25;
    }

    $hasInteractionTelemetry = array_key_exists('mouse_moves', $v) || array_key_exists('touch_events', $v) || array_key_exists('key_strokes', $v);
    if ($hasInteractionTelemetry) {
        $moves = (int)($v['mouse_moves'] ?? 0);
        $touches = (int)($v['touch_events'] ?? 0);
        $scrolls = (int)($v['scroll_events'] ?? 0);
        $keys = (int)($v['key_strokes'] ?? 0);
        if ($moves === 0 && $touches === 0 && $scrolls === 0 && $keys === 0) {
            $flags[] = 'no_interaction';
            $score += 30;
        } elseif ($keys === 0) {
            $flags[] = 'zero_keystrokes';
            $score += 15;
        }
    }

    if ($info['device'] === 'Смартфон' && array_key_exists('touch_points', $v) && (int)$v['touch_points'] === 0) {
        $flags[] = 'fake_mobile';
        $score += 25;
    }

    if ($info['visitor_ip'] !== '') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM leads WHERE site_id = ? AND visitor_ip = ? AND created_at >= ?');
        $stmt->execute([$siteId, $info['visitor_ip'], $now - 7 * 86400]);
        if ((int)$stmt->fetchColumn() >= 1) {
            $flags[] = 'repeat_ip';
            $score += 20;
        }
    }

    if ($info['fingerprint_hash'] !== '') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM leads WHERE site_id = ? AND fingerprint_hash = ? AND created_at >= ?');
        $stmt->execute([$siteId, $info['fingerprint_hash'], $now - 7 * 86400]);
        if ((int)$stmt->fetchColumn() >= 1) {
            $flags[] = 'repeat_fingerprint';
            $score += 20;
        }
    }

    if ($clientId === '' && $yclid === '' && $info['time_on_site'] !== null && $info['time_on_site'] < 5) {
        $flags[] = 'no_metrika_fast';
        $score += 10;
    }

    return [
        'score' => min(100, $score),
        'flags' => array_values(array_unique($flags)),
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
    $visitorInfo = lead_collect_visitor_info($input, $sourceType !== 'webhook');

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

        $risk = lead_compute_risk_signals($pdo, $siteId, $visitorInfo, $clientId, $yclid, $now);
        $riskFlagsJson = json_encode($risk['flags'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $visitorJson = json_encode($visitorInfo['visitor_data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $stmt = $pdo->prepare(
            'INSERT INTO leads(
                site_id, created_at, status, comment, client_id, yclid, page_url, referrer, form_name, source_type,
                utm_source, utm_medium, utm_campaign, utm_content, utm_term,
                contact_name, contact_phone, contact_email, fields_json, dedup_hash,
                visitor_ip, ip_subnet, user_agent, browser, os, device, language, timezone,
                screen_res, gpu_renderer, fingerprint_hash, time_on_site, time_on_page, pages_viewed,
                is_webdriver, risk_score, risk_flags_json, visitor_json
            ) VALUES(
                :site_id, :created_at, \'new\', \'\', :client_id, :yclid, :page_url, :referrer, :form_name, :source_type,
                :utm_source, :utm_medium, :utm_campaign, :utm_content, :utm_term,
                :contact_name, :contact_phone, :contact_email, :fields_json, :dedup_hash,
                :visitor_ip, :ip_subnet, :user_agent, :browser, :os, :device, :language, :timezone,
                :screen_res, :gpu_renderer, :fingerprint_hash, :time_on_site, :time_on_page, :pages_viewed,
                :is_webdriver, :risk_score, :risk_flags_json, :visitor_json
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
            ':visitor_ip' => $visitorInfo['visitor_ip'],
            ':ip_subnet' => $visitorInfo['ip_subnet'],
            ':user_agent' => $visitorInfo['user_agent'],
            ':browser' => $visitorInfo['browser'],
            ':os' => $visitorInfo['os'],
            ':device' => $visitorInfo['device'],
            ':language' => $visitorInfo['language'],
            ':timezone' => $visitorInfo['timezone'],
            ':screen_res' => $visitorInfo['screen_res'],
            ':gpu_renderer' => $visitorInfo['gpu_renderer'],
            ':fingerprint_hash' => $visitorInfo['fingerprint_hash'],
            ':time_on_site' => $visitorInfo['time_on_site'],
            ':time_on_page' => $visitorInfo['time_on_page'],
            ':pages_viewed' => $visitorInfo['pages_viewed'],
            ':is_webdriver' => $visitorInfo['is_webdriver'],
            ':risk_score' => $risk['score'],
            ':risk_flags_json' => $riskFlagsJson,
            ':visitor_json' => $visitorJson,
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
    $riskFlags = json_decode((string)($row['risk_flags_json'] ?? '[]'), true);
    if (!is_array($riskFlags)) {
        $riskFlags = [];
    }
    $visitor = json_decode((string)($row['visitor_json'] ?? '{}'), true);
    if (!is_array($visitor)) {
        $visitor = [];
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
        'visitor_ip' => (string)($row['visitor_ip'] ?? ''),
        'ip_subnet' => (string)($row['ip_subnet'] ?? ''),
        'user_agent' => (string)($row['user_agent'] ?? ''),
        'browser' => (string)($row['browser'] ?? ''),
        'os' => (string)($row['os'] ?? ''),
        'device' => (string)($row['device'] ?? ''),
        'language' => (string)($row['language'] ?? ''),
        'timezone' => (string)($row['timezone'] ?? ''),
        'screen_res' => (string)($row['screen_res'] ?? ''),
        'gpu_renderer' => (string)($row['gpu_renderer'] ?? ''),
        'fingerprint_hash' => (string)($row['fingerprint_hash'] ?? ''),
        'time_on_site' => $row['time_on_site'] !== null ? (int)$row['time_on_site'] : null,
        'time_on_page' => $row['time_on_page'] !== null ? (int)$row['time_on_page'] : null,
        'pages_viewed' => (int)($row['pages_viewed'] ?? 1),
        'is_webdriver' => (bool)($row['is_webdriver'] ?? false),
        'risk_score' => (int)($row['risk_score'] ?? 0),
        'risk_flags' => $riskFlags,
        'visitor' => $visitor,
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

    $filterField = (string)($filters['filter_field'] ?? '');
    $filterValue = trim((string)($filters['filter_value'] ?? ''));
    $exactColumnMap = [
        'ip' => 'visitor_ip',
        'subnet' => 'ip_subnet',
        'fingerprint' => 'fingerprint_hash',
        'browser' => 'browser',
        'os' => 'os',
        'device' => 'device',
        'screen' => 'screen_res',
        'timezone' => 'timezone',
        'language' => 'language',
        'gpu' => 'gpu_renderer',
        'utm_source' => 'utm_source',
        'utm_campaign' => 'utm_campaign',
    ];
    if ($filterValue !== '' && isset($exactColumnMap[$filterField])) {
        $col = $exactColumnMap[$filterField];
        $where[] = "{$col} = :fval";
        $params[':fval'] = $filterValue;
    } elseif ($filterField === 'risk_flag' && $filterValue !== '') {
        $where[] = 'risk_flags_json LIKE :rflag';
        $params[':rflag'] = '%"' . $filterValue . '"%';
    } elseif ($filterField === 'page' && $filterValue !== '') {
        $where[] = 'page_url LIKE :fpage';
        $params[':fpage'] = '%' . $filterValue . '%';
    } elseif ($filterField === 'utm' && $filterValue !== '') {
        $parts = array_map('trim', explode(' / ', $filterValue));
        if (!empty($parts[0]) && $parts[0] !== '(нет)') {
            $where[] = 'utm_source = :futm_s';
            $params[':futm_s'] = $parts[0];
        }
        if (isset($parts[1]) && $parts[1] !== '' && $parts[1] !== '(нет)') {
            $where[] = 'utm_campaign = :futm_c';
            $params[':futm_c'] = $parts[1];
        }
    }

    $search = trim((string)($filters['q'] ?? ''));
    if ($search !== '') {
        $where[] = '(contact_name LIKE :q OR contact_phone LIKE :q OR contact_email LIKE :q OR comment LIKE :q OR fields_json LIKE :q OR client_id LIKE :q OR yclid LIKE :q OR page_url LIKE :q OR form_name LIKE :q OR visitor_ip LIKE :q OR ip_subnet LIKE :q OR browser LIKE :q OR os LIKE :q OR gpu_renderer LIKE :q OR fingerprint_hash LIKE :q OR timezone LIKE :q OR visitor_json LIKE :q)';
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

function leads_patterns(string $siteId, string $scope = 'all'): array
{
    if (!in_array($scope, ['all', 'junk', 'qualified', 'new'], true)) {
        $scope = 'all';
    }
    $stmt = db()->prepare(
        'SELECT status, created_at, client_id, yclid, page_url, utm_source, utm_campaign,
                visitor_ip, ip_subnet, browser, os, device, language, timezone, screen_res,
                gpu_renderer, fingerprint_hash, time_on_site, time_on_page, pages_viewed,
                is_webdriver, risk_score, risk_flags_json, visitor_json
         FROM leads WHERE site_id = ? ORDER BY created_at DESC LIMIT 5000'
    );
    $stmt->execute([$siteId]);
    $allRows = $stmt->fetchAll();

    $dims = [
        'ip' => [],
        'subnet' => [],
        'fingerprint' => [],
        'browser' => [],
        'os' => [],
        'device' => [],
        'gpu' => [],
        'screen' => [],
        'timezone' => [],
        'language' => [],
        'utm' => [],
        'page' => [],
        'risk_flag' => [],
    ];
    $hours = [];
    for ($h = 0; $h < 24; $h++) {
        $hours[$h] = ['hour' => $h, 'all' => 0, 'junk' => 0, 'qualified' => 0, 'new' => 0];
    }

    $emptyStats = static fn(): array => [
        'count' => 0,
        'time_on_site_sum' => 0, 'time_on_site_n' => 0,
        'time_on_page_sum' => 0, 'time_on_page_n' => 0,
        'key_strokes_sum' => 0, 'key_strokes_n' => 0,
        'mouse_moves_sum' => 0, 'mouse_moves_n' => 0,
        'webdriver_n' => 0,
        'with_ids_n' => 0,
        'high_risk_n' => 0,
    ];
    $behaviorRaw = [
        'all' => $emptyStats(),
        'qualified' => $emptyStats(),
        'junk' => $emptyStats(),
    ];

    $bump = static function (array &$bucket, string $key, string $status, bool $inScope): void {
        if ($key === '') return;
        if (!isset($bucket[$key])) {
            $bucket[$key] = ['value' => $key, 'scope_count' => 0, 'total' => 0, 'junk' => 0, 'qualified' => 0, 'new' => 0];
        }
        $bucket[$key]['total']++;
        if (isset($bucket[$key][$status])) {
            $bucket[$key][$status]++;
        }
        if ($inScope) {
            $bucket[$key]['scope_count']++;
        }
    };

    $scopeCount = 0;
    foreach ($allRows as $row) {
        $st = (string)$row['status'];
        $inScope = ($scope === 'all') || ($st === $scope);
        if ($inScope) {
            $scopeCount++;
        }

        $h = (int)date('G', (int)$row['created_at']);
        if (isset($hours[$h])) {
            $hours[$h]['all']++;
            if (isset($hours[$h][$st])) {
                $hours[$h][$st]++;
            }
        }

        $pagePath = '';
        if ($row['page_url'] !== '') {
            $p = parse_url((string)$row['page_url'], PHP_URL_PATH);
            $pagePath = is_string($p) && $p !== '' ? $p : (string)$row['page_url'];
        }
        $utmLabel = ($row['utm_source'] !== '' || $row['utm_campaign'] !== '')
            ? (($row['utm_source'] ?: '(нет)') . ' / ' . ($row['utm_campaign'] ?: '(нет)'))
            : '';

        $bump($dims['ip'], (string)$row['visitor_ip'], $st, $inScope);
        $bump($dims['subnet'], (string)$row['ip_subnet'], $st, $inScope);
        $bump($dims['fingerprint'], (string)$row['fingerprint_hash'], $st, $inScope);
        $bump($dims['browser'], (string)$row['browser'], $st, $inScope);
        $bump($dims['os'], (string)$row['os'], $st, $inScope);
        $bump($dims['device'], (string)$row['device'], $st, $inScope);
        $bump($dims['gpu'], (string)$row['gpu_renderer'], $st, $inScope);
        $bump($dims['screen'], (string)$row['screen_res'], $st, $inScope);
        $bump($dims['timezone'], (string)$row['timezone'], $st, $inScope);
        $bump($dims['language'], (string)$row['language'], $st, $inScope);
        $bump($dims['utm'], $utmLabel, $st, $inScope);
        $bump($dims['page'], $pagePath, $st, $inScope);

        $flags = json_decode((string)($row['risk_flags_json'] ?? '[]'), true);
        if (is_array($flags)) {
            foreach ($flags as $flag) {
                if (is_string($flag) && $flag !== '') {
                    $bump($dims['risk_flag'], $flag, $st, $inScope);
                }
            }
        }

        $v = json_decode((string)($row['visitor_json'] ?? '{}'), true);
        if (!is_array($v)) $v = [];
        $targets = ['all'];
        if ($st === 'qualified' || $st === 'junk') {
            $targets[] = $st;
        }
        foreach ($targets as $t) {
            $behaviorRaw[$t]['count']++;
            if ($row['time_on_site'] !== null) {
                $behaviorRaw[$t]['time_on_site_sum'] += (int)$row['time_on_site'];
                $behaviorRaw[$t]['time_on_site_n']++;
            }
            if ($row['time_on_page'] !== null) {
                $behaviorRaw[$t]['time_on_page_sum'] += (int)$row['time_on_page'];
                $behaviorRaw[$t]['time_on_page_n']++;
            }
            if (isset($v['key_strokes']) && is_numeric($v['key_strokes'])) {
                $behaviorRaw[$t]['key_strokes_sum'] += (int)$v['key_strokes'];
                $behaviorRaw[$t]['key_strokes_n']++;
            }
            if (isset($v['mouse_moves']) && is_numeric($v['mouse_moves'])) {
                $behaviorRaw[$t]['mouse_moves_sum'] += (int)$v['mouse_moves'];
                $behaviorRaw[$t]['mouse_moves_n']++;
            }
            if (!empty($row['is_webdriver'])) {
                $behaviorRaw[$t]['webdriver_n']++;
            }
            if ($row['client_id'] !== '' || $row['yclid'] !== '') {
                $behaviorRaw[$t]['with_ids_n']++;
            }
            if ((int)$row['risk_score'] >= 40) {
                $behaviorRaw[$t]['high_risk_n']++;
            }
        }
    }

    $finalizeDim = static function (array $bucket, int $denom, int $limit = 10): array {
        $items = array_values(array_filter($bucket, static fn(array $r): bool => $r['scope_count'] > 0));
        usort($items, static function (array $a, array $b): int {
            if ($b['scope_count'] !== $a['scope_count']) {
                return $b['scope_count'] <=> $a['scope_count'];
            }
            return $b['junk'] <=> $a['junk'];
        });
        $items = array_slice($items, 0, $limit);
        return array_map(static function (array $r) use ($denom): array {
            $rated = $r['junk'] + $r['qualified'];
            $r['share_pct'] = $denom > 0 ? round(($r['scope_count'] / $denom) * 100, 1) : 0.0;
            $r['junk_rate'] = $rated > 0 ? round(($r['junk'] / $rated) * 100, 1) : null;
            return $r;
        }, $items);
    };

    $finalizeBehavior = static function (array $b): array {
        $c = max(0, (int)$b['count']);
        return [
            'count' => $c,
            'avg_time_on_site' => $b['time_on_site_n'] > 0 ? round($b['time_on_site_sum'] / $b['time_on_site_n'], 1) : null,
            'avg_time_on_page' => $b['time_on_page_n'] > 0 ? round($b['time_on_page_sum'] / $b['time_on_page_n'], 1) : null,
            'avg_key_strokes' => $b['key_strokes_n'] > 0 ? round($b['key_strokes_sum'] / $b['key_strokes_n'], 1) : null,
            'avg_mouse_moves' => $b['mouse_moves_n'] > 0 ? round($b['mouse_moves_sum'] / $b['mouse_moves_n'], 1) : null,
            'webdriver_pct' => $c > 0 ? round(($b['webdriver_n'] / $c) * 100, 1) : 0.0,
            'with_ids_pct' => $c > 0 ? round(($b['with_ids_n'] / $c) * 100, 1) : 0.0,
            'high_risk_pct' => $c > 0 ? round(($b['high_risk_n'] / $c) * 100, 1) : 0.0,
        ];
    };

    $dimensions = [];
    foreach ($dims as $dimName => $bucket) {
        $dimensions[$dimName] = $finalizeDim($bucket, $scopeCount, 10);
    }

    return [
        'scope' => $scope,
        'scope_count' => $scopeCount,
        'total_analyzed' => count($allRows),
        'behavior' => [
            'all' => $finalizeBehavior($behaviorRaw['all']),
            'qualified' => $finalizeBehavior($behaviorRaw['qualified']),
            'junk' => $finalizeBehavior($behaviorRaw['junk']),
        ],
        'hours' => array_values($hours),
        'dimensions' => $dimensions,
    ];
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

function lead_check_metrika_token(string $siteId): array
{
    $site = site_by_id($siteId);
    if (!$site) {
        throw new InvalidArgumentException('Сайт не найден');
    }
    $settings = lead_settings_raw($siteId);
    $counterId = lead_effective_ym_counter($site, $settings);
    $token = $settings['ym_oauth_token'];
    if ($counterId === '') {
        throw new InvalidArgumentException('Укажите и сохраните номер счётчика Яндекс.Метрики');
    }
    if ($token === '') {
        throw new InvalidArgumentException('Сначала сохраните OAuth-токен Яндекс.Метрики');
    }

    $url = lead_metrika_api_base() . '/management/v1/counter/' . rawurlencode($counterId) . '?field=goals';
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_HTTPHEADER => ['Authorization: OAuth ' . $token],
    ]);
    $body = curl_exec($curl);
    $curlError = curl_error($curl);
    $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    if ($body === false) {
        return ['ok' => false, 'error' => 'Ошибка сети: ' . $curlError];
    }
    $decoded = json_decode($body, true);
    if ($status < 200 || $status >= 300 || !is_array($decoded) || !isset($decoded['counter'])) {
        $msg = (string)($decoded['message'] ?? $decoded['errors'][0]['message'] ?? ('HTTP ' . $status));
        return ['ok' => false, 'error' => 'Яндекс.Метрика: ' . mb_substr($msg, 0, 300)];
    }

    $counter = $decoded['counter'];
    $goalName = $settings['ym_qualified_goal'] ?: 'qualified_lead';
    $hasGoal = false;
    foreach (($counter['goals'] ?? []) as $g) {
        if (!is_array($g)) continue;
        foreach (($g['conditions'] ?? []) as $cond) {
            if (($cond['url'] ?? '') === $goalName) {
                $hasGoal = true;
                break 2;
            }
        }
    }

    return [
        'ok' => true,
        'counter_id' => (string)($counter['id'] ?? $counterId),
        'counter_name' => (string)($counter['name'] ?? $counter['site'] ?? ''),
        'goal_name' => $goalName,
        'goal_found' => $hasGoal,
    ];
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
    $techParts = array_filter([
        $lead['visitor_ip'] ?? '',
        $lead['browser'] ?? '',
        $lead['os'] ?? '',
        $lead['device'] ?? '',
        $lead['timezone'] ?? '',
    ], static fn(string $v): bool => $v !== '');
    if ($techParts) $meta[] = 'Посетитель: ' . e(implode(' · ', $techParts));
    if (($lead['risk_score'] ?? 0) >= 35 && !empty($lead['risk_flags'])) {
        $meta[] = '⚠️ Подозрительные признаки (' . (int)$lead['risk_score'] . '/100): ' . e(implode(', ', $lead['risk_flags']));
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
    $keyboard = lead_telegram_keyboard($lead, lead_portal_url($settings, $baseUrl, (string)$site['id']));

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
