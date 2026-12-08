<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../db.php";
require_once "press_directive_common.php";

$body = json_decode(file_get_contents("php://input"), true);
if (!$body || empty($body["id"]) || empty($body["dies_id"])) {
    echo json_encode(["status" => "error", "message" => "id and dies_id are required"]);
    exit;
}

try {
    $pdo->beginTransaction();
    // Preserve the plan identity of an existing directive.
    $existing = $pdo->prepare("SELECT dies_id, plan_date_at, press_machine, pressing_type_id, ram_speed FROM t_press_directive WHERE id=:id FOR UPDATE");
    $existing->execute([":id"=>(int)$body["id"]]);
    $row = $existing->fetch(PDO::FETCH_ASSOC);
    if (!$row) throw new RuntimeException("Directive not found");
    foreach (["dies_id","plan_date_at","press_machine","pressing_type_id"] as $key) {
        if ((string)$row[$key] !== (string)($body[$key] ?? "")) throw new RuntimeException("Directive identity cannot be changed");
    }
    if (!empty($body["plan_id"])) {
        $plan = $pdo->prepare("SELECT id FROM t_press_plan WHERE id=:id AND plan_date=:date AND dies_id=:die AND press_machine=:machine AND pressing_type_id=:type");
        $plan->execute([":id"=>(int)$body["plan_id"],":date"=>$row["plan_date_at"],":die"=>$row["dies_id"],":machine"=>$row["press_machine"],":type"=>$row["pressing_type_id"]]);
        if (!$plan->fetchColumn()) throw new RuntimeException("Press Plan changed. Reload.");
    }

    validateDirectiveConditions($pdo, $body, $row);
    $cols = directiveColumns();
    $setList = implode(", ", array_map(fn($c) => "{$c} = :{$c}", $cols));

    $stmt = $pdo->prepare("UPDATE t_press_directive SET {$setList} WHERE id = :id");
    bindDirectiveValues($stmt, $body);
    $stmt->bindValue(":id", (int)$body["id"], PDO::PARAM_INT);
    $stmt->execute();

    $pdo->commit();
    echo json_encode(["status" => "ok"]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
