<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/lib.php';
require_auth();
if ($_SERVER['REQUEST_METHOD'] !== 'GET') respond_json(405, ['ok' => false]);
foreach (['site', 'days', 'group', 'from', 'to', 'sources'] as $key) {
    if (isset($_GET[$key]) && !is_string($_GET[$key])) {
        respond_json(400, ['ok' => false, 'error' => 'Некорректный параметр: ' . $key]);
    }
}

$siteId = clean_site_id($_GET['site'] ?? '');
$days = max(1, min(1095, (int)($_GET['days'] ?? 30)));
$groupBy = $_GET['group'] ?? 'day'; // day | week | month
if (!in_array($groupBy, ['day', 'week', 'month'], true)) {
    $groupBy = 'day';
}

$site = site_by_id($siteId);

if (!$site) {
    respond_json(404, ['ok' => false, 'error' => 'Сайт не найден']);
}

$parseDate = function(?string $d): ?DateTimeImmutable {
    if (!$d || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
        return null;
    }
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $d);
    if ($dt && $dt->format('Y-m-d') === $d) {
        return $dt->setTime(0, 0, 0);
    }
    return null;
};

$fromDate = $parseDate($_GET['from'] ?? null);
$toDate = $parseDate($_GET['to'] ?? null);

if ($fromDate !== null) {
    if ($toDate === null) {
        $toDate = new DateTimeImmutable('today');
    }
    if ($fromDate > $toDate) {
        $tmp = $fromDate;
        $fromDate = $toDate;
        $toDate = $tmp;
    }
    $diffDays = (int)$fromDate->diff($toDate)->format('%a');
    if ($diffDays > 1094) {
        $fromDate = $toDate->modify('-1094 days');
        $diffDays = 1094;
    }
    $days = $diffDays + 1;
} else {
    $days = max(1, min(1095, (int)($_GET['days'] ?? 30)));
    $toDate = new DateTimeImmutable('today');
    $fromDate = $toDate->modify('-' . ($days - 1) . ' days');
}

$start = $fromDate->format('Y-m-d');
$end = $toDate->format('Y-m-d');

$sourceFilter = array_values(array_unique(array_filter(array_map(
    static fn($source) => trim((string)$source),
    explode(',', (string)($_GET['sources'] ?? ''))
))));
if (!$site['collection']['referrers']) $sourceFilter = [];
if (count($sourceFilter) > 100) respond_json(400, ['ok' => false, 'error' => 'Выберите до 100 источников или все']);

$pdo = db();

$stmt = $pdo->prepare(
    'SELECT stat_date, pageviews, visits, bounces
     FROM daily_stats
     WHERE site_id = :site AND stat_date >= :start AND stat_date <= :end
     ORDER BY stat_date'
);
$stmt->execute([':site' => $siteId, ':start' => $start, ':end' => $end]);
$rows = $stmt->fetchAll();

$map = [];
foreach ($rows as $row) {
    $map[$row['stat_date']] = [
        'pageviews' => (int)$row['pageviews'],
        'visits' => (int)$row['visits'],
        'bounces' => (int)($row['bounces'] ?? 0),
    ];
}

$dailyMap = [];
$date = $fromDate;

while ($date <= $toDate) {
    $key = $date->format('Y-m-d');
    $dailyMap[$key] = [
        'pageviews' => $map[$key]['pageviews'] ?? 0,
        'visits' => $map[$key]['visits'] ?? 0,
        'bounces' => $map[$key]['bounces'] ?? 0,
    ];
    $date = $date->modify('+1 day');
}

if ($sourceFilter) {
    $placeholders = implode(',', array_fill(0, count($sourceFilter), '?'));
    $sourceStmt = $pdo->prepare(
        "SELECT stat_date, SUM(pageviews) AS pageviews, SUM(visits) AS visits
         FROM referrer_daily_stats
         WHERE site_id = ? AND stat_date >= ? AND stat_date <= ? AND referrer IN ({$placeholders})
         GROUP BY stat_date"
    );
    $sourceStmt->execute(array_merge([$siteId, $start, $end], $sourceFilter));
    $sourceMap = [];
    foreach ($sourceStmt->fetchAll() as $row) {
        $sourceMap[$row['stat_date']] = ['pageviews' => (int)$row['pageviews'], 'visits' => (int)$row['visits']];
    }
    foreach ($dailyMap as $dateKey => $_) {
        $dailyMap[$dateKey] = $sourceMap[$dateKey] ?? ['pageviews' => 0, 'visits' => 0];
    }
}

