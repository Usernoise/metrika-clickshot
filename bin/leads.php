<?php
declare(strict_types=1);

require dirname(__DIR__) . '/lib.php';
if (PHP_SAPI !== 'cli') {
    exit(1);
}

try {
    $command = $argv[1] ?? '';
    if (in_array($command, ['sync-metrika','retry-telegram'], true)) {
        $onlySite = clean_site_id($argv[2] ?? '');
        if (isset($argv[2])) {
            $selected = $onlySite !== '' ? site_by_id($onlySite) : null;
            if (!$selected || isset($argv[3])) throw new InvalidArgumentException('Укажите один действующий ID сайта');
            $sites = [$selected];
        } else {
            $sites = all_sites();
        }
        $totalSynced = 0;
        $totalFailed = 0;
        foreach ($sites as $siteRow) {
            $siteId = (string)$siteRow['id'];
            $site = site_by_id($siteId);
            if (!$site) {
                continue;
            }
            $settings = lead_settings_raw($siteId);
            if ($command === 'retry-telegram') {
                if (lead_telegram_chats($settings)) lead_telegram_retries($site);
                continue;
            }
            if (!$settings['enabled'] || !$settings['collect_attribution']) {
                continue;
            }
            if (lead_effective_ym_counter($site, $settings) === '' || $settings['ym_oauth_token'] === '') {
                continue;
            }
            $res = lead_sync_metrika($siteId);
            $totalSynced += (int)$res['synced'];
            $totalFailed += (int)$res['failed'];
            if ($res['synced'] > 0 || $res['failed'] > 0 || $res['processing'] > 0 || $res['errors']) {
                echo sprintf(
                    "[%s] synced=%d failed=%d processing=%d skipped=%d%s\n",
                    $siteId,
                    $res['synced'],
                    $res['failed'],
                    $res['processing'],
                    $res['skipped'],
                    $res['errors'] ? ' errors=' . implode('; ', $res['errors']) : ''
                );
            }
        }
        echo "Done: synced={$totalSynced} failed={$totalFailed}\n";
        exit($totalFailed > 0 ? 2 : 0);
    }

    throw new RuntimeException('Usage: php bin/leads.php sync-metrika|retry-telegram [SITE_ID]');
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
