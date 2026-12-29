<?php
declare(strict_types=1);

// Consent evidence is deliberately separate from anonymous analytics.
function migrate_consent(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS site_consent_settings (
    site_id TEXT PRIMARY KEY,
    settings_json TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS consent_documents (
    site_id TEXT NOT NULL,
    document_hash TEXT NOT NULL,
    version INTEGER NOT NULL,
    document_json TEXT NOT NULL,
    created_at INTEGER NOT NULL,
    PRIMARY KEY (site_id, document_hash)
);
CREATE TABLE IF NOT EXISTS consent_receipts (
    site_id TEXT NOT NULL,
    receipt TEXT PRIMARY KEY,
    document_hash TEXT NOT NULL,
    version INTEGER NOT NULL,
    decision TEXT NOT NULL CHECK(decision IN ('granted','denied','withdrawn')),
    method TEXT NOT NULL,
    created_at INTEGER NOT NULL,
    expires_at INTEGER NOT NULL,
    revoked_at INTEGER,
    previous_receipt TEXT
);
CREATE INDEX IF NOT EXISTS idx_consent_receipts_time ON consent_receipts(created_at);
CREATE INDEX IF NOT EXISTS idx_consent_documents_time ON consent_documents(created_at);
CREATE INDEX IF NOT EXISTS idx_consent_receipts_site_time ON consent_receipts(site_id, created_at);
CREATE TABLE IF NOT EXISTS consent_budget (
    site_id TEXT PRIMARY KEY,
    minute INTEGER NOT NULL,
    hits INTEGER NOT NULL
);
SQL);
    if (!in_array('lead_key', array_column($pdo->query('PRAGMA table_info(consent_receipts)')->fetchAll(), 'name'), true)) {
        $pdo->exec('ALTER TABLE consent_receipts ADD COLUMN lead_key TEXT');
    }
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_consent_lead_key ON consent_receipts(lead_key)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_receipt_doc ON consent_receipts(site_id,document_hash)');
}

function consent_defaults(): array
{
    return ['operator_name' => '', 'operator_address' => '', 'operator_email' => '',
        'consent_text' => '', 'consent_days' => 180, 'strict_preconsent' => true,
        'cookie_enabled' => true, 'reject_action' => 'close', 'challenge_title' => 'Вы не робот?'];
}

function consent_details(string $siteId): array
{
    $stmt = db()->prepare('SELECT settings_json FROM site_consent_settings WHERE site_id=?');
    $stmt->execute([$siteId]);
    return array_replace(consent_defaults(), json_decode($stmt->fetchColumn() ?: '{}', true) ?: []);
}

// Bare domains such as "site.ru/privacy" are what people paste most often.
function normalize_policy_url(string $url): string
{
    $url = trim($url);
    if (preg_match('~^(?:www\.)?[\p{L}0-9-]+(?:\.[\p{L}0-9-]+)*\.(?!(?:html?|php|pdf|aspx?)(?:[/?#]|$))\p{L}{2,24}(?:[/?#]|$)~iu', $url)) return 'https://' . $url;
    return $url;
}

// Relative links must start at the site root: "./privacy" would resolve against
// whatever page the banner is shown on.
function consent_policy_url_valid(string $url): bool
{
    if ($url === '' || preg_match('/[\x00-\x20\\\\]/', $url)) return false;
    if (preg_match('~^https?://~i', $url)) {
        $parts = parse_url($url);
        return $parts !== false && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass']);
    }
    return preg_match('~^/(?!/)~', $url) === 1;
}

function consent_ready(array $settings): bool
{
    return ($settings['cookie_enabled'] ?? true) && $settings['operator_name'] !== '' && $settings['operator_address'] !== ''
        && filter_var($settings['operator_email'], FILTER_VALIDATE_EMAIL) !== false
        && consent_policy_url_valid($settings['policy_url'])
        && preg_match('/^[1-9][0-9]{0,14}$/', $settings['ym_counter']) === 1;
}

function consent_missing(array $settings): array
{
    $missing = [];
    if ($settings['operator_name'] === '') $missing[] = 'укажите оператора ПД';
    if ($settings['operator_address'] === '') $missing[] = 'укажите адрес оператора';
    if (filter_var($settings['operator_email'], FILTER_VALIDATE_EMAIL) === false) $missing[] = 'укажите корректный email (латиницей)';
    if ($settings['policy_url'] === '') $missing[] = 'укажите ссылку на политику';
    if ($settings['ym_counter'] === '') $missing[] = 'укажите ID Метрики';
    return $missing;
}

