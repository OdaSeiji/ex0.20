<?php
function toIntOrNull($v) {
    return ($v === null || $v === "") ? null : (int)$v;
}
function toStrOrNull($v) {
    return ($v === null || $v === "") ? null : (string)$v;
}

function directiveColumns() {
    return [
        "dies_id", "die_production_number_variant_id", "plan_date_at",
        "pressing_type_id", "discard_thickness", "ram_speed", "billet_size", "billet_length",
        "billet_input_quantity", "billet_temperature", "billet_taper_heating",
        "die_temperature", "die_heating_time", "stretch_ratio", "incharge_person_id",
        "nbn_id", "press_machine", "cooling_type",
        "sub_initial", "initial", "previous_press_note",
    ];
}

function bindDirectiveValues($stmt, $p) {
    $stmt->bindValue(":dies_id", (int)$p["dies_id"], PDO::PARAM_INT);

    foreach (["die_production_number_variant_id", "pressing_type_id", "discard_thickness",
              "billet_size", "billet_length", "billet_input_quantity", "billet_temperature",
              "billet_taper_heating", "die_temperature", "incharge_person_id",
              "nbn_id", "press_machine", "cooling_type", "sub_initial", "initial"] as $col) {
        $v = toIntOrNull($p[$col] ?? null);
        $stmt->bindValue(":{$col}", $v, $v === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    }

    foreach (["plan_date_at", "ram_speed", "die_heating_time", "stretch_ratio",
              "previous_press_note"] as $col) {
        $stmt->bindValue(":{$col}", toStrOrNull($p[$col] ?? null), PDO::PARAM_STR);
    }
}

/* Validation for ex0.20 directive editor. Keep machine 4 on the existing size list until its rule is confirmed. */
function validateDirectiveConditions($pdo, $body, $existing = null) {
    // The review and reference travel with the existing bilingual directive note.
    $note = trim((string)($body["previous_press_note"] ?? ""));
    if (($body["conditions_checked"] ?? false) !== true)
        throw new RuntimeException("Xác nhận điều kiện đùn / 条件を確認してください");
    if ((int)($body["incharge_person_id"] ?? 0) < 1)
        throw new RuntimeException("Chọn người tạo phiếu / 担当者を選択");
    $hasReason = preg_match('/^\[RAM-0[123]\](?:\s|$)/m', $note);
    foreach (['billet_temperature'=>[400,550], 'die_temperature'=>[400,550],
              'die_heating_time'=>[1,8], 'discard_thickness'=>[0,150],
              'initial'=>[0,100], 'sub_initial'=>[0,100]] as $field=>[$min,$max]) {
        $v = $body[$field] ?? null;
        if (!is_numeric($v) || $v <= $min || $v >= $max) throw new RuntimeException("Invalid ".$field);
    }
    $machine = (int)($body["press_machine"] ?? 0);
    $size = (int)($body["billet_size"] ?? 0);
    $allowed = [1=>[9], 2=>[12,14], 3=>[9], 4=>[9,12,14]];
    if (!isset($allowed[$machine]) || !in_array($size, $allowed[$machine], true))
        throw new RuntimeException("Billet size does not match press machine / Kích thước billet không phù hợp máy");
    $ram = $body["ram_speed"] ?? null;
    if (!is_numeric($ram) || (float)$ram <= 0 || (float)$ram >= 50)
        throw new RuntimeException("Invalid Ram speed");
    if ((int)($body["pressing_type_id"] ?? 0) === 3) {
        if ($existing && (float)$existing["ram_speed"] === (float)$ram) {
            if ($hasReason) return;
        } elseif (directiveNeedsRamReason($pdo, $body, $existing)) {
            if (!$hasReason)
                throw new RuntimeException("Chọn lý do không tăng Ram / 増速しない理由を選択してください");
            // A recorded reason fulfills both the purpose and explanation requirements.
            return;
        }
    }
    if (!preg_match('/^\[ACT-0[1-7]\] [^\r\n]+/u', $note))
        throw new RuntimeException("Chọn mục đích / 目的を選択");
    $action = trim(preg_replace('/^\[(?:ACT-0[1-7]|RAM-0[123]|REF)\].*$/mu', '', $note));
    if (!preg_match('/[\p{L}\p{N}]/u', $action) || !preg_match('/.{3}/us', $action))
        throw new RuntimeException("Nhập hành động hoặc giải trình / 改善内容または理由を入力");
}

function directiveNeedsRamReason($pdo, $body, $existing) {
    $machine = (int)$body["press_machine"];
    $size = (int)$body["billet_size"];
    $ram = (float)$body["ram_speed"];
    // Same reference window and criteria as get_directive_history.php; do not use current or future directives.
    $stmt = $pdo->prepare("SELECT h.ram_speed FROM (
      SELECT id, plan_date_at, die_production_number_variant_id, press_machine, billet_size, pressing_type_id, ram_speed
      FROM t_press_directive WHERE dies_id=:die
      ORDER BY CASE WHEN id=:include_id THEN 0 ELSE 1 END, plan_date_at DESC,id DESC LIMIT 100
    ) h WHERE h.id<>:exclude_id AND h.plan_date_at<:date AND h.die_production_number_variant_id=:variant
      AND h.press_machine=:machine AND h.billet_size=:size AND h.pressing_type_id=3 AND h.ram_speed>0
      ORDER BY h.plan_date_at DESC,h.id DESC LIMIT 1");
    $id = $existing ? (int)$body["id"] : 0;
    $stmt->execute([":die"=>(int)$body["dies_id"],":include_id"=>$id,":exclude_id"=>$id,":date"=>$body["plan_date_at"],
        ":variant"=>(int)($body["die_production_number_variant_id"]??0),":machine"=>$machine,":size"=>$size]);
    $base = $stmt->fetchColumn();
    return $base !== false && $ram < (float)$base + 0.1 - 0.00000001;
}
