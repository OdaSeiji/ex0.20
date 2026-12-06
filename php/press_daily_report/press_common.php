<?php
function toIntOrNull($v) {
    return ($v === null || $v === "") ? null : (int)$v;
}
function toStrOrNull($v) {
    return ($v === null || $v === "") ? null : (string)$v;
}

function pressColumns() {
    $columns = [
        "dies_id", "is_washed_die", "press_date_at", "pressing_type_id", "press_machine_no",
        "billet_size", "billet_length", "plan_billet_quantities", "actual_billet_quantities",
        "press_start_at", "press_finish_at", "actual_ram_speed", "actual_die_temperature", "staff_id",
        "stretch_ratio", "first_actual_length",
        "container_upside_stemside_temperature", "container_upside_dieside_temperature",
        "container_downside_stemside_temperature", "container_downside_dieide_temperature",
        "press_directive_scan_file_name", "press_directive_id", "die_production_number_variant_id",
        "ordersheet_id", "special_note",
    ];
    // ラム速・ラム圧・温度（No.1〜5）は t_press_billet_ram に保存する（saveBilletRam）
    return $columns;
}

function bindPressValues($stmt, $p) {
    $stmt->bindValue(":dies_id", (int)$p["dies_id"], PDO::PARAM_INT);
    $stmt->bindValue(":is_washed_die", (int)$p["is_washed_die"], PDO::PARAM_INT);
    $stmt->bindValue(":press_date_at", $p["press_date_at"], PDO::PARAM_STR);
    $stmt->bindValue(":pressing_type_id", (int)$p["pressing_type_id"], PDO::PARAM_INT);
    $stmt->bindValue(":press_machine_no", (int)$p["press_machine_no"], PDO::PARAM_INT);
    $stmt->bindValue(":billet_size", (int)$p["billet_size"], PDO::PARAM_INT);
    $stmt->bindValue(":billet_length", (int)$p["billet_length"], PDO::PARAM_INT);
    $stmt->bindValue(":plan_billet_quantities", (int)$p["plan_billet_quantities"], PDO::PARAM_INT);
    $stmt->bindValue(":actual_billet_quantities", (int)$p["actual_billet_quantities"], PDO::PARAM_INT);
    $stmt->bindValue(":press_start_at", $p["press_start_at"], PDO::PARAM_STR);
    $stmt->bindValue(":press_finish_at", $p["press_finish_at"], PDO::PARAM_STR);
    $stmt->bindValue(":actual_ram_speed", $p["actual_ram_speed"], PDO::PARAM_STR);
    $stmt->bindValue(":actual_die_temperature", (int)$p["actual_die_temperature"], PDO::PARAM_INT);
    $stmt->bindValue(":staff_id", (int)$p["staff_id"], PDO::PARAM_INT);
    $stmt->bindValue(":stretch_ratio", toStrOrNull($p["stretch_ratio"] ?? null), PDO::PARAM_STR);
    $stmt->bindValue(":first_actual_length", toStrOrNull($p["first_actual_length"] ?? null), PDO::PARAM_STR);
    $stmt->bindValue(":container_upside_stemside_temperature", (int)$p["container_upside_stemside_temperature"], PDO::PARAM_INT);
    $stmt->bindValue(":container_upside_dieside_temperature", (int)$p["container_upside_dieside_temperature"], PDO::PARAM_INT);
    $stmt->bindValue(":container_downside_stemside_temperature", (int)$p["container_downside_stemside_temperature"], PDO::PARAM_INT);
    $stmt->bindValue(":container_downside_dieide_temperature", (int)$p["container_downside_dieside_temperature"], PDO::PARAM_INT);
    $stmt->bindValue(":press_directive_scan_file_name", toStrOrNull($p["press_directive_scan_file_name"] ?? null), PDO::PARAM_STR);

    $pressDirectiveId = toIntOrNull($p["press_directive_id"] ?? null);
    $stmt->bindValue(":press_directive_id", $pressDirectiveId, $pressDirectiveId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);

    $dieProductionNumberVariantId = toIntOrNull($p["die_production_number_variant_id"] ?? null);
    $stmt->bindValue(":die_production_number_variant_id", $dieProductionNumberVariantId, $dieProductionNumberVariantId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);

    $ordersheetId = toIntOrNull($p["ordersheet_id"] ?? null);
    $stmt->bindValue(":ordersheet_id", $ordersheetId, $ordersheetId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);

    $stmt->bindValue(":special_note", toStrOrNull($p["special_note"] ?? null), PDO::PARAM_STR);
}

