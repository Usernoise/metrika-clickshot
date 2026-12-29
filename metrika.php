<?php
declare(strict_types=1);

function lead_effective_ym_counter(array $site, array $settings): string
{
    if ($settings['ym_counter'] !== '') {
        return $settings['ym_counter'];
    }
    return (string)($site['slide_cookie']['ym_counter'] ?? '');
}

function lead_metrika_csv(iterable $leads, string $idType, string $defaultGoal): Generator
{
    $header = $idType === 'YCLID'
        ? 'Yclid,Target,DateTime,Price,Currency'
        : 'ClientId,Target,DateTime,Price,Currency';
    yield $header . "\n";
    foreach ($leads as $lead) {
        $idValue = $idType === 'YCLID' ? (string)$lead['yclid'] : (string)$lead['client_id'];
        $target = (string)($lead['ym_sync_goal'] ?: $defaultGoal);
        if ($idValue === '' || $target === '') {
            continue;
        }
        $ts = (int)$lead['created_at'];
        $price = ($lead['price'] !== null && (float)$lead['price'] > 0)
            ? number_format((float)$lead['price'], 2, '.', '')
            : '';
        $currency = $price !== '' ? (string)($lead['currency'] ?: 'RUB') : '';
        // Only technical IDs, goal name, timestamp and optional price are sent — never PII.
        yield implode(',', [$idValue, $target, (string)$ts, $price, $currency]) . "\n";
    }
}

function lead_metrika_api_base(): string
{
    $base = getenv('METRIKA_YANDEX_API_BASE') ?: 'https://api-metrika.yandex.net';
    return rtrim($base, '/');
}

