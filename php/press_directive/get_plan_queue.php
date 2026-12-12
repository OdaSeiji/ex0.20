<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../db.php";
$date = $_GET["date"] ?? "";
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) { http_response_code(400); echo "[]"; exit; }
$sql = "SELECT pl.id, pl.plan_date, pl.press_machine, pl.dies_id, d.die_number, d.hole,
 dm.die_diamater, pl.production_number_id, pn.production_number, pl.pressing_type_id,
 pl.quantity, pl.billet_length, pl.shift_id, pl.ordinal,
 COALESCE(
 (SELECT MAX(t.id) FROM t_press_directive t JOIN m_die_production_number_variants v ON v.id=t.die_production_number_variant_id
 WHERE t.plan_date_at=pl.plan_date AND t.dies_id=pl.dies_id AND t.press_machine=pl.press_machine
 AND t.pressing_type_id=pl.pressing_type_id AND v.production_number_id=pl.production_number_id),
 (SELECT MAX(t.id) FROM t_press_directive t WHERE t.plan_date_at=pl.plan_date AND t.dies_id=pl.dies_id
 AND t.press_machine=pl.press_machine AND t.pressing_type_id=pl.pressing_type_id)) AS directive_id,
 (SELECT MAX(t.id) FROM t_press_directive t JOIN m_die_production_number_variants v ON v.id=t.die_production_number_variant_id
 WHERE t.plan_date_at=pl.plan_date AND t.dies_id=pl.dies_id AND t.press_machine=pl.press_machine
 AND t.pressing_type_id=pl.pressing_type_id AND v.production_number_id=pl.production_number_id) AS exact_directive_id,
 (SELECT COUNT(*) FROM t_press_directive t WHERE t.plan_date_at=pl.plan_date AND t.dies_id=pl.dies_id AND t.press_machine=pl.press_machine AND t.pressing_type_id=pl.pressing_type_id) AS directive_count,
 (SELECT MAX(t.id) FROM t_press_directive t WHERE t.plan_date_at=pl.plan_date AND t.dies_id=pl.dies_id) AS same_day_directive_id,
 (SELECT COUNT(*) FROM t_press_plan p2 WHERE p2.plan_date=pl.plan_date AND p2.dies_id=pl.dies_id
 AND p2.press_machine=pl.press_machine
 AND p2.pressing_type_id=pl.pressing_type_id) AS group_count
 FROM t_press_plan pl LEFT JOIN m_dies d ON d.id=pl.dies_id
 LEFT JOIN m_dies_diamater dm ON dm.id=d.die_diamater_id
 LEFT JOIN m_production_numbers pn ON pn.id=pl.production_number_id
 WHERE pl.plan_date=:date ORDER BY pl.press_machine, pl.shift_id, pl.ordinal+0, pl.id";
$stmt=$pdo->prepare($sql); $stmt->execute([":date"=>$date]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
