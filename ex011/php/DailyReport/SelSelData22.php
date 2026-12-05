<?php
  /* 21/03/16作成 */
  /* 2026-12-05 ex0.20 で t_press の列を整理したので合わせた（ラムは t_press_billet_ram から。長さ・スクラップ・停止コードは列が無いので NULL） */
  $userid = "webuser";
  $passwd = "";
  // print_r($_POST);
  
  try {
      $dbh = new PDO(
          'mysql:host=localhost; dbname=extrusion; charset=utf8',
          $userid,
          $passwd,
          array(
          PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
          PDO::ATTR_EMULATE_PREPARES => false
      )
      );

      $prepare = $dbh->prepare("
      SELECT 
          t_press.id,
          t_press.press_date_at,
          t_press.dies_id,
          m_dies.die_number,
          t_press.is_washed_die,
          t_press.pressing_type_id,
          m_pressing_type.pressing_type,
          t_press.press_machine_no,
          t_press.billet_size,
          t_press.billet_length,
          t_press.plan_billet_quantities,
          t_press.actual_billet_quantities,
          NULL AS stop_code,
          DATE_FORMAT(t_press.press_start_at, '%H:%i') AS press_start_at,
          DATE_FORMAT(t_press.press_finish_at, '%H:%i') AS press_finish_at,
          t_press.actual_ram_speed,
          t_press.actual_die_temperature,
          t_press.staff_id,
          m_staff.staff_name,
          r1.ram_speed_0200 AS no1_0200_ram_speed,
          r1.ram_pressure_0200 AS no1_0200_ram_pressure,
          r1.work_temperature_0200 AS no1_0200_work_temperature,
          r1.ram_speed_1000 AS no1_1000_ram_speed,
          r1.ram_pressure_1000 AS no1_1000_ram_pressure,
          r1.work_temperature_1000 AS no1_1000_work_temperature,
          NULL AS no1_work_length,
          r2.ram_speed_0200 AS no2_0200_ram_speed,
          r2.ram_pressure_0200 AS no2_0200_ram_pressure,
          r2.work_temperature_0200 AS no2_0200_work_temperature,
          r2.ram_speed_1000 AS no2_1000_ram_speed,
          r2.ram_pressure_1000 AS no2_1000_ram_pressure,
          r2.work_temperature_1000 AS no2_1000_work_temperature,
          NULL AS no2_work_length,
          r3.ram_speed_0200 AS no3_0200_ram_speed,
          r3.ram_pressure_0200 AS no3_0200_ram_pressure,
          r3.work_temperature_0200 AS no3_0200_work_temperature,
          r3.ram_speed_1000 AS no3_1000_ram_speed,
          r3.ram_pressure_1000 AS no3_1000_ram_pressure,
          r3.work_temperature_1000 AS no3_1000_work_temperature,
          NULL AS no3_work_length,
          r4.ram_speed_0200 AS no4_0200_ram_speed,
          r4.ram_pressure_0200 AS no4_0200_ram_pressure,
          r4.work_temperature_0200 AS no4_0200_work_temperature,
          r4.ram_speed_1000 AS no4_1000_ram_speed,
          r4.ram_pressure_1000 AS no4_1000_ram_pressure,
          r4.work_temperature_1000 AS no4_1000_work_temperature,
          NULL AS no4_work_length,
          r5.ram_speed_0200 AS no5_0200_ram_speed,
          r5.ram_pressure_0200 AS no5_0200_ram_pressure,
          r5.work_temperature_0200 AS no5_0200_work_temperature,
          r5.ram_speed_1000 AS no5_1000_ram_speed,
          r5.ram_pressure_1000 AS no5_1000_ram_pressure,
          r5.work_temperature_1000 AS no5_1000_work_temperature,
          NULL AS no5_work_length,
          t_press.container_upside_stemside_temperature,
          t_press.container_upside_dieside_temperature,
          t_press.container_downside_stemside_temperature,
          t_press.container_downside_dieide_temperature,
          NULL AS scrap_weight__input,
          t_press_directive.id AS press_directive_id,
          DATE_FORMAT(t_press_directive.plan_date_at, '%y-%m-%d') AS press_directive_plan_date_at,
          t_press.press_directive_scan_file_name,
          t_press.ordersheet_id,
          t_press.first_actual_length,
          t_press.stretch_ratio,
          t_press.special_note,
          m_ordersheet.ordersheet_number,
          'dummy'

      FROM
          t_press
              LEFT JOIN
          m_dies ON t_press.dies_id = m_dies.id
              LEFT JOIN
          m_pressing_type ON t_press.pressing_type_id = m_pressing_type.id
              LEFT JOIN 
          m_staff ON t_press.staff_id = m_staff.id
          LEFT JOIN t_press_billet_ram r1 ON r1.press_id = t_press.id AND r1.billet_number = 1
          LEFT JOIN t_press_billet_ram r2 ON r2.press_id = t_press.id AND r2.billet_number = 2
          LEFT JOIN t_press_billet_ram r3 ON r3.press_id = t_press.id AND r3.billet_number = 3
          LEFT JOIN t_press_billet_ram r4 ON r4.press_id = t_press.id AND r4.billet_number = 4
          LEFT JOIN t_press_billet_ram r5 ON r5.press_id = t_press.id AND r5.billet_number = 5
          LEFT JOIN t_press_directive ON t_press.press_directive_id = t_press_directive.id
          LEFT JOIN m_ordersheet ON t_press.ordersheet_id = m_ordersheet.id

          WHERE t_press.id = :targetId
    ");

      $prepare->bindValue(':targetId', $_POST["targetId"], (INT)PDO::PARAM_INT);
      $prepare->execute();
      $result = $prepare->fetchAll(PDO::FETCH_ASSOC);

      echo json_encode($result);
  } catch (PDOException $e) {
      $error = $e->getMessage();
      echo json_encode($error);
  }
  $dbh = null;