// Агрегация в зависимости от $groupBy
$chartData = [];

if ($groupBy === 'week') {
    $weeks = [];
    foreach ($dailyMap as $d => $val) {
        $dt = new DateTimeImmutable($d);
        // Начало недели (Понедельник)
        $wStart = $dt->modify('this week monday')->format('d.m');
        $wEnd = $dt->modify('this week sunday')->format('d.m');
        $label = $wStart . ' - ' . $wEnd;
        if (!isset($weeks[$label])) {
            $weeks[$label] = ['label' => $label, 'pageviews' => 0, 'visits' => 0];
        }
        $weeks[$label]['pageviews'] += $val['pageviews'];
        $weeks[$label]['visits'] += $val['visits'];
    }
    $chartData = array_values($weeks);
} elseif ($groupBy === 'month') {
    $months = [];
    $ruMonths = [
        '01' => 'Янв', '02' => 'Фев', '03' => 'Мар', '04' => 'Апр',
        '05' => 'Май', '06' => 'Июн', '07' => 'Июл', '08' => 'Авг',
        '09' => 'Сен', '10' => 'Окт', '11' => 'Ноя', '12' => 'Дек'
    ];
    foreach ($dailyMap as $d => $val) {
        [$y, $m] = explode('-', $d);
        $label = ($ruMonths[$m] ?? $m) . ' ' . $y;
        if (!isset($months[$label])) {
            $months[$label] = ['label' => $label, 'pageviews' => 0, 'visits' => 0];
        }
        $months[$label]['pageviews'] += $val['pageviews'];
        $months[$label]['visits'] += $val['visits'];
    }
    $chartData = array_values($months);
} else { // day
    foreach ($dailyMap as $d => $val) {
        $chartData[] = [
            'date' => $d,
            'label' => (new DateTimeImmutable($d))->format($days > 365 ? 'd.m.Y' : 'd.m'),
            'pageviews' => $val['pageviews'],
            'visits' => $val['visits'],
        ];
    }
}

$pages = [];
if ($site['collection']['pages']) {
    if ($sourceFilter) {
        $placeholders = implode(',', array_fill(0, count($sourceFilter), '?'));
        $stmt = $pdo->prepare(
            "SELECT path, SUM(pageviews) pageviews, SUM(visits) visits
             FROM source_page_daily_stats
             WHERE site_id = ? AND stat_date >= ? AND stat_date <= ? AND referrer IN ({$placeholders})
             GROUP BY path ORDER BY pageviews DESC LIMIT 30"
        );
        $stmt->execute(array_merge([$siteId, $start, $end], $sourceFilter));
    } else {
        $stmt = $pdo->prepare(
            'SELECT path, SUM(pageviews) pageviews, SUM(visits) visits
             FROM page_daily_stats
             WHERE site_id = :site AND stat_date >= :start AND stat_date <= :end
             GROUP BY path ORDER BY pageviews DESC LIMIT 30'
        );
        $stmt->execute([':site' => $siteId, ':start' => $start, ':end' => $end]);
    }
    $pages = $stmt->fetchAll();
}

