<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "../db.php";
require_once "press_common.php";
require_once "productivity_rules.php";

$body = json_decode(file_get_contents("php://input"), true);
if (!is_array($body) || !isset($body["press"]) || !is_array($body["press"]) || empty($body["id"])) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "不正なリクエストです"], JSON_UNESCAPED_UNICODE);
    exit;
}

$pressId = (int)$body["id"];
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

checkMachineOverlapOrExit($pdo, $p, $pressId);
checkSameDayDieOrExit($pdo, $p, $body, $pressId);

// 後工程の記録（NG・梱包・時効）はラックにぶら下がっているので、記録があるときはラックだけ残して他を更新する
$rackLocked = array_sum(pressEditLocks($pdo, $pressId)) > 0;

$pressValidationLocked = false;
try {
    acquirePressValidationLock($pdo);
    $pressValidationLocked = true;
    $pdo->beginTransaction();
    validatePressInputRules($pdo, $p, $time, $pressId);
    $rackLocked = array_sum(pressEditLocks($pdo, $pressId)) > 0;
    ppValidate($pdo, $p, $time, $bundle, $rack, $workLen, $pull, $cut, $subStaff, $body["cycle_reason"] ?? "", $pressId, $rackLocked);

    $exists = $pdo->prepare("SELECT id FROM t_press WHERE id = :id");
    $exists->bindValue(":id", $pressId, PDO::PARAM_INT);
    $exists->execute();
    if (!$exists->fetch()) {
        throw new Exception("対象レコードが見つかりません (id: {$pressId})");
    }

    $p["die_production_number_variant_id"] = resolveDieProductionNumberVariantId($pdo, toIntOrNull($p["press_directive_id"] ?? null));

    $columns = pressColumns();
    $setClause = implode(", ", array_map(fn($c) => "{$c} = :{$c}", $columns));
    $stmt = $pdo->prepare("UPDATE t_press SET {$setClause} WHERE id = :id");
    bindPressValues($stmt, $p);
    $stmt->bindValue(":id", $pressId, PDO::PARAM_INT);
    $stmt->execute();

    // サブテーブルは一旦全削除してから現在のフォーム内容で作り直す（ラックはロック中なら触らない）
    $subTables = [
        "t_bundle" => "press_id",
        "t_using_aging_rack" => "t_press_id",
        "t_press_work_length_quantity" => "press_id",
        "t_time_press" => "press_id",
        "t_pull_press" => "press_id",
        "t_cut_press" => "press_id",
        "t_press_staff" => "t_press_id",
        "t_press_billet_ram" => "press_id",
    ];
    if ($rackLocked) {
        unset($subTables["t_using_aging_rack"]);
        $rack = [];
    }
    foreach ($subTables as $table => $col) {
        $del = $pdo->prepare("DELETE FROM {$table} WHERE {$col} = :id");
        $del->bindValue(":id", $pressId, PDO::PARAM_INT);
        $del->execute();
    }

    saveSubTables($pdo, $pressId, $bundle, $rack, $workLen, $time, $pull, $cut, $p["press_date_at"]);
    saveSubStaff($pdo, $pressId, $subStaff, $p["staff_id"]);
    saveBilletRam($pdo, $pressId, $p);

    $pdo->commit();
    echo json_encode(["success" => true, "press_id" => $pressId, "rack_locked" => $rackLocked], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code($e instanceof InvalidArgumentException ? 422 : 500);
    echo json_encode(["success" => false, "error" => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} finally {
    if ($pressValidationLocked) releasePressValidationLock($pdo);
}
