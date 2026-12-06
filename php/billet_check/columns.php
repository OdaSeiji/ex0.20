<?php
// t_checkbillet の列（材質・長さ・VN ごと）。列名の「228」は9インチの直径だが、12・14インチの行でも同じ列を使う。
// 6N01 の列（A6N01228600, A6N012281200）は 6N01A と同じ材質のため使わない（保存時は 0）。
// VN は9インチだけ。12・14インチでは 600・1200 は 0（ex0.11 と同じ）、6000 は NULL。
const BILLET_COLUMNS = [
    // key => [列名, 材質, 長さ, VN]
    "6061_1200"     => ["A60612281200",     "6061",  1200, false],
    "6061_600"      => ["A6061228600",      "6061",   600, false],
    "6063_1200"     => ["A60632281200",     "6063",  1200, false],
    "6063_600"      => ["A6063228600",      "6063",   600, false],
    "6N01A_1200"    => ["A6N01A2281200",    "6N01A", 1200, false],
    "6N01A_600"     => ["A6N01A228600",     "6N01A",  600, false],
    "6061_1200_vn"  => ["A60612281200_vn",  "6061",  1200, true],
    "6061_600_vn"   => ["A6061228600_vn",   "6061",   600, true],
    "6061_6000_vn"  => ["A60612286000_vn",  "6061",  6000, true],
    "6063_1200_vn"  => ["A60632281200_vn",  "6063",  1200, true],
    "6063_600_vn"   => ["A6063228600_vn",   "6063",   600, true],
    "6063_6000_vn"  => ["A60632286000_vn",  "6063",  6000, true],
    "6N01A_1200_vn" => ["A6N01A2281200_vn", "6N01A", 1200, true],
    "6N01A_600_vn"  => ["A6N01A228600_vn",  "6N01A",  600, true],
    "6N01A_6000_vn" => ["A6N01A2286000_vn", "6N01A", 6000, true],
];
const SIZE_ID_9INCH = 1;

// 号機ごとの置き場（2026-11-30 現場の要望。4号機の分も作っておく）
const BILLET_MACHINES = [1, 2, 3, 4];

// その日・その太さの在庫（まとめ）を返す（2026-11-30）
//   号機の行（press_machine_no 1〜4）があれば、その合計。無ければ、号機に分けない昔の行（NULL。重なっていれば新しいほう）。
//   戻り値：null（記録なし）または
//     ["check_at", "values" => [key => 本数|null], "machines" => [号機 => ["staff_name", "saved_at"]], "old" => ["staff_name"]|null]
function billetStockForDate($pdo, $sizeId, $checkAt) {
    $st = $pdo->prepare("
        SELECT c.*, s.staff_name
        FROM t_checkbillet c
        LEFT JOIN m_staff s ON s.id = c.staff_id
        WHERE c.billet_size_id = :size_id AND c.check_at = :check_at
        ORDER BY c.id DESC
    ");
    $st->execute([":size_id" => (int)$sizeId, ":check_at" => $checkAt]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) return null;
    $machineRows = array_values(array_filter($rows, fn($r) => $r["press_machine_no"] !== null));
    $values = [];
    $machines = [];
    $old = null;
    if ($machineRows) {
        foreach (BILLET_COLUMNS as $key => [$col]) {
            $sum = null;
            foreach ($machineRows as $r) {
                if ($r[$col] !== null) $sum = ($sum ?? 0) + (int)$r[$col];
            }
            $values[$key] = $sum;
        }
        foreach ($machineRows as $r) {
            $machines[(int)$r["press_machine_no"]] = ["staff_name" => $r["staff_name"], "saved_at" => $r["create_at"]];
        }
        ksort($machines);
    } else {
        $r = $rows[0];
        foreach (BILLET_COLUMNS as $key => [$col]) {
            $values[$key] = $r[$col] === null ? null : (int)$r[$col];
        }
        $old = ["staff_name" => $r["staff_name"]];
    }
    return ["check_at" => $checkAt, "values" => $values, "machines" => $machines, "old" => $old];
}
