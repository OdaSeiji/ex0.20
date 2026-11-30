<?php
// 太さごとの棚卸しの記録（新しい順に60件）
//   machine 1〜4：その号機の記録
//   machine 0（まとめ）：日ごとのまとめ（号機の行の合計。号機に分けない昔の行はそのまま）（2026-11-30）
header("Content-Type: application/json; charset=UTF-8");
require_once "../db.php";
require_once "columns.php";

$sizeId  = (int)($_GET["size_id"] ?? 0);
$machine = (int)($_GET["machine"] ?? 0);

if (in_array($machine, BILLET_MACHINES, true)) {
    $select = [];
    foreach (BILLET_COLUMNS as $key => [$col]) {
        $select[] = "c.`{$col}` AS `{$key}`";
    }
    $stmt = $pdo->prepare("
        SELECT c.id, c.check_at, c.staff_id, s.staff_name, " . implode(", ", $select) . "
        FROM t_checkbillet c
        LEFT JOIN m_staff s ON s.id = c.staff_id
        WHERE c.billet_size_id = :size_id AND c.press_machine_no = :machine
        ORDER BY c.check_at DESC, c.id DESC
        LIMIT 60
    ");
    $stmt->execute([":size_id" => $sizeId, ":machine" => $machine]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
    exit;
}

// まとめ：新しい日から60日分
$dates = $pdo->prepare("
    SELECT DISTINCT check_at FROM t_checkbillet
    WHERE billet_size_id = :size_id AND check_at IS NOT NULL
    ORDER BY check_at DESC
    LIMIT 60
");
$dates->execute([":size_id" => $sizeId]);
$out = [];
foreach ($dates->fetchAll(PDO::FETCH_COLUMN) as $d) {
    $s = billetStockForDate($pdo, $sizeId, $d);
    if (!$s) continue;
    $row = ["check_at" => $d, "machines" => $s["machines"], "old" => $s["old"]];
    foreach ($s["values"] as $k => $v) $row[$k] = $v;
    $out[] = $row;
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
