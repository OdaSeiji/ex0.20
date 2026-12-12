<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../db.php";

$diesId = (int)($_GET["dies_id"] ?? 0);
$includeId = (int)($_GET["include_id"] ?? 0);
if ($diesId === 0) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("
    SELECT t.*, p.production_number AS variant_production_number,
           p.production_length AS variant_production_length
    FROM t_press_directive t
    LEFT JOIN m_die_production_number_variants v ON v.id = t.die_production_number_variant_id
    LEFT JOIN m_production_numbers p ON p.id = v.production_number_id
    WHERE t.dies_id = :dies_id
    ORDER BY CASE WHEN t.id = :include_id THEN 0 ELSE 1 END, t.plan_date_at DESC, t.id DESC
    LIMIT 100
");
$stmt->execute([":dies_id" => $diesId, ":include_id" => $includeId]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
