<?php
    $userid = "webuser";
    $passwd = "";

    $start = $_REQUEST['start_date']; if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) $start = ''; // 2026-12-05 SQL に直接入るので形を確認
    $end = $_REQUEST['end_date']; if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) $end = ''; // 2026-12-05 SQL に直接入るので形を確認
    $die_number = preg_replace('/[^A-Za-z0-9%_-]/', '', $_REQUEST['die_number'] ?? ''); // 2026-12-05 SQL に直接入るので英数字だけ
    $press_type = preg_replace('/[^A-Za-z0-9%_-]/', '', $_REQUEST['press_type'] ?? ''); // 2026-12-05 SQL に直接入るので英数字だけ
    $press_machine = preg_replace('/[^A-Za-z0-9%_-]/', '', $_REQUEST['press_machine'] ?? ''); // 2026-12-05 SQL に直接入るので英数字だけ

    if ($start == ""||$end == "") {
      $add = "";
    } else {
      $add = " AND t_press.press_date_at BETWEEN '$start' AND '$end'";
    };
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

      $file_path = "../../download/prsdt.csv";
      $export_csv_title = ["Date", "machine_number", "die_number", "pressing_type", "IsWash", "Ram speed", "Die temp"];

        $export_sql = "SELECT
        DATE_FORMAT(t_press.press_date_at, '%Y-%m-%d') AS press_date,
        t_press.press_machine_no,
        m_dies.die_number,
        CASE t_press.pressing_type_id
            WHEN 1 THEN 'T'
            WHEN 2 THEN 'PT'
            ELSE 'P'
        END AS pressing_type,
        CASE t_press.is_washed_die
            WHEN 1 THEN 'No'
            WHEN 2 THEN 'Yes'
            ELSE ''
        END AS is_washed_die,
        t_press.actual_ram_speed,
        t_press.actual_die_temperature
    FROM
        t_press
            LEFT JOIN
        m_dies ON t_press.dies_id = m_dies.id
        WHERE m_dies.die_number LIKE '%$die_number%'
        $add
              AND pressing_type_id LIKE '%$press_type%'
              AND press_machine_no LIKE '%$press_machine%'
    ORDER BY t_press.press_date_at DESC";

      foreach ($export_csv_title as $key => $val) {
          $export_header[] = mb_convert_encoding($val, 'UTF-8', 'UTF-8');
      }
      { // 2026-12-05 サーバーにファイルを書かず、そのままダウンロードさせる（ex0.20 のフォルダには書けないため）
          header("Content-Type: text/csv; charset=UTF-8");
          header('Content-Disposition: attachment; filename="prsdt.csv"');
          $file = new SplFileObject("php://output", "w");
          $file->fputcsv($export_header);
          $stmt = $dbh->query($export_sql);
          while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
              $file->fputcsv(mb_convert_encoding($row, 'UTF-8', 'UTF-8'));
          }
      }
      
  } catch (PDOException $e) {
      print('Connection failed:'.$e->getMessage());
      die();
  }
  $dbh = null;
