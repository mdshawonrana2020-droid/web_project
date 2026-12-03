<?php
require __DIR__ . '/../includes/bootstrap.php';
require_staff();
$pdo = db();

$period = $_GET['period'] ?? 'daily';
if (!in_array($period, ['daily', 'weekly', 'monthly'], true)) $period = 'daily';

// Groups a date column into day / week (Monday) / month buckets
function bucket_expr(string $col, string $period): string {
    if ($period === 'daily') return "DATE($col)";
    if ($period === 'weekly') return "DATE_SUB(DATE($col), INTERVAL WEEKDAY($col) DAY)";
    return "DATE_FORMAT($col, '%Y-%m')";
}
// How far back each history view goes: 30 days, 12 weeks, 12 months
function window_start(string $period): string {
    if ($period === 'daily') return 'DATE_SUB(CURDATE(), INTERVAL 29 DAY)';
    if ($period === 'weekly') return 'DATE_SUB(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 11 WEEK)';
    return "DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL 11 MONTH)";
}

// ----- Summary cards: today / this week / this month -----
$ranges = [
    'today' => ['DATE(created_at) = CURDATE()', 'purchase_date = CURDATE()'],
    'week'  => ['DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)',
                'purchase_date >= DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)'],
    'month' => ["DATE(created_at) >= DATE_FORMAT(CURDATE(), '%Y-%m-01')",
                "purchase_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"],
];
$summary = [];
foreach ($ranges as $key => $r) {
    $s = $pdo->query("SELECT COUNT(*), COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'Completed' AND {$r[0]}")->fetch(PDO::FETCH_NUM);
    $p = (float)$pdo->query("SELECT COALESCE(SUM(total_cost), 0) FROM purchases WHERE {$r[1]}")->fetchColumn();
    $summary[$key] = ['orders' => (int)$s[0], 'sales' => (float)$s[1], 'purchases' => $p, 'profit' => (float)$s[1] - $p];
}

// ----- History table (sales vs purchases per bucket) -----
$sExpr = bucket_expr('created_at', $period);
$pExpr = bucket_expr('purchase_date', $period);
$start = window_start($period);

$sales = $pdo->query("SELECT $sExpr AS bucket, COUNT(*) AS orders, SUM(total_amount) AS total
                      FROM orders WHERE status = 'Completed' AND DATE(created_at) >= $start GROUP BY bucket")->fetchAll();
$purch = $pdo->query("SELECT $pExpr AS bucket, SUM(total_cost) AS total
                      FROM purchases WHERE purchase_date >= $start GROUP BY bucket")->fetchAll();

$map = [];
foreach ($sales as $r) {
    $map[$r['bucket']] = ['bucket' => $r['bucket'], 'orders' => (int)$r['orders'], 'sales' => (float)$r['total'], 'purchases' => 0.0];
}
foreach ($purch as $r) {
    if (!isset($map[$r['bucket']])) {
        $map[$r['bucket']] = ['bucket' => $r['bucket'], 'orders' => 0, 'sales' => 0.0, 'purchases' => 0.0];
    }
    $map[$r['bucket']]['purchases'] = (float)$r['total'];
}
krsort($map);
$rows = [];
foreach ($map as $r) {
    $r['profit'] = $r['sales'] - $r['purchases'];
    $rows[] = $r;
}

// ----- Best-selling items in the same window -----
$top = $pdo->query("SELECT oi.item_name AS name, SUM(oi.qty) AS qty, SUM(oi.qty * oi.unit_price) AS revenue
                    FROM order_items oi JOIN orders o ON o.id = oi.order_id
                    WHERE o.status = 'Completed' AND DATE(o.created_at) >= $start
                    GROUP BY oi.item_name ORDER BY qty DESC LIMIT 5")->fetchAll();

// ----- Individual completed sales in the same window -----
$recent = $pdo->query("SELECT id, student_name, student_id, items_summary, total_amount, created_at
                       FROM orders WHERE status = 'Completed' AND DATE(created_at) >= $start
                       ORDER BY created_at DESC, id DESC LIMIT 100")->fetchAll();

json_out(['period' => $period, 'summary' => $summary, 'rows' => $rows, 'top' => $top, 'recent' => $recent]);
