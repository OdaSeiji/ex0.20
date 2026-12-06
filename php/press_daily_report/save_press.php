<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../db.php";
require_once "press_common.php";
require_once "productivity_rules.php";

$body = json_decode(file_get_contents("php://input"), true);
if (!is_array($body) || !isset($body["press"]) || !is_array($body["press"])) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "不正なリクエストです"], JSON_UNESCAPED_UNICODE);
    exit;
}

$p       = $body["press"];
$bundle  = is_array($body["bundle"] ?? null) ? $body["bundle"] : [];
$rack    = is_array($body["rack"] ?? null) ? $body["rack"] : [];
$workLen = is_array($body["workLength"] ?? null) ? $body["workLength"] : [];
$time    = is_array($body["time"] ?? null) ? $body["time"] : [];
$pull    = is_array($body["pull"] ?? null) ? $body["pull"] : [];
$cut     = is_array($body["cut"] ?? null) ? $body["cut"] : [];
$subStaff = is_array($body["subStaff"] ?? null) ? $body["subStaff"] : [];

foreach (PRESS_REQUIRED_KEYS as $key) {
    if (!isset($p[$key]) || $p[$key] === "") {
        http_response_code(400);
        echo json_encode(["success" => false, "error" => "必須項目が不足しています: {$key}"], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

checkMachineOverlapOrExit($pdo, $p);
checkSameDayDieOrExit($pdo, $p, $body);

$pressValidationLocked = false;
try {
    acquirePressValidationLock($pdo);
    $pressValidationLocked = true;
    $pdo->beginTransaction();
    validatePressInputRules($pdo, $p, $time);
    ppValidate($pdo, $p, $time, $bundle, $rack, $workLen, $pull, $cut, $subStaff, $body["cycle_reason"] ?? "");

    $p["die_production_number_variant_id"] = resolveDieProductionNumberVariantId($pdo, toIntOrNull($p["press_directive_id"] ?? null));

    $columns = pressColumns();
    $columns[] = "created_at";
    $columns[] = "entry_source";   // 入力元：1 = ex0.20 押出日報（旧画面 ex0.11 は列の初期値 0）。作った画面の記録なので更新では変えない
    $placeholders = array_map(fn($c) => ":{$c}", $columns);
    $sql = "INSERT INTO t_press (" . implode(", ", $columns) . ") VALUES (" . implode(", ", $placeholders) . ")";
    $stmt = $pdo->prepare($sql);
    bindPressValues($stmt, $p);
    $stmt->bindValue(":created_at", date("Y-m-d"), PDO::PARAM_STR);
    $stmt->bindValue(":entry_source", 1, PDO::PARAM_INT);
    $stmt->execute();
    $pressId = (int)$pdo->lastInsertId();

    saveSubTables($pdo, $pressId, $bundle, $rack, $workLen, $time, $pull, $cut, $p["press_date_at"]);
    saveSubStaff($pdo, $pressId, $subStaff, $p["staff_id"]);
    saveBilletRam($pdo, $pressId, $p);

    $pdo->commit();
    echo json_encode(["success" => true, "press_id" => $pressId], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code($e instanceof InvalidArgumentException ? 422 : 500);
    echo json_encode(["success" => false, "error" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} finally {
    if ($pressValidationLocked) releasePressValidationLock($pdo);
}
