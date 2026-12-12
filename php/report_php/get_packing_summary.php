<?php
// 梱包実績一覧（packing_report.html）：期間の梱包を OS（オーダーシート）ごとにまとめる
//   元の SQL：documents/memo.md 2026/12/09（ユーザー）
//   梱包数     ＝ t_packing_box.work_quantity の合計
//   梱包時間   ＝ packing_start〜packing_end（分）
//   人・分     ＝ 梱包時間 × その梱包の作業者の人数（t_packing_worker）
//   時間がおかしい梱包（終了が開始より前、または 600 分＝10 時間より長い）は、時間と人・分の合計に入れない。
//   梱包数と回数には入れる。本/人・時 は、時間が正しく作業者もいる梱包の本数 ÷ 人・時（rate_quantity）。
//  おかしい梱包は bad に一覧で返す（画面で確認できるように）。
//   2026-12-09
header("Content-Type: application/json; charset=UTF-8");
require_once "../db.php";

const PACKING_MAX_MINUTES = 600;

$from = $_GET["from"] ?? "";
$to   = $_GET["to"] ?? "";
$isDate = fn($s) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $s);
if (!$isDate($from) || !$isDate($to)) {
    http_response_code(400);
    echo json_encode(["error" => "from / to (YYYY-MM-DD) are required"]);
    exit;
}
if ($from > $to) [$from, $to] = [$to, $from];

// 1回の梱包ごと（OS・梱包数・時間・作業者の人数）
$base = "
    SELECT
        p.id,
        p.packing_date,
        TIME_FORMAT(p.packing_start, '%H:%i') AS packing_start,
        TIME_FORMAT(p.packing_end, '%H:%i')   AS packing_end,
        TIMESTAMPDIFF(MINUTE, p.packing_start, p.packing_end) AS minutes,
        p.m_ordersheet_id,
        COALESCE(q.qty, 0)        AS qty,
        COALESCE(w.worker_cnt, 0) AS workers
    FROM t_packing p
    LEFT JOIN (
        SELECT packing_id, SUM(work_quantity) AS qty
        FROM t_packing_box
        GROUP BY packing_id
    ) q ON q.packing_id = p.id
    LEFT JOIN (
        SELECT t_packing_id, COUNT(*) AS worker_cnt
        FROM t_packing_worker
        GROUP BY t_packing_id
    ) w ON w.t_packing_id = p.id
    WHERE p.packing_date BETWEEN :from AND :to
";
$okTime = "(x.minutes >= 0 AND x.minutes <= " . PACKING_MAX_MINUTES . ")";

$stmt = $pdo->prepare("
    SELECT
        x.m_ordersheet_id                       AS ordersheet_id,
        o.ordersheet_number,
        pn.production_number,
        o.production_quantity                   AS ordered_quantity,
        DATE_FORMAT(o.delivery_date_at, '%Y-%m-%d') AS delivery_date,
        SUM(x.qty)                              AS packed_quantity,
        SUM(CASE WHEN $okTime THEN x.minutes ELSE 0 END)             AS packing_minutes,
        SUM(CASE WHEN $okTime THEN x.minutes * x.workers ELSE 0 END) AS man_minutes,
        SUM(CASE WHEN $okTime AND x.workers > 0 THEN x.qty ELSE 0 END) AS rate_quantity,  -- 本/人・時 に使う本数（時間が正しく、作業者がいる梱包だけ）
        COUNT(*)                                AS packing_count,
        SUM(NOT $okTime)                        AS bad_count,
        SUM(x.workers = 0)                      AS no_worker_count,
        DATE_FORMAT(MIN(x.packing_date), '%Y-%m-%d') AS first_date,
        DATE_FORMAT(MAX(x.packing_date), '%Y-%m-%d') AS last_date
    FROM ($base) x
    LEFT JOIN m_ordersheet o ON o.id = x.m_ordersheet_id
    LEFT JOIN m_production_numbers pn ON pn.id = o.production_numbers_id
    GROUP BY x.m_ordersheet_id, o.ordersheet_number, pn.production_number, o.production_quantity, o.delivery_date_at
    ORDER BY o.ordersheet_number
");
$stmt->execute([":from" => $from, ":to" => $to]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as &$r) {
    foreach (["ordered_quantity", "packed_quantity", "packing_minutes", "man_minutes", "rate_quantity", "packing_count", "bad_count", "no_worker_count"] as $k) {
        $r[$k] = $r[$k] === null ? null : (int)$r[$k];
    }
}
unset($r);

// 時間がおかしい梱包の一覧
$stmt = $pdo->prepare("
    SELECT
        x.id,
        DATE_FORMAT(x.packing_date, '%Y-%m-%d') AS packing_date,
        x.packing_start, x.packing_end, x.minutes, x.qty, x.workers,
        o.ordersheet_number, pn.production_number
    FROM ($base) x
    LEFT JOIN m_ordersheet o ON o.id = x.m_ordersheet_id
    LEFT JOIN m_production_numbers pn ON pn.id = o.production_numbers_id
    WHERE NOT $okTime
    ORDER BY x.packing_date, x.packing_start
");
$stmt->execute([":from" => $from, ":to" => $to]);
$bad = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($bad as &$b) {
    foreach (["id", "minutes", "qty", "workers"] as $k) $b[$k] = (int)$b[$k];
}
unset($b);

echo json_encode([
    "from" => $from,
    "to" => $to,
    "max_minutes" => PACKING_MAX_MINUTES,
    "rows" => $rows,
    "bad" => $bad,
], JSON_UNESCAPED_UNICODE);
