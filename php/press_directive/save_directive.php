<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../db.php";
require_once "press_directive_common.php";

$body = json_decode(file_get_contents("php://input"), true);
if (!$body || empty($body["dies_id"])) {
    echo json_encode(["status" => "error", "message" => "dies_id is required"]);
    exit;
}

$date = (string)($body["plan_date_at"] ?? "");
$die = (int)$body["dies_id"];
$machine = (int)($body["press_machine"] ?? 0);
$type = (int)($body["pressing_type_id"] ?? 0);
$planId = (int)($body["plan_id"] ?? 0);
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || !$machine || !$type) {
    echo json_encode(["status"=>"error","message"=>"Invalid directive key"]); exit;
}
$lockName = "pressdir:" . md5("$date:$die:$machine:$type");
$locked = false;
try {
    $lock = $pdo->prepare("SELECT GET_LOCK(:name, 5)");
    $lock->execute([":name"=>$lockName]);
    $locked = (int)$lock->fetchColumn() === 1;
    if (!$locked) throw new RuntimeException("Directive is being saved. Retry.");
    $pdo->beginTransaction();
    if ($planId) {
        $plan = $pdo->prepare("SELECT id FROM t_press_plan WHERE id=:id AND plan_date=:date AND dies_id=:die AND press_machine=:machine AND pressing_type_id=:type FOR UPDATE");
        $plan->execute([":id"=>$planId,":date"=>$date,":die"=>$die,":machine"=>$machine,":type"=>$type]);
        if (!$plan->fetchColumn()) throw new RuntimeException("Press Plan changed. Reload.");
    }
    $dup = $pdo->prepare("SELECT id FROM t_press_directive WHERE plan_date_at=:date AND dies_id=:die AND press_machine=:machine AND pressing_type_id=:type ORDER BY id DESC LIMIT 1");
    $dup->execute([":date"=>$date,":die"=>$die,":machine"=>$machine,":type"=>$type]);
    $existing = $dup->fetchColumn();
    if ($existing) {
        $pdo->rollBack();
        echo json_encode(["status"=>"duplicate","id"=>$existing,"message"=>"Directive already exists"]);
        return;
    }

    validateDirectiveConditions($pdo, $body);
    $cols = directiveColumns();
    $placeholders = implode(", ", array_map(fn($c) => ":{$c}", $cols));
    $colList = implode(", ", $cols);

    // entry_source：入力元 1 = ex0.20 プレス指示作成（旧画面 ex0.11 は列の初期値 0）。作った画面の記録なので更新では変えない
    $stmt = $pdo->prepare("
        INSERT INTO t_press_directive ({$colList}, created_at, entry_source)
        VALUES ({$placeholders}, CURDATE(), 1)
    ");
    bindDirectiveValues($stmt, $body);
    $stmt->execute();

    $newId = $pdo->lastInsertId();

    $pdo->commit();
    echo json_encode(["status" => "ok", "id" => $newId]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
} finally {
    if ($locked) {
        $release = $pdo->prepare("SELECT RELEASE_LOCK(:name)");
        $release->execute([":name"=>$lockName]);
    }
}