// ラム速・ラム圧・温度（ビレット1本＝1行、2026-11-17 に t_press の no1〜no5 の列から移した）。
// 画面とのやりとりは今までどおり no{N}_{1000|0200}_{ram_speed|ram_pressure|work_temperature} のキーで行い、ここで行に直す。
const BILLET_RAM_FIELDS = ["ram_speed", "ram_pressure", "work_temperature"];
const BILLET_RAM_POSITIONS = ["1000", "0200"];

// 保存：6つの値がどれも空の No. は行を作らない（更新のときは呼ぶ前に press_id の行を消しておく）
function saveBilletRam($pdo, $pressId, $p) {
    $stmt = $pdo->prepare("
        INSERT INTO t_press_billet_ram (press_id, billet_number,
            ram_speed_1000, ram_pressure_1000, work_temperature_1000,
            ram_speed_0200, ram_pressure_0200, work_temperature_0200)
        VALUES (:press_id, :billet_number,
            :ram_speed_1000, :ram_pressure_1000, :work_temperature_1000,
            :ram_speed_0200, :ram_pressure_0200, :work_temperature_0200)
    ");
    for ($no = 1; $no <= 5; $no++) {
        $vals = [];
        foreach (BILLET_RAM_POSITIONS as $pos) {
            foreach (BILLET_RAM_FIELDS as $field) {
                $v = $p["no{$no}_{$pos}_{$field}"] ?? null;
                $v = is_string($v) ? trim($v) : $v;
                $vals["{$field}_{$pos}"] = ($v === null || $v === "") ? null : (string)$v;
            }
        }
        if (count(array_filter($vals, fn($v) => $v !== null)) === 0) continue;
        $stmt->bindValue(":press_id", $pressId, PDO::PARAM_INT);
        $stmt->bindValue(":billet_number", $no, PDO::PARAM_INT);
        foreach ($vals as $k => $v) {
            $stmt->bindValue(":{$k}", $v, $v === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        }
        $stmt->execute();
    }
}

// 読み込み：画面のキー（no1_1000_ram_speed など）にして返す。行が無い No. は null
function loadBilletRam($pdo, $pressId) {
    $out = [];
    for ($no = 1; $no <= 5; $no++) {
        foreach (BILLET_RAM_POSITIONS as $pos) {
            foreach (BILLET_RAM_FIELDS as $field) $out["no{$no}_{$pos}_{$field}"] = null;
        }
    }
    $stmt = $pdo->prepare("SELECT * FROM t_press_billet_ram WHERE press_id = :id AND billet_number BETWEEN 1 AND 5");
    $stmt->bindValue(":id", $pressId, PDO::PARAM_INT);
    $stmt->execute();
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $no = (int)$r["billet_number"];
        foreach (BILLET_RAM_POSITIONS as $pos) {
            foreach (BILLET_RAM_FIELDS as $field) $out["no{$no}_{$pos}_{$field}"] = $r["{$field}_{$pos}"];
        }
    }
    return $out;
}

// ラックのロック：この押出のラックに、後工程の記録（NG・梱包・時効）がいくつ付いているか。
// 更新はラックを全削除→再登録するため、記録があると NG は CASCADE で消え、梱包・時効は RESTRICT で失敗する。
// どれか1件でもあればラックだけは触らない（ラック以外は更新できる）。
function pressEditLocks($pdo, $pressId) {
    $count = function ($table) use ($pdo, $pressId) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM {$table} x
            JOIN t_using_aging_rack r ON r.id = x.using_aging_rack_id
            WHERE r.t_press_id = :id
        ");
        $stmt->bindValue(":id", $pressId, PDO::PARAM_INT);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    };
    return [
        "quality" => $count("t_press_quality"),
        "packing" => $count("t_packing_box"),
        "aging"   => $count("t_aging"),
    ];
}