function clean_consent_details(array $input, array $settings, ?array $fallback, array $errors = []): array
{
    $settings = array_replace(consent_defaults(), $settings);
    $labels = ['operator_name' => 'оператор', 'operator_address' => 'адрес', 'operator_email' => 'email', 'consent_text' => 'дополнительные условия', 'challenge_title' => 'заголовок проверки'];
    foreach (['operator_name' => 300, 'operator_address' => 500, 'operator_email' => 254, 'consent_text' => 3000, 'challenge_title' => 120] as $key => $limit) {
        if (!array_key_exists($key, $input)) continue;
        $text = input_string($input[$key], $key, PHP_INT_MAX);
        if (mb_strlen($text) > $limit) $errors[] = "{$labels[$key]}: не длиннее {$limit} символов";
        else $settings[$key] = $text;
    }
    if ($settings['challenge_title'] === '') $settings['challenge_title'] = consent_defaults()['challenge_title'];
    if (array_key_exists('consent_days', $input)) {
        if (!is_int($input['consent_days']) || $input['consent_days'] < 1 || $input['consent_days'] > 365) {
            $errors[] = 'срок согласия — целое число дней от 1 до 365';
        } else {
            $settings['consent_days'] = $input['consent_days'];
        }
    }
    if (array_key_exists('strict_preconsent', $input)) $settings['strict_preconsent'] = input_bool($input['strict_preconsent']);
    if ($settings['policy_url'] !== '' && !consent_policy_url_valid($settings['policy_url'])) {
        $errors[] = 'ссылка на политику должна начинаться с / или https:// (например, /privacy или https://site.ru/privacy)';
    }
    if ($settings['ym_counter'] !== '' && preg_match('/^[1-9][0-9]{0,14}$/', $settings['ym_counter']) !== 1) {
        $errors[] = 'ID Метрики — число без ведущего нуля, до 15 цифр';
    }
    if (array_key_exists('cookie_enabled', $input)) $settings['cookie_enabled'] = input_bool($input['cookie_enabled']);
    if (array_key_exists('reject_action', $input)) {
        if (!in_array($input['reject_action'], ['close', 'slider'], true)) $errors[] = 'некорректное действие при отказе';
        else $settings['reject_action'] = $input['reject_action'];
    }
    if ($settings['enabled'] && $settings['cookie_enabled']) $errors = array_merge($errors, consent_missing($settings));
    if ($errors) throw new InvalidArgumentException('Slide Cookie не сохранён: ' . implode('; ', array_unique($errors)));
    if ($fallback !== null) {
        // Toggling the banner is not a change of terms: visitors keep their choice.
        $material = ['policy_url', 'ym_counter', 'block_metrika', 'operator_name',
            'operator_address', 'operator_email', 'consent_text', 'consent_days', 'strict_preconsent', 'cookie_enabled', 'reject_action'];
        foreach ($material as $key) {
            if (($settings[$key] ?? null) !== ($fallback[$key] ?? consent_defaults()[$key] ?? null)) {
                $settings['version'] = max($settings['version'], $fallback['version'] + 1);
                break;
            }
        }
    }
    return $settings;
}