$referrers = [];
if ($site['collection']['referrers']) {
    $availableStmt = $pdo->prepare(
        'SELECT referrer FROM referrer_daily_stats
         WHERE site_id = :site AND stat_date >= :start AND stat_date <= :end
         GROUP BY referrer ORDER BY referrer'
    );
    $availableStmt->execute([':site' => $siteId, ':start' => $start, ':end' => $end]);
    $availableSources = array_map(static fn(array $row): string => $row['referrer'], $availableStmt->fetchAll());
    if ($sourceFilter) {
        $placeholders = implode(',', array_fill(0, count($sourceFilter), '?'));
        $stmt = $pdo->prepare(
            "SELECT referrer, SUM(pageviews) pageviews, SUM(visits) visits
             FROM referrer_daily_stats
             WHERE site_id = ? AND stat_date >= ? AND stat_date <= ? AND referrer IN ({$placeholders})
             GROUP BY referrer ORDER BY visits DESC, pageviews DESC LIMIT 30"
        );
        $stmt->execute(array_merge([$siteId, $start, $end], $sourceFilter));
    } else {
        $stmt = $pdo->prepare(
            'SELECT referrer, SUM(pageviews) pageviews, SUM(visits) visits
             FROM referrer_daily_stats
             WHERE site_id = :site AND stat_date >= :start AND stat_date <= :end
             GROUP BY referrer ORDER BY visits DESC, pageviews DESC LIMIT 30'
        );
        $stmt->execute([':site' => $siteId, ':start' => $start, ':end' => $end]);
    }
    $referrers = $stmt->fetchAll();
}

$tech = ['browsers' => [], 'os' => [], 'devices' => []];
if ($site['collection']['tech']) {
    foreach ([
        'browsers' => ['browser_daily_stats', 'source_browser_daily_stats', 'browser'],
        'os' => ['os_daily_stats', 'source_os_daily_stats', 'os'],
        'devices' => ['device_daily_stats', 'source_device_daily_stats', 'device'],
    ] as $key => [$table, $sourceTable, $column]) {
        if ($sourceFilter) {
            $placeholders = implode(',', array_fill(0, count($sourceFilter), '?'));
            $stmt = $pdo->prepare(
                "SELECT {$column} AS label, SUM(pageviews) AS pageviews, SUM(visits) AS visits
                 FROM {$sourceTable}
                 WHERE site_id = ? AND stat_date >= ? AND stat_date <= ? AND referrer IN ({$placeholders})
                 GROUP BY {$column} ORDER BY pageviews DESC LIMIT 20"
            );
            $stmt->execute(array_merge([$siteId, $start, $end], $sourceFilter));
        } else {
            $stmt = $pdo->prepare(
                "SELECT {$column} AS label, SUM(pageviews) AS pageviews, SUM(visits) AS visits
                 FROM {$table}
                 WHERE site_id = :site AND stat_date >= :start AND stat_date <= :end
                 GROUP BY {$column} ORDER BY pageviews DESC LIMIT 20"
            );
            $stmt->execute([':site' => $siteId, ':start' => $start, ':end' => $end]);
        }
        $tech[$key] = array_map(static fn(array $row): array => [
            'label' => $row['label'],
            'pageviews' => (int)$row['pageviews'],
            'visits' => (int)$row['visits'],
        ], $stmt->fetchAll());
    }
}

if ($sourceFilter) {
    $placeholders = implode(',', array_fill(0, count($sourceFilter), '?'));
    $stmt = $pdo->prepare(
        "SELECT event_name, SUM(events) AS events, SUM(visits) AS visits
         FROM source_event_daily_stats
         WHERE site_id = ? AND stat_date >= ? AND stat_date <= ? AND referrer IN ({$placeholders})
         GROUP BY event_name ORDER BY events DESC LIMIT 30"
    );
    $stmt->execute(array_merge([$siteId, $start, $end], $sourceFilter));
} else {
    $stmt = $pdo->prepare(
        'SELECT event_name, SUM(events) AS events, SUM(visits) AS visits
         FROM event_daily_stats
         WHERE site_id = :site AND stat_date >= :start AND stat_date <= :end
         GROUP BY event_name ORDER BY events DESC LIMIT 30'
    );
    $stmt->execute([':site' => $siteId, ':start' => $start, ':end' => $end]);
}
$pageviews = array_sum(array_column($dailyMap, 'pageviews'));
$visits = array_sum(array_column($dailyMap, 'visits'));