// 副担当者（t_press_staff）を保存する。主担当（t_press.staff_id）と重複する人・重複指定は除く
function saveSubStaff($pdo, $pressId, $subStaff, $mainStaffId) {
    $ids = array_unique(array_filter(array_map("intval", $subStaff), fn($id) => $id > 0 && $id !== (int)$mainStaffId));
    $stmt = $pdo->prepare("INSERT INTO t_press_staff (t_press_id, m_staff_id) VALUES (:press_id, :staff_id)");
    foreach ($ids as $staffId) {
        $stmt->bindValue(":press_id", $pressId, PDO::PARAM_INT);
        $stmt->bindValue(":staff_id", $staffId, PDO::PARAM_INT);
        $stmt->execute();
    }
}

// t_press_directive.die_production_number_variant_id を、紐づく指示書から
// 実績側(t_press)へコピーする。指示書経由でない実績(press_directive_id無し)は対象外。
function resolveDieProductionNumberVariantId($pdo, $pressDirectiveId) {
    if ($pressDirectiveId === null) return null;
    $stmt = $pdo->prepare("SELECT die_production_number_variant_id FROM t_press_directive WHERE id = :id");
    $stmt->bindValue(":id", $pressDirectiveId, PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? $row["die_production_number_variant_id"] : null;
}

// 同じ日に同じ金型の押出がすでにあるときは、パスワードが無いと保存させない（2026-11-16）
const PRESS_DUPLICATE_PASSWORD = "1031";

// 同じ押出日・同じ金型の、ほかの押出（$excludeId は更新中の自分）を返す
function findSameDayDiePresses($pdo, $pressDateAt, $diesId, $excludeId = 0) {
    $stmt = $pdo->prepare("
        SELECT id, press_machine_no, press_start_at
        FROM t_press
        WHERE press_date_at = :date AND dies_id = :dies_id AND id <> :exclude_id
        ORDER BY press_start_at, id
    ");
    $stmt->bindValue(":date", $pressDateAt, PDO::PARAM_STR);
    $stmt->bindValue(":dies_id", (int)$diesId, PDO::PARAM_INT);
    $stmt->bindValue(":exclude_id", (int)$excludeId, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 同じ日・同じ金型があって、パスワードが違えば 409 で止める（画面はパスワードを聞いてもう一度送る）
//   更新のとき（$excludeId あり）は、押出日か金型を変えたときだけ確かめる（パスワードで通した押出を、直すたびに聞かない）
function checkSameDayDieOrExit($pdo, $p, $body, $excludeId = 0) {
    if ($excludeId) {
        $cur = $pdo->prepare("SELECT press_date_at, dies_id FROM t_press WHERE id = :id");
        $cur->bindValue(":id", (int)$excludeId, PDO::PARAM_INT);
        $cur->execute();
        $row = $cur->fetch(PDO::FETCH_ASSOC);
        if ($row && $row["press_date_at"] === $p["press_date_at"] && (int)$row["dies_id"] === (int)$p["dies_id"]) return;
    }
    $same = findSameDayDiePresses($pdo, $p["press_date_at"], $p["dies_id"], $excludeId);
    if (!$same) return;
    $password = trim((string)($body["duplicate_password"] ?? ""));
    if ($password === PRESS_DUPLICATE_PASSWORD) return;
    http_response_code(409);
    echo json_encode([
        "success"        => false,
        "duplicate_die"  => true,
        "wrong_password" => $password !== "",
        "same_presses"   => $same,
        "error"          => "同じ日に同じ金型の押出がすでにあります",
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 同じ日・同じ設備で、押出の時間が重なっていたら 409 で止める（2026-11-30 ユーザー：パスワードでも通さない、1分の重なりもだめ）
//   重なり ＝ 相手の開始 < 自分の終了 かつ 自分の開始 < 相手の終了。終了と次の開始が同じ時刻は重なりではない
//   更新のとき（$excludeId あり）は、押出日・設備・開始・終了のどれかを変えたときだけ確かめる（昔の重なっている押出も、ほかの項目は直せる）
function checkMachineOverlapOrExit($pdo, $p, $excludeId = 0) {
    $start  = substr((string)$p["press_start_at"], 0, 5);
    $finish = substr((string)$p["press_finish_at"], 0, 5);
    if ($excludeId) {
        $cur = $pdo->prepare("
            SELECT press_date_at, press_machine_no,
                   DATE_FORMAT(press_start_at, '%H:%i') AS s, DATE_FORMAT(press_finish_at, '%H:%i') AS f
            FROM t_press WHERE id = :id
        ");
        $cur->bindValue(":id", (int)$excludeId, PDO::PARAM_INT);
        $cur->execute();
        $row = $cur->fetch(PDO::FETCH_ASSOC);
        if ($row && $row["press_date_at"] === $p["press_date_at"] && (int)$row["press_machine_no"] === (int)$p["press_machine_no"]
            && $row["s"] === $start && $row["f"] === $finish) return;
    }
    $stmt = $pdo->prepare("
        SELECT t.id, d.die_number,
               DATE_FORMAT(t.press_start_at, '%H:%i') AS press_start_at,
               DATE_FORMAT(t.press_finish_at, '%H:%i') AS press_finish_at
        FROM t_press t
        LEFT JOIN m_dies d ON d.id = t.dies_id
        WHERE t.press_date_at = :date
          AND t.press_machine_no = :machine
          AND t.id <> :exclude_id
          AND t.press_start_at < CAST(:finish AS TIME)
          AND CAST(:start AS TIME) < t.press_finish_at
        ORDER BY t.press_start_at, t.id
    ");
    $stmt->bindValue(":date", $p["press_date_at"], PDO::PARAM_STR);
    $stmt->bindValue(":machine", (int)$p["press_machine_no"], PDO::PARAM_INT);
    $stmt->bindValue(":exclude_id", (int)$excludeId, PDO::PARAM_INT);
    $stmt->bindValue(":start", $start, PDO::PARAM_STR);
    $stmt->bindValue(":finish", $finish, PDO::PARAM_STR);
    $stmt->execute();
    $overlaps = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$overlaps) return;
    http_response_code(409);
    echo json_encode([
        "success"  => false,
        "overlap"  => true,
        "overlaps" => $overlaps,
        "error"    => "同じ設備で、時間が重なる押出がすでにあります",
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

const PRESS_REQUIRED_KEYS = [
    "dies_id", "is_washed_die", "press_date_at", "pressing_type_id", "press_machine_no",
    "billet_size", "billet_length", "plan_billet_quantities", "actual_billet_quantities",
    "press_start_at", "press_finish_at", "actual_ram_speed", "actual_die_temperature", "staff_id",
];

function saveSubTables($pdo, $pressId, $bundle, $rack, $workLen, $time, $pull, $cut, $pressDateAt) {
    if (count($bundle) > 0) {
        $bStmt = $pdo->prepare("
            INSERT INTO t_bundle (press_id, bundle, quantity, lot, mfg, insp, note)
            VALUES (:press_id, :bundle, :quantity, :lot, :mfg, :insp, :note)
        ");
        foreach ($bundle as $row) {
            $bStmt->execute([
                ":press_id" => $pressId,
                ":bundle"   => $row["bundle"] ?? "",
                ":quantity" => (int)($row["quantity"] ?? 0),
                ":lot"      => $row["lot"] ?? "",
                ":mfg"      => toIntOrNull($row["mfg"] ?? null),
                ":insp"     => toIntOrNull($row["insp"] ?? null),
                ":note"     => toStrOrNull($row["note"] ?? null),
            ]);
        }
    }

    if (count($rack) > 0) {
        $rStmt = $pdo->prepare("
            INSERT INTO t_using_aging_rack (t_press_id, order_number, rack_number, work_quantity)
            VALUES (:press_id, :order_number, :rack_number, :work_quantity)
        ");
        foreach ($rack as $row) {
            $rStmt->execute([
                ":press_id"      => $pressId,
                ":order_number"  => (int)($row["order_number"] ?? 0),
                ":rack_number"   => (int)($row["rack_number"] ?? 0),
                ":work_quantity" => toIntOrNull($row["work_quantity"] ?? null),
            ]);
        }
    }

    if (count($workLen) > 0) {
        $wStmt = $pdo->prepare("
            INSERT INTO t_press_work_length_quantity (press_id, billet_number, work_number, work_length, work_quantity)
            VALUES (:press_id, :billet_number, :work_number, :work_length, :work_quantity)
        ");
        foreach ($workLen as $row) {
            $len = toStrOrNull($row["work_length"] ?? null);
            $qty = toStrOrNull($row["work_quantity"] ?? null);
            if ($len === null && $qty === null) continue;
            $wStmt->execute([
                ":press_id"      => $pressId,
                ":billet_number" => (int)($row["billet_number"] ?? 0),
                ":work_number"   => (int)($row["work_number"] ?? 1),
                ":work_length"   => $len,
                ":work_quantity" => $qty,
            ]);
        }
    }

    if (count($time) > 0) {
        $tStmt = $pdo->prepare("
            INSERT INTO t_time_press (press_id, Code, time_start, time_end, time_note, time_date)
            VALUES (:press_id, :code, :time_start, :time_end, :time_note, :time_date)
        ");
        foreach ($time as $row) {
            $tStmt->execute([
                ":press_id"   => $pressId,
                ":code"       => (int)($row["code"] ?? 0),
                ":time_start" => $row["time_start"] ?? "",
                ":time_end"   => $row["time_end"] ?? "",
                ":time_note"  => toStrOrNull($row["time_note"] ?? null),
                ":time_date"  => $pressDateAt,
            ]);
        }
    }

    if (count($pull) > 0) {
        $plStmt = $pdo->prepare("
            INSERT INTO t_pull_press (press_id, pull_date, pull_no1, pull_no2, pull_start, pull_end)
            VALUES (:press_id, :pull_date, :pull_no1, :pull_no2, :pull_start, :pull_end)
        ");
        foreach ($pull as $row) {
            $plStmt->execute([
                ":press_id"   => $pressId,
                ":pull_date"  => $row["date"] ?? "",
                ":pull_no1"   => (int)($row["no1"] ?? 0),
                ":pull_no2"   => (int)($row["no2"] ?? 0),
                ":pull_start" => $row["start"] ?? "",
                ":pull_end"   => $row["end"] ?? "",
            ]);
        }
    }

    if (count($cut) > 0) {
        $ctStmt = $pdo->prepare("
            INSERT INTO t_cut_press (press_id, cut_date, cut_no1, cut_no2, cut_start, cut_end)
            VALUES (:press_id, :cut_date, :cut_no1, :cut_no2, :cut_start, :cut_end)
        ");
        foreach ($cut as $row) {
            $ctStmt->execute([
                ":press_id"  => $pressId,
                ":cut_date"  => $row["date"] ?? "",
                ":cut_no1"   => (int)($row["no1"] ?? 0),
                ":cut_no2"   => (int)($row["no2"] ?? 0),
                ":cut_start" => $row["start"] ?? "",
                ":cut_end"   => $row["end"] ?? "",
            ]);
        }
    }
}

// Input validation shared by save_press.php and update_press.php.
// Half-open intervals [start,end): consecutive intervals are permitted.
function pressValidationSeconds($value) {
    if (!preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])(?::([0-5][0-9]))?$/D', trim((string)$value), $m)) {
        throw new InvalidArgumentException("時刻が不正です / Thời gian không hợp lệ");
    }
    return (int)$m[1]*3600 + (int)$m[2]*60 + (int)($m[3] ?? 0);
}

function validatePressInputRules($pdo, $p, $time, $excludeId = 0) {
    $machine = (string)$p["press_machine_no"];
    $size = (string)$p["billet_size"];
    $allowed = ["1"=>["9"], "2"=>["12","14"], "3"=>["9"]];
    if (!isset($allowed[$machine]) || !in_array($size, $allowed[$machine], true)) {
        throw new InvalidArgumentException("設備とビレットサイズが不一致 / Billet Size không phù hợp với máy");
    }
    $start = pressValidationSeconds($p["press_start_at"]);
    $end = pressValidationSeconds($p["press_finish_at"]);
    if ($end <= $start) {
        throw new InvalidArgumentException("終了時刻が不正です / End phải lớn hơn Start");
    }
    $ranges = [];
    foreach ($time as $row) {
        $code = trim((string)($row["code"] ?? ""));
        $a = pressValidationSeconds($row["time_start"] ?? "");
        $b = pressValidationSeconds($row["time_end"] ?? "");
        if ($a >= $b) throw new InvalidArgumentException("停止時刻が不正です / Thời gian dừng không hợp lệ");
        // Stop 401 = billet jam; NG 401 is a different table.
        foreach ($ranges as $r) {
            if ($a < $r[1] && $b > $r[0]) {
                throw new InvalidArgumentException("停止時間重複 / Thời gian dừng chồng lấn: {$code} / {$r[2]}");
            }
        }
        $ranges[] = [$a,$b,$code];
    }
    $day = (string)$p["press_date_at"];
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $day);
    if (!$date || $date->format('Y-m-d') !== $day) {
        throw new InvalidArgumentException("日付が不正です / Ngày đùn không hợp lệ");
    }
    $previousDay = $date->modify('-1 day')->format('Y-m-d');
    // Include legacy records whose finish time is on the following day.
    $stmt = $pdo->prepare("SELECT id, press_date_at, press_start_at, press_finish_at
        FROM t_press WHERE press_machine_no = :machine AND id <> :id
        AND press_date_at BETWEEN :previous_day AND :press_day
        AND press_start_at IS NOT NULL AND press_finish_at IS NOT NULL");
    $stmt->execute(["machine"=>$machine, "id"=>$excludeId, "previous_day"=>$previousDay, "press_day"=>$day]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        try {
            $a = pressValidationSeconds($r["press_start_at"]);
            $b = pressValidationSeconds($r["press_finish_at"]);
        } catch (InvalidArgumentException $e) { continue; }
        if ($b === $a) continue;
        if ($b < $a) $b += 86400;
        $offset = substr((string)$r["press_date_at"], 0, 10) === $previousDay ? -86400 : 0;
        if ($start < $b + $offset && $end > $a + $offset) {
            throw new InvalidArgumentException("押出時間重複 / Trùng thời gian đùn: ID {$r['id']} ({$r['press_start_at']} - {$r['press_finish_at']})");
        }
    }
}

// Serialize writes through the two report APIs, even when no prior row exists.
function acquirePressValidationLock($pdo) {
    $stmt = $pdo->query("SELECT GET_LOCK(CONCAT('press_report:', MD5(DATABASE())), 10)");
    if ((int)$stmt->fetchColumn() !== 1) {
        throw new RuntimeException("保存処理中 / Đang có báo cáo khác được lưu, vui lòng thử lại");
    }
}
function releasePressValidationLock($pdo) {
    try {
        $stmt = $pdo->query("SELECT RELEASE_LOCK(CONCAT('press_report:', MD5(DATABASE())))");
        $stmt->closeCursor();
    } catch (Exception $e) {
        error_log("Press validation lock release failed: " . $e->getMessage());
    }
}