function lead_metrika_request(string $counter, string $token, string $path, ?string $csv = null): array
{
    $url = lead_metrika_api_base() . '/management/v1/counter/' . rawurlencode($counter) . $path;
    $curl = curl_init($url);
    $tmp = null;
    try {
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Authorization: OAuth ' . $token],
        ]);
        if ($csv !== null) {
            $tmp = tempnam(sys_get_temp_dir(), 'cs_ym_');
            if (!$tmp || file_put_contents($tmp, $csv) !== strlen($csv)) throw new RuntimeException('Не удалось записать CSV');
            curl_setopt($curl, CURLOPT_POSTFIELDS, ['file' => new CURLFile($tmp, 'text/csv', 'offline_conversions.csv')]);
        }
        $body = curl_exec($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $decoded = $body === false ? [] : json_decode($body, true, 32, JSON_BIGINT_AS_STRING);
        if (!is_array($decoded)) $decoded = [];
        $message = $body === false ? curl_error($curl) : ($decoded['message'] ?? $decoded['errors'][0]['message'] ?? "HTTP $status");
        return [$status, $decoded, is_string($message) ? mb_substr($message, 0, 400) : "HTTP $status"];
    } finally {
        if ($tmp) @unlink($tmp);
        curl_close($curl);
    }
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

    [$status, $decoded, $message] = lead_metrika_request($counterId, $token, '?field=goals');
    if ($status !== 200 || !isset($decoded['counter'])) {
        return ['ok' => false, 'error' => 'Яндекс.Метрика: ' . $message];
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

function lead_previous_upload(string $siteId, int $id, string $counter, string $goal): ?array
{
    // Journal entries are [lead ID, revision, goal, price]. A reset does not revoke a conversion.
    $stmt = db()->prepare("SELECT u.job,u.state,u.upload_id,u.created_at,json_extract(i.value,'$[3]') AS amount
        FROM lead_uploads u JOIN json_each(u.items) i
        WHERE u.site_id=? AND u.counter=? AND u.state IN ('sending','processing','synced')
        AND CAST(json_extract(i.value,'$[0]') AS INTEGER)=? AND json_extract(i.value,'$[2]')=?
        ORDER BY u.state='synced' DESC,u.created_at DESC LIMIT 1");
    $stmt->execute([$siteId,$counter,$id,$goal]);
    $row = $stmt->fetch();
    if (!$row) return null;
    if ($row['amount'] !== null) $row['amount'] = (float)$row['amount'];
    return $row;
}

/** Claim rows and save the exact revision sent. Network calls run after commit. */
function lead_claim_batch(array $site, string $counter, string $type, ?array $ids): ?array
{
    $pdo = db();
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $site = site_by_id($site['id']);
        $settings = lead_settings_raw($site['id']);
        if (!$settings['enabled'] || !$settings['collect_attribution'] || lead_effective_ym_counter($site, $settings) !== $counter) {
            throw new LeadConflict('Изменились настройки атрибуции. Обновите список.');
        }
        $where = ["site_id=?", "ym_job=''", "(ym_counter_id='' OR ym_counter_id=?)", lead_grant_filter($site),
            "(ym_sync_status='pending' OR (ym_sync_status='error' AND ym_retry_at>0 AND ym_retry_at<=?))",
            $type === 'YCLID' ? "client_id='' AND yclid<>''" : "client_id<>''"];
        if ($ids !== null) $where[] = 'id IN (' . implode(',', array_map('intval', $ids)) . ')';
        $stmt = $pdo->prepare('SELECT id,revision,client_id,yclid,created_at,ym_sync_goal,price,currency,ym_attempts FROM visible_leads AS leads WHERE '
            . implode(' AND ', $where) . " ORDER BY ym_sync_status='pending' DESC, created_at, id LIMIT 250");
        $stmt->execute([$site['id'], $counter, time()]);
        $rows = $stmt->fetchAll();
        $job = null;
        if ($rows) {
            $job = ['job'=>lead_random_token(16), 'site_id'=>$site['id'], 'counter'=>$counter,
                'quantity'=>count($rows)];
            $snapshot = array_map(static fn($r) => [$r['id'], $r['revision'], $r['ym_sync_goal'], $r['price']], $rows);
            $pdo->prepare("INSERT INTO lead_uploads(job,site_id,counter,created_at,state,quantity,items)
                VALUES(?,?,?,?,'sending',?,?)")->execute([$job['job'],$site['id'],$counter,time(),count($rows),json_encode($snapshot, JSON_THROW_ON_ERROR)]);
            $in = implode(',', array_map('intval', array_column($rows, 'id')));
            $pdo->prepare("UPDATE leads SET ym_job=?,ym_counter_id=?,ym_sync_status='pending',ym_sync_error='',
                ym_attempts=ym_attempts+1,ym_retry_at=0 WHERE site_id=? AND id IN ($in)")
                ->execute([$job['job'],$counter,$site['id']]);
            $job['csv'] = implode('', iterator_to_array(lead_metrika_csv($rows, $type, $settings['ym_qualified_goal'])));
        }
        $pdo->exec('COMMIT');
        return $job;
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
}

function lead_finish_batch(array $job, int $http, array $response, string $message): array
{
    $upload = $response['uploading'] ?? [];
    if (!is_array($upload)) $upload = [];
    $rawId = $upload['id'] ?? '';
    $id = is_int($rawId) || is_string($rawId) ? (string)$rawId : '';
    $stage = $upload['status'] ?? '';
    $poll = !empty($job['upload_id']);
    $state = 'error';
    $retry = 0;
    $error = $message;
    if ($http === 200) {
        if (!ctype_digit($id) || (int)$id < 1 || ($poll && $id !== $job['upload_id'])) {
            $error = 'Нет подтверждения ID загрузки. Нужна ручная сверка.';
        } elseif ($stage === 'LINKAGE_FAILURE') {
            $error = 'Метрика не сопоставила идентификаторы.';
        } elseif ((isset($upload['source_quantity']) && $upload['source_quantity'] !== $job['quantity'])
            || (isset($upload['line_quantity']) && $upload['line_quantity'] !== $job['quantity'])) {
            $error = 'Число принятых строк отличается от отправленного. Проверьте пакет.';
        } elseif ($stage === 'PROCESSED' && isset($upload['source_quantity'], $upload['line_quantity'])) {
            $state = 'synced';
            $error = '';
        } elseif (in_array($stage, ['PREPARED','UPLOADED','EXPORTED','MATCHED'], true)) {
            $state = 'processing';
            $error = '';
        } else {
            $error = 'Неизвестный результат обработки. Проверьте пакет.';
        }
    } elseif ($poll) {
        $state = 'processing';
    } elseif ($http === 429) {
        $retry = time();
    } elseif (!$http || $http >= 500) {
        $error = 'Нужна сверка перед повтором. ' . $message;
    }
    if ($poll && $state === 'processing' && $job['created_at'] < time() - 86400) {
        $state = 'error';
        $error = 'Обработка не подтверждена за сутки. Проверьте пакет.';
    }
    $id = $poll ? $job['upload_id'] : (ctype_digit($id) ? $id : '');
    $pending = $state === 'processing';
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE lead_uploads SET state=?,upload_id=?,error=?,next_check=?
            WHERE job=? AND state IN ('sending','processing')");
        $stmt->execute([$state,$id,$error,$pending ? time()+300 : 0,$job['job']]);
        if ($stmt->rowCount()) {
            // A new qualification clears ym_job, so a late response cannot close it.
            $pdo->prepare("UPDATE leads SET ym_sync_status=?,ym_upload_id=?,ym_sync_error=?,ym_synced_at=?,ym_job=?,
                ym_retry_at=CASE WHEN CAST(? AS INTEGER)>0 AND ym_attempts<5 THEN ? + (60 << ym_attempts) ELSE 0 END
                WHERE site_id=? AND ym_job=?")->execute([$pending ? 'pending' : $state,$id,$error,
                    $state === 'synced' ? time() : null,$pending ? $job['job'] : '',$retry,$retry,$job['site_id'],$job['job']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['state'=>$state,'upload_id'=>$id,'error'=>$error,'count'=>$job['quantity']];
}

function lead_sync_metrika(string $siteId, ?array $onlyLeadIds = null): array
{
    $result = ['ok'=>true,'synced'=>0,'processing'=>0,'failed'=>0,'skipped'=>0,'uploads'=>[],'errors'=>[]];
    if ($onlyLeadIds === []) return $result;
    $site = site_by_id($siteId);
    if (!$site) throw new InvalidArgumentException('Сайт не найден');
    $settings = lead_settings_raw($siteId);
    if (!$settings['enabled'] || !$settings['collect_attribution']) throw new InvalidArgumentException('Атрибуция заявок выключена');
    $counter = lead_effective_ym_counter($site, $settings);
    $token = $settings['ym_oauth_token'];
    if (!$counter || !$token) throw new InvalidArgumentException('Укажите счётчик и OAuth-токен Яндекс.Метрики');

    if ($onlyLeadIds === null) {
        $stmt = db()->prepare("SELECT * FROM lead_uploads WHERE site_id=? AND
            ((state='processing' AND next_check<=?) OR (state='sending' AND created_at<?))
            ORDER BY next_check LIMIT 10");
        $stmt->execute([$siteId,time(),time()-300]);
        foreach ($stmt->fetchAll() as $job) {
            $response = $job['state'] === 'sending' ? [0, [], 'Отправка прервана']
                : lead_metrika_request($job['counter'], $token, '/offline_conversions/uploading/' . rawurlencode($job['upload_id']));
            $result['uploads'][] = lead_finish_batch($job, ...$response);
        }
        $grant = lead_grant_filter($site);
        $skipped = db()->prepare("UPDATE leads SET ym_sync_status='skipped',ym_sync_error='Проверьте разрешение или смену счётчика',ym_retry_at=0
            WHERE site_id=? AND ym_job='' AND (ym_sync_status='pending' OR ym_retry_at>0)
            AND (NOT ($grant) OR (ym_counter_id<>'' AND ym_counter_id<>?))");
        $skipped->execute([$siteId,$counter]);
        $result['skipped'] = $skipped->rowCount();
    }

    foreach (['CLIENT_ID','YCLID'] as $type) {
        $job = lead_claim_batch($site, $counter, $type, $onlyLeadIds);
        if (!$job) continue;
        $path = '/offline_conversions/upload?client_id_type=' . $type . '&comment=ClickShot-' . $job['job'];
        $response = lead_metrika_request($counter, $token, $path, $job['csv']);
        $result['uploads'][] = ['type'=>$type] + lead_finish_batch($job, ...$response);
    }
    foreach ($result['uploads'] as $upload) {
        $key = $upload['state'] === 'error' ? 'failed' : $upload['state'];
        $result[$key] += $upload['count'];
        if ($upload['error'] !== '') $result['errors'][] = $upload['error'];
    }
    $result['ok'] = !$result['errors'];
    return $result;
}