function save_consent_details(string $siteId, array $settings): void
{
    $details = array_intersect_key($settings, consent_defaults());
    db()->prepare('INSERT INTO site_consent_settings(site_id,settings_json) VALUES(?,?)
        ON CONFLICT(site_id) DO UPDATE SET settings_json=excluded.settings_json')
        ->execute([$siteId, json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
}

function consent_document(array $settings): array
{
    $name = $settings['operator_name'];
    $address = $settings['operator_address'];
    $email = $settings['operator_email'];
    $days = $settings['consent_days'];
    $managed = $settings['block_metrika'];
    $leadAnalytics = !empty($settings['lead_attribution']) || !empty($settings['lead_telemetry']);
    $excluded = $leadAnalytics ? 'ответ на обращение' : 'обработку заявок';
    $text = "Согласие на обработку персональных данных для веб-аналитики\n\n"
        . "Перемещая слайдер до конца либо нажимая Enter или пробел на слайдере, я свободно даю указанному ниже оператору согласие на следующую обработку.\n\nОператор: {$name}. Адрес: {$address}. Контакт: {$email}.\n\n"
        . "Цель: статистический анализ посещаемости и использования сайта с помощью Яндекс.Метрики, счётчик {$settings['ym_counter']}.\n"
        . "Данные: cookie-идентификаторы, IP-адрес, сведения о браузере и устройстве, время посещения, просмотренные страницы и события взаимодействия.\n"
        . "Получатель данных аналитики: ООО «ЯНДЕКС», сервис Яндекс.Метрика. "
        . ($managed ? "Вебвизор, карта кликов, ecommerce и отслеживание ссылок в управляемом подключении выключены.\n"
            : "Счётчик подключается владельцем сайта отдельно. ClickShot не управляет его запуском, остановкой, Вебвизором и картой кликов.\n")
        . "Операции: автоматизированные сбор, запись, систематизация, накопление, хранение, использование, передача указанному получателю, блокирование, удаление и уничтожение.\n"
        . "Согласие действует {$days} дней с момента предоставления, если не будет отозвано раньше. Сроки отдельных cookie описаны в политике оператора и документации сервиса.\n"
        . "Отзыв: откройте ссылку «Настройки cookie» и выберите «Отозвать согласие» либо обратитесь по адресу {$email}. "
        . ($managed ? "После отзыва новые события аналитики не отправляются; удаление ранее переданных данных рассматривается оператором отдельно.\n"
            : "ClickShot сохраняет отказ и отзыв, но не останавливает отдельно установленную Метрику. Прекращение обработки и удаление ранее переданных данных обеспечивает оператор сайта.\n")
        . "Подтверждение выбора (решение, дата, редакция согласия и случайный номер подтверждения) сохраняется в отдельном журнале согласий этого сайта. IP-адрес и отпечаток устройства в журнал не записываются. Срок хранения подтверждения — " . app_config()['consent_retention_days'] . " дней.\n"
        . "Отказ от аналитики не препятствует использованию сайта. Это согласие не распространяется на рекламу, рассылки, {$excluded} и другие цели.\n";
    if ($leadAnalytics) {
        $text .= "Для проверки разрешения используется отдельный случайный ключ связи заявки с журналом согласий.\n";
    }
    if (!empty($settings['lead_attribution'])) {
        $counter = $settings['lead_counter'] ?: $settings['ym_counter'];
        $text .= "При отправке формы для анализа конверсий ClickShot связывает заявку с ClientID, yclid и UTM. Рекламные метки хранятся в браузере до 90 дней. В счётчик {$counter} передаются идентификатор, цель, дата и при наличии сумма и валюта.\n";
    }
    if (!empty($settings['lead_telemetry'])) {
        $text .= "Для анализа качества трафика ClickShot сохраняет с заявкой IP, User-Agent, сведения об экране, устройстве, часовом поясе, действиях на странице и отпечаток устройства.\n";
    }
    if ($settings['consent_text'] !== '') $text .= "\nДополнительные условия оператора:\n" . $settings['consent_text'] . "\n";
    $document = ['format' => 1, 'version' => $settings['version'], 'purpose' => 'analytics',
        'policy_url' => $settings['policy_url'], 'operator' => $name, 'text' => $text, 'days' => $days];
    $document['hash'] = hash('sha256', json_encode($document, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    return $document;
}

function prune_consent(PDO $pdo, bool $bounded = false): int
{
    $cutoff = time() - app_config()['consent_retention_days'] * 86400;
    $limit = $bounded ? ' LIMIT 100' : '';
    $stmt = $pdo->prepare('DELETE FROM consent_receipts WHERE rowid IN (SELECT rowid FROM consent_receipts WHERE created_at < ?' . $limit . ')');
    $stmt->execute([$cutoff]);
    $count = $stmt->rowCount();
    if ($bounded) return $count;
    $pdo->prepare('DELETE FROM consent_documents WHERE created_at < ? AND NOT EXISTS
        (SELECT 1 FROM consent_receipts r WHERE r.site_id=consent_documents.site_id AND r.document_hash=consent_documents.document_hash)')
        ->execute([$cutoff]);
    return $count;
}
