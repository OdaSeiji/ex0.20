-- 2026-11-30 ビレット在庫更新（billet_check.html）を号機ごとに入力できるようにする
--   現場の要望：置き場が号機ごとに分かれているので、1〜3号機（＋4号機）の担当がそれぞれ数えて入れたい
--   t_checkbillet に press_machine_no を足す。
--     1〜4  ＝ その号機の置き場の本数（1行 ＝ 1日 × 1つの太さ × 1つの号機）
--     NULL  ＝ 今までの入力（号機に分けない、1人でまとめて入れた本数）
--   その日の在庫（まとめ）＝ 号機の行があれば、その合計。無ければ NULL の行。
--   同じ日・同じ太さ・同じ号機は 1行だけ（UNIQUE）。NULL の行は今まで通り重なってもよい（昔の重複 31組があるため）。
--
-- 本番の順番：この SQL → git pull（pull だけ先にすると、ビレット在庫更新と押出計画が開けなくなる）
-- まとめて流してよい（ALTER は自動で確定する）。

USE extrusion;

ALTER TABLE t_checkbillet
  ADD COLUMN press_machine_no TINYINT NULL DEFAULT NULL
    COMMENT 'Press machine 1-4 (stock at that machine''s billet area). NULL = old input for all areas together. 2026-11-30'
    AFTER billet_size_id,
  ADD UNIQUE KEY uq_checkbillet_day_size_machine (check_at, billet_size_id, press_machine_no);

-- 確認：列が足されて、今の行は全部 NULL（machine_rows は 0）
SELECT COUNT(*) AS all_rows, SUM(press_machine_no IS NOT NULL) AS machine_rows FROM t_checkbillet;
SHOW COLUMNS FROM t_checkbillet LIKE 'press_machine_no';