// Предыдущий период той же длины — база для дельт KPI в панели.
// Отказы и UTM не хранятся по источникам, поэтому при фильтре по источникам
// предыдущий период остаётся неизвестным, а не равным нулю.
$previous = array_fill_keys(['pageviews','visits','bounces','bounce_rate','depth'], null);
if (!$sourceFilter) {
    $prevTo = $fromDate->modify('-1 day');
    $prevFrom = $prevTo->modify('-' . ($days - 1) . ' days');
    $prevStmt = $pdo->prepare(
        'SELECT COALESCE(SUM(pageviews),0) AS pageviews,
                COALESCE(SUM(visits),0) AS visits,
                COALESCE(SUM(bounces),0) AS bounces
         FROM daily_stats
         WHERE site_id = :site AND stat_date >= :start AND stat_date <= :end'
    );
    $prevStmt->execute([
        ':site' => $siteId,
        ':start' => $prevFrom->format('Y-m-d'),
        ':end' => $prevTo->format('Y-m-d'),
    ]);
    $prevRow = $prevStmt->fetch() ?: [];
    $prevVisits = (int)($prevRow['visits'] ?? 0);
    $prevPageviews = (int)($prevRow['pageviews'] ?? 0);
    $prevBounces = (int)($prevRow['bounces'] ?? 0);
    // Пустой предыдущий период — это «нет данных», а не «рост с нуля».
    $hasPrevious = $prevVisits > 0 || $prevPageviews > 0;
    $previous = [
        'pageviews' => $hasPrevious ? $prevPageviews : null,
        'visits' => $hasPrevious ? $prevVisits : null,
        'bounces' => $hasPrevious ? $prevBounces : null,
        'bounce_rate' => $hasPrevious && $prevVisits > 0 ? round($prevBounces / $prevVisits * 100, 1) : null,
        'depth' => $hasPrevious && $prevVisits > 0 ? round($prevPageviews / $prevVisits, 2) : null,
    ];
}

// Bounces and UTM campaigns are not stored per source, so a source-filtered
// report has no value for them rather than a misleading 0.
$bounces = $sourceFilter ? null : array_sum(array_column($dailyMap, 'bounces'));
$bounceRate = $bounces === null ? null : ($visits > 0 ? round($bounces / $visits * 100, 1) : 0);

$events = array_map(static fn(array $row): array => [
    'name' => $row['event_name'],
    'events' => (int)$row['events'],
    'visits' => (int)$row['visits'],
    'cr' => $visits > 0 ? round((int)$row['visits'] / $visits * 100, 1) : 0,
], $stmt->fetchAll());

$campaigns = [];
if ($site['collection']['referrers'] && !$sourceFilter) {
    $cStmt = $pdo->prepare(
        'SELECT utm_source, utm_medium, utm_campaign, SUM(pageviews) AS pageviews, SUM(visits) AS visits
         FROM campaign_daily_stats
         WHERE site_id = :site AND stat_date >= :start AND stat_date <= :end
         GROUP BY utm_source, utm_medium, utm_campaign
         ORDER BY visits DESC, pageviews DESC LIMIT 50'
    );
    $cStmt->execute([':site' => $siteId, ':start' => $start, ':end' => $end]);
    $campaigns = array_map(static fn(array $row): array => [
        'source' => $row['utm_source'],
        'medium' => $row['utm_medium'],
        'campaign' => $row['utm_campaign'],
        'pageviews' => (int)$row['pageviews'],
        'visits' => (int)$row['visits'],
    ], $cStmt->fetchAll());
}

respond_json(200, [
    'ok' => true,
    'site' => ['id' => $siteId, 'name' => $site['name']],
    'collection' => $site['collection'],
    'period' => $days,
    'from' => $start,
    'to' => $end,
    'today' => date('Y-m-d'),
    'group' => $groupBy,
    'totals' => [
        'pageviews' => $pageviews,
        'visits' => $visits,
        'depth' => $visits > 0 ? round($pageviews / $visits, 2) : 0,
        'bounces' => $bounces,
        'bounce_rate' => $bounceRate,
    ],
    'previous' => $previous,
    'daily' => $chartData,
    'pages' => array_map(fn($r) => [
        'path' => $r['path'],
        'pageviews' => (int)$r['pageviews'],
        'visits' => (int)$r['visits']
    ], $pages),
    'referrers' => array_map(fn($r) => [
        'referrer' => $r['referrer'],
        'pageviews' => (int)$r['pageviews'],
        'visits' => (int)$r['visits']
    ], $referrers),
    'campaigns' => $campaigns,
    'available_sources' => $availableSources ?? [],
    'tech' => $tech,
    'events' => $events,
]);
