# 2025/02/06

billet charge page 作成。ビレットストック情報。`press directive`からビレットサイズと、長さはデフォルト値として入力した方がいい。その為には、上部の表を読み込んだ際に、その二つの値も読み込んでおいて、表の中に仕込む。表示しない。表の改造をしないと。

![](./img/20250206-01.png)

デフォルト値をどうやって入れるか、悩む。

# 2025/02/12

どうやって、正しい値を入力したか？確認しやすくする。まずは、選択した PressDirective のマシン番号、インチサイズ、を大きく表示する。これは、完了。ビレットベンダー名を入れるのは、`select`要素。これは完成。一度、ビレットストックに入力を開始したら、他の金型は選べないようにする。または、選んだら、別の設備の、ビレットストックを表示するようにする。つまり、ビレットストックを管理する表が必要になる。

# 2025/02/13

最初に選ぶべきは、設備名。その後、金型を選ぶ。の流れではないか？それとは別にビレットストックのページを作る。
![](./img/20250213-01.png)
ここまでできた。次は、マシンナンバーによって、押出指示書をフィルタリングして表示する。ここまでは OK。次ビレットストックの表。これを作るのはいいが、いまいち 3 号機の状態が良く分からない。ここは明日相談。

# 2025/02/24

久しぶりに、再構築開始。ビレットストックを追加するときのバリデーションを完成させる。ビレットのロット番号入れるとき、SMC の場合、過去の実績値を出す。その為には、材質も把握しなければならない。PressDirective を選んだ時、ビレットサイズ、材質を引き継ぐ。材質の送信、受領 OK。次は、ビレット番号を選択式にする。サブウィンドウを開いて選択式にしないとだめ。少しめんどくさいので、下に候補を示すテーブルを表示しよう。

# 2025/03/06

`ProductionNumberV3`を使ってみて、以下の問題点。

- 品番修正時、修正モードであるにもかかわらず、'Save'ボタンがアクティブになり、間違えて押してしまう。
- `Update`モードに入っているにもかかわらず、`Update`ボタンがアクティブにならない。
- データを最初に読み込んでいるのか？修正後のデータがリロードしないと反映しない。
- 削除時、削除してもリストが反映しない。
- Delete は独立させた方がいい

# 2025/05/06

金型メンテナンスページを作りたい。index.html はヘッダーと中身を変えたが、これ、読み込み異常がでてタブレットで使えないので、従来の作り方に変更したい。

まずは、今の動きの遅い SQL を作り直す。押出が終わった金型の抽出。100 回分ぐらいあればいいかな？

これがメインテーブルの`SQL`。だいぶややこしい。一か所目のややこしさは、前回金型を洗浄してから、何回目の押出になっているか？だろう。`t_press` から引っ張ってきているが、これは、さすがにベースは、`m_dies`でやるべきではないか？

```SQL
SELECT
    t_press.dies_id,
    m_dies.die_number,
    SUM(CASE WHEN(
                CONCAT(t_press.press_date_at, ' ', DATE_FORMAT(t_press.press_start_at, '%H:%i')) > (
                    SELECT
                        MAX(IFNULL(t_dies_status.do_sth_at, '2000-01-01 00:00')) AS do_sth_date
                    FROM
                        m_dies
                        LEFT JOIN
                            t_dies_status
                        ON  t_dies_status.dies_id = m_dies.id
                    WHERE
                        m_dies.id = t_press.dies_id
                    AND (
                            t_dies_status.die_status_id = 4
                        OR  t_dies_status.die_status_id = 10
                        )
                    GROUP BY
                        m_dies.id
                )
            ) THEN 1 ELSE 0 END) AS is_washed_die,
    CONCAT(t10.die_status, ' ', IFNULL(t10.tank, '')) AS die_status,
    t10.die_status_id,
    SUBSTRING_INDEX(staff_name, ' ', - 1) AS name,
    t10.note,
    DATE_FORMAT(t10.do_sth_at, '%y-%m-%d %H:%i') AS do_sth_at,
    t10.specific_value
FROM
    t_press
    LEFT JOIN
        m_dies
    ON  t_press.dies_id = m_dies.id
    LEFT JOIN
        (
            SELECT
                t_dies_status.dies_id,
                m_die_status.die_status,
                t_dies_status.die_status_id,
                t_dies_status.do_sth_at,
                t_dies_status.note,
                t_dies_status.staff_id,
                m_staff.staff_name,
                t_dies_status.tank,
                t_dies_status.specific_value
            FROM
                t_dies_status
                LEFT JOIN
                    m_die_status
                ON  t_dies_status.die_status_id = m_die_status.id
                LEFT JOIN
                    m_staff
                ON  t_dies_status.staff_id = m_staff.id
                LEFT JOIN
                    (
                        SELECT
                            t_dies_status.dies_id,
                            t_dies_status.die_status_id,
                            MAX(t_dies_status.do_sth_at) AS do_sth_at,
                            t_dies_status.staff_id,
                            t_dies_status.tank
                        FROM
                            t_dies_status
                        GROUP BY
                            t_dies_status.dies_id
                    ) AS t10
                ON  t_dies_status.dies_id = t10.dies_id
                AND t_dies_status.do_sth_at = t10.do_sth_at
            WHERE
                t10.dies_id IS NOT NULL
        ) AS t10
    ON  t10.dies_id = t_press.dies_id
GROUP BY
    dies_id
ORDER BY
    CASE die_status
        WHEN 'Grinding' THEN 9
        WHEN 'Wire cutting' THEN 8
        WHEN 'NG' THEN 7
        WHEN 'NG Rz/Die mark' THEN 6
        WHEN 'NG Kích thước' THEN 5
        WHEN 'Washing' THEN 4
        WHEN 'OK' THEN 3
        WHEN 'Measuring' THEN 2
        WHEN 'On rack' THEN 1
        ELSE 0
    END DESC,
    is_washed_die DESC,
    die_number ASC
;
```

完全ではないが以下である程度コピーできたのではないか？

```SQL
WITH q_last_wash_date AS (
    SELECT
        t_dies_status.dies_id,
        MAX(t_dies_status.do_sth_at) AS last_wash_date
    FROM
        t_dies_status
    WHERE
        t_dies_status.die_status_id = 4
    GROUP BY
        t_dies_status.dies_id
),
press_date_query AS (
    SELECT
        t_press.dies_id,
        CONCAT(t_press.press_date_at, " ", t_press.press_finish_at) AS press_date
    FROM
        t_press
),
press_cnt_query AS (
    SELECT
        q_last_wash_date.dies_id,
        COUNT(press_date_query.dies_id) AS press_cnt
    FROM
        q_last_wash_date
        LEFT JOIN press_date_query
        ON q_last_wash_date.dies_id = press_date_query.dies_id
    WHERE
        q_last_wash_date.last_wash_date < press_date_query.press_date
    GROUP BY q_last_wash_date.dies_id
),
update_info_query AS (
    SELECT
        t1.dies_id,
        DATE_FORMAT(t1.do_sth_at, '%y/%m/%d') AS update_date,
        m_staff.staff_name,
        m_die_status.die_status,
        t1.die_status_id
    FROM t_dies_status AS t1
    LEFT JOIN m_staff
        ON t1.staff_id = m_staff.id
    LEFT JOIN m_die_status
        ON t1.die_status_id = m_die_status.id
    WHERE t1.do_sth_at = (
        SELECT MAX(t2.do_sth_at)
        FROM t_dies_status AS t2
        WHERE t1.dies_id = t2.dies_id
    )
)
SELECT
    m_dies.id,
    m_dies.die_number,
    IFNULL(press_cnt_query.press_cnt, 0) AS press_cnt,
    update_info_query.update_date,
    update_info_query.staff_name,
    ifnull(update_info_query.die_status_id, 0) AS dies_status_id,
    update_info_query.die_status
FROM
    m_dies
LEFT JOIN press_cnt_query
    ON press_cnt_query.dies_id = m_dies.id
LEFT JOIN update_info_query
    ON update_info_query.dies_id = m_dies.id
ORDER BY FIELD(dies_status_id, 4, 2, 10, 8, 0), die_number
```

ただ、これを見ていると、プレスが終わった金型が分からない。on_rack の金型を押出ししたら、on_rack では無いという事。
つまり、金型メンテナンス作業に見合った表示にしていかないとならない。押出が終わっても、洗浄しないで、on_rack した金型は、現状は押出可能になる。でも、押出が終わって、その後、何の情報もない金型は、現場に放置されているという事。まずは、その金型を上位に表示すべきではないか？それとは別に型別に、前回の洗浄から何回押出したかは表示する。
型別の押出日、と型別の最新情報を比較して、押出日以降の記録が無い場合、その金型は洗浄もされていないという事。押出が終わった金型は、洗浄するか、ラックに保管するか？のどちらかを選ぶ。洗浄した金型は、メンテナンスして、ラックに戻す。
では、型別の最終押出日を抽出する`SQL`、、、苦手な奴。以下、完成形

```sql
#########################
# 型別、最終押出日の抽出SQL
SELECT
	t1.id,
	t1.dies_id,
	t1.press_date_at
FROM
	t_press AS t1
WHERE
	concat(t1.press_date_at, " ", t1.press_start_at) = (
		SELECT MAX(CONCAT(t2.press_date_at, " ", t2.press_start_at))
		FROM t_press AS t2
		WHERE t1.dies_id = t2.dies_id
	)
ORDER BY t1.dies_id
;
```

次は、型別の型情報。

```SQl
WITH dies_last_pressed_date_query AS (
	SELECT
		t1.id,
		t1.dies_id,
		t1.press_date_at
	FROM
		t_press AS t1
	WHERE
		concat(t1.press_date_at, " ", t1.press_start_at) = (
			SELECT MAX(CONCAT(t2.press_date_at, " ", t2.press_start_at))
			FROM t_press AS t2
			WHERE t1.dies_id = t2.dies_id
		)
	ORDER BY t1.dies_id
	) , dies_last_status_date_query AS (
	SELECT
		t1.id,
		t1.dies_id,
		t1.do_sth_at
	FROM t_dies_status AS t1
	WHERE t1.do_sth_at = (
		SELECT MAX(t2.do_sth_at)
		FROM t_dies_status AS t2
		WHERE t1.dies_id = t2.dies_id
		)
	)
SELECT *
FROM dies_last_pressed_date_query
INNER JOIN dies_last_status_date_query
 ON dies_last_pressed_date_query.dies_id = dies_last_status_date_query.dies_id
;
```

これで型別の最新の`status`がいつ入力されているか明確になった。なので、押出したけど、`status`が入力されていない金型を抽出すればいい。以下がその`SQL`。

```SQL
WITH dies_last_pressed_date_query AS (
	SELECT
		t1.id,
		t1.dies_id,
		concat(t1.press_date_at, " ", t1.press_start_at) AS press_date_at
	FROM
		t_press AS t1
	WHERE
		concat(t1.press_date_at, " ", t1.press_start_at) = (
			SELECT MAX(CONCAT(t2.press_date_at, " ", t2.press_start_at))
			FROM t_press AS t2
			WHERE t1.dies_id = t2.dies_id
		)
	ORDER BY t1.dies_id
	) , dies_last_status_date_query AS (
	SELECT
		t1.id,
		t1.dies_id,
		t1.do_sth_at,
		t1.die_status_id
	FROM t_dies_status AS t1
	WHERE t1.do_sth_at = (
		SELECT MAX(t2.do_sth_at)
		FROM t_dies_status AS t2
		WHERE t1.dies_id = t2.dies_id
		)
	)
SELECT *
FROM dies_last_pressed_date_query
INNER JOIN dies_last_status_date_query
	ON dies_last_pressed_date_query.dies_id = dies_last_status_date_query.dies_id
WHERE dies_last_pressed_date_query.press_date_at > dies_last_status_date_query.do_sth_at
ORDER BY dies_last_pressed_date_query.dies_id
;
```

これで、結構な金型が出てくる。確かに、押出後の情報がなさそう。

```sql
WITH dies_last_pressed_date_query AS(
    SELECT
        t1.id,
        t1.dies_id,
        concat(t1.press_date_at, " ", t1.press_start_at) AS press_date_at
    FROM
        t_press AS t1
    WHERE
        concat(t1.press_date_at, " ", t1.press_start_at) = (
            SELECT
                MAX(CONCAT(t2.press_date_at, " ", t2.press_start_at))
            FROM
                t_press AS t2
            WHERE
                t1.dies_id = t2.dies_id
        )
    ORDER BY
        t1.dies_id
),
dies_last_status_date_query AS(
    SELECT
        t1.id,
        t1.dies_id,
        t1.do_sth_at,
        t1.die_status_id
    FROM
        t_dies_status AS t1
    WHERE
        t1.do_sth_at = (
            SELECT
                MAX(t2.do_sth_at)
            FROM
                t_dies_status AS t2
            WHERE
                t1.dies_id = t2.dies_id
        )
)
SELECT
    dies_last_pressed_date_query.dies_id,
    date_format(dies_last_pressed_date_query.press_date_at, '%y/%m/%d') AS press_date_at,
    m_dies.die_number
FROM
    dies_last_pressed_date_query
    INNER JOIN
        dies_last_status_date_query
    ON  dies_last_pressed_date_query.dies_id = dies_last_status_date_query.dies_id
    LEFT JOIN
        m_dies
    ON  dies_last_pressed_date_query.dies_id = m_dies.id
WHERE
    dies_last_pressed_date_query.press_date_at > dies_last_status_date_query.do_sth_at
    #ORDER BY dies_last_pressed_date_query.dies_id
ORDER BY
    press_date_at DESC
;
```

これで出てくる中に、同じ時間に、on_rack と、nitriding の両方をやっている金型が有る。もう一つ、めんどくさい事に、同じ日に、同じ処理をしているものがある。もう一つ、日付の比較が上手くいっていないかも。文字列と、日付型の比較になっているのが問題かも。
苦肉の策だがやや修正して精度を上げたもの

```sql
WITH dies_last_pressed_date_query AS (
	SELECT
        t1.id,
        t1.dies_id,
        t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND AS press_date_at
    FROM
        t_press AS t1
    WHERE
        t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND = (
            SELECT
                MAX(t2.press_date_at + INTERVAL TIME_TO_SEC(t2.press_start_at) SECOND)
            FROM
                t_press AS t2
            WHERE
                t1.dies_id = t2.dies_id
        )
    ORDER BY
        t1.dies_id
	) , dies_last_status_date_query AS (
	SELECT
		t1.id,
		t1.dies_id,
		t1.do_sth_at,
		t1.die_status_id
	FROM t_dies_status AS t1
	WHERE t1.do_sth_at = (
		SELECT MAX(t2.do_sth_at)
		FROM t_dies_status AS t2
		WHERE t1.dies_id = t2.dies_id
            AND
            t2.die_status_id IN (4, 10)
		)
	)
SELECT
	dies_last_pressed_date_query.dies_id,
	date_format(dies_last_pressed_date_query.press_date_at, '%y/%m/%d') AS press_date_at,
	m_dies.die_number
FROM dies_last_pressed_date_query
INNER JOIN dies_last_status_date_query
	ON dies_last_pressed_date_query.dies_id = dies_last_status_date_query.dies_id
LEFT JOIN m_dies
	ON dies_last_pressed_date_query.dies_id = m_dies.id
WHERE
	dies_last_pressed_date_query.press_date_at > dies_last_status_date_query.do_sth_at
	AND
	dies_last_status_date_query.die_status_id != 8
ORDER BY press_date_at desc
```

ただ、これだと、これまでに何回押出したか、不明。前回の洗浄記録から、何回の押出をしたのか、算出する必要がある。

```sql
# 型別の押出回数
SELECT
	t3.dies_id,
	COUNT(*) as no_wash_press
FROM t_press AS t3
WHERE t3.press_date_at + INTERVAL TIME_TO_SEC(t3.press_start_at) SECOND >
	(
	SELECT
		t1.do_sth_at
	FROM t_dies_status AS t1
	WHERE t3.dies_id = t1.dies_id
			and
			t1.do_sth_at = (
		SELECT MAX(t2.do_sth_at)
		FROM t_dies_status AS t2
		WHERE t1.dies_id = t2.dies_id
            AND
            t2.die_status_id = 4
		)
	)

GROUP BY t3.dies_id
;
```

結構出てくる。2 型確認したが、確かに洗浄の記録が無い。恐らく、洗浄の記録が正しく入っていない。結論

```sql
WITH dies_last_pressed_date_query AS (
	SELECT
        t1.id,
        t1.dies_id,
        t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND AS press_date_at
    FROM
        t_press AS t1
    WHERE
        t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND = (
            SELECT
                MAX(t2.press_date_at + INTERVAL TIME_TO_SEC(t2.press_start_at) SECOND)
            FROM
                t_press AS t2
            WHERE
                t1.dies_id = t2.dies_id
        )
    ORDER BY
        t1.dies_id
	) , dies_last_status_date_query AS (
	SELECT
		t1.id,
		t1.dies_id,
		t1.do_sth_at,
		t1.die_status_id
	FROM t_dies_status AS t1
	WHERE t1.do_sth_at = (
		SELECT MAX(t2.do_sth_at)
		FROM t_dies_status AS t2
		WHERE t1.dies_id = t2.dies_id
            AND
            t2.die_status_id IN (4, 10)
		)
	) , dies_no_wash_press_time_query AS (

	SELECT
		t3.dies_id,
		COUNT(*) as no_wash_press
	FROM t_press AS t3
	WHERE t3.press_date_at + INTERVAL TIME_TO_SEC(t3.press_start_at) SECOND >
		(
		SELECT
			t1.do_sth_at
		FROM t_dies_status AS t1
		WHERE t3.dies_id = t1.dies_id
				and
				t1.do_sth_at = (
			SELECT MAX(t2.do_sth_at)
			FROM t_dies_status AS t2
			WHERE t1.dies_id = t2.dies_id
	            AND
	            t2.die_status_id = 4
			)
		)

	GROUP BY t3.dies_id


	)
SELECT
	dies_last_pressed_date_query.dies_id,
	date_format(dies_last_pressed_date_query.press_date_at, '%y/%m/%d') AS press_date_at,
	ifnull(dies_no_wash_press_time_query.no_wash_press, 0) AS no_wash_press,
	m_dies.die_number
FROM dies_last_pressed_date_query
INNER JOIN dies_last_status_date_query
	ON dies_last_pressed_date_query.dies_id = dies_last_status_date_query.dies_id
left JOIN dies_no_wash_press_time_query
	ON dies_no_wash_press_time_query.dies_id = dies_last_status_date_query.dies_id
LEFT JOIN m_dies
	ON dies_last_pressed_date_query.dies_id = m_dies.id
WHERE
	dies_last_pressed_date_query.press_date_at > dies_last_status_date_query.do_sth_at
	AND
	dies_last_status_date_query.die_status_id != 8
ORDER BY press_date_at DESC
;
```

これも正しくないかも。押出後、ラックに載せていればそれも問題ない。つまり、最終の押出記録以降に、洗浄記録が無い又はラックに載せた記録が無い。いや、ちゃんと、ラックに載せているか、洗浄の記録があるものは、リスト対象外になっている。

次は、洗浄が終わった金型のリストアップ。押出の終わった金型のリストアップの様に、洗浄は終わったが、次の工程が入力されていない金型。型別の、最終洗浄日のリストアップと、型別の、洗浄日以外の最終情報（ラックとか、grind とか）のリストアップ。

```sql
SELECT
    t1.id,
    t1.dies_id,
    t1.do_sth_at,
    t1.die_status_id
FROM
    t_dies_status AS t1
WHERE
	t1.do_sth_at =
    (SELECT
            MAX(t2.do_sth_at) AS last_wash_date_time
        FROM
            t_dies_status AS t2
        WHERE
            t2.die_status_id = 4
                AND t2.dies_id = t1.dies_id)
;
```

型別の、最終洗浄日の抽出 SQL。

```sql
WITH latest_wash_date_query AS(
    SELECT
        # t1.id,
        t1.dies_id,
        t1.do_sth_at,
        t1.die_status_id
    FROM
        t_dies_status AS t1
    WHERE
        t1.do_sth_at = (
            SELECT
                MAX(t2.do_sth_at) AS last_wash_date_time
            FROM
                t_dies_status AS t2
            WHERE
                t2.die_status_id = 4
            AND t2.dies_id = t1.dies_id
        )
),
latest_without_wash_date_query AS(
    SELECT
        # t1.id,
        t1.dies_id,
        t1.do_sth_at,
        t1.die_status_id
    FROM
        t_dies_status AS t1
    WHERE
        t1.do_sth_at = (
            SELECT
                MAX(t2.do_sth_at) AS last_wash_date_time
            FROM
                t_dies_status AS t2
            WHERE
                t2.die_status_id IN(5, 6, 7, 8, 9, 10)
            AND t2.dies_id = t1.dies_id
        )
)
SELECT
    latest_wash_date_query.dies_id,
    m_dies.die_number,
    date_format(latest_wash_date_query.do_sth_at, '%y/%m/%d') AS wash_date
FROM
    latest_wash_date_query
    INNER JOIN
        latest_without_wash_date_query
    ON  latest_wash_date_query.dies_id = latest_without_wash_date_query.dies_id
    LEFT JOIN
        m_dies
    ON  latest_wash_date_query.dies_id = m_dies.id
WHERE
    latest_wash_date_query.do_sth_at > latest_without_wash_date_query.do_sth_at
ORDER BY
    wash_date DESC,
    m_dies.die_number
```

こんな感じか。

少し問題があり、表を、INSERT する必要がある。どうやってやるんだっけ？一行一行やった方がいいかな？

```html
<table id="data-table">
  <tr>
    <td>Value 1</td>
    <td>Value 2</td>
  </tr>
  <tr>
    <td>Value 3</td>
    <td>Value 4</td>
  </tr>
  <tr>
    <td>Value 5</td>
    <td>Value 6</td>
  </tr>
</table>
<button id="send-data">データ送信</button>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
  $("#send-data").click(function () {
    const data = [];
    $("#data-table tr").each(function () {
      const row = [];
      $(this)
        .find("td")
        .each(function () {
          row.push($(this).text());
        });
      if (row.length > 0) {
        data.push(row);
      }
    });

    // AJAXでデータを送信
    $.ajax({
      url: "insert.php",
      method: "POST",
      data: { tableData: JSON.stringify(data) },
      success: function (response) {
        console.log("データ送信成功: " + response);
      },
      error: function (error) {
        console.log("エラー: " + error);
      },
    });
  });
</script>
```

これに対して

```php
<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "your_database_name";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("接続失敗: " . $conn->connect_error);
}

$tableData = json_decode($_POST['tableData']);

foreach ($tableData as $row) {
    $sql = "INSERT INTO your_table_name (column1, column2) VALUES ('$row[0]', '$row[1]')";
    if ($conn->query($sql) === TRUE) {
        echo "新しいレコードが作成されました";
    } else {
        echo "エラー: " . $sql . "<br>" . $conn->error;
    }
}

$conn->close();
?>
```

となるそうである。かなり簡単。まずは、表の配列を作る事からかな。

```javascript
$("#wash_die__img").on("click", function () {
  const now = new Date();
  const hours = now.getHours();
  const minutes = now.getMinutes();
  const seconds = now.getSeconds();
  const currentTime = `${hours}:${minutes}:${seconds}`;
  const currentDayteTime = $("#washing_date__input").val() + " " + currentTime;
  const tankNumber = $("#tank_number__select").val();
  const data = [];
  var dieIdObj;

  dieIdObj = $("#after_press_dies__table tr.selected-record td:nth-child(1)");

  dieIdObj.each(function () {
    const row = [];
    data.push([$(this).html(), currentDayteTime, tankNumber]);
  });
  console.log(data);
});
```

データを送る側の表の配列の準備はこんな感じか。

もう一つ、右側に、洗浄中の金型を表示しないと。最新の情報が金型洗浄中なら、それは洗浄中。

```sql
SELECT
    t1.dies_id,
    m_dies.die_number,
    t1.tank,
    date_format(t1.do_sth_at, '%m/%d') as wash_date_at
FROM
    t_dies_status AS t1
    left join
        m_dies
    on  t1.dies_id = m_dies.id
WHERE
    t1.do_sth_at = (
        SELECT
            MAX(t2.do_sth_at)
        FROM
            t_dies_status AS t2
        WHERE
            t1.dies_id = t2.dies_id
        GROUP BY
            t2.dies_id
    )
and t1.die_status_id = 4
order by
    t1.do_sth_at desc;
```

デバッグ用に型の履歴を表示したのはいいが、同じ金型の押出履歴も出した方がいい。

```sql
SELECT
	t_press.id,
	m_dies.die_number,
	date_format(t_press.press_date_at, '%y/%m/%d') AS press_date
FROM t_press
LEFT JOIN m_dies
	ON t_press.dies_id = m_dies.id
WHERE t_press.dies_id = 123
ORDER BY press_date_at desc
;
```

洗浄記録を作る。まずは、タンク番号、洗浄日、金型選択がされているとき、ボタンをアクティブにする。

![](./img/20250520-01.png)
![](./img/20250520-02.png)

```
基本的に、

●と◎：金型洗浄終わり（ReadPressが表示）→押出可→押出実施：
➀OK：そのままで次回押出可（回数：０→１；状態：ReadyPress）
➁NG：ダイスマーク/成形不良など　→押出人、WEBに更新し（NG状態を選択する）→NeedWashing（洗浄必要）

○：初回テスト/修正後テスト/条件テストなど。。。
NGあったら→押出人、WEBに更新し（NG状態を選択する）→NeedWashing（洗浄必要）


ReadyPress状態は「押出回数：２回以下」
```

改造が必要な SQL はこちら。

```sql
WITH dies_last_pressed_date_query AS(
    SELECT
        t1.id,
        t1.dies_id,
        t1.pressing_type_id,
        t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND AS press_date_at
    FROM
        t_press AS t1
    WHERE
        t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND = (
            SELECT
                MAX(t2.press_date_at + INTERVAL TIME_TO_SEC(t2.press_start_at) SECOND)
            FROM
                t_press AS t2
            WHERE
                t1.dies_id = t2.dies_id
        )
    ORDER BY
        t1.dies_id
),
dies_last_status_date_query AS(
    SELECT
        t1.id,
        t1.dies_id,
        t1.do_sth_at,
        t1.die_status_id
    FROM
        t_dies_status AS t1
    WHERE
        t1.do_sth_at = (
            SELECT
                MAX(t2.do_sth_at)
            FROM
                t_dies_status AS t2
            WHERE
                t1.dies_id = t2.dies_id
            AND t2.die_status_id IN(4, 10)
        )
),
dies_no_wash_press_time_query AS(
    SELECT
        t3.dies_id,
        COUNT(*) as no_wash_press
    FROM
        t_press AS t3
    WHERE
        t3.press_date_at + INTERVAL TIME_TO_SEC(t3.press_start_at) SECOND > (
            SELECT
                t1.do_sth_at
            FROM
                t_dies_status AS t1
            WHERE
                t3.dies_id = t1.dies_id
            and t1.do_sth_at = (
                    SELECT
                        MAX(t2.do_sth_at)
                    FROM
                        t_dies_status AS t2
                    WHERE
                        t1.dies_id = t2.dies_id
                    AND t2.die_status_id = 4
                )
        )
    GROUP BY
        t3.dies_id
),
dies_id_last_diemark_ng_query AS(
    SELECT
        t1.dies_id,
        t1.do_sth_at
    FROM
        t_dies_status AS t1
        LEFT JOIN
            dies_last_pressed_date_query
        ON  dies_last_pressed_date_query.dies_id = t1.dies_id
    WHERE
        t1.do_sth_at = (
            SELECT
                MAX(t2.do_sth_at)
            FROM
                t_dies_status AS t2
            WHERE
                t1.dies_id = t2.dies_id
            and t2.die_status_id = 31
        )
    AND t1.do_sth_at > dies_last_pressed_date_query.press_date_at
)
SELECT
    dies_last_pressed_date_query.dies_id,
    date_format(dies_last_pressed_date_query.press_date_at, '%y/%m/%d') AS press_date_at,
    m_dies.die_number,
    m_pressing_type.pressing_type,
    ifnull(dies_no_wash_press_time_query.no_wash_press, 0) AS no_wash_press,
    # dies_id_last_diemark_ng_query.dies_id,
    if(dies_id_last_diemark_ng_query.dies_id IS NULL, '', 'NG') AS die_mark
FROM
    dies_last_pressed_date_query
    INNER JOIN
        dies_last_status_date_query
    ON  dies_last_pressed_date_query.dies_id = dies_last_status_date_query.dies_id
    left JOIN
        dies_no_wash_press_time_query
    ON  dies_no_wash_press_time_query.dies_id = dies_last_status_date_query.dies_id
    LEFT JOIN
        m_dies
    ON  dies_last_pressed_date_query.dies_id = m_dies.id
    LEFT JOIN
        m_pressing_type
    ON  dies_last_pressed_date_query.pressing_type_id = m_pressing_type.id
    LEFT join
        dies_id_last_diemark_ng_query
    ON  dies_last_pressed_date_query.dies_id = dies_id_last_diemark_ng_query.dies_id
WHERE
    dies_last_pressed_date_query.press_date_at > dies_last_status_date_query.do_sth_at
AND dies_last_status_date_query.die_status_id != 8
ORDER BY
    press_date_at DESC,
    die_number
```

デバッグ用の`input`窓を作ったので、少しデバッグしてみる。それと、メンバーを入力できるようにしたい。それも、ここ最近よくやっている人を上位に出すようにする。過去 1 か月分を元に、ソートしたい。

SELECT \*
FROM テーブル名
WHERE 日付カラム <= DATE_SUB(CURDATE(), INTERVAL 1 MONTH);

```sql
WITH experience_staff AS(
    SELECT
        t_dies_status.staff_id,
        COUNT(*) AS cnt
    FROM
        t_dies_status
    WHERE
        t_dies_status.die_status_id = 8
    AND t_dies_status.do_sth_at >= DATE_SUB(CURDATE(), INTERVAL 2 MONTH)
    GROUP BY
        t_dies_status.staff_id
)
SELECT
    m_staff.id,
    m_staff.staff_name,
    ifnull(experience_staff.cnt, 0) AS cnt
FROM
    m_staff
    LEFT JOIN
        experience_staff
    ON  experience_staff.staff_id = m_staff.id
ORDER BY
    cnt DESC,
    m_staff.id
;
```

こうかな、、、2 か月の内で、最も頻度が高い人を上位に出すようにした。スタッフリストの作成部分も OK。ただし、最初の読み込みがだいぶ時間がかかる。
判定用のカラムを追加したいが、だいぶ場所が無い。

![](./img/20250521-01.png)
この表に判定結果を示すカラムを追加したい。

```sql

WITH dies_last_pressed_date_query AS(
    SELECT
        t1.id,
        t1.dies_id,
        t1.pressing_type_id,
        t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND AS press_date_at
    FROM
        t_press AS t1
    WHERE
        t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND = (
            SELECT
                MAX(t2.press_date_at + INTERVAL TIME_TO_SEC(t2.press_start_at) SECOND)
            FROM
                t_press AS t2
            WHERE
                t1.dies_id = t2.dies_id
                AND
					 t2.press_date_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)

        ) and
        t1.press_date_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
    ORDER BY
        t1.dies_id
),
dies_last_status_date_query AS(
    SELECT
        t1.id,
        t1.dies_id,
        t1.do_sth_at,
        t1.die_status_id
    FROM
        t_dies_status AS t1
    WHERE
        t1.do_sth_at = (
            SELECT
                MAX(t2.do_sth_at)
            FROM
                t_dies_status AS t2
            WHERE
                t1.dies_id = t2.dies_id
            AND t2.die_status_id IN(4, 10)
        )
),
dies_no_wash_press_time_query AS(
    SELECT
        t3.dies_id,
        COUNT(*) as no_wash_press
    FROM
        t_press AS t3
    WHERE
        t3.press_date_at + INTERVAL TIME_TO_SEC(t3.press_start_at) SECOND > (
            SELECT
                t1.do_sth_at
            FROM
                t_dies_status AS t1
            WHERE
                t3.dies_id = t1.dies_id
            and t1.do_sth_at = (
                    SELECT
                        MAX(t2.do_sth_at)
                    FROM
                        t_dies_status AS t2
                    WHERE
                        t1.dies_id = t2.dies_id
                    AND t2.die_status_id = 4
                )
        )
    GROUP BY
        t3.dies_id
),
dies_id_last_diemark_ng_query AS(
    SELECT
        t1.dies_id,
        t1.do_sth_at
    FROM
        t_dies_status AS t1
        LEFT JOIN
            dies_last_pressed_date_query
        ON  dies_last_pressed_date_query.dies_id = t1.dies_id
    WHERE
        t1.do_sth_at = (
            SELECT
                MAX(t2.do_sth_at)
            FROM
                t_dies_status AS t2
            WHERE
                t1.dies_id = t2.dies_id
            and t2.die_status_id IN(31, 32)
        )
    AND t1.do_sth_at > dies_last_pressed_date_query.press_date_at
)
SELECT
    dies_last_pressed_date_query.dies_id,
    date_format(dies_last_pressed_date_query.press_date_at, '%m/%d') AS press_date_at,
    m_dies.die_number,
    m_pressing_type.pressing_type,
    ifnull(dies_no_wash_press_time_query.no_wash_press, 0) AS no_wash_press,
    # dies_id_last_diemark_ng_query.dies_id,
    if(dies_id_last_diemark_ng_query.dies_id IS NULL, '', 'NG') AS die_mark,
    case
    	when m_pressing_type.id = 1
#    		then '〇'
			then if(dies_id_last_diemark_ng_query.dies_id IS NOT NULL, 'Wash', 'Rack')
    	when m_pressing_type.id = 2
#    		then '◎'
			then if((dies_id_last_diemark_ng_query.dies_id IS not NULL) or (no_wash_press > 1), 'Wash', 'Rack')
    	when m_pressing_type.id = 3
#    		then '●'
			then if((dies_id_last_diemark_ng_query.dies_id IS not NULL) or (no_wash_press > 1), 'Wash', 'Rack')
#			then if((no_wash_press > 1), 'Wash', 'Rack')

   END AS action

FROM
    dies_last_pressed_date_query
    INNER JOIN
        dies_last_status_date_query
    ON  dies_last_pressed_date_query.dies_id = dies_last_status_date_query.dies_id
    left JOIN
        dies_no_wash_press_time_query
    ON  dies_no_wash_press_time_query.dies_id = dies_last_status_date_query.dies_id
    LEFT JOIN
        m_dies
    ON  dies_last_pressed_date_query.dies_id = m_dies.id
    LEFT JOIN
        m_pressing_type
    ON  dies_last_pressed_date_query.pressing_type_id = m_pressing_type.id
    LEFT join
        dies_id_last_diemark_ng_query
    ON  dies_last_pressed_date_query.dies_id = dies_id_last_diemark_ng_query.dies_id
WHERE
    dies_last_pressed_date_query.press_date_at > dies_last_status_date_query.do_sth_at
AND dies_last_status_date_query.die_status_id != 8
ORDER BY
    dies_last_pressed_date_query.press_date_at DESC,
    die_number
```

これが今使っている最終形。直近 1 年以内に絞った。多分、ソート機能が必要。その前に、入力の部分を進める。入力は出来るようになった。まだ戻らないけど、、、処理が終わったら、該当する金型をハッチングしている方がいい。どこにインサートされたか分からないから。

Rack の入力も出来るようにしよう。という事で、Washing タンクと、ラックの入れかをしたい。では、現在ラッキングしている金型を出したい。金型別の最新の情報が

```sql
SELECT
    t1.dies_id,
    m_dies.die_number,
    date_format(t1.do_sth_at, '%m/%d') AS on_rack
FROM
    t_dies_status AS t1
    LEFT JOIN
        m_dies
    ON  t1.dies_id = m_dies.id
WHERE
    t1.do_sth_at = (
        SELECT
            MAX(t2.do_sth_at) AS do_sth_at
        FROM
            t_dies_status AS t2
        WHERE
            t1.dies_id = t2.dies_id
            AND
            t2.die_status_id = 10
    )
ORDER BY
    date_format(t1.do_sth_at, '%y-%m-%d') DESC,
    die_number
LIMIT 50
;
```

表の切替も OK。時間切れの場合、元の表にするのも OK。次は、washing タンクに移した場合、右側の表でその金型を表示する。必要なのは、金型 ID、と処理日に一致する部分を反転する機能。これ出来たけど、`die_id`を元に判断してしまうと、`t_die_status`からデータを消去するときに問題になるね。同じ金型で次に情報が入っているとき、そこを消すことが出来ない。なので、`t_die_status`の id を取っていないとだめですね。

![](./img/20250524-01.png)

`Washing Tank`も、`t_die_status.id`を表にする。OK。次は、右ウィンドウから左に戻す方。戻すのは出来た。次は、戻した金型に色を塗る事。完了。次は、右ウィンドウに検索用の input 要素を加えること。OK。次は、Racking をする人の、option を最適化すること。スタッフのリストも最適化できた。ほぼ、終わりが見えてきた。最後は、金型の履歴。これは、`press`と`status`の両方を見たい。日付、プレスまたは、status 情報。

```sql
SELECT
#    date_time,
    date_format(date_time, '%y/%m/%d %H:%i') AS date_time1,
#    die_status_id,
    m_die_status.die_status
FROM
    (
        SELECT
            cast(concat(t_press.press_date_at, ' ', t_press.press_start_at) AS DATETIME) AS date_time,
            11 AS die_status_id
        FROM
            t_press
        WHERE
            t_press.dies_id = @die_id
        UNION
        SELECT
            t_dies_status.do_sth_at AS date_time,
            t_dies_status.die_status_id
        FROM
            t_dies_status
        WHERE
            t_dies_status.dies_id = @die_id
    ) AS t1
    LEFT JOIN
        m_die_status
    on  t1.die_status_id = m_die_status.id
ORDER BY
    t1.date_time desc
```

有る金型の t_press と t_dies_status を合わせた表。これを実行するには、下記、INSERT を実行する事

```sql
INSERT INTO m_die_status (id, die_status) VALUES (11, 'Press')
```

選択した金型の履歴の表示 OK。ほぼこのページは完成した？
完成していない。洗浄した金型をラックに入れる所が無い。まずは、Rack モードの時、tank ナンバーは必要ない。色々考えたが、一つ下に、左側にタンク、右側にラックの表を作るのがいいだろう。

色々不具合。右の表から戻すことが出来なくなっている。

色々ありすぎたので、位置から作り直している。アクティブな表を作ることとしよう。

テーブルの下に、タンクナンバーとかセレクトが欲しい。
そこらへんは終わって、`activate`も OK。

次は、`after-press`テーブルでクリックした場合、`washing`テーブルに移動するところ。

一つ目、〇のフォントを変えてみるか？変えた、違いが分からない。
次は、選択した金型を戻すところ。

```javascript
sendData = {
  // dieStatudId: JSON.stringify(dieStatusId),
  dieStatudId: dieStatusId,
};
```

配列を、`php`に送るところでかなり躓く。コメントアウトしているのが、以前のやり方。今回の配列は、`dieStatusId`だけを送っているので、直接送ってしまっていいみたい。これが表形式の配列を送る場合は、コメントアウトしている方を使うべき。

次は、`cancel`ボタンを active にする方法。
まずは、両方の金型を選択できないようにすべきでは？washing までは出来た。次は、racking。このプログラムのこの部分は良くないね。。。

```javascript
$(document).on(
  "click",
  "table#washing_dies__table thead, table#racking_dies__table thead",
  function () {
    if ($(this).parent("table").prop("class") === "inactive__table") {
      let idName;
      idName = $(this).parent("table").prop("id");
      switch (idName) {
        case "racking_dies__table": // racking mode
          $("#racking_dies__table").removeClass("inactive__table");
          $("#washing_dies__table").addClass("inactive__table");
          $("caption.washing-dies__caption").addClass("inactive__caption");
          $("caption.racking-dies__caption").removeClass("inactive__caption");
          $("#racking__div").removeClass("inactive__div");
          $("#washing__div").addClass("inactive__div");
          $("#washing__div select").val("0").addClass("required-input");

          $("#after_press_dies__table .selected-record").removeClass(
            "selected-record",
          );

          // make staff select
          staffOrderMode = 10;
          makeRackingStaffSelect();

          break;
        case "washing_dies__table": // washing mode
          $("#washing_dies__table").removeClass("inactive__table");
          $("#racking_dies__table").addClass("inactive__table");
          $("caption.racking-dies__caption").addClass("inactive__caption");
          $("caption.washing-dies__caption").removeClass("inactive__caption");
          $("#washing__div").removeClass("inactive__div");
          $("#racking__div").addClass("inactive__div");

          $("#after_press_dies__table .selected-record").removeClass(
            "selected-record",
          );
          break;
      }
    }
  },
);
```

それぞれ分けて作った方がいい。二つをまとめて作る意味がない。地味だが矢印の file ネームを数字で分けるのは分かりにくい。次、racking から戻す方。ほぼ、やりきったかな。

各テーブルの、検索も付けた。
いよいよ file＿name のテーブルを作る

```sql
CREATE TABLE t_dies_status_filename (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_name VARCHAR(100),
    time_stamp TIMESTAMP,
    t_dies_status_id INT
);
```

```sql
ALTER TABLE t_dies_status_filename
ADD CONSTRAINT fk_t_dies_status
FOREIGN KEY (t_dies_status_id)
REFERENCES
```

上ではエラーが出るかな、、、

```sql
ALTER TABLE `t_dies_status_filename`
	ADD CONSTRAINT `FK_t_dies_status_filename_t_dies_status` FOREIGN KEY (`t_dies_status_id`) REFERENCES `t_dies_status` (`id`);
```

ファイルのアップロード。アップロードプログラム自身はあっさり動く。次は、アップロードされたファイル名の表示。アップロードされた写真を拡大する機能の実装。
その為には、クリックされたファイルの`alt`属性にファイル名を付けること。

型修正用のスタッフリストを作る。
保存するところまで完了。もう少し仕上げ、、、だいぶできた。次は TEST ボタンの activeation

# 2025/06/08

次は、金型の履歴の表示。写真の表示も出来るようになった。
写真の保存先を、従来の場所と同じフォルダーにできた。次は、`t_dies_status`に入っている写真をどう表示するか？
一番簡単なのは、写真の呼び出しの`sql`に従来の写真情報も読み出せてしまうように改造。

```sql
        SELECT
          t_dies_status_filename.file_name
        FROM t_dies_status_filename
        WHERE t_dies_status_filename.t_dies_status_id = :die_status_id
```

このぐらいなら、出来そうだが、、

```sql
WITH all_data_table AS(
    SELECT
        t_dies_status_filename.file_name
    FROM
        t_dies_status_filename
    WHERE
        t_dies_status_filename.t_dies_status_id = 20082
    UNION
    SELECT
        t_dies_status.file_url AS file_name
    FROM
        t_dies_status
    WHERE
        t_dies_status.id = 20082
)
SELECT
    *
FROM
    all_data_table
WHERE
    all_data_table.file_name IS NOT NULL
```

こんな感じ

# V3 製作開始

V2 は何とか終わったが、内容が非常に不甲斐ない。少し丁寧に作って、全体をすっきりさせたい。まずは、翻訳機能の実装。今のままだと、ページ別の名前の割り振りが出来ずに短縮系の使い方が上手くいかない。ので、カラムを一つ追加する。

```sql
ALTER TABLE m_title_name
ADD COLUMN page_number INT;
```

まずは、レイアウトを全体的に完成させるべき。そのうえで、共通で使える部分は共通に書いていく。V3 作成中。

窒化も加えられないか、見てみよう。
二つの表にデータがバラバラになっているので、これを比較してみる。`t_dies_status`にはほとんど窒化の情報は入ってきていない。なので`t_nitriding`を見ればいい。そうすると、型別の前回窒化からの押出長さを算出する。

```sql
with latest_nitriding_date_by_dies_id as (
  SELECT
    m_dies.id as dies_id,
    IFNULL(t10.nitriding_date_at, DATE_FORMAT('2021-1-1', '%Y-%d-%m')) as nitriding_date_at
  from m_dies
  left join (
    select
      t10.dies_id,
      t10.nitriding_date_at
    from t_nitriding as t10
    where t10.nitriding_date_at = (
      select
        max(t2.nitriding_date_at)
      from t_nitriding as t2
      where t2.dies_id = t10.dies_id
      group by t2.dies_id
      )
    ) as t10
  on m_dies.id = t10.dies_id
), dies_id_and_production_weight as (
select
  m_dies.id as dies_id,
  m_production_numbers.specific_weight
from m_dies
left join m_production_numbers
  on m_dies.production_number_id = m_production_numbers.id
)
select
  t1.dies_id,
  m_dies.die_number,
  ROUND(SUM((3.14159 * POWER(t1.billet_size * 25.4 / 2, 2)
    * t1.billet_length * 0.001 * 2.70 * t1.actual_billet_quantities / 1000)
    / specific_weight /1000), 2) as length_km,
  count(t1.id) as press_count
from t_press as t1
left join dies_id_and_production_weight
  on t1.dies_id = dies_id_and_production_weight.dies_id
left join m_dies
  on t1.dies_id = m_dies.id
where t1.press_date_at >
  (
    select latest_nitriding_date_by_dies_id.nitriding_date_at
    from latest_nitriding_date_by_dies_id
    where latest_nitriding_date_by_dies_id.dies_id = t1.dies_id
  )
group by t1.dies_id
order by length_km desc
;
select
  t1.dies_id,
  t1.nitriding_date_at
from t_nitriding as t1
where t1.nitriding_date_at = (
  select
    max(t2.nitriding_date_at)
  from t_nitriding as t2
  where t2.dies_id = t1.dies_id
  group by t2.dies_id
  )
;
```

こんな感じではないだろうか。いや、もしかしたら、一回も窒化していないやつは、ここに出てこないとか。。。これは修正済み。さらに多数本押しは、その分減らさないとですね。それと、窒化後のプレス回数で管理していないですね。窒化後の洗浄回数。

```sql
with latest_nitriding_date_by_dies_id as (
  SELECT
    m_dies.id as dies_id,
    IFNULL(t10.nitriding_date_at, DATE_FORMAT('2021-1-1', '%Y-%d-%m')) as nitriding_date_at
  from m_dies
  left join (
    select
      t10.dies_id,
      t10.nitriding_date_at
    from t_nitriding as t10
    where t10.nitriding_date_at = (
      select
        max(t2.nitriding_date_at)
      from t_nitriding as t2
      where t2.dies_id = t10.dies_id
      group by t2.dies_id
      )
    ) as t10
  on m_dies.id = t10.dies_id
), dies_id_and_production_weight as (
select
  m_dies.id as dies_id,
  m_production_numbers.specific_weight
from m_dies
left join m_production_numbers
  on m_dies.production_number_id = m_production_numbers.id
), washing_count_after_nitriding_by_dies_id as (
select
  t20.dies_id,
  count(t20.dies_id) as washing_count_after_nitriding
from t_dies_status as t20
where
  t20.die_status_id = 4
  and
  t20.do_sth_at >
  (
    select
      latest_nitriding_date_by_dies_id.nitriding_date_at
    from
      latest_nitriding_date_by_dies_id
    where
      latest_nitriding_date_by_dies_id.dies_id = t20.dies_id
  )
group by t20.dies_id
order by t20.dies_id
)
select
  t1.dies_id,
  m_dies.die_number,
  ROUND(SUM((3.14159 * POWER(t1.billet_size * 25.4 / 2, 2)
    * t1.billet_length * 0.001 * 2.70 * t1.actual_billet_quantities / 1000)
    / specific_weight /1000 / m_dies.hole), 2) as length_km_after_nitiriding,
  count(t1.id) as press_count_after_nitriding,
  ifnull(washing_count_after_nitriding, 0) as washing_count_after_nitiriding
from t_press as t1
left join dies_id_and_production_weight
  on t1.dies_id = dies_id_and_production_weight.dies_id
left join m_dies
  on t1.dies_id = m_dies.id
left join washing_count_after_nitriding_by_dies_id
  on t1.dies_id = washing_count_after_nitriding_by_dies_id.dies_id
where t1.press_date_at >
  (
    select latest_nitriding_date_by_dies_id.nitriding_date_at
    from latest_nitriding_date_by_dies_id
    where latest_nitriding_date_by_dies_id.dies_id = t1.dies_id
  )
group by t1.dies_id
order by length_km_after_nitiriding desc
;
```

これで出来るように放ったが、これに total lenth とか total washing とか入れるとなると、更に長くなる。元々、t_dies の左結合が出来るようになるべきじゃないか。作り直すかな、、、考え方として、型別の、前回の窒化からの、押出距離、洗浄回数、と押出距離、洗浄回数。
では、まずは、`m_dies`へ左結合できるように前回の窒化からの押出距離、洗浄回数を出してみよう。押出距離は出た。次は洗浄回数。出来た。次は、トータルの押出距離。次は、型別の洗浄回数。

```sql
set @washing_die_status = 4;
set @specific_gravity_of_aluminum = 2.70;
set @pi = 3.141459;
set @inch = 25.4;
with latest_nitriding_date_by_dies_id as (
  SELECT
    m_dies.id as dies_id,
    IFNULL(t10.nitriding_date_at, DATE_FORMAT('2021-1-1', '%Y-%m-%d')) as nitriding_date_at
  from m_dies
  left join (
    select
      t10.dies_id,
      t10.nitriding_date_at
    from t_nitriding as t10
    where t10.nitriding_date_at = (
      select
        max(t2.nitriding_date_at)
      from t_nitriding as t2
      where t2.dies_id = t10.dies_id
      group by t2.dies_id
      )
    ) as t10
  on m_dies.id = t10.dies_id
), profile_length_after_nitriding_by_dies_id as (
  select
    t_press.dies_id,
    round(SUM(((@pi * POWER(t_press.billet_size * @inch / 2, 2)
      * t_press.billet_length * 0.001 * @spcific_grabity_of_alminium
      * t_press.actual_billet_quantities / 1000)
      / specific_weight /1000 / m_dies.hole)), 2) as length_km_after_nitiriding
  #  count(t_press.id) as press_count_after_nitriding
  from latest_nitriding_date_by_dies_id
  left join t_press
    on t_press.dies_id = latest_nitriding_date_by_dies_id.dies_id
  left join m_dies
    on latest_nitriding_date_by_dies_id.dies_id = m_dies.id
  left join m_production_numbers
    on m_dies.production_number_id = m_production_numbers.id
  where t_press.press_date_at > latest_nitriding_date_by_dies_id.nitriding_date_at
  group by t_press.dies_id
), washing_count_after_nitriding_by_dies_id as (
  select
    t_dies_status.dies_id,
    count(t_dies_status.dies_id) as washing_count_after_nitriding
  from t_dies_status
  left join latest_nitriding_date_by_dies_id
    on t_dies_status.dies_id = latest_nitriding_date_by_dies_id.dies_id
  where
    t_dies_status.die_status_id = @washing_die_status
    and
    t_dies_status.do_sth_at > latest_nitriding_date_by_dies_id.nitriding_date_at
  group by t_dies_status.dies_id
), dies_id_and_production_weight as (
select
  m_dies.id as dies_id,
  m_dies.hole,
  m_production_numbers.specific_weight
from m_dies
left join m_production_numbers
  on m_dies.production_number_id = m_production_numbers.id
), total_profile_length_by_dies_id as (
  select
    t_press.dies_id,
    round(SUM(((@pi * POWER(t_press.billet_size * @inch / 2, 2)
        * t_press.billet_length * 0.001 * @specific_gravity_of_aluminum
        * t_press.actual_billet_quantities / 1000)
        / specific_weight /1000 / hole)), 2) as total_profile_length
  from t_press
  left join dies_id_and_production_weight
    on t_press.dies_id = dies_id_and_production_weight.dies_id
  group by t_press.dies_id
), total_washing_count_by_dies_id as (
  select
    t_dies_status.dies_id,
    count(*) as count
  from t_dies_status
  where t_dies_status.die_status_id = 4
  group by t_dies_status.dies_id
)
select
  m_dies.id,
  m_dies.die_number,
  ifnull(profile_length_after_nitriding_by_dies_id.length_km_after_nitiriding, 0)
    as profile_length_after_nitriding,
  ifnull(washing_count_after_nitriding_by_dies_id.washing_count_after_nitriding, 0)
    as washing_count_after_nitriding,
  ifnull(total_profile_length_by_dies_id.total_profile_length, 0) as total_profile_length,
  ifnull(total_washing_count_by_dies_id.count, 0) as total_washing_count
from m_dies
left join profile_length_after_nitriding_by_dies_id
  on m_dies.id = profile_length_after_nitriding_by_dies_id.dies_id
left join washing_count_after_nitriding_by_dies_id
  on washing_count_after_nitriding_by_dies_id.dies_id = m_dies.id
left join total_profile_length_by_dies_id
  on total_profile_length_by_dies_id.dies_id = m_dies.id
left JOIN total_washing_count_by_dies_id
  on total_washing_count_by_dies_id.dies_id = m_dies.id
order by profile_length_after_nitriding_by_dies_id.length_km_after_nitiriding desc
```

これかな。。。
これをページの一番下に入れますか。。。html は出来た。
窒化の履歴と、型別の履歴も表示できた。
表のフィルター掛けをオブジェクト化できた。

次は、表のソート機能。
汎用的に、実装完了。で、一回も窒化していない金型が有るらしい。なので、単純に窒化の記録を一覧表示し、型番で検索できるようにする。

なんでか、after press table が表示されなくなる問題が発生。いま、改めてみてみると、なんとも無駄の多いというか、理解の苦しむ`SQL`になっているので、改定する。

ここは、現場に有る金型で、洗うか、ラッキング記録の無い金型。

- 型別の最新の押出の後に、洗い、ラッキングの情報が無い金型。
  まずは、型別の最新の押出の抽出。それらの金型の洗いか、ラッキングの最新情報が有れば、表示しない。

```sql
WITH latest_press_date_by_die_id AS(
  SELECT
    t1.id as press_id,
    t1.dies_id,
    t1.pressing_type_id,
    t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND AS press_date_at
  FROM
    t_press AS t1
  WHERE
    t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND = (
      SELECT
        MAX(t2.press_date_at + INTERVAL TIME_TO_SEC(t2.press_start_at) SECOND)
      FROM
        t_press AS t2
      WHERE
        t1.dies_id = t2.dies_id
      AND t2.press_date_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
    )
  and t1.press_date_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
  ORDER BY
    t1.dies_id
), latest_washing_or_racking_date_by_die_id as (
  SELECT
    t1.id as t_dies_status_id,
    t1.dies_id,
    t1.do_sth_at,
    t1.die_status_id
  FROM
    t_dies_status AS t1
  WHERE
    t1.do_sth_at = (
      SELECT
        MAX(t2.do_sth_at)
      FROM
        t_dies_status AS t2
      WHERE
        t1.dies_id = t2.dies_id
      AND t2.die_status_id IN(@washing, @racking)
      and t2.do_sth_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
    )
  and t1.do_sth_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
)
select
  latest_press_date_by_die_id.dies_id,
  latest_press_date_by_die_id.press_date_at,
  latest_washing_or_racking_date_by_die_id.die_status_id,
  latest_washing_or_racking_date_by_die_id.do_sth_at
from latest_press_date_by_die_id
left join latest_washing_or_racking_date_by_die_id
  on latest_press_date_by_die_id.dies_id = latest_washing_or_racking_date_by_die_id.dies_id
where latest_press_date_by_die_id.press_date_at > latest_washing_or_racking_date_by_die_id.do_sth_at
;
WITH latest_press_date_by_die_id AS(
  SELECT
    t1.id as press_id,
    t1.dies_id,
    t1.pressing_type_id,
    t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND AS press_date_at
  FROM
    t_press AS t1
  WHERE
    t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND = (
      SELECT
        MAX(t2.press_date_at + INTERVAL TIME_TO_SEC(t2.press_start_at) SECOND)
      FROM
        t_press AS t2
      WHERE
        t1.dies_id = t2.dies_id
      AND t2.press_date_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
    )
  and t1.press_date_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
  ORDER BY
    t1.dies_id
), latest_washing_or_racking_date_by_die_id as (
  SELECT
    t1.id as t_dies_status_id,
    t1.dies_id,
    t1.do_sth_at,
    t1.die_status_id
  FROM
    t_dies_status AS t1
  WHERE
    t1.do_sth_at = (
      SELECT
        MAX(t2.do_sth_at)
      FROM
        t_dies_status AS t2
      WHERE
        t1.dies_id = t2.dies_id
      AND t2.die_status_id IN(@washing, @racking)
      and t2.do_sth_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
    )
  and t1.do_sth_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
)
select
  latest_press_date_by_die_id.dies_id,
  latest_press_date_by_die_id.press_date_at,
  latest_washing_or_racking_date_by_die_id.die_status_id,
  latest_washing_or_racking_date_by_die_id.do_sth_at
from latest_press_date_by_die_id
left join latest_washing_or_racking_date_by_die_id
  on latest_press_date_by_die_id.dies_id = latest_washing_or_racking_date_by_die_id.dies_id
where latest_press_date_by_die_id.press_date_at > latest_washing_or_racking_date_by_die_id.do_sth_at
;

```

この SQL で押出後に、洗浄、または、ラッキングをしていない金型がリストアップされた。軸にしているのは die_id。もう一つ必要なのが、その押出を含め、前回の洗浄から何回目の押出になっているのか？また、その押出後に、NG 判定がされているのか？
つまり、最新の洗浄記録から、何回押出したのかを型別に出す SQL。

```sql
with latest_washing_date_by_dies_id as(
  select
    t1.dies_id as dies_id,
    t1.do_sth_at as washing_date
  from
    t_dies_status as t1
  where
    t1.die_status_id = @washing
  AND t1.do_sth_at = (
      select
        max(t2.do_sth_at)
      from
        t_dies_status as t2
      where
        t2.die_status_id = @washing
      and t2.dies_id = t1.dies_id
    )
)
select
  t3.dies_id,
  count(*) as pree_count_no_wash
from
  t_press as t3
  left join
    latest_washing_date_by_dies_id
  on  t3.dies_id = latest_washing_date_by_dies_id.dies_id
where
  latest_washing_date_by_dies_id.washing_date < t3.press_date_at + INTERVAL TIME_TO_SEC(t3.press_start_at) SECOND
group by
  t3.dies_id
```

これで型別の洗浄後の押出回数。

```sql
set @washing = 4;
with ranked_washing as (
  select
    t1.dies_id,
    t1.do_sth_at as washing_date,
    row_number() over (partition by t1.dies_id order by t1.do_sth_at desc) as rn
  from
    t_dies_status t1
  where
    t1.die_status_id = @washing
),
latest_washing_date_by_dies_id as (
  select dies_id, washing_date
  from ranked_washing
  where rn = 1
)
select
  t3.dies_id,
  count(*) as press_count_no_wash
from t_press as t3
left join latest_washing_date_by_dies_id latest
  on t3.dies_id = latest.dies_id
where latest.washing_date < t3.press_date_at + interval time_to_sec(t3.press_start_at) second
group by t3.dies_id
;
```

こっちの方が早いか。
残るは、押出後に NG 判定されている金型の抽出。

```sql
set @washing = 4;
set @ng_surface = 31;
set @ng_dimension = 32;

WITH latest_press_date_by_die_id AS(
  SELECT
    t1.id as press_id,
    t1.dies_id,
    t1.pressing_type_id,
    t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND AS press_date_at
  FROM
    t_press AS t1
  WHERE
    t1.press_date_at + INTERVAL TIME_TO_SEC(t1.press_start_at) SECOND = (
      SELECT
        MAX(t2.press_date_at + INTERVAL TIME_TO_SEC(t2.press_start_at) SECOND)
      FROM
        t_press AS t2
      WHERE
        t1.dies_id = t2.dies_id
      AND t2.press_date_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
    )
  and t1.press_date_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
  ORDER BY
    t1.dies_id
), latest_washing_date_by_dies_id as(
  select
    t1.dies_id as dies_id,
    t1.do_sth_at as washing_date
  from
    t_dies_status as t1
  where
    t1.die_status_id = @washing
  AND t1.do_sth_at = (
      select
        max(t2.do_sth_at)
      from
        t_dies_status as t2
      where
        t2.die_status_id = @washing
      and t2.dies_id = t1.dies_id
    )
), latest_washing_or_racking_date_by_die_id as (
  SELECT
    t1.id as t_dies_status_id,
    t1.dies_id,
    t1.do_sth_at,
    t1.die_status_id
  FROM
    t_dies_status AS t1
  WHERE
    t1.do_sth_at = (
      SELECT
        MAX(t2.do_sth_at)
      FROM
        t_dies_status AS t2
      WHERE
        t1.dies_id = t2.dies_id
      AND t2.die_status_id IN(@washing, @racking)
      and t2.do_sth_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
    )
  and t1.do_sth_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR)
), after_press_ng_dies_id as (
select
  t_dies_status.dies_id,
  t_dies_status.die_status_id
from t_dies_status
left join latest_press_date_by_die_id
  on t_dies_status.dies_id = latest_press_date_by_die_id.dies_id
where t_dies_status.die_status_id IN (@ng_surface, @ng_dimension)
  AND
  t_dies_status.do_sth_at > latest_press_date_by_die_id.press_date_at
),  after_press_dies as (
  select
    latest_press_date_by_die_id.dies_id,
    latest_press_date_by_die_id.press_date_at,
    latest_press_date_by_die_id.pressing_type_id

  from latest_press_date_by_die_id
  left join latest_washing_or_racking_date_by_die_id
    on latest_press_date_by_die_id.dies_id = latest_washing_or_racking_date_by_die_id.dies_id
  where latest_press_date_by_die_id.press_date_at > latest_washing_or_racking_date_by_die_id.do_sth_at
), latest_washing_by_die_id as (
  select
    t1.dies_id,
    t1.do_sth_at as washing_date,
    row_number() over (partition by t1.dies_id order by t1.do_sth_at desc) as rn
  from
    t_dies_status t1
  where
    t1.die_status_id = @washing
), press_count_after_wash as (
  select
    t3.dies_id,
    count(*) as press_count_no_wash
  from t_press as t3
  left join latest_washing_date_by_dies_id latest
    on t3.dies_id = latest.dies_id
  where latest.washing_date < t3.press_date_at + interval time_to_sec(t3.press_start_at) second
  group by t3.dies_id
)
select
  after_press_dies.dies_id,
  DATE_FORMAT(after_press_dies.press_date_at,'%m/%d') as press_date_at,
  m_dies.die_number,
  m_pressing_type.pressing_type,
  press_count_after_wash.press_count_no_wash,
  if(after_press_ng_dies_id.die_status_id is not null,"NG","OK"),
      case
    	when after_press_dies.pressing_type_id = 1
  			then if(after_press_ng_dies_id.die_status_id IS NOT NULL, 'Wash', 'Rack')
    	when m_pressing_type.id = 2
  			then if((after_press_ng_dies_id.die_status_id IS not NULL) or (press_count_no_wash > 1), 'Wash', 'Rack')
    	when m_pressing_type.id = 3
			  then if((after_press_ng_dies_id.die_status_id IS not NULL) or (press_count_no_wash > 1), 'Wash', 'Rack')
      end as action
from after_press_dies
left join press_count_after_wash
  on after_press_dies.dies_id = press_count_after_wash.dies_id
left join after_press_ng_dies_id
  on after_press_dies.dies_id = after_press_ng_dies_id.dies_id
left join m_dies
  on after_press_dies.dies_id = m_dies.id
left join m_pressing_type
  on after_press_dies.pressing_type_id = m_pressing_type.id
order by date_format(after_press_dies.press_date_at, '%y%m%d') desc, m_dies.die_number asc
;
```

こうなるか。。。これで、漸く、V3 の改造の話が出来るようになった。しっかし、このキーボードダメだな。。中途半端に 60%キーボードとか作ると、機能が不足して、成立していない。V3 は窒化の全金型検索の所が動かない問題から。。。。ちゃんと動くね、、、ただ、並び替えが型順になっているのか？並び替えも、ok。次は、窒化の条件。型の大きさによっても変わる。

窒化後の金型の閾値による色付けも完了。
次は、V3 の作成の継続。
表の読み出しは、出来るようになった。次は、1 段目のアクティベート。
アクティベートと、その他の要素のアクティベート、ディスアクティベートも OK。次は、検索してみるか。

検索は出来るようになったが、あいまい検索できるようにしたい。任意の一文字は.で示すらしい。検索は出来るようになった。

Action にソート機能を追加。active でソートすると、どうせ戻したくなる。戻すには日付順なのだが、日付が、年が入っていないため、その年内だけの比較になってしまう。年をまたぐことも出来ない。という事で、これは、年も入った日付で戻すカラムが必要になる。

やったけど、完全には同じにならない。ソートの順番が違う。。。まあこのぐらいは許してもらうか。。。

次は、WashingTankList のフィルター。フィルター類、1 段目は完了。

次は、保存。
ようやく、washing モードの保存だけできた。
クリックしてセレクトできるのは、一つの表だけにしないとね。出来るようになった。

戻す方も出来るようになったが、色を付けてやらないと、全然分からない。色付けまで、完了。
次は、ラッキングのテーブルとのやり取り。
ラッキングテーブルの戻し側が色が塗られない。
戻し側も色塗りが出来るようになった。1 段目は完成かな。。。

`washing tank table`のソート問題なし。`racking tank table`のソートも実装。次は、右ボタンのアクティベート。

ハイライト出来るようになった。
2 段目まで完成か。
3 段目、ボタンのアクティベーションがめんどくさい。アクティベーション完了。次はファイルのアップロード。これは、コピペで問題なし次は、4 つ以上の写真が表現できるようにする。アップロードした写真の処理完了。次は、Save ボタンのアクティベーション。

`save`の動作は出来たが、アクティベーションが良くない。修正完了。次は、読み出しの方。写真の読み出しは出来るようになった。でも、データがあるのと、ないのとの違いが分からない。

`save`のアクティベーションがまだ問題。処理内容を選んでいなくても、アクティブになってしまう。それと、フィルターが効かない。どちらも OK。

次は、金型別の押出を含めた履歴の表示。画像を保存しているかどうかの表示も出したい。
画像の有無の表示は出来るようになった。でも、これ保存するとき、修正と言うか、更新が出来ないですね。。。これは次のバージョンの時に考えましょうか。。。

次は金型の履歴をクリックした時に画像を表示する。

金型履歴をクリックすると、一つ上の選択した写真が見えなくなる。そして、二度と表示しなくなる。

問題解決。次は表示している写真を大きく見せる所。

次のテーマか？どのように見せるか、それも大事だね。

![](./img/20250704_img.jpg)

品番のこの画面、カテゴリー変更が非常にやりにくい。変更後、変更先に移動するのは止めた方がいい。
カテゴリーを追加したりしたとき、その内容が更新されない。ページリロードが必要になる。カテゴリーが多いので、検索機能が必要。PN でのフィルタリングがやりにくい。下部の表も必要ないものも表示している感じがある。
![](./img/20250704_01.jpg)

# 2025/08/02

久しぶりだから、まったくわかっていない。

もし、一回も、洗浄や、ラッキングの記録が無い金型をプレスした場合、リストに載るか？

前回の洗浄や、ラッキングの後に押し出した金型の表が欲しいが、新しい金型の場合、前回の記録はない。だから表示されなくなる。これは、どの金型にも洗浄記録がある事が前提になっているため。

つまり、最新の、洗浄、ラッキングの記録の無い金型に対しては、架空の日付が必要になる。

これは、結合の際に、もし洗浄情報が無い場合も、リストに入れるようにして解決。

# 2025/08/03

新しく送り込む金型のデータを、Web に登録できないか？
その前に、品番の登録をしないと、金型の登録が出来ない様に、しないと。
という事で、品番の登録が必要。
品番の登録の際に、カテゴリーを選ぶ必要がある。

どの品番を登録する必要があるのか、リストを元に
登録する仮のテーブルを作る。

そのテーブルを、m_production＿number にコピーする

# 2025/10/25

金型洗浄をリクエスト、承認するフローを作る。イメージは下図だがどうすればいいか。テーブルの作成が必要。

![](./img/20251025-01.png)

まずは、このテーブルを作る。

```terminal
CREATE TABLE t_application (
    -- Application Information
    id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Application ID',
    application_datetime DATETIME NOT NULL COMMENT 'Application Timestamp',
    staff_id INT NOT NULL COMMENT 'Applicant ID (Foreign Key to m_staff.id)',
    die_id INT NOT NULL COMMENT 'Applied Die ID (Foreign Key to m_dies.id)',
    reason TEXT NOT NULL COMMENT 'Application Reason',

    -- Approval Information
    approver_id INT COMMENT 'Approver ID (Foreign Key to m_staff.id, NULL if unapproved)',
    confirmation_datetime DATETIME COMMENT 'Confirmation Timestamp (Date/time of Approval or Rejection)',
    approval_result ENUM('Pending', 'Approved', 'Rejected') DEFAULT NULL COMMENT 'Approval Result (Pending, Approved, Rejected)',

    -- Foreign Key Constraints Setup

    -- Link to Applicant ID (m_staff.id)
    FOREIGN KEY (staff_id) REFERENCES m_staff(id) ON DELETE RESTRICT ON UPDATE CASCADE,

    -- Link to Approver ID (m_staff.id)
    FOREIGN KEY (approver_id) REFERENCES m_staff(id) ON DELETE RESTRICT ON UPDATE CASCADE,

    -- Link to Applied Die ID (m_dies.id)
    FOREIGN KEY (die_id) REFERENCES m_dies(id) ON DELETE RESTRICT ON UPDATE CASCADE
);
```

作ったはいいけど、登録を確認するダイアログが有った方がいい。

# 2026/04/04

久しぶりのプログラミング。金型保全をした時の記録をする画面を作りたい。

- 登録画面
- 閲覧画面

でも、考えてみれば、閲覧が自由にできるようになっていて、そこに新規追加というのが流れだろう。

![](./img/20260404-01.png)

この画面、なんか使いにくい。最新の情報しか表示されないからかな。
`m_die_status`があまり使いやすくないからね。これ、型修理用のテーブルを作ってはどうかな。

```
CREATE TABLE t_die_clinical_record (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    die_id          INT NOT NULL,
    record_date     DATE NOT NULL,
    staff_id        INT NOT NULL,
    memo            TEXT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    -- 外部キー
    CONSTRAINT fk_clinical_record_die
        FOREIGN KEY (die_id)
        REFERENCES m_dies(id),
    CONSTRAINT fk_clinical_record_staff
        FOREIGN KEY (staff_id)
        REFERENCES m_staff(id)
);
```

金型修理専用の記録テーブル。
それと、添付ファイルはこっちに保存

```sql
CREATE TABLE t_die_clinical_record_attachment (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    clinical_record_id  INT NOT NULL,
    file_name           VARCHAR(255) NOT NULL,
    description         VARCHAR(500),  -- 添付ファイルの説明
    attached_at         DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_attachment_clinical_record
        FOREIGN KEY (clinical_record_id)
        REFERENCES t_die_clinical_record(id)
);
```

テーブルの作成は完成。次は、フォームの設計。

- 写真やキャプチャーなどが張り込めるようにしたい
- 型を選んだら、前回の修理者の名前が一番先に出るようにしたい。
- 型番を入力しなくて済むようなインターフェイスがいい
- 最近入力している修理履歴の一覧が見れるといい。
- 選択したら過去の履歴が即座に出るべき（選択ミスをなるべく防ぐため）
- 指示が出た方がいい

金型の不具合をまとめるテーブルを作成した方がいい。

```sql
CREATE TABLE t_die_issue (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    die_id          INT NOT NULL,
    issue_title     VARCHAR(255) NOT NULL,
    issue_detail    TEXT,
    reported_by     INT NOT NULL,
    reported_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    status          VARCHAR(50) DEFAULT 'open',
    priority        TINYINT DEFAULT 2,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_issue_die
        FOREIGN KEY (die_id)
        REFERENCES m_dies(id),

    CONSTRAINT fk_issue_staff
        FOREIGN KEY (reported_by)
        REFERENCES m_staff(id)
);
```

という事で、上位のテーブルは以下のように改造する。

```sql
CREATE TABLE t_die_clinical_record (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    die_id          INT NOT NULL,
    issue_id        INT,  -- 課題へのリンク（任意）
    record_date     DATE NOT NULL,
    staff_id        INT NOT NULL,
    memo            TEXT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_clinical_record_die
        FOREIGN KEY (die_id)
        REFERENCES m_dies(id),

    CONSTRAINT fk_clinical_record_staff
        FOREIGN KEY (staff_id)
        REFERENCES m_staff(id),

    CONSTRAINT fk_clinical_record_issue
        FOREIGN KEY (issue_id)
        REFERENCES t_die_issue(id)
);
```

まとめると、

```sql
CREATE TABLE t_die_issue (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    die_id          INT NOT NULL,
    issue_title     VARCHAR(255) NOT NULL,
    issue_detail    TEXT,
    reported_by     INT NOT NULL,
    reported_at     DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- 承認フロー
    approval_status VARCHAR(50) DEFAULT 'pending',   -- pending / approved / rejected
    approved_by     INT,
    approved_at     DATETIME,
    -- 完了フロー
    completion_status VARCHAR(50) DEFAULT 'not_applicable',
        -- not_applicable（対象外：承認されていない）
        -- in_progress（対応中）
        -- request_complete（完了申請中）
        -- completed（完了）
    completed_by     INT,
    completed_at     DATETIME,
    status          VARCHAR(50) DEFAULT 'open',
    priority        TINYINT DEFAULT 2,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_issue_die
        FOREIGN KEY (die_id)
        REFERENCES m_dies(id),

    CONSTRAINT fk_issue_staff
        FOREIGN KEY (reported_by)
        REFERENCES m_staff(id),

    CONSTRAINT fk_issue_approved_by
        FOREIGN KEY (approved_by)
        REFERENCES m_staff(id),

    CONSTRAINT fk_issue_completed_by
        FOREIGN KEY (completed_by)
        REFERENCES m_staff(id)
);

CREATE TABLE t_die_clinical_record (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    die_id          INT NOT NULL,
    issue_id        INT,  -- 課題へのリンク（任意）
    record_date     DATE NOT NULL,
    staff_id        INT NOT NULL,
    memo            TEXT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_clinical_record_die
        FOREIGN KEY (die_id)
        REFERENCES m_dies(id),

    CONSTRAINT fk_clinical_record_staff
        FOREIGN KEY (staff_id)
        REFERENCES m_staff(id),

    CONSTRAINT fk_clinical_record_issue
        FOREIGN KEY (issue_id)
        REFERENCES t_die_issue(id)
);


CREATE TABLE t_die_clinical_record_attachment (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    clinical_record_id  INT NOT NULL,
    file_name           VARCHAR(255) NOT NULL,
    description         VARCHAR(500),  -- 添付ファイルの説明
    attached_at         DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_attachment_clinical_record
        FOREIGN KEY (clinical_record_id)
        REFERENCES t_die_clinical_record(id)
);

```

# 2026/04/05

`Copilot`に描かせてみたら、以下のような感じになった。
![](./img/20260405-01.png)
これはこれで見習う所が多い。特に**Approval**のところとか**Action**のところとか、とても見やすい。

# 2026/04/11

![](./img/20260411-01.png)

# 2026/04/12

テーブルは以下の二つをまず追加。

```sql
CREATE TABLE t_die_issue (
    id INT AUTO_INCREMENT PRIMARY KEY,

    die_id INT NOT NULL,               -- FK to m_dies.id
    issue_title VARCHAR(255) NOT NULL,
    issue_description TEXT,

    assignee_id INT NOT NULL,          -- FK to m_staff.id
    applicant_id INT NOT NULL,         -- FK to m_staff.id (fixed value = 4)

    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (die_id) REFERENCES m_dies(id),
    FOREIGN KEY (assignee_id) REFERENCES m_staff(id),
    FOREIGN KEY (applicant_id) REFERENCES m_staff(id)
);
```

```sql
CREATE TABLE t_die_issue_attachment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    issue_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (issue_id) REFERENCES t_die_issue(id)
);
```

![](./img/20260412-01.png)

# 2026/04/13

金型のステータスを、個々人の判断で以下の分を入れてはどうかと言うアイディア

- 型検
- 移管
- 破損
- 立ち上げ中
- 寿命
- 除却済み

この情報は、`m_dies`にありそうだな。。。というか、m_diesに無ければいけない。と言うことでチェックするとない。

家に帰ってきて、`sql`を実行すると以下の実行が必要

```sql
ALTER TABLE t_die_issue
ADD COLUMN approval_status VARCHAR(20) DEFAULT 'pending';
```

もう一つ、

```sql
ALTER TABLE t_die_issue
ADD COLUMN priority VARCHAR(10) DEFAULT 'middle';
```

で優先順位を決める。

```
ALTER TABLE t_die_issue
ADD COLUMN approver_id INT NULL AFTER approval_status;
```

```
ALTER TABLE t_die_issue
ADD COLUMN approval_date DATETIME NULL AFTER approver_id;
```

昨日の更新が済んでいなかったかな。。。
何とか、終わったが、、、

```sql
MariaDB [extrusion]> desc t_die_issue;
+-------------------+--------------+------+-----+---------------------+-------------------------------+
| Field             | Type         | Null | Key | Default             | Extra                         |
+-------------------+--------------+------+-----+---------------------+-------------------------------+
| id                | int(11)      | NO   | PRI | NULL                | auto_increment                |
| die_id            | int(11)      | NO   | MUL | NULL                |                               |
| issue_title       | varchar(255) | NO   |     | NULL                |                               |
| issue_description | text         | YES  |     | NULL                |                               |
| assignee_id       | int(11)      | NO   | MUL | NULL                |                               |
| applicant_id      | int(11)      | NO   | MUL | NULL                |                               |
| created_at        | datetime     | YES  |     | current_timestamp() |                               |
| updated_at        | datetime     | YES  |     | current_timestamp() | on update current_timestamp() |
| approval_status   | varchar(20)  | YES  |     | pending             |                               |
| approver_id       | int(11)      | YES  |     | NULL                |                               |
| approval_date     | datetime     | YES  |     | NULL                |                               |
| priority          | varchar(10)  | YES  |     | middle              |                               |
+-------------------+--------------+------+-----+---------------------+-------------------------------+
12 rows in set (0.020 sec)

MariaDB [extrusion]>
```

# 2026/04/14

まずは、テーブルは以下のようにする。

```sql
CREATE TABLE t_die_issue (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    die_id          INT NOT NULL,
    issue_title     VARCHAR(255) NOT NULL,
    issue_description TEXT,

    reported_by     INT NOT NULL,
    reported_at     DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- 承認フロー
    approval_status VARCHAR(50) DEFAULT 'pending',   -- pending / approved / rejected
    approved_by     INT,
    approved_at     DATETIME,

    -- 完了フロー
    completion_status VARCHAR(50) DEFAULT 'not_applicable',
        -- not_applicable（承認前）
        -- in_progress（対応中）
        -- request_complete（完了申請中）
        -- completed（完了）
    completed_by     INT,
    completed_at     DATETIME,

    -- 全体ステータス
    status          VARCHAR(50) DEFAULT 'open',

    priority        TINYINT DEFAULT 2,

    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_issue_die
        FOREIGN KEY (die_id)
        REFERENCES m_dies(id),

    CONSTRAINT fk_issue_reported_by
        FOREIGN KEY (reported_by)
        REFERENCES m_staff(id),

    CONSTRAINT fk_issue_approved_by
        FOREIGN KEY (approved_by)
        REFERENCES m_staff(id),

    CONSTRAINT fk_issue_completed_by
        FOREIGN KEY (completed_by)
        REFERENCES m_staff(id)
);
```

それと、関連しそうな二つのテーブルをを退避

```sql
MariaDB [extrusion]> desc t_die_clinical_record;
+-------------+----------+------+-----+---------------------+-------------------------------+
| Field       | Type     | Null | Key | Default             | Extra                         |
+-------------+----------+------+-----+---------------------+-------------------------------+
| id          | int(11)  | NO   | PRI | NULL                | auto_increment                |
| die_id      | int(11)  | NO   | MUL | NULL                |                               |
| issue_id    | int(11)  | YES  | MUL | NULL                |                               |
| record_date | date     | NO   |     | NULL                |                               |
| staff_id    | int(11)  | NO   | MUL | NULL                |                               |
| memo        | text     | YES  |     | NULL                |                               |
| created_at  | datetime | YES  |     | current_timestamp() |                               |
| updated_at  | datetime | YES  |     | current_timestamp() | on update current_timestamp() |
+-------------+----------+------+-----+---------------------+-------------------------------+
8 rows in set (0.031 sec)

MariaDB [extrusion]> desc t_die_clinical_record_attachment;
+--------------------+--------------+------+-----+---------------------+----------------+
| Field              | Type         | Null | Key | Default             | Extra          |
+--------------------+--------------+------+-----+---------------------+----------------+
| id                 | int(11)      | NO   | PRI | NULL                | auto_increment |
| clinical_record_id | int(11)      | NO   | MUL | NULL                |                |
| file_name          | varchar(255) | NO   |     | NULL                |                |
| description        | varchar(500) | YES  |     | NULL                |                |
| attached_at        | datetime     | YES  |     | current_timestamp() |                |
+--------------------+--------------+------+-----+---------------------+----------------+
5 rows in set (0.035 sec)
```

それから関連の3つのテーブルを削除

```sql
DROP TABLE t_die_clinical_record_attachment;
DROP TABLE t_die_clinical_record;
drop table t_die_issue;
```

カルテの2つのテーブルを作る

```sql
CREATE TABLE t_die_clinical_record (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    die_id          INT NOT NULL,
    issue_id        INT,  -- 課題へのリンク（任意）
    record_date     DATE NOT NULL,
    staff_id        INT NOT NULL,
    memo            TEXT,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_clinical_record_die
        FOREIGN KEY (die_id)
        REFERENCES m_dies(id),

    CONSTRAINT fk_clinical_record_staff
        FOREIGN KEY (staff_id)
        REFERENCES m_staff(id),

    CONSTRAINT fk_clinical_record_issue
        FOREIGN KEY (issue_id)
        REFERENCES t_die_issue(id)
);


CREATE TABLE t_die_clinical_record_attachment (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    clinical_record_id  INT NOT NULL,
    file_name           VARCHAR(255) NOT NULL,
    description         VARCHAR(500),  -- 添付ファイルの説明
    attached_at         DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_attachment_clinical_record
        FOREIGN KEY (clinical_record_id)
        REFERENCES t_die_clinical_record(id)
);
```

t_die_clinical_recordからdie_idを削除する

```sql
ALTER TABLE t_die_clinical_record
    DROP FOREIGN KEY fk_clinical_record_die;

ALTER TABLE t_die_clinical_record
    DROP COLUMN die_id;
```

テーブルのカラムの削除完了。

# 2026/04/16

`die issue`画面で追加しても、画面遷移しない。
![image](./img/20260416-01.png)
このRepairという表現は正しくない。測定結果をまとめるのも、ここに入れるべき。また、この画面をして、金型を選択したら、履歴が見れるようになっていないと。
![image](./img/20260416-02.png)
ここの入力も修理内容か否か、区別するか。。。？この画面、`Save Regiser Record`を押しても、画面遷移しない。

```sql
CREATE TABLE t_die_issue_attachment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    issue_id INT NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    saved_name VARCHAR(255) NOT NULL,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_issue_attachment_issue
        FOREIGN KEY (issue_id)
        REFERENCES t_die_issue(id)
        ON DELETE CASCADE
);
```

このテーブルが無いと、issueに添付ファイルを貼れない。

# 2026/04/21

Maitenance Timeline画面、情報が過去にさかのぼるにつれ、文字の高さが下がっていくのはだめだね。
gitの管理対象から、アップロードされる写真と、phpのデバッグログを外す。

```tarminal
git rm --cached .\upload\

git rm -r --cached .\php\die_issue_php\*.txt
```

- 立上げ完了のフローが無い
- 移管済みの金型か、新規立ち上げの金型か

以下のsqlでdie_conditionを文字列に変更。ここに

- 壊れている
- 修理中
- 正常

を入れていく。

```sql
ALTER TABLE m_dies
  CHANGE die_condition_id die_condition VARCHAR(20);
```

もう一つ、

```sql
ALTER TABLE m_dies
ADD die_lifecycle_status VARCHAR(30) DEFAULT 'arrived';
```

で、

- 到着
- 立上
- 移管
- 寿命
  を示すものを入れる。

# 2026/04/22

Heiuさんから電話

- `Issue title`はリスト化した方がいい。項目は`{量産金型, 新型}`。_つまり、登録の際に迷いが無いようにしないと、自由につけちゃうから意味のない情報になるという意味_
- `Priority`は全て`High`になってしまう。なら、一時的に使うのをやめる。
- `Description`ここも何を記入するのか決めた方がいい。

<figure style="text-align:center;">
  <img src="./img/20260422-01.png" width="300">
  <figcaption>図1:現状使っている報告書</figcaption>
</figure>

押出現場で現在使われている上記フォーマットは、品質評価結果。この結果に対して、修理内容を記録する。

<p align="center">
  <img src="./img/20260422-03.png" width="300">
</p>

なので、以下の画面を登録するときに、図1を取り込めばいいのではないか？

<p align="center">
  <img src="./img/20260422-04.png" width="300">
</p>

# 2026/04/23

`m_dies`に金型の生涯を示すカラムを追加する。

```sql
ALTER TABLE m_dies
ADD status VARCHAR(20) DEFAULT 'new';
```

### `m_dies.status`

<div align="center">

| status  |              意味              |
| :-----: | :----------------------------: |
|   new   | 新規登録、まだ診断されていない |
| active  |  現役で使用中（健康or治療中）  |
| retired |              退役              |
|  lost   |              不明              |

</div>

### `m_dies.die_condition`

<div align="center">

|     condition     |              意味              |
| :---------------: | :----------------------------: |
|      normal       |        健康（治療不要）        |
|    diagnosing     |             診断中             |
|    need_repair    |       診断ng→治療が必要        |
|     repairing     |             治療中             |
|     followup      |             再診中             |
| awaiting_approval | 退院判定待ち（管理者承認待ち） |
|     completed     |          完了（退院）          |

</div>

### 検討中のテーブル構成

## 1. m_dies（患者：金型マスタ）

金型そのもの。
金型の「生涯ステータス（status）」と「健康状態（die_condition）」を保持。

### m_dies

- id (PK)
- die_number
- status -- new / active / retired
- die_condition -- diagnosing / need_repair / repairing / followup / awaiting_approval / normal
- created_at
- updated_at

## 2. t_die_diagnosis（診断：旧 t_die_cycle）

押出結果（t_press）をもとに診断するテーブル。

### t_die_diagnosis

- id (PK)
- die_id (FK → m_dies.id)
- press_id (FK → t_press.id)
- diagnosis_result -- OK / NG
- diagnosis_comment
- diagnosed_by (FK → m_staff.id)
- created_at

## 3. t_die_clinical_record（治療カルテ）

NG の診断に対して行われる治療内容を記録。

### t_die_clinical_record

- id (PK)
- diagnosis_id (FK → t_die_diagnosis.id)
- record_date
- staff_id (FK → m_staff.id)
- memo
- created_at
- updated_at

## 4. t_die_clinical_record_attachment（治療カルテの添付）

治療写真・資料などを保存。

### t_die_clinical_record_attachment

- id (PK)
- clinical_record_id (FK → t_die_clinical_record.id)
- file_path
- created_at

## 5. t_die_clinical_evaluation（再診：治療後評価）

治療後の再診（Follow-up）。

### t_die_clinical_evaluation

- id (PK)
- clinical_record_id (FK → t_die_clinical_record.id)
- evaluation_result -- OK / NG
- evaluation_comment
- evaluated_by (FK → m_staff.id)
- created_at

## 6. t_die_manager_approval（退院判定：管理者承認）

再診 OK の後、管理者が最終承認するテーブル。

### t_die_manager_approval

- id (PK)
- cycle_id (FK → t_die_diagnosis.id)
- approved_by (FK → m_staff.id)
- approved_at
- approval_comment

### テーブル一覧まとめ

- m_dies
- t_die_diagnosis
- t_die_clinical_record
- t_die_clinical_record_attachment
- t_die_clinical_evaluation
- t_die_manager_approval

### ER図

![](./img/20260423-01.png)

### 状態遷移図

AIに描かせたけど、余り正しくない。表現したいことはなんとなくわかるが、、、

![](./img/20260423-03.png)

AIはこの様な作画はあまり上手ではないですね。流れは、こうなるはず。なので、まずは、`Inspection`ページをちゃんと作る。

<p align="center">
  <img src="./img/20260424-01.svg" width="800">
</p>

## テーブル

## 1. t_die_inspection（検査記録）

金型の押出後に行う 検査データ を記録するテーブル。
1回の押出に対して1つの検査記録が作成される。

## t_die_inspection

<div align="center">

| カラム名           | 型       | 説明                               |
| ------------------ | -------- | ---------------------------------- |
| id                 | PK       | 検査記録ID                         |
| die_id             | FK       | 金型ID                             |
| press_id           | FK       | 押出記録ID（t_press）              |
| issue_id           | FK       | 修理台帳（t_die_issue_id）         |
| inspection_date    | DATE     | 検査日                             |
| inspected_by       | FK       | 検査担当者（staff_id）             |
| inspection_result  | VARCHAR  | 検査結果（OK / NG）                |
| inspection_comment | TEXT     | 寸法・外観・温度などの検査コメント |
| created_at         | DATETIME | 作成日時                           |
| updated_at         | DATETIME | 更新日時                           |

</div>

## 2. t_die_diagnosis（診断記録）

検査結果をもとに行う 診断結果 を記録するテーブル。
1つの検査記録に対して複数の診断（一次・二次・最終）が可能。

## t_die_diagnosis

<div align="center">

| カラム名          | 型       | 説明                                   |
| ----------------- | -------- | -------------------------------------- |
| id                | PK       | 診断記録ID                             |
| inspection_id     | FK       | 対応する検査記録ID（t_die_inspection） |
| diagnosis_date    | DATE     | 診断日                                 |
| diagnosed_by      | FK       | 診断担当者（staff_id）                 |
| diagnosis_result  | VARCHAR  | 診断結果（OK / NG / Retire）           |
| diagnosis_comment | TEXT     | 原因分析・判断理由など                 |
| created_at        | DATETIME | 作成日時                               |
| updated_at        | DATETIME | 更新日時                               |

</div>

## 3. t_die_attachment（添付ファイル）

検査・診断のどちらにも紐づけられる 添付ファイル管理テーブル。
画像・PDF・動画など、複数ファイルを柔軟に保存できる。

## t_die_attachment

<div align="center">

| カラム名      | 型        | 説明                       |
| ------------- | --------- | -------------------------- |
| id            | PK        | 添付ID                     |
| inspection_id | FK NULL可 | 検査に紐づく場合           |
| diagnosis_id  | FK NULL可 | 診断に紐づく場合           |
| file_name     | VARCHAR   | 保存ファイル名（ユニーク） |
| original_name | VARCHAR   | 元のファイル名             |
| file_type     | VARCHAR   | MIMEタイプなど             |
| description   | TEXT      | ファイルの説明（任意）     |
| uploaded_at   | DATETIME  | アップロード日時           |

</div>

## 4. t_press（押出記録）

※既存テーブルとして参照されるため、仕様も併記します。

## t_press

<div align="center">

| カラム名      | 型       | 説明             |
| ------------- | -------- | ---------------- |
| id            | PK       | 押出記録ID       |
| die_id        | FK       | 金型ID           |
| press_date    | DATE     | 押出日           |
| pressed_by    | FK       | 押出担当者       |
| press_comment | TEXT     | 押出時のコメント |
| created_at    | DATETIME | 作成日時         |
| updated_at    | DATETIME | 更新日時         |

</div>

🟦 ER関係まとめ（Markdown）
t_press (1) ── (1) t_die_inspection (1) ── (N) t_die_diagnosis
│
└── (N) t_die_attachment
t_die_diagnosis (1) ────────────────┘

### テーブル

この時点で使うテーブルは３つ

- t_die_inspection
- t_die_diagnosis
- t_die_attachment

で、もう一つ必要。

- t_die_clinical_record

## t_die_clinical_record

## t_die_clinical_record

<div align="center">

| カラム名         | 型       | 説明                             |
| ---------------- | -------- | -------------------------------- |
| id               | PK       | 治療記録ID                       |
| diagnosis_id     | FK       | 対応する診断記録ID               |
| treatment_date   | DATE     | 治療日                           |
| treated_by       | FK       | 修正担当者（staff_id）           |
| treatment_method | TEXT     | 修正方法（研磨、調整、溶接など） |
| treatment_detail | TEXT     | 修正内容の詳細                   |
| treatment_result | VARCHAR  | 結果（OK / NG）                  |
| created_at       | DATETIME | 作成日時                         |
| updated_at       | DATETIME | 更新日時                         |

</div>
ER図
<p align="center">
  <img src="./img/20260423-07.png" width="800">
</p>
つまり、最終的にテーブルは5つ。

- t_die_inspection
- t_die_diagnosis
- t_die_attachment
- t_die_clinical_record
- t_die_issue

## t_die_attachment

<div align="center">

| カラム名           | 型           | NULL | 説明                                              |
| ------------------ | ------------ | ---- | ------------------------------------------------- |
| id                 | int(11)      | NO   | 添付ID（PK）                                      |
| issue_id           | int(11)      | YES  | 問題（t_die_issue）に紐づく場合                   |
| inspection_id      | int(11)      | YES  | 検査（t_die_inspection）に紐づく場合              |
| diagnosis_id       | int(11)      | YES  | 診断（t_die_diagnosis）に紐づく場合               |
| clinical_record_id | int(11)      | YES  | 治療（t_die_clinical_record）に紐づく場合         |
| file_name          | varchar(255) | NO   | 保存ファイル名（ユニーク）                        |
| original_name      | varchar(255) | NO   | 元のファイル名                                    |
| file_type          | varchar(100) | YES  | MIMEタイプ（image/jpeg, pdf など）                |
| description        | text         | YES  | ファイルの説明（任意）                            |
| uploaded_at        | datetime     | NO   | アップロード日時（デフォルト：CURRENT_TIMESTAMP） |

</div>

そうすると現状要らないテーブルが出てくるので、消す。

```terminal
MariaDB [extrusion]> show tables like 't_die%';
+----------------------------------+
| Tables_in_extrusion (t_die%)     |
+----------------------------------+
| t_die_clinical_record            |
| t_die_clinical_record_attachment |
| t_die_issue                      |
| t_die_issue_attachment           |
| t_dies_status                    |
| t_dies_status_filename           |
+----------------------------------+
6 rows in set (0.003 sec)

MariaDB [extrusion]>
```

この中の`t_die_issue_attachment`はいらない

```sql
MariaDB [extrusion]> drop table t_die_issue_attachment;
Query OK, 0 rows affected (0.012 sec)

MariaDB [extrusion]>
```

## 今後の動き

1. diagnosisでng判定した場合、t_die_issueに登録。次にt_die_inspectionに登録
2. diagnosisでng判定しない場合、t_die_issueには登録しない。

<p align="center">
  <img src="./img/20260423-08.png" width="800">
</p>

生成AIの提案

# 🧾 Inspection（検査記録入力）

## 基本情報

| 項目                       | 入力形式           | 備考                                                             |
| -------------------------- | ------------------ | ---------------------------------------------------------------- |
| 検査記録ID                 | 自動採番           | （表示のみ）                                                     |
| 金型ID（die_id）           | t_press_idから取得 | （内部処理）                                                     |
| 押出記録ID（press_id）     | ドロップダウン     | 押出履歴から選択（過去１週間分の押出記録の中から選択） 、必須    |
| 修理台帳ID（die_issue_id） | 自動採番           | t_die_diagnosisの判定がngの時、t_die_issueにレコードを追加し採番 |

---

## 検査情報

| 項目                               | 入力形式       | 備考                                  |
| ---------------------------------- | -------------- | ------------------------------------- |
| 検査日（inspection_date）          | 日付入力       | デフォルト：当日 、必須               |
| 検査担当者（inspected_by）         | ドロップダウン | staff_idから選択（在籍者のみ） 、必須 |
| 検査結果（inspection_result）      | ラジオボタン   | OK / NG 、必須                        |
| 検査コメント（inspection_comment） | テキストエリア | 寸法・外観・温度などを記録            |

---

## 添付ファイル

| 項目         | 入力形式             | 備考                                           |
| ------------ | -------------------- | ---------------------------------------------- |
| 添付ファイル | ファイルアップロード | 写真・PDFなど（t_die_attachmentに保存） 、必須 |

---

## 操作ボタン

- [保存]（Save）必要な項目の入力が終わっているとき
- [クリア]（Clear）
- [一覧へ戻る]（Back to List）

---

## 表示例（カードUI）

## 表の作成

- t_die_inspection（検査記録）
- t_die_attachment（添付ファイル）
- t_die_issue（NG 時に自動生成される修理台帳）
  を作る

```sql
CREATE TABLE t_die_inspection (
    id INT AUTO_INCREMENT PRIMARY KEY,
    die_id INT NOT NULL,
    press_id INT NOT NULL,
    die_issue_id INT DEFAULT NULL,
    inspection_date DATE NOT NULL,
    inspected_by INT NOT NULL,
    inspection_result ENUM('OK','NG') NOT NULL,
    inspection_comment TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (die_id) REFERENCES m_dies(id),
    FOREIGN KEY (press_id) REFERENCES t_press(id),
    FOREIGN KEY (inspected_by) REFERENCES m_staff(id)
);
```

```sql
CREATE TABLE t_die_issue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    die_id INT NOT NULL,
    issue_title VARCHAR(255) NOT NULL,
    issue_description TEXT,
    reported_by INT NOT NULL,
    reported_at DATETIME NOT NULL,
    status ENUM('open','in_progress','closed') NOT NULL DEFAULT 'open',
    priority TINYINT NOT NULL DEFAULT 2,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (die_id) REFERENCES m_dies(id),
    FOREIGN KEY (reported_by) REFERENCES m_staff(id)
);
```

```sql
CREATE TABLE t_die_diagnosis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inspection_id INT NOT NULL,
    diagnosed_by INT NOT NULL,
    diagnosis_date DATE NOT NULL,
    diagnosis_result ENUM('OK','NG') NOT NULL,
    diagnosis_comment TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (inspection_id) REFERENCES t_die_inspection(id),
    FOREIGN KEY (diagnosed_by) REFERENCES m_staff(id)
);
```

これは既にあるから実行しなくていいか。

```sql
CREATE TABLE t_die_clinical_record (
    id INT AUTO_INCREMENT PRIMARY KEY,
    diagnosis_id INT NOT NULL,
    treated_by INT NOT NULL,
    treatment_date DATE NOT NULL,
    treatment_comment TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (diagnosis_id) REFERENCES t_die_diagnosis(id),
    FOREIGN KEY (treated_by) REFERENCES m_staff(id)
);
```

そして最後にこれを実行

```sql
CREATE TABLE t_die_attachment (
    id INT AUTO_INCREMENT PRIMARY KEY,

    issue_id INT NULL,
    inspection_id INT NULL,
    diagnosis_id INT NULL,
    clinical_record_id INT NULL,

    file_name VARCHAR(255) NOT NULL,       -- 保存ファイル名（ユニーク推奨）
    original_name VARCHAR(255) NOT NULL,   -- 元のファイル名
    file_type VARCHAR(100) NULL,           -- MIMEタイプ（image/jpeg, pdf など）
    description TEXT NULL,                 -- 任意の説明文
    uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- 外部キー（存在するテーブルに合わせて設定）
    FOREIGN KEY (issue_id) REFERENCES t_die_issue(id),
    FOREIGN KEY (inspection_id) REFERENCES t_die_inspection(id),
    FOREIGN KEY (diagnosis_id) REFERENCES t_die_diagnosis(id),
    FOREIGN KEY (clinical_record_id) REFERENCES t_die_clinical_record(id)
);
```

# 2026/04/24

デュアルブートの環境構築

- https://minto.tech/dual-boot-windows-linux-ubuntu-setup-guide/
  まず最優先でおすすめ（図解・文章ともに分かりやすい）
- https://www.choge-blog.com/programming/windows-linux-dualboot/
  次におすすめ（文章がとても平易）
- https://www.youtube.com/watch?v=IIJqI9G9N-M
  動画で見たい場合（文章が苦手なら）
- https://relax-tech.net/windows-ubuntu-dual-boot/
  実際の作業をそのまま真似したい人向け

と設定しているのに。

```sql
mysql> GRANT ALL PRIVILEGES
    -> ON *.*
    -> TO 'root'@'10.21.118.30'
    -> IDENTIFIED BY 'rootのパスワード'
    -> WITH GRANT OPTION;
Query OK, 0 rows affected (0.10 sec)

mysql> FLUSH PRIVILEGES;
Query OK, 0 rows affected (0.09 sec)

mysql> SELECT User, Host
    -> FROM mysql.user
    -> WHERE User = 'root';
+------+----------------+
| User | Host           |
+------+----------------+
| root | 10.21.118.30   |
| root | 127.0.0.1      |
| root | 192.168.172.30 |
| root | ::1            |
| root | localhost      |
+------+----------------+
5 rows in set (0.09 sec)

mysql> exit
```

```terminal
PS C:\Users\odaseiji> mysql -h 10.163.50.17 -u root -p
Enter password: ********
ERROR 1045 (28000): Access denied for user 'root'@'10.21.118.30' (using password: YES)
```

ログインできない。
やばい

```terminal
mysql> GRANT ALL PRIVILEGES
    -> ON *.*
    -> TO 'root'@'10.21.118.30'
    -> IDENTIFIED BY 'rootのパスワード'
    -> WITH GRANT OPTION;
Query OK, 0 rows affected (0.10 sec)
```

として設定してしまっている。対策完了。

- Hieuさんから、修正内容をどのように記録するか？修理内容が後から見ると、分からない。

まず、inspection入力に寸法と、形状がOKかNGかを入力する所を加えたい。

```sql
ALTER TABLE t_die_inspection
    ADD COLUMN dimension_result ENUM('OK','NG') AFTER inspection_result,
    ADD COLUMN shape_result ENUM('OK','NG') AFTER dimension_result;
```

# 2026/04/25

テーブルの構成は現在のサーバーの物を基準として問題が無い。ただし、以下を修正する。

```sql
ALTER TABLE t_die_diagnosis
ADD COLUMN issue_id INT NULL AFTER inspection_id,
ADD CONSTRAINT fk_diagnosis_issue
    FOREIGN KEY (issue_id)
    REFERENCES t_die_issue(id);

```

そして、ここが肝なので、フロー図にした。

![](./img/20260425-01.svg)

それと、ER図。少し表記が変ですけど。

![](./img/20260424-02.png)

めんどくさい動きが、以下

> t_die_issueに同じdie_idが有って、t_die_issue.completed_atに日付が入っていない時は、
> t_die_diagnosis.issue_idは一致したt_die_issueのidを使う事。
> そうでない時はt_die_issueに新規のレコードを追加する事。

この動きをフローにしてほしい。確認したいです。

もう一か所、テーブルの修正。die_idが欲しいそうです。

```sql
ALTER TABLE t_die_diagnosis
ADD COLUMN die_id INT NOT NULL AFTER inspection_id;
```

# 2026/04/26

このままでは、diagnosisの承認が出来ないので、テーブルの改造。

```sql
ALTER TABLE t_die_diagnosis
ADD COLUMN approval_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER diagnosis_comment,
ADD COLUMN approved_by INT NULL AFTER approval_status,
ADD COLUMN approved_at DATETIME NULL AFTER approved_by;
```

OK

# 2026/04/27

# 2026/05/01

診断が終わったら、処方箋（修理方法）の指定。
修理完了後の報告。

一覧表に進捗管理。

金型を一つ選んでテストで運用。

# 2026/05/02

ちょっと、もう一度整理したい。まずは、業務の流れから。

<div style="text-align: center;">
  <img src="./img/flow2.drawio.svg" alt="代替テキスト">
</div>

これをもとに、`ER`図を作ると、以下のようになるか。少しめんどくさいのが、普段は、`t_die_diagnosis`に値を先に入力し、診断の結果NGとなると、`t_die_issue`に新規に登録する。

<div style="text-align: center;">
  <img src="./img/20260502-01.svg" alt="代替テキスト">
</div>
となると、すべてのテーブルを作り直した方が早いので、
作り直す。

# 2026/05/03

# 新しいテーブルを計画する

新しいテーブルは以下の6個＋`m_dies`の計7個のファイル。

- t_die_inspection
- t_die_issue
- t_die_diagnosis
- t_die_fix
- t_die_next_condition
- t_die_attachment

```sql
DROP TABLE IF EXISTS t_die_inspection;

CREATE TABLE t_die_inspection (
    id INT AUTO_INCREMENT PRIMARY KEY,
    die_id INT NOT NULL,
    inspection_date DATETIME NOT NULL,
    inspection_staff VARCHAR(50),
    dimension_result ENUM('OK','NG') NOT NULL,
    shape_result ENUM('OK','NG') NOT NULL,
    overall_result ENUM('OK','NG') NOT NULL,
    memo TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_inspection_die
        FOREIGN KEY (die_id) REFERENCES m_dies(id)
);
```

```sql
DROP TABLE IF EXISTS t_die_issue;

CREATE TABLE t_die_issue (
    id INT AUTO_INCREMENT PRIMARY KEY,
    die_id INT NOT NULL,
    issue_title VARCHAR(200) NOT NULL,
    issue_detail TEXT,
    priority TINYINT DEFAULT 3,
    status ENUM('open','closed') DEFAULT 'open',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_issue_die
        FOREIGN KEY (die_id) REFERENCES m_dies(id)
);
```

```sql
DROP TABLE IF EXISTS t_die_diagnosis;

CREATE TABLE t_die_diagnosis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inspection_id INT NOT NULL,
    die_issue_id INT NULL,
    diagnosis_date DATETIME NOT NULL,
    diagnosis_staff VARCHAR(50),

    dimension_judgement ENUM('OK','NG') NOT NULL,
    shape_judgement ENUM('OK','NG') NOT NULL,
    overall_judgement ENUM('OK','NG') NOT NULL,

    ng_action TINYINT NOT NULL COMMENT '1:様子見る, 2:修理, 3:修理+条件変更, 4:条件変更',
    condition_change TEXT,
    repair_required BOOLEAN DEFAULT FALSE,

    approval_status ENUM('pending','approved','rejected') DEFAULT 'pending',
    approver_id VARCHAR(50),
    approval_date DATETIME,
    reject_reason TEXT,

    memo TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_diag_inspection
        FOREIGN KEY (inspection_id) REFERENCES t_die_inspection(id),

    CONSTRAINT fk_diag_issue
        FOREIGN KEY (die_issue_id) REFERENCES t_die_issue(id)
);
```

```sql
DROP TABLE IF EXISTS t_die_fix;

CREATE TABLE t_die_fix (
    id INT AUTO_INCREMENT PRIMARY KEY,
    diagnosis_id INT NOT NULL,

    -- 修理計画（Plan）
    plan_fix_date DATETIME,
    plan_fix_staff_id INT,  -- m_staff.id
    plan_fix_content TEXT,

    plan_approval_status ENUM('pending','approved','rejected') DEFAULT 'pending',
    plan_approver_id INT,   -- m_staff.id
    plan_approval_date DATETIME,
    plan_reject_reason TEXT,

    -- 修理実行（Actual）
    actual_fix_date DATETIME,
    actual_fix_staff_id INT,  -- m_staff.id
    actual_fix_content TEXT,
    fix_result TEXT,

    actual_approval_status ENUM('pending','approved','rejected') DEFAULT 'pending',
    actual_approver_id INT,   -- m_staff.id
    actual_approval_date DATETIME,
    actual_reject_reason TEXT,

    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    -- 外部キー
    CONSTRAINT fk_fix_diagnosis
        FOREIGN KEY (diagnosis_id) REFERENCES t_die_diagnosis(id),

    CONSTRAINT fk_plan_fix_staff
        FOREIGN KEY (plan_fix_staff_id) REFERENCES m_staff(id),

    CONSTRAINT fk_plan_approver
        FOREIGN KEY (plan_approver_id) REFERENCES m_staff(id),

    CONSTRAINT fk_actual_fix_staff
        FOREIGN KEY (actual_fix_staff_id) REFERENCES m_staff(id),

    CONSTRAINT fk_actual_approver
        FOREIGN KEY (actual_approver_id) REFERENCES m_staff(id)
);

```

```sql
DROP TABLE IF EXISTS t_die_next_condition;

CREATE TABLE t_die_next_condition (
    id INT AUTO_INCREMENT PRIMARY KEY,
    diagnosis_id INT NOT NULL,
    condition_detail TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_next_diagnosis
        FOREIGN KEY (diagnosis_id) REFERENCES t_die_diagnosis(id)
);

```

```sql
DROP TABLE IF EXISTS t_die_attachment;

CREATE TABLE t_die_attachment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_path VARCHAR(255) NOT NULL,
    file_type VARCHAR(50),

    diagnosis_id INT NULL,
    fix_id INT NULL,
    issue_id INT NULL,

    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_attach_diagnosis
        FOREIGN KEY (diagnosis_id) REFERENCES t_die_diagnosis(id),

    CONSTRAINT fk_attach_fix
        FOREIGN KEY (fix_id) REFERENCES t_die_fix(id),

    CONSTRAINT fk_attach_issue
        FOREIGN KEY (issue_id) REFERENCES t_die_issue(id)
);
```

## 予めテーブルを消しておく

でドロップできるかやってみる。

```terminal
MariaDB [extrusion]> drop table t_die_attachment;
Query OK, 0 rows affected (0.063 sec)

MariaDB [extrusion]> drop table t_die_diagnosis;
Query OK, 0 rows affected (0.014 sec)

MariaDB [extrusion]> drop table t_die_inspection;
Query OK, 0 rows affected (0.007 sec)

MariaDB [extrusion]> drop table t_die_issue;
ERROR 1451 (23000): Cannot delete or update a parent row: a foreign key constraint fails
MariaDB [extrusion]>
```

`t_die_issue`が消せない。この時は、以下のように進む

```sql
MariaDB [extrusion]> drop table t_die_issue;
ERROR 1451 (23000): Cannot delete or update a parent row: a foreign key constraint fails
MariaDB [extrusion]> SELECT
    ->     table_name,
    ->     column_name,
    ->     constraint_name
    -> FROM information_schema.KEY_COLUMN_USAGE
    -> WHERE referenced_table_name = 't_die_issue'
    ->   AND referenced_column_name = 'id'
    ->   AND table_schema = 'extrusion';
+------------------------+-------------+---------------------------+
| table_name             | column_name | constraint_name           |
+------------------------+-------------+---------------------------+
| t_die_clinical_record  | issue_id    | fk_clinical_record_issue  |
| t_die_issue_attachment | issue_id    | fk_issue_attachment_issue |
+------------------------+-------------+---------------------------+
2 rows in set (0.016 sec)

MariaDB [extrusion]>
```

なので、

```sql
MariaDB [extrusion]> drop table t_die_clinical_record;
Query OK, 0 rows affected (0.018 sec)

MariaDB [extrusion]> drop table t_die_issue_attachment;
Query OK, 0 rows affected (0.006 sec)

MariaDB [extrusion]>
```

とした後に

```sql
MariaDB [extrusion]> drop table t_die_issue;
Query OK, 0 rows affected (0.014 sec)
```

とすればいい。これで、以下のテーブルだけになるはず。

```sql
MariaDB [extrusion]> show tables like 't_die%';
+------------------------------+
| Tables_in_extrusion (t_die%) |
+------------------------------+
| t_dies_status                |
| t_dies_status_filename       |
+------------------------------+
2 rows in set (0.003 sec)
```

### エラーが出る

上記の様に進めようとしたら、

```sql
MariaDB [extrusion]>  drop table t_die_clinical_record;
ERROR 1451 (23000): Cannot delete or update a parent row: a foreign key constraint fails
```

となり、t_die_clinical_recordも消せない。

```sql
MariaDB [extrusion]> SELECT
    ->     table_name,
    ->     column_name,
    ->     constraint_name
    -> FROM information_schema.KEY_COLUMN_USAGE
    -> WHERE referenced_table_name = 't_die_clinical_record'
    ->   AND table_schema = 'extrusion';
+----------------------------------+--------------------+-------------------------------+
| table_name                       | column_name        | constraint_name               |
+----------------------------------+--------------------+-------------------------------+
| t_die_clinical_record_attachment | clinical_record_id | fk_attachment_clinical_record |
+----------------------------------+--------------------+-------------------------------+
1 row in set (0.175 sec)

MariaDB [extrusion]>
```

となり、`t_die_clinical_record_attachment`が効いている。なので、先にこっちを消す

```sql
MariaDB [extrusion]> drop table t_die_clinical_record_attachment;
Query OK, 0 rows affected (0.009 sec)

MariaDB [extrusion]>
```

その後に、`t_die_clinical_record`と`t_die_issue`を消す。

```sql
MariaDB [extrusion]> drop table t_die_clinical_record;
Query OK, 0 rows affected (0.007 sec)
MariaDB [extrusion]> drop table t_die_issue;
Query OK, 0 rows affected (0.010 sec)

MariaDB [extrusion]> show tables like 't_die%';
+------------------------------+
| Tables_in_extrusion (t_die%) |
+------------------------------+
| t_dies_status                |
| t_dies_status_filename       |
+------------------------------+
2 rows in set (0.003 sec)

MariaDB [extrusion]>

```

# テーブルの消し方（まとめ）

```terminal
MariaDB [extrusion]> drop table t_die_attachment;
Query OK, 0 rows affected (0.063 sec)

MariaDB [extrusion]> drop table t_die_diagnosis;
Query OK, 0 rows affected (0.014 sec)

MariaDB [extrusion]> drop table t_die_inspection;
Query OK, 0 rows affected (0.007 sec)

MariaDB [extrusion]> drop table t_die_issue;
ERROR 1451 (23000): Cannot delete or update a parent row: a foreign key constraint fails
MariaDB [extrusion]>
```

多分、こっちを先

```sql
MariaDB [extrusion]> drop table t_die_clinical_record_attachment;
Query OK, 0 rows affected (0.009 sec)

MariaDB [extrusion]>
```

その後以下二つ

```sql
MariaDB [extrusion]> drop table t_die_clinical_record;
Query OK, 0 rows affected (0.018 sec)

MariaDB [extrusion]> drop table t_die_issue_attachment;
Query OK, 0 rows affected (0.006 sec)

MariaDB [extrusion]>
```

そして、
その後に、`t_die_clinical_record`と`t_die_issue`を消す。

```sql
MariaDB [extrusion]> drop table t_die_clinical_record;
Query OK, 0 rows affected (0.007 sec)
MariaDB [extrusion]> drop table t_die_issue;
Query OK, 0 rows affected (0.010 sec)

MariaDB [extrusion]> show tables like 't_die%';
+------------------------------+
| Tables_in_extrusion (t_die%) |
+------------------------------+
| t_dies_status                |
| t_dies_status_filename       |
+------------------------------+
2 rows in set (0.003 sec)

MariaDB [extrusion]>

```

## テーブルを作る

さっきのテーブルを作るSQLを順に実行していく。

```sql
MariaDB [extrusion]> # -------------------------------------
MariaDB [extrusion]> DROP TABLE IF EXISTS t_die_inspection;
Query OK, 0 rows affected, 1 warning (0.001 sec)

MariaDB [extrusion]>
MariaDB [extrusion]> CREATE TABLE t_die_inspection (
    ->     id INT AUTO_INCREMENT PRIMARY KEY,
    ->     die_id INT NOT NULL,
    ->     inspection_date DATETIME NOT NULL,
    ->     inspection_staff VARCHAR(50),
    ->     dimension_result ENUM('OK','NG') NOT NULL,
    ->     shape_result ENUM('OK','NG') NOT NULL,
    ->     overall_result ENUM('OK','NG') NOT NULL,
    ->     memo TEXT,
    ->     created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    ->
    ->     CONSTRAINT fk_inspection_die
    ->         FOREIGN KEY (die_id) REFERENCES m_dies(id)
    -> );
Query OK, 0 rows affected (0.029 sec)

MariaDB [extrusion]> DROP TABLE IF EXISTS t_die_issue;
Query OK, 0 rows affected, 1 warning (0.001 sec)

MariaDB [extrusion]>
MariaDB [extrusion]> CREATE TABLE t_die_issue (
    ->     id INT AUTO_INCREMENT PRIMARY KEY,
    ->     die_id INT NOT NULL,
    ->     issue_title VARCHAR(200) NOT NULL,
    ->     issue_detail TEXT,
    ->     priority TINYINT DEFAULT 3,
    ->     status ENUM('open','closed') DEFAULT 'open',
    ->     created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    ->
    ->     CONSTRAINT fk_issue_die
    ->         FOREIGN KEY (die_id) REFERENCES m_dies(id)
    -> );
Query OK, 0 rows affected (0.029 sec)

MariaDB [extrusion]> DROP TABLE IF EXISTS t_die_diagnosis;
Query OK, 0 rows affected, 1 warning (0.001 sec)

MariaDB [extrusion]>
MariaDB [extrusion]> CREATE TABLE t_die_diagnosis (
    ->     id INT AUTO_INCREMENT PRIMARY KEY,
    ->     inspection_id INT NOT NULL,
    ->     die_issue_id INT NULL,
    ->     diagnosis_date DATETIME NOT NULL,
    ->     diagnosis_staff VARCHAR(50),
    ->
    ->     dimension_judgement ENUM('OK','NG') NOT NULL,
    ->     shape_judgement ENUM('OK','NG') NOT NULL,
    ->     overall_judgement ENUM('OK','NG') NOT NULL,
    ->
    ->     ng_action TINYINT NOT NULL COMMENT '1:様子見る, 2:修理, 3:修理+条件変更, 4:条件変更',
    ->     condition_change TEXT,
    ->     repair_required BOOLEAN DEFAULT FALSE,
    ->
    ->     approval_status ENUM('pending','approved','rejected') DEFAULT 'pending',
    ->     approver_id VARCHAR(50),
    ->     approval_date DATETIME,
    ->     reject_reason TEXT,
    ->
    ->     memo TEXT,
    ->     created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    ->
    ->     CONSTRAINT fk_diag_inspection
    ->         FOREIGN KEY (inspection_id) REFERENCES t_die_inspection(id),
    ->
    ->     CONSTRAINT fk_diag_issue
    ->         FOREIGN KEY (die_issue_id) REFERENCES t_die_issue(id)
    -> );
Query OK, 0 rows affected (0.032 sec)

MariaDB [extrusion]> DROP TABLE IF EXISTS t_die_fix;
Query OK, 0 rows affected, 1 warning (0.000 sec)

MariaDB [extrusion]>
MariaDB [extrusion]> CREATE TABLE t_die_fix (
    ->     id INT AUTO_INCREMENT PRIMARY KEY,
    ->     diagnosis_id INT NOT NULL,
    ->     fix_date DATETIME NOT NULL,
    ->     fix_staff VARCHAR(50),
    ->     fix_content TEXT,
    ->
    ->     approval_status ENUM('pending','approved','rejected') DEFAULT 'pending',
    ->     approver_id VARCHAR(50),
    ->     approval_date DATETIME,
    ->     reject_reason TEXT,
    ->
    ->     created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    ->
    ->     CONSTRAINT fk_fix_diagnosis
    ->         FOREIGN KEY (diagnosis_id) REFERENCES t_die_diagnosis(id)
    -> );
Query OK, 0 rows affected (0.042 sec)

MariaDB [extrusion]> DROP TABLE IF EXISTS t_die_next_condition;
Query OK, 0 rows affected, 1 warning (0.001 sec)

MariaDB [extrusion]>
MariaDB [extrusion]> CREATE TABLE t_die_next_condition (
    ->     id INT AUTO_INCREMENT PRIMARY KEY,
    ->     diagnosis_id INT NOT NULL,
    ->     condition_detail TEXT NOT NULL,
    ->     created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    ->
    ->     CONSTRAINT fk_next_diagnosis
    ->         FOREIGN KEY (diagnosis_id) REFERENCES t_die_diagnosis(id)
    -> );
Query OK, 0 rows affected (0.033 sec)

MariaDB [extrusion]> DROP TABLE IF EXISTS t_die_attachment;
Query OK, 0 rows affected, 1 warning (0.000 sec)

MariaDB [extrusion]>
MariaDB [extrusion]> CREATE TABLE t_die_attachment (
    ->     id INT AUTO_INCREMENT PRIMARY KEY,
    ->     file_path VARCHAR(255) NOT NULL,
    ->     file_type VARCHAR(50),
    ->
    ->     diagnosis_id INT NULL,
    ->     fix_id INT NULL,
    ->     issue_id INT NULL,
    ->
    ->     created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    ->
    ->     CONSTRAINT fk_attach_diagnosis
    ->         FOREIGN KEY (diagnosis_id) REFERENCES t_die_diagnosis(id),
    ->
    ->     CONSTRAINT fk_attach_fix
    ->         FOREIGN KEY (fix_id) REFERENCES t_die_fix(id),
    ->
    ->     CONSTRAINT fk_attach_issue
    ->         FOREIGN KEY (issue_id) REFERENCES t_die_issue(id)
    -> );
Query OK, 0 rows affected (0.033 sec)

MariaDB [extrusion]>
```

実行成功。

# 2026/05/03

**テーブルに重大な問題 追加項目**

t_die_inspectionのカラムに問題あり、

```sql
ALTER TABLE t_die_inspection
  MODIFY inspection_staff INT(11) NOT NULL;
ALTER TABLE t_die_inspection
  CHANGE inspection_staff inspection_staff_id INT(11) NOT NULL;
ALTER TABLE t_die_inspection
  ADD CONSTRAINT fk_inspection_staff
  FOREIGN KEY (inspection_staff_id)
  REFERENCES m_staff(id);
```

もう一つ、重大な問題。`t_die_inspection`にpress_idが無いとデータが迷子になっちゃう。データが無いときに実行する。

```sql
ALTER TABLE t_die_inspection
  ADD press_id INT(11) NOT NULL AFTER id;
ALTER TABLE t_die_inspection
  ADD CONSTRAINT fk_die_inspection_press
  FOREIGN KEY (press_id)
  REFERENCES t_press(id);
```

更にこっちも

```sql
ALTER TABLE t_die_attachment
ADD COLUMN inspection_id INT(11) NULL AFTER id;
```

# 各画面を一旦整理

**診断画面**

```
┌──────────────────────────────────────────────┐
│  診断（Diagnosis）                           │
├──────────────────────────────────────────────┤

■ 測定情報（読み取り専用）
  測定日：2026-05-03
  測定者：山田
  寸法結果：OK
  形状結果：NG
  総合結果：NG
  メモ：…

  ■ 測定時の添付ファイル（必須）
    [サムネイル or アイコン＋リンク一覧]
      - image1.jpg（サムネイル）
      - measure.pdf（PDF アイコン＋リンク）
      - measure.xlsx（Excel アイコン＋リンク）

──────────────────────────────────────

■ 押出指示条件（t_press_directive）
  billet_size：180
  billet_length：900
  ram_speed：3.5
  billet_temperature：480
  billet_taper_heating：450
  die_temperature：480
  stretch_ratio：8%
  discard_thickness：20mm

■ 押出実績（t_press）
  press_date_at：2026-04-30
  billet_size：180
  billet_length：900
  no1_0200_ram_speed：3.2
  actual_die_temperature：475
  stretch_ratio：7.8%

──────────────────────────────────────

■ 診断情報（入力）
  [診断日]        📅（デフォルト：今日）
  [診断者]        （ログインユーザー自動入力）

■ 判定
  寸法判定：   (○) OK   ( ) NG
  形状判定：   (○) OK   ( ) NG
  総合判定：   (○) OK   ( ) NG

■ NG 対応（必須）
  (1) 様子を見る
  (2) 修理
  (3) 修理 + 条件変更
  (4) 条件変更のみ

■ 条件変更内容（ng_action が 3 or 4 の場合のみ表示）
  [テキストエリア]

■ 修理の要否（自動 or 手動）
  [ ] 修理が必要
  ※ ng_action が 2 or 3 の場合は自動チェック

■ 承認ステータス
  状態： (○) pending   ( ) approved   ( ) rejected
  承認者： [テキスト]
  承認日： [日付]
  却下理由： [テキストエリア]

■ メモ
  [テキストエリア]

■ 添付ファイル（任意）
  [ファイル選択]（複数可）
  ※ 画像 → サムネイル
  ※ PDF / Excel / Word / ZIP → アイコン＋リンク

──────────────────────────────────────
  [保存]
  [修理画面へ進む]（ng_action=2 or 3 の場合のみ有効）
  [次回押出条件へ進む]（ng_action=3 or 4 の場合のみ有効）
──────────────────────────────────────
```

**修理計画画面**

```
┌──────────────────────────────────────────────┐
│  修理計画（Fix Plan）                        │
├──────────────────────────────────────────────┤

■ 診断情報（読み取り専用）
  診断日：2026-05-03
  診断者：山田
  寸法判定：NG
  形状判定：NG
  総合判定：NG
  NG 対応：修理（2）
  条件変更：なし
  修理要否：必要

  ■ 診断時の添付ファイル
    - diag1.jpg（サムネイル）
    - diag_report.pdf（PDF アイコン＋リンク）

──────────────────────────────────────

■ 修理計画（入力）
  [修理予定日]        📅（必須）
  [修理担当者]        ▼（m_staff から選択）
  [修理予定内容]      （テキストエリア、必須）

■ 添付ファイル（任意）
  [ファイル選択]（複数可）
  ※ 画像 → サムネイル
  ※ PDF / Excel / Word / ZIP → アイコン＋リンク

──────────────────────────────────────
  [保存]
  [修理報告画面へ進む]（保存後に有効）
──────────────────────────────────────
```

**修理報告画面**

```
┌──────────────────────────────────────────────┐
│  修理報告（Fix Report）                      │
├──────────────────────────────────────────────┤

■ 修理計画（読み取り専用）
  修理予定日：2026-05-10
  修理担当者：山田
  修理予定内容：
    ・ベアリング交換
    ・ランド部研磨

  ■ 計画時の添付ファイル
    - plan1.jpg（サムネイル）
    - plan_doc.pdf（PDF アイコン＋リンク）

──────────────────────────────────────

■ 修理実行（入力）
  [実修理日]        📅（必須）
  [実修理担当者]    ▼（m_staff から選択、leave_at IS NULL）
  [実修理内容]      （テキストエリア、必須）

■ 修理結果（入力）
  [修理結果]        （テキストエリア、必須）
  ※ 例：良好、再修理が必要、注意点など

■ 添付ファイル（必須推奨）
  [ファイル選択]（複数可）
  ※ 画像 → サムネイル
  ※ PDF / Excel / Word / ZIP → アイコン＋リンク

──────────────────────────────────────

■ 実行後承認（承認②）
  承認ステータス：
      (○) pending   ( ) approved   ( ) rejected
  承認者：        ▼（m_staff から選択）
  承認日：        📅（approved の場合のみ）
  却下理由：      （rejected の場合のみ表示）

──────────────────────────────────────
  [保存]
──────────────────────────────────────
```

# 2026/05/07

サーバーのテーブルの修正をして、Webプログラムを更新。

<figure style="text-align:center;">
  <img src="./img/20260507-01.png" width="300">
  <figcaption>図1:現状使っている報告書</figcaption>
</figure>

# 2026/05/08

- 修理要否の表示は必要ない・・・不要
- 一番上のタイトルをスクロールしても固定する・・・完了
- 各工程をクリックして、内容を確認できるようにする・・・5/14測定、診断部完了
- 承認を拒否した場合の流れ・・・5/14完了、ただし再申請できるか未確認
- 修理ページの作成
- 押出種別でのフィルタリング・・・完了
- 押出指示書のPDFの読み出し・・・完了
- 項目：寸法、成形、傷・・・不要
- 承認者の追加・・・5/15完了
- プレビューすると閉じるボタンが無い
- デフォルトで試打だけ表示してほしい・・・5/15完了
- 測定だけの進捗を確認できるページが欲しい。測定完了時間。
- 診断だけを見るページが欲しい

<figure style="text-align:center;">
  <img src="./img/20260508-01.png" width="500">
  <!-- <figcaption>図1:現状使っている報告書</figcaption> -->
</figure>

## 実行段階

押出指示書のPDFの表示だが、t_press.press_directive_scan_file_nameにあるので、値の取得は申されている。問題はディレクトリの位置。

```terminal
htdocs/
 ├ ex0.20/
 │   └ die_diagnosis.html   ← ここから表示したい
 └ diereport/
     └ upload/
         └ 01_press_directive/
             └ （スキャン画像ファイル）
```

htdocs/
├ ex0.20/
│ ├ die_diagnosis.html ← ここから表示したい
└ uploads/
└ in{inspection_id}
├ {file_name}
└

誠司さん、いいですね。
では 「再診断ボタンを押したときの diagnosis.html の動作」 を、
今のあなたのシステム構造に合わせて 正しく動くように改造していきます。

まず結論から言うと：

🎯 再診断ボタンを押したときの画面遷移は “問題ありません”
あなたの renderActionButton の修正後：

js
return `<button class="btn" onclick="goDiagnosis(${row.press_id})">再診断</button>`;
そして goDiagnosis() がこうなっているはずです：

js
function goDiagnosis(press_id) {
location.href = `die_diagnosis.html?press_id=${press_id}`;
}
つまり：

再診断ボタン → goDiagnosis()

goDiagnosis() → die_diagnosis.html?press_id=◯◯

diagnosis.html が press_id を受け取る

この流れは 新規診断と全く同じなので、
遷移としては 100% 正常です。

🎉 問題は “diagnosis.html が既存診断を読み込んでいない” こと
再診断のときに必要なのは：

✔ diagnosis.html が
✔ press_id を受け取り
✔ その press_id の診断データを DB から読み込み
✔ 画面にセットする
この処理が まだ実装されていないため、
再診断ボタンを押しても 新規診断画面のままになっています。

# 測定プレビュー（または診断プレビュー）

| 左カラム（基本情報） | 右カラム（判定・アクション） |
| :------------------- | :--------------------------- |
| ・日付               | ・寸法判定                   |
| ・担当者             | ・形状判定                   |
| ・金型番号           | ・総合判定                   |
| ・プレス番号         | ・NGアクション（診断）       |
|                      | ・条件変更                   |

**添付ファイル（横スクロール）**

# 2026/05/14

1031と2054のどちらでも入れるようにする。

<figure style="text-align:center;">
  <img src="./img/20260515-01.png" width="500">
  <figcaption>ベトナム語でない</figcaption>
</figure>

<figure style="text-align:center;">
  <img src="./img/20260515-02.png" width="500">
  <figcaption>ベトナム語でない</figcaption>
</figure>

<figure style="text-align:center;">
  <img src="./img/20260515-03.png" width="500">
  <figcaption>修理計画、修理実績に承認は必要なし</figcaption>
</figure>

## die_fix_report.html

```
┌──────────────────────────────────────────────┐
│  修理実施報告（Fix Report）                 │
├──────────────────────────────────────────────┤

■ 修理計画（読み取り専用）
  修理予定日：2026-05-10
  修理担当者：山田
  修理予定内容：
    ・ベアリング交換
    ・ランド部研磨

  ■ 計画時の添付ファイル
    - plan1.jpg（サムネイル）
    - plan_doc.pdf（PDF アイコン＋リンク）

──────────────────────────────────────

■ 修理実行（入力）
  [実修理日]        📅（必須）
  [実修理担当者]    ▼（m_staff から選択、leave_at IS NULL）
  [実修理内容]      （テキストエリア、必須）

■ 修理結果（入力）
  [修理結果]        （テキストエリア、必須）
  ※ 例：良好、再修理が必要、注意点など

■ 添付ファイル（必須推奨）
  [ファイル選択]（複数可）
  ※ 画像 → サムネイル
  ※ PDF / Excel / Word / ZIP → アイコン＋リンク

──────────────────────────────────────

  [保存]
──────────────────────────────────────
```

この感じで作る。phpの場所を指定する。

```
htdocs/
 ├ ex0.20/
 │    ├ php/
 │    │    ├ db.php
 │    │    ├ die_progress_php/
 │    │        ├ get_staff_list.php
 │    │        ├ get_fix_plan.php
 │    │        ├ save_fix_report.php
 │    ├ die_fix_report.html
 │    │
 │    └
```

# t_handover

このファイルを生かし始める。日付が0000-00-00になっているデータを、`null`にセットする。

```sql
UPDATE t_die_handover
SET
    press_condition_document_completion_at = NULLIF(press_condition_document_completion_at, '0000-00-00'),
    qa_dimension_inspection_completed_at = NULLIF(qa_dimension_inspection_completed_at, '0000-00-00'),
    dimension_inspection_sample_sent_at = NULLIF(dimension_inspection_sample_sent_at, '0000-00-00'),
    capitalization_date = NULLIF(capitalization_date, '0000-00-00'),
    arrived_at = NULLIF(arrived_at, '0000-00-00');
```

上の表の一覧表示に、`Inv No`を付けた方がいい。

# 2026/05/18

### ここの表示に、NGアクション、と条件変更と表示されているが、実際にはこれは入力されていないため、必要ない。必要なのは、「NG対応」の項目。

<figure style="text-align:center;">
  <img src="./img/20260518-01.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

対策済みになっている。自然治癒？

<figure style="text-align:center;">
  <img src="./img/20260518-02.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

### 以下画面、測定のプレビューだけど、診断のプレビューが入った？

これは、完了。

<figure style="text-align:center;">
  <img src="./img/20260518-03.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

### 全ページ：「担当者」のベトナム語言葉: 「Người phụ trách」

これは、die_progress_list.html以外にはない。本当にこれで良いのか？

### 以下の赤枠必要なし

<figure style="text-align:center;">
  <img src="./img/20260518-04.png" width="500">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>。

全ての項目を入力完了したら、全行程のまとめの情報表示が欲しい。

<figure style="text-align:center;">
  <img src="./img/20260518-05.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>
ソート機能が欲しい。次に診断しないといけない金型を探すため。
<figure style="text-align:center;">
  <img src="./img/20260518-06.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

以下の内容を一覧表に時にそのまま表示すればいい。

<figure style="text-align:center;">
  <img src="./img/20260518-07.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>
タイトル行の固定。特に型番が見えなくなるのが嫌なのかも。
<figure style="text-align:center;">
  <img src="./img/20260518-10.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

修理報告時に、窒化するか否か判断する。それを表示する。
診断承認後、画面遷移がおかしい。

金型の修理が必要ない場合、修理計画、修理報告の表示を変更する。また、この一覧表の表示数が不足する。

<figure style="text-align:center;">
  <img src="./img/20260518-12.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

こっちは、ボタンが横に長いという話。修理実施報告：BC SỬA CHỮA。修正計画: KH SỬA CHỮA。

<figure style="text-align:center;">
  <img src="./img/20260518-13.png" width="100">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

# Web改良点

| No  | 内容                                                  | ステータス | 備考                             |
| --- | ----------------------------------------------------- | ---------- | -------------------------------- |
| 1   | 修理要否の表示は必要ない                              | 不要       |                                  |
| 2   | 一番上のタイトルをスクロールしても固定する            | 完了       |                                  |
| 3   | 各工程をクリックして、内容を確認できるようにする      | 完了       | 5/17 測定・診断部完了            |
| 4   | 承認を拒否した場合の流れ                              | 完了       | 5/14完了（再申請可否は未確認）   |
| 5   | 修理ページの作成                                      | 完了       | 5/15完了　承認　修理計画は未確認 |
| 6   | 押出種別でのフィルタリング                            | 完了       |                                  |
| 7   | 押出指示書のPDFの読み出し                             | 完了       |                                  |
| 8   | 項目：寸法、成形、傷                                  | 不要       |                                  |
| 9   | 承認者の追加                                          | 完了       | 5/15完了                         |
| 10  | プレビューに閉じるボタンが無い / デフォルト表示の調整 | 完了       | 5/15完了                         |
| 11  | 測定のみの進捗確認ページ                              | 完了       | top page下に表示                 |
| 12  | 診断のみのページ                                      | 未着手     |                                  |
| 13  | 承認メンバーにTienさん追加                            | 完了       | 5/15完了                         |
| 14  | 修理の承認と修理後の承認は必要ない                    | 完了       |                                  |
| 15  | 修理計画画面のベトナム語が無い                        | 完了       |                                  |
| 16  | プレビュー画面にベトナム語が無い                      | 完了       | 5/16完了                         |

### Web改善項目

#### 不具合1

##### 不具合内容

診断Preview画面の下部に不要なものが有る。

#####　対策内容
preview（検査、診断、修理計画、修理報告）の内容に不具合が有ったため、修正。

<figure style="text-align:center;">
  <img src="./img/20260518-01.png" width="300">
  <figcaption>修正前</figcaption>
</figure>

<figure style="text-align:center;">
  <img src="./img/20260519-01.png" width="300">
  <figcaption>修正後</figcaption>
</figure>

#### 不具合2

##### 不具合内容

測定preview画面に、診断の情報が出る。

<figure style="text-align:center;">
  <img src="./img/20260518-03.png" width="300">
  <figcaption>修正前</figcaption>
</figure>

##### 対策内容

上記修正時に、対策。

<figure style="text-align:center;">
  <img src="./img/20260519-02.png" width="300">
  <figcaption>修正後</figcaption>
</figure>

#### 不具合3

##### 不具合内容

全ページ：「担当者」のベトナム語言葉: 「Người phụ trách」

##### 対策内容

これは、die_progress_list.html以外にはない。本当にこれで良いのか？

#### 不具合4

##### 不具合内容

下記赤枠修正の表示の必要なし。

<figure style="text-align:center;">
  <img src="./img/20260518-04.png" width="300">
  <figcaption>修正前</figcaption>
</figure>。

<figure style="text-align:center;">
  <img src="./img/20260519-03.png" width="300">
  <figcaption>修正後</figcaption>
</figure>。

#### 不具合5

##### 不具合内容

die_progress_list.htmlの一覧表示の「修理要否」の表示が分かりにくい。

##### 対策内容

診断の結果をそのまま載せる。

<figure style="text-align:center;">
  <img src="./img/20260519-04.png" width="300">
  <figcaption>修正後</figcaption>
</figure>

#### 未完了項目

- 全ての項目を入力完了したら、全行程のまとめの情報表示が欲しい。

<figure style="text-align:center;">
  <img src="./img/20260518-05.png" width="200">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

- ソート機能が欲しい。次に診断しないといけない金型を探すため。
<figure style="text-align:center;">
  <img src="./img/20260518-06.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

- タイトル行の固定。特に型番が見えなくなるのが嫌なのかも。
<figure style="text-align:center;">
  <img src="./img/20260518-10.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

- 修理報告時に、窒化するか否か判断する。それを表示する。診断承認後、画面遷移がおかしい。

- 金型の修理が必要ない場合、修理計画、修理報告の表示を変更する。また、この一覧表の表示数が不足する。

<figure style="text-align:center;">
  <img src="./img/20260518-12.png" width="300">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

- こっちは、ボタンが横に長い。修理実施報告：BC SỬA CHỮA。修正計画: KH SỬA CHỮA。`die_progress_list.html`の横方向をもう少し効率的に詰める必要がある。

<figure style="text-align:center;">
  <img src="./img/20260518-13.png" width="100">
  <!-- <figcaption>ベトナム語でない</figcaption> -->
</figure>

- 修理しないで条件だけ変更した金型は、今のところ`t_die_issue`テーブルに登録されない。未移管金型はちゃんと登録するべきか。。。

#### 改良点

<figure style="text-align:center;">
  <img src="./img/20260519-05.png" width="300">
  <figcaption>測定進捗追加</figcaption>
</figure>

#### 追加改善点

- 修正が必要ない金型は、修正計画無で完了。
- 移管していない金型の試押は、`t_die_issue`で管理する
- 評価完了は、縦型のリストで表現する

## 金型のステータス管理

テーブルの準備

🟦 condition系

```
m_die_conditions（定義）
↓
t_die_condition_history（履歴）
↓
m_dies（現在）
```

🟨 status系

```
m_die_lifecycle_status（定義）
↓
t_die_status_history（履歴）
↓
m_dies（現在）
```

```sql
CREATE TABLE m_die_conditions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL
) COMMENT = 'Master table for managing die lifecycle conditions (e.g., new, inspection, exported, arrived, setup, repair).';
```

```sql
CREATE TABLE m_die_lifecycle_status (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL
) COMMENT = 'Master table that defines the lifecycle management status of extrusion dies (e.g., pending, transferred, disposed).';
```

```sql
ALTER TABLE m_dies
ADD COLUMN die_condition_id INT AFTER die_number,
ADD COLUMN die_lifecycle_status_id INT AFTER die_condition_id;

ALTER TABLE m_dies
ADD CONSTRAINT fk_m_dies_condition
FOREIGN KEY (die_condition_id)
REFERENCES m_die_conditions(id),
ADD CONSTRAINT fk_m_dies_lifecycle_status
FOREIGN KEY (die_lifecycle_status_id)
REFERENCES m_die_lifecycle_status(id);
```

```sql
CREATE TABLE t_die_condition_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  die_id INT,
  condition_id INT,
  changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  staff_id INT,
  memo TEXT
) COMMENT = 'Transaction table for recording the history of die condition changes. Stores when and by whom the condition was updated, along with optional notes.';
```

```sql
CREATE TABLE t_die_lifecycle_history (
  id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Primary key',
  die_id INT COMMENT 'Reference to m_dies.id',
  status_id INT COMMENT 'Reference to m_die_lifecycle_status.id',
  changed_at DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp of the status change',
  staff_id INT COMMENT 'Reference to m_staff.id (who made the change)',
  memo TEXT COMMENT 'Optional remarks or notes about the change'
) COMMENT = 'History table that tracks lifecycle status changes of extrusion dies over time. Used for monitoring management state transitions and audit purposes.';
```

めんどくさいのが、金型のステータス管理だけでなく、新規登録も行わなければならない点。

```sql
INSERT INTO m_die_lifecycle_status (name) VALUES
('Planning'),
('Quoted'),
('Ordered'),
('Inspected'),
('Exported'),
('Arrived'),
('Transferred'),
('Disposed');
```

値を追加する。

## t_die_issueへの登録について

`approve_diagnosis.php`で行っている。

### ①

🎯 今回の仕様（再確認）
あなたが定義した条件①はこうです：

修理が必要でない金型（need_fix = 0）であっても、
その金型が「移管済み（die_lifecycle_status_id = 7）」でなければ、
t_die_issue に登録して管理を続ける。

つまり：

✔ need_fix = 1 → issue 登録
✔ need_fix = 0 かつ die_lifecycle_status_id ≠ 7 → issue 登録
✔ need_fix = 0 かつ die_lifecycle_status_id = 7 → issue 登録しない
🔧 必要な追加処理
m_dies から die_lifecycle_status_id を取得する

need_fix と die_lifecycle_status_id を使って条件①を判定する

overall_judgement = NG の判定を廃止し、need_fix ベースに変更する

### ② 診断が承認されていること

コード
approved = 1
承認されていない（0）
または却下（-1）
の場合は t_die_issue に保存しません。

### ③ まだ t_die_issue に同じ press_id の issue が存在しないこと

同じ press_id に対して 二重登録を防ぐためです。

通常は approve_diagnosis.php 内で：

コード
SELECT COUNT(\*) FROM t_die_issue WHERE press_id = :press_id
でチェックしています。

# 2026/05/20

### 修正点１

診断時、「修理しない」と判断した場合、承認されると、「完了」となる。

> 将来「完了」となったものは、各工程を一覧表示するページを作る予定。

<figure style="text-align:center;">
  <img src="./img/20260520-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

### 修正点２

診断時「修理しない」金型で、移管されていない金型は、以下リストに追加される。

<figure style="text-align:center;">
  <img src="./img/20260520-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

### 修正点３

診断、承認画面の上部（下図赤枠部）の表示を固定。

<figure style="text-align:center;">
  <img src="./img/20260520-03.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

### その他注意点

診断の承認モードで、「承認」した場合の動きの確認が不十分です。問題が有るときは連絡してください。

# 2026/05/20

### 問題点

下図、同じ金型が複数表示されている。

<figure style="text-align:center;">
  <img src="./img/20260520-04.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

原因は、「承認」ボタンを押したときに、エラーか何かが出て、複数回保存されていること。

### 問題点 t_die_diagnosis

これを見ると、ng_actionの内容と、need_fixの状態が整合していない。調整が必要。

```
mysql> select id, inspection_id, die_issue_id, ng_action, need_fix, created_at from t_die_diagnosis;
+----+---------------+--------------+-----------+----------+---------------------+
| id | inspection_id | die_issue_id | ng_action | need_fix | created_at          |
+----+---------------+--------------+-----------+----------+---------------------+
|  1 |             1 |         NULL |         1 |        0 | 2026-05-07 07:49:53 |
|  2 |             2 |         NULL |         2 |        0 | 2026-05-07 07:59:42 |
|  3 |             3 |         NULL |         2 |        0 | 2026-05-08 14:57:55 |
|  4 |             4 |         NULL |         2 |        0 | 2026-05-11 10:02:17 |
|  5 |             9 |         NULL |         2 |        0 | 2026-05-13 07:37:48 |
|  6 |             7 |         NULL |         4 |        0 | 2026-05-13 07:41:35 |
|  7 |            16 |         NULL |         4 |        0 | 2026-05-18 08:01:03 |
|  8 |            15 |            3 |         2 |        0 | 2026-05-18 08:03:59 |
|  9 |             8 |            2 |         2 |        0 | 2026-05-18 08:06:17 |
| 10 |            10 |            1 |         2 |        0 | 2026-05-18 08:10:15 |
| 11 |             5 |         NULL |         1 |        0 | 2026-05-18 08:19:59 |
| 12 |             6 |            4 |         2 |        0 | 2026-05-18 10:21:19 |
| 13 |            17 |            5 |         2 |        0 | 2026-05-18 14:17:21 |
| 14 |            18 |            6 |         4 |        0 | 2026-05-19 08:03:08 |
| 15 |            19 |         NULL |         4 |        0 | 2026-05-19 12:56:58 |
| 16 |            27 |         NULL |         2 |        0 | 2026-05-20 11:02:04 |
| 26 |            24 |         NULL |         1 |        0 | 2026-05-20 11:16:47 |
+----+---------------+--------------+-----------+----------+---------------------+
17 rows in set (0.09 sec)

mysql>
```

### 改善点

- 測定、診断、修理計画、等は修正できるようにしたい。
- 型材の形状をアイコン化できないか？

### 改善完了

die_diagnosis.html承認した時、ページが戻らない問題、解決。却下の動作も問題なし。

# 2026/5/23

次の改善点を考える。

- 認証システムを入れる
- 金型の新規登録を日本側でするようにする。 その為には、発注台帳からのコピペ、品番の割り当てが必要になる。（品番IDが必須）
- die_issueの上位になる、テーブルで実施が必要な金型をリスト化して、issueと突き合わせる。

# 2026/05/26

この画面、新規登録が出来ないし、品番が異なる場合も出力してしまっている。
品番がおかしいものの確認、必要。新規登録も必要。

<figure style="text-align:center;">
  <img src="./img/20260526-11 (1).png" width="400">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

このページは、右側に、最新の押出日、最新の診断内容、の表示が有ったが法が良い。型検提出、工程が有った方がいいかも。

<figure style="text-align:center;">
  <img src="./img/20260526-11 (2).png" width="400">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/05/26

### 修正1

承認できる時のパスワード
1031/6767/5375
の3つ。

### 修正２

ベトナム語表記の追加。※VN後が入っていないところは入力してください。

<figure style="text-align:center;">
  <img src="./img/20260527-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

### 修正３

管理対象になっている金型は、表記する。まだ、移管状態が反映できない。

<figure style="text-align:center;">
  <img src="./img/20260527-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

---

# 2026/05/27

---

### 不具合

診断画面で、測定結果が表示されません。

<figure style="text-align:center;">
  <img src="./img/20260527-04.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>
<figure style="text-align:center;">
  <img src="./img/20260527-05.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/05/28

修正必要。

<figure style="text-align:center;">
  <img src="./img/20260528-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/05/29

前工程から、何日経っているか、表示できるか？

<figure style="text-align:center;">
  <img src="./img/20260529-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/05/31

`t_die_handover`を整理していく。まずは、die_idを割り振ったので、そのデータを取り込んだ。

以下のリストの項目は、`die_id`が無いため、`t_die_handover`に取り込んでいない。
| No | 型番 | 品番 | 加工条件指示書作成日 | 型検番号 | 型検合格日 | 日本に提出日 | ベトナム原価に提出時 | NOTE | Invoice | 金型到着日 | 使用不可 | Note | m_die.id | 型番重複 |
| ---- | ------------ | ---------------- | -------------------- | -------- | ---------- | ------------ | -------------------- | -------- | ------- | ---------- | -------- | ---- | -------- | -------- |
| 169 | CG20R-V01D | CG-020K02-35900A | | | | | | | CVF027 | 2022/4/25 | | | | 1 |
| 170 | CG25R-V01D | CG-025K02-35901A | | | | | | | CVF027 | 2022/4/25 | | | | 1 |
| 171 | CG32R-V01D | CG-032K02-35902A | | | | | | | CVF027 | 2022/4/25 | | | | 1 |
| 172 | CG50R-V01D | CG-050K02-35904A | | | | | | | CVF027 | 2022/4/25 | | | | 1 |
| 168 | CG63H-V01D | C1G63L-M3325-20K | | | | | | | CVF027 | 2022/4/25 | | | | 1 |
| 195 | CG20H-V01D | C1G20L-M3320-20K | | | | | | TOOL JIG | CVF015 | 2022/4/14 | | | | 1 |
| 196 | CG25H-V01D | C1G25L-M3321-20K | | | | | | TOOL JIG | CVF015 | 2022/4/14 | | | | 1 |
| 173 | CG63R-V01D | CG-063K02-35905A | | | | | | | CVF027 | 2022/4/25 | | | | 1 |
| 1038 | MHS331B-V01E | XT331-2153-5-M | | | | | | | CVF467 | 2025/12/29 | | | | 1 |
| 1091 | NCQ63T2-V01C | N8QAGA-AB787-20K | | | | | | | CVF646 | 2026/3/11 | | | | 1 |
| 1092 | NCQ76T-V01C | N7QAFA-BA356-20K | | | | | | | CVF646 | 2026/3/11 | | | | 1 |
| 1108 | MHZL20B-V01D | XT481-3074-1-M | | | | | | | CVF733 | 2026/5/4 | | | | 1 |
| 1109 | XT331P-V01D | XT331-2153-2-M | | | | | | | CVF733 | 2026/5/4 | | | | 1 |

その他、取り込んだデータの整理。

```terminal
MariaDB [extrusion]> SHOW FULL COLUMNS FROM t_die_handover;
+-------------------------+--------------+--------------------+------+-----+---------------------+-------------------------------+---------------------------------+--------------------------------------------------------------------+
| Field                   | Type         | Collation          | Null | Key | Default             | Extra                         | Privileges                      | Comment                                                            |
+-------------------------+--------------+--------------------+------+-----+---------------------+-------------------------------+---------------------------------+--------------------------------------------------------------------+
| id                      | int(11)      | NULL               | NO   | PRI | NULL                | auto_increment                | select,insert,update,references |                                                                    |
| die_id                  | int(11)      | NULL               | YES  | MUL | NULL                |                               | select,insert,update,references |                                                                    |
| die_model_code          | varchar(100) | utf8mb4_general_ci | NO   |     | NULL                |                               | select,insert,update,references | Value imported from legacy data; no user input after web migration |
| product_code            | varchar(100) | utf8mb4_general_ci | NO   |     | NULL                |                               | select,insert,update,references | Value imported from legacy data; no user input after web migration |
| instruction_created_at  | date         | NULL               | YES  |     | NULL                |                               | select,insert,update,references |                                                                    |
| inspection_number       | varchar(50)  | utf8mb4_general_ci | YES  |     | NULL                |                               | select,insert,update,references |                                                                    |
| inspection_passed_at    | date         | NULL               | YES  |     | NULL                |                               | select,insert,update,references |                                                                    |
| submitted_to_japan_at   | date         | NULL               | YES  |     | NULL                |                               | select,insert,update,references |                                                                    |
| submitted_to_vietnam_at | date         | NULL               | YES  |     | NULL                |                               | select,insert,update,references |                                                                    |
| is_accessory_item_flag  | tinyint(1)   | NULL               | YES  |     | NULL                |                               | select,insert,update,references | Set to 1 when this record represents an accessory item             |
| invoice_number          | varchar(100) | utf8mb4_general_ci | NO   |     | NULL                |                               | select,insert,update,references |                                                                    |
| die_arrived_at          | date         | NULL               | YES  |     | NULL                |                               | select,insert,update,references |                                                                    |
| unusable_flag           | tinyint(1)   | NULL               | YES  |     | NULL                |                               | select,insert,update,references |                                                                    |
| note2                   | text         | utf8mb4_general_ci | YES  |     | NULL                |                               | select,insert,update,references |                                                                    |
| duplicate_flag          | tinyint(1)   | NULL               | YES  |     | NULL                |                               | select,insert,update,references |                                                                    |
| candidate_flag          | tinyint(1)   | NULL               | YES  |     | NULL                |                               | select,insert,update,references |                                                                    |
| updated_at              | datetime     | NULL               | YES  |     | current_timestamp() | on update current_timestamp() | select,insert,update,references |                                                                    |
| created_at              | datetime     | NULL               | YES  |     | current_timestamp() |                               | select,insert,update,references |                                                                    |
+-------------------------+--------------+--------------------+------+-----+---------------------+-------------------------------+---------------------------------+--------------------------------------------------------------------+
18 rows in set (0.023 sec)

MariaDB [extrusion]>
```

次は、新規追加画面。

# 2026/06/01

Hieuさんから、下記画面の修正依頼。測定画面に3項目を追加。

<figure style="text-align:center;">
  <img src="./img/20260601-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

これをやるには、`t_die_inspection`の改善が必要。

```SQL
ALTER TABLE t_die_inspection
  ADD COLUMN cmm   VARCHAR(255) NULL AFTER memo,
  ADD COLUMN lm_im VARCHAR(255) NULL AFTER cmm,
  ADD COLUMN gage  VARCHAR(255) NULL AFTER lm_im;
```

# 2026/06/02

### 1

要修正点、`die_inspection.html`ページの下部、サムネイルをクリックしても拡大されない？`edit-mode`の時。

### 2

- `die_diagnosis.html`の日付入力しなくても保存できるか？
- 添付ファイルの拡大をもっとしたい。
- 何も紐づいていない品番を消せるようにしたい。その発見もしたい。
- `die_import.html`の「品番」は英語にした方がいい。
- 測定画面に粗さの測定入力欄の追加

下記の状態で、CJからCJ2に変更できない。

<figure style="text-align:center;">
  <img src="./img/20260602-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

この画面、一度取り込もうとしたデータを忘れないね。。。（リロードしても）で、今回は予算番号を間違えた。新たに読み込もうとしても、2重登録として、読み込めない。

<figure style="text-align:center;">
  <img src="./img/20260602-03.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/06/03

課題

### １：測定画面に粗さの測定入力欄の追加

### ２：修理計画プレビュー画面

測定日が表示されているが、押出日と、型番の表示にするべき。

<figure style="text-align:center;">
  <img src="./img/20260603-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

### ３：進捗サマリーの表示位置

ダッシュボード内、以下表示位置を一番上に。

<figure style="text-align:center;">
  <img src="./img/20260603-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

### ４：移管書類一覧

##### １：テーブルのタイトル行のベトナム語おかしい

<figure style="text-align:center;">
  <img src="./img/20260603-03.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

| Web | 型番     | 品番        | 指示書作成日                | 検査書番号        | 検査合格日            | 日本送付日                          | VN送付日                | 付属品    | インボイス番号 | 到着日          | 使用不可              | 更新日時      |
| --- | -------- | ----------- | --------------------------- | ----------------- | --------------------- | ----------------------------------- | ----------------------- | --------- | -------------- | --------------- | --------------------- | ------------- |
| Web | Số khuôn | Số sản phẩm | Ngày tạo chỉ thị            | Số phiếu kiểm tra | Ngày qua kiểm tra     | Ngày gửi Nhật                       | Ngày gửi VN             | Phụ kiện  | Số hóa đơn     | Ngày đến        | Không dùng được       | Ngày cập nhật |
| Web | Mã khuôn | Mã sản phẩm | Ngày tạo điều kiện gia công | Số kataken        | Ngày xác nhận kataken | Ngày gửi mail qua Nhật yêu cầu ikan | Ngày đăng ký tài sản VN | Nửa khuôn | Số invoice     | Ngày nhập khuôn | Khuôn không dùng được | Ngày cập nhật |

##### ２：登録されている型番、品番、Invoice Noの確認

元データの`Excel`との相違が無いことを確認する。

### ５：承認画面の保存処理

保存処理後、エラーが出ないときは、これの表示は必要なし。

<figure style="text-align:center;">
  <img src="./img/20260603-05.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

### ６：測定入力、診断入力画面などのスタッフのフィルタリング

測定は、測定者が選べるようにする。

### ７：測定編集モード

編集モードで開いた場合で、既に添付ファイルが有るにもかかわらず、
新しく読み込まないと、添付ファイルを要求される。

### ８：金型

編集画面を作る

# 2026/06/04

```sql
ALTER TABLE t_die_inspection
  ADD COLUMN surface_roughness VARCHAR(255) NULL AFTER gage,
  ADD COLUMN diesmark          VARCHAR(255) NULL AFTER surface_roughness;
```

をリモート側で実行

### 不具合

これ、検索できない範囲にならないか？

<figure style="text-align:center;">
  <img src="./img/20260604-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

これは、ならない。押出種別が◎だったため、通常では表示されていなかっただけ。

# 2026/06/05

修理計画の、修理者のフィルターと、日付のデフォルトが無い。

承認画面のエラー

```
<br />
<b>Fatal error</b>:  Uncaught PDOException: SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '34' for key 'uk_t_die_diagnosis_die_issue_id' in C:\xampp\htdocs\ex0.20\php\die_progress_php\approve_diagnosis.php:113
Stack trace:
#0 C:\xampp\htdocs\ex0.20\php\die_progress_php\approve_diagnosis.php(113): PDOStatement-&gt;execute(Array)
#1 {main}
  thrown in <b>C:\xampp\htdocs\ex0.20\php\die_progress_php\approve_diagnosis.php</b> on line <b>113</b><br />
```

このエラーの内容を精査して、懸念している
t_press.id
t_die_inspection
t_die_diagnosis
t_die_fix
が、一対一の関係になっているか？慎重に確認すること。
ちゃんと、複数die_idが保存されているか？ですかね。

これは、ai側が判断を誤った。t_die_issueのdie_idがユニークだったことも問題。修正。ok。

`die_issue_list.html`の金型が増えて、よく分からなくなる。ソート、フィルターが必要。完了。

# 2026/06/06

いよいよ、金型移管リストの取り込み。

テーブルとしては、こんな感じか？

```sql
CREATE TABLE t_die_handover_progress (
id INT AUTO_INCREMENT PRIMARY KEY COMMENT 'Unique identifier for each progress record',
die_id INT NOT NULL COMMENT 'Die ID referencing m_dies.id',

    original_table_no INT COMMENT 'Original table reference number',
    die_planning_phase_steps INT COMMENT 'Step number in the die planning phase',

    arrival_at DATE DEFAULT NULL COMMENT 'Date when the die arrived',
    vn_production_dimensional_inspection_at DATE DEFAULT NULL COMMENT 'Date of dimensional inspection by VN Production',
    vn_qa_dimensional_inspection_at DATE DEFAULT NULL COMMENT 'Date of dimensional inspection by VN QA',
    submit_dimensional_inspection_to_japan_at DATE DEFAULT NULL COMMENT 'Date when dimensional inspection results were submitted to Japan',
    jp_dimensional_inspection_at DATE DEFAULT NULL COMMENT 'Date of dimensional inspection conducted in Japan',
    jp_dimensional_inspection_document_number VARCHAR(50) DEFAULT NULL COMMENT 'Document number for Japan’s dimensional inspection report',

    anodizing_quality_check_required_flag TINYINT(1) DEFAULT 0 COMMENT 'Flag indicating whether anodizing quality check is required',
    anodizing_quality_check_at DATE DEFAULT NULL COMMENT 'Date when anodizing quality check was performed',

    mass_production_trial_at DATE DEFAULT NULL COMMENT 'Date of mass production trial',
    die_handover_at DATE DEFAULT NULL COMMENT 'Date when the die was handed over',
    mass_production_start_at DATE DEFAULT NULL COMMENT 'Date when mass production started',

    production_site_change_notice VARCHAR(100) DEFAULT NULL COMMENT 'Production site change notice number (e.g., vol.xxx)',
    dimensional_inspection_by VARCHAR(50) DEFAULT NULL COMMENT 'Person or department who performed the dimensional inspection',

    bcp_flag TINYINT(1) DEFAULT 0 COMMENT 'Flag indicating BCP (Business Continuity Plan) relevance',

    die_transfer_ready_flag TINYINT(1) DEFAULT 0 COMMENT 'Flag indicating readiness for die transfer',
    memo VARCHAR(255) DEFAULT NULL COMMENT 'Additional notes or remarks',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Record creation timestamp',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Timestamp updated automatically on record modification',

    CONSTRAINT fk_handover_progress_die
        FOREIGN KEY (die_id) REFERENCES m_dies(id)

) COMMENT='Progress tracking table for die handover process';
```

リモートにテーブルを作り、データの流し込みも完了。

型検進捗管理表まで、一応できた。

一旦、indexを整理したい。

### 作業内容まとめ。

# 作業記録 2026-06-06 〜 2026-06-07

## 2026-06-06（昨日）

### コミット済み（V6.5-2_csv）

- `t_die_handover_progress.csv` データファイルを追加

### 作成済み・未コミット

| ファイル                         | 内容                 |
| -------------------------------- | -------------------- |
| `die_handover_progress.html`     | 型検進捗一覧         |
| `die_startup_report.html`        | 金型立上実績レポート |
| `machine_report.html`            | 設備稼働実績レポート |
| `php/die_handover_progress_php/` | 型検進捗用PHP        |
| `php/report_php/`                | レポート用PHP        |

---

## 2026-06-07（今日）　※ V6.6 コミット・プッシュ済み

### DB変更

| テーブル         | 変更内容                                             |
| ---------------- | ---------------------------------------------------- |
| `t_die_handover` | `ordered_at`（発注日）・`shipped_at`（出荷日）を追加 |

### 新規ファイル

| ファイル           | 内容                                                                                      |
| ------------------ | ----------------------------------------------------------------------------------------- |
| `die_arrival.html` | 金型 到着日入力画面（`m_dies` / `t_die_handover` / `t_die_handover_progress` に同時保存） |
| `die_order.html`   | 発注・出荷日入力画面（型番検索・一括入力・テーブル高さ制限付き）                          |
| `php/die_arrival/` | 到着日入力用PHP                                                                           |
| `php/die_order/`   | 発注・出荷日入力用PHP                                                                     |

### 既存ファイル更新

| ファイル             | 変更内容                                                                                |
| -------------------- | --------------------------------------------------------------------------------------- |
| `handover_list.html` | 発注日・出荷日列追加、型番列を左固定、横スクロール対応                                  |
| `die_arrival.html`   | 出荷日列を追加                                                                          |
| `die_import.html`    | タイトルを「新規金型登録」に変更                                                        |
| `index.html`         | 新カード追加（発注・出荷日入力、到着日入力）、「金型インポート」→「新規金型登録」に変更 |

# 良品の計算

```sql
SELECT
    DATE_FORMAT(p.press_date_at, '%Y-%m-%d') AS press_date_at,
    d.die_number,
    pn.specific_weight,
    pn.production_length,
    ROUND(pn.specific_weight * pn.production_length, 3) AS production_weight,
    p.actual_billet_quantities,
    p.billet_length,
    p.billet_size,
    agg.work_quantity,
    agg.total_ng,
    agg.work_quantity - agg.total_ng AS total_ok,
    ROUND(p.billet_size * 25.4 * p.billet_size * 25.4 / 4 * 3.14 * p.billet_length * 2.7 / 1000 / 1000 * p.actual_billet_quantities, 2) AS input_weight,
    ROUND((agg.work_quantity - agg.total_ng) * pn.specific_weight * pn.production_length, 3) AS good_weight
FROM t_press p
LEFT JOIN m_dies d ON p.dies_id = d.id
LEFT JOIN m_production_numbers pn ON d.production_number_id = pn.id
LEFT JOIN (
    SELECT
        uar.t_press_id,
        SUM(uar.work_quantity)             AS work_quantity,
        COALESCE(SUM(pq.ng_quantities), 0) AS total_ng
    FROM t_using_aging_rack uar
    LEFT JOIN t_press_quality pq ON pq.using_aging_rack_id = uar.id
    GROUP BY uar.t_press_id
) agg ON agg.t_press_id = p.id
WHERE
    p.press_date_at BETWEEN '2022-1-1' AND '2025-12-31'
ORDER BY p.press_date_at DESC, p.press_start_at;

```

これで、押出ごとの良品数が抽出できる。重量の計算が出来る。
ちょっと見ると、単重の問題か、INPUTより良品が多いものが見られる。これは課題。

# 2026/06/08

## 1

金型登録画面。今、どこまで登録されているかわかりにくい。品番の様に、まずは一覧を出して、かつ更新日順にソートできる必要がある。

<figure style="text-align:center;">
  <img src="./img/20260608-09.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

## 2

`die_order.html`の発注日の入力画面だけど、金型の登録日などでソートできないと、未登録の金型が多すぎて適正に入力で聞きない。かつ、`t_die_handover`にレコードが無いと、`m_dies`にデータが有っても、入力できない。

<figure style="text-align:center;">
  <img src="./img/20260608-10.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

これは、金型登録画面で、新規に金型を登録したら、こちらにもレコードを追加しておかないと、入力ができない。そして、このCSVでの登録はこの目的では必要ないかも。CSVで登録するとすれば、型番と、Invoce番号とかではないのかな。でも、付属品の場合、ここから新規に追加する必要がある。

<figure style="text-align:center;">
  <img src="./img/20260608-11.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

## 方向性

- 付属品に関しては、`handover_list.html`で追加
- 金型本体に関しては、`die_import.html`で追加

というルールにしなけれならない。
それに対して、現状は、

- `die_import.html`に金型を登録した際、`t_die_handover`にも登録する機能を追加の事
- `handover_list.html`はmemoが無いか？note2が有るのでここに記録をした方がいい。
- `handover_list.html`はInvoceNoを入力しなくても登録できるようにする事

# 2026/06/09

修理計画プレビュー画面、修理計画者を出した方がいい。

`handover_list.html`に型番検索が無い。もとは有ったと思うが、画面が狭いと表示されないか？また、更新日時が欲しい。

あれ、品番が紐づかない型番が挿入されてしまった。なくていい、ここは、今後は無くなる予定。

<figure style="text-align:center;">
  <img src="./img/20260609-04.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

金型移管一覧の、金型到着日の日付の位置良くない。

<figure style="text-align:center;">
  <img src="./img/20260609-05.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

なぜかCJ2のボディは入力できない。

<figure style="text-align:center;">
  <img src="./img/20260609-06.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/06/11

金型修理のループは良いが、次のステップに進む方法が無い。どの様な時に、どんな次のステップに進むのか決めないから。

```SQL
INSERT INTO m_die_conditions (id, name) VALUES
(1, 'Trial'),
(2, 'Mass Production Trial'),
(3, 'Mass Production');
```

# 2026/06/14

赤色の枠を追加。診断で、問題なしと判断されたものは、確実に品質評価に回らないとならない。

<figure style="text-align:center;">
  <img src="./img/20260614_Web全体.drawio.svg" width="400">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/06/15

CY1S20PA-V01D　雌型
は、handover_list.htmlには、到着日が入っていない状態だが、
die_arrival.htmlにはリストに表示されない。（プログラム上のバグか？）

登録されているが、、、、
6/9着。

`handover_list.html`に新規に輸出金型を登録しようとすると、エラーが出る。

```
handover_list.html:1 Uncaught (in promise) SyntaxError: Unexpected token '<', "<br />
<b>"... is not valid JSON
handover_list.html:1 Uncaught (in promise) SyntaxError: Unexpected token '<', "<br />
<b>"... is not valid JSON
```

`CP9632T-V04B`が、雌型、雄型、リングともに登録なし。エラーが出るため、SQLで対応。

```
INSERT INTO t_die_handover (die_id, note2, is_accessory_item_flag)
VALUES
(1145, 'female die', 1),
(1145, 'male die', 1),
(1145, 'ring', 1);
```

そして問題は、この金型と、`CP9632T-V04B`が以下の画面で表示されない点。その他にも表示されない金型有。`CP9632T4-V02D`も`CXS06S3-V01D`も、表示されない。

<figure style="text-align:center;">
  <img src="./img/20260615-01.png" width="400">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

今は、到着日を入力すると、
`m_dies, t_die_handover, t_die_handover_progress`の3つに到着日を入れることにしているが、以下のような、部品の場合、必要なのは`t_die_handover`だけ。

<figure style="text-align:center;">
  <img src="./img/20260615-02.png" width="400">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

金型管理画面が欲しいな。

`die_inspection.html?press_id=11234&mode=edit`で開くと、サムネイルが拡大しない。

# 2026/06/16

部品の登録は、重複が有ってもいい。但し、必要以上に登録する可能性が有るので、既に登録されているものを表示する必要がある。また登録する時、どんな部品高入力させる。

<figure style="text-align:center;">
  <img src="./img/20260616-01.png" width="400">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

それから、部品ではわからない。金型部品。

<figure style="text-align:center;">
  <img src="./img/20260616-02.png" width="400">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

品番整理の為には、図面がそろっている必要がありますね。図面、プレビューの取り込みを実施しましょうか。どの品番がそろっていて、どの品番がそろっていないのか。

型修理報告待ちは8型しかないけど、25と言う表示

<figure style="text-align:center;">
  <img src="./img/20260616-03.png" width="200">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

金型修理完了日を入れて、そこを過ぎているかどうか。を表示する。

<figure style="text-align:center;">
  <img src="./img/20260616-04.png" width="500">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

金型修理ページ。ベトナム語にならない。もう一つは、修理開始日を入力する。

<figure style="text-align:center;">
  <img src="./img/20260616-05.png" width="500">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

それと、添付ファイル、既にある場合、上書きしてしまう問題。

# 2026/06/17

<figure style="text-align:center;">
  <img src="./img/20260617-01.png" width="500">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

①　編集画面に移らず、直接、check boxを編集できるようにする
②　ここは、Hieuさんだけ、編集できるようにする、入力後、記述は変更できないようにする
③　日本型検送付日
④　必要なし
⑤　必要なし

die_part_import.htmlでCSVを取り込むとき、下記のエラーが出る。

```
die_part_import.html:229  POST http://10.163.50.17/ex0.20/php/die_import/upload_parts_csv.php 500 (Internal Server Error)
uploadCsv @ die_part_import.html:229
onclick @ die_part_import.html:158
VM184:1 Uncaught (in promise) SyntaxError: Failed to execute 'json' on 'Response': Unexpected end of JSON input
    at uploadCsv (die_part_import.html:230:34)
uploadCsv @ die_part_import.html:230
await in uploadCsv
onclick @ die_part_import.html:158
[NEW] Explain Console errors by using Copilot in Edge: click  to explain an error. Learn moreDon't show again
```

```
die_part_import.html:229  POST http://10.163.50.17/ex0.20/php/die_import/upload_parts_csv.php 500 (Internal Server Error)
uploadCsv @ die_part_import.html:229
onclick @ die_part_import.html:158
VM184:1 Uncaught (in promise) SyntaxError: Failed to execute 'json' on 'Response': Unexpected end of JSON input
    at uploadCsv (die_part_import.html:230:34)
uploadCsv @ die_part_import.html:230
await in uploadCsv
onclick @ die_part_import.html:158
[NEW] Explain Console errors by using Copilot in Edge: click  to explain an error. Learn moreDon't show again
```

# 2026/06/18

測定の漏れがないか、過去にさかのぼって表示が出来ないか？

# 2026/06/19

Nguyễn Phước Thịnhさんが、金型修理画面でひょじされない。

# 2026/06/22

金型図面の表示,phpの位置がテスト機と異なるため、うまく表示できない。phpも、ex0.20で完結するべき

<figure style="text-align:center;">
  <img src="./img/20260622-01.png" width="500">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

金型登録画面も、phpの位置がおかしい。

# 2026/06/23

http://10.163.50.17/ex0.20/die_issue_progress.html

で進捗を追いかけようとする場合。動かなくなった金型は、型検が進んでいるかが大事。でも、その画面に遷移後、フィルター掛けるとなるとめんどくさい。出来れば、型検の日付を表示した方がいい。別テーブルに表示するか？

過去古くなると、

http://10.163.50.17/ex0.20/die_progress_list.html

ここに表示されなくなる。例えば、`CQA0T3-V03C`、型検が出ていないのは分かるが、過去の押出結果を見たい。ここに表示されるが、VN製造の日付を付けた方がいい。

<figure style="text-align:center;">
  <img src="./img/20260623-01.png" width="500">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

http://10.163.50.17/ex0.20/die_inspection.html?press_id=11340&mode=edit
の添付ファイルが拡大しないのは痛いな。

あれ、更新が出来ないか・

<figure style="text-align:center;">
  <img src="./img/20260623-02.png" width="500">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

```
<br />
<b>Fatal error</b>:  Uncaught PDOException: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'die_diameter' in 'field list' in C:\xampp\htdocs\ex0.20\php\die_register\UpdateDataV2.php:18
Stack trace:
#0 C:\xampp\htdocs\ex0.20\php\die_register\UpdateDataV2.php(18): PDOStatement-&gt;execute(Array)
#1 {main}
  thrown in <b>C:\xampp\htdocs\ex0.20\php\die_register\UpdateDataV2.php</b> on line <b>18</b><br />
```

# 2026/06/29

http://10.163.50.17/ex0.20/die_handover_progress.html
更新順でソートしたい。

なぜか、以下のデータが、測定完了にならない。

```
advance_condition
:
null
approved
:
null
diagnosed
:
null
die_condition_id
:
3
die_condition_name
:
"Mass Production"
die_number
:
"MXS16B-V03D"
fix_plan
:
null
fix_plan_approval
:
null
fix_report
:
null
fix_report_approval
:
null
inspected
:
1
issue_priority
:
null
need_fix
:
null
ng_action
:
null
plan_completion_date
:
null
press_date
:
"2026-06-25"
press_id
:
11695
pressing_symbol
:
"〇"
watch_priority
:
null
```

測定データは有るのだが、、、

```
mysql> select * from t_die_inspection di where di.press_id = 11695;
+-----+----------+--------+---------------------+---------------------+------------------+--------------+----------------+---------------+------------------------+-----------------------------------+------+-------------------+----------+---------------------+
| id  | press_id | die_id | inspection_date     | inspection_staff_id | dimension_result | shape_result | overall_result | memo          | cmm                    | lm_im                             | gage | surface_roughness | diesmark | created_at          |
+-----+----------+--------+---------------------+---------------------+------------------+--------------+----------------+---------------+------------------------+-----------------------------------+------+-------------------+----------+---------------------+
| 145 |    11695 |   1036 | 2026-06-25 00:00:00 |                  41 | NG               | OK           | NG             | NGO?I QUAN:OK | TR??C K?O C?Y 1:NG MAX |  TR??C K?O :NG K?CH TH??C ;11,21, |      | RM:OK             | OK       | 2026-06-25 16:05:25 |
+-----+----------+--------+---------------------+---------------------+------------------+--------------+----------------+---------------+------------------------+-----------------------------------+------+-------------------+----------+---------------------+
1 row in set (0.10 sec)

mysql>
```

同じpress_idに二つの測定が出来ちゃうのね。。。

<figure style="text-align:center;">
  <img src="./img/20260629-01.png" width="500">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/07/01

t_die_handover_progress.jp_dimensional_inspection_atがhttp://10.163.50.17/ex0.20/die_handover_progress.htmlに表示されていない？

いや、問題ないが、日本語の表記がおかしい。これ日本型検合格日。

<figure style="text-align:center;">
  <img src="./img/20260701-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

型検画面、日付を直接入力できるように。
それと更新日時を表示した方がいいかな。。。

# 2026/07/12

`ordersheet`ページにまだ押出実績が無い生産指示書は削除できるようにした。この先、既に生産してしまった場合の`ordersheet`の変更の為には、

- その`ordersheet`で生産できないように、生産指示のぺーじを変更する
- `ordersheet`に使えない状態であるフラグを作る

が必要になってしまう。特に生産指示を取り込むところがめんどくさい。
データベースの修正は以下

```sql
ALTER TABLE m_ordersheet
  ADD COLUMN is_available TINYINT(1) NOT NULL DEFAULT 1 AFTER note;
```

確認用

```sql
SELECT is_available, COUNT(*) FROM m_ordersheet GROUP BY is_available;
```

ちょっと上の改造、延期かな。
動きとしては、以下のようにしてほしいらしい。

```
１：7月生産指示が出る 1,000
２：生産する、、、良品でる 400
３：生産指示を「完了」にする
４：8月同じ品番の新しい生産指示600が出る
５：のこり600を生産する
```

# 2026/07/24

メニューの分かりにくいところ
・品番登録、金型登録、部品登録は一つにまとめる

# 2026/08/03

下記部、マルチラインが欲しい。

<figure style="text-align:center;">
  <img src="./img/20260803-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/08/04

以下の `ordersheet`が品番が無いという理由で入らない。

発注書番号 品番 発行日(YYYY-MM-DD) 納期(YYYY-MM-DD) 数量 備考
P260800406 C2P10K-AB841-20K 2026-08-01 2026-08-31 26 08/2026-BS
P260800407 MB-A0-32-C6781-K 2026-08-01 2026-08-31 1 08/2026-BS
P260800408 MB-80-32-C6780-K 2026-08-01 2026-08-31 1 08/2026-BS
P260800409 P3800603-MH1 2026-08-01 2026-08-31 5 08/2026-BS
P260800410 S370A63T31X25X30 2026-08-01 2026-08-31 2 08/2026-BS
P260800411 S369A63T36X32X30 2026-08-01 2026-08-31 35 08/2026-BS
P260800412 CYV32C-R5503A20K 2026-08-01 2026-08-31 20 08/2026-BS
P260800413 P3315661-M 2026-08-01 2026-08-31 8 08/2026-BS
P260800414 CYP15K-R5500-20K 2026-08-01 2026-08-31 4 08/2026-BS
P260800415 XT686-1-420-1-2M 2026-08-01 2026-08-31 1 08/2026-BS
P260800416 CXS20A-BA023-20K 2026-08-01 2026-08-31 8 08/2026-BS

# 2026/08/07

金型修理画面で、一度承認した、例えば、修理する、承認、した、金型を、
やっぱり修理しない、等の変更が必要。

# 2026/08/18

期間を、FYにしたい。

<figure style="text-align:center;">
  <img src="./img/20260818-01.png" width="200">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

以下のまとめも欲しい

<figure style="text-align:center;">
  <img src="./img/20260818-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

<figure style="text-align:center;">
  <img src="./img/20260818-03.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/08/25

過去の押出に対しても、修理を入力したい

<figure style="text-align:center;">
  <img src="./img/20260825-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/08/27

t_die_atttatched_filesのinspection_idが抜けるときが有る

<figure style="text-align:center;">
  <img src="./img/20260827-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/08/29

型番-品番 1対1→1対多化 第1弾。方針書: `documents/die_production_number/2026-08-29_intermediate_table_plan.md`

中間テーブル`t_die_production_numbers`を作成し、`m_dies.production_number_id`からバックフィル(ローカル環境で実行・成功、1234件一致)。本番PCでも同じSQLを実行する必要あり。

```SQL
CREATE TABLE t_die_production_numbers (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    die_id                INT NOT NULL,
    production_number_id  INT NOT NULL,
    is_primary            TINYINT(1) NOT NULL DEFAULT 1,
    created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_die_pn (die_id, production_number_id),
    KEY idx_tdpn_die (die_id),
    KEY idx_tdpn_pn (production_number_id),
    CONSTRAINT fk_tdpn_die FOREIGN KEY (die_id) REFERENCES m_dies(id) ON DELETE CASCADE,
    CONSTRAINT fk_tdpn_pn  FOREIGN KEY (production_number_id) REFERENCES m_production_numbers(id)
);

INSERT INTO t_die_production_numbers (die_id, production_number_id, is_primary)
SELECT id, production_number_id, 1 FROM m_dies WHERE production_number_id IS NOT NULL;
```

検証: `m_dies`の`production_number_id IS NOT NULL`件数と`t_die_production_numbers`件数が一致(1234件)することを確認済み。

# 2026/08/30

型番-品番 1対多化の業務理解を整理。方針書(`documents/die_production_number/2026-08-29_intermediate_table_plan.md`)の1章・4章・5章に反映済み。

**品番を複数化する意味:** 別形状の製品が同じ金型にぶら下がるのではなく、**製品の断面形状(=金型)は同じまま、定尺の長さだけが異なる**品番を複数持てるようにする、というのが実態。

`m_production_numbers`の列構成がこれを裏付ける。以下は本来「型番(金型)単位」で決まる形状・仕様の値で、同じ金型に紐づく品番間では常に一致するはず:

- `circumscribed_circle`(外接円径)、`cross_section_area`(断面積)、`specific_weight`(単重)
- `hardness` / `hardness_note`、`aging_type_id`、`billet_material_id`
- `packing_quantity` / `packing_column` / `packing_row`

品番ごとに実質変わるのは `production_length`(定尺長さ)と `production_number`(品番コード)のみ。

**影響:** 第1弾で中間テーブル経由に切り替える対象ファイル(billet-charge, DieMaitenance窒化計算, machine_report等)は主に形状・仕様系の値を参照しているため、is_primary以外の品番を見ても結果は変わらない。値が変わりうるのは`production_length`を直接使う計算([[良品量(t)換算]]等)に限られ、想定より作業リスクは小さい。`die_register.html`の複数品番選択UIも「同一金型の長さ違いバリエーションから選ぶ」操作である前提で設計してよい。

**同日、さらに議論を進めて結論が変わった。** 長さ違いの「品番(図面)」はそもそも正式には存在せず、`-20K`/`-30K`のような品番コードは図面を伴わないその場しのぎの登録だった(実データで確認: 例えば`C2Q12A-AD367-20K`(2m)と`C2Q12A-AD367-30K`(3m)は同じ形状で品番だけ複製、さらに`m_dies.production_number_id`が単一FKしか持てないため`die_number`に`-ZZZ`を付けた複製金型行まで作られていた。例: `CQ12T3L-V01B`(2m)と`CQ12T3L-V01B-ZZZ`(3m、die_id 746、プレス実績9件・2025-01〜2025-11)。ただし実際の運用ニーズ自体は実在し継続的に使われていることは確認済み)。

**最終結論:** 型番・品番マスタのスキーマは変更しない(`m_dies.production_number_id`は単一FKのまま)。中間テーブル`t_die_production_numbers`は不要と判断し、ローカルDBから**DROP済み**(バックフィル元の`m_dies.production_number_id`は元々変更していないため、DROPのみで完全復元)。本番PCへは未実行だったため対応不要。

今後は、第2弾で予定していた「プレス指示画面のex0.20移植」時に、その指示に対する**計画長さ**の列を追加することで対応する(実績側は`t_press.first_actual_length`で既に対応済み)。詳細・経緯は方針書 `documents/die_production_number/2026-08-29_intermediate_table_plan.md` を全面改訂して記録した。

# 2026/09/01

業務フローの詳細確認により、実際に必要な改造を3ステップに整理(1→2→3の順で着手)。詳細は `documents/die_production_number/2026-09-01_press_directive_length_step0.md` 参照。

1. プレス指示画面(ex0.11 `MakingPressDirectiveV11.html`相当)をex0.20へ新規移植。長さ入力は「あらかじめ登録された定尺候補から選ぶ」方式にする
2. daily report(実績)に「指示値通りだったか」の入力欄を追加、`t_press`に列追加
3. QualityReportV7画面(品質評価)の移植

1の前段階として、**Step 0(品番ごとに複数の定尺候補を登録・管理できるようにする)を実装・動作確認済み**。

```SQL
CREATE TABLE m_production_number_lengths (
  id                    INT AUTO_INCREMENT PRIMARY KEY,
  production_number_id  INT NOT NULL,
  length                DECIMAL(10,3) NOT NULL,
  is_default            TINYINT(1) NOT NULL DEFAULT 0,
  created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_mpnl_pn_length (production_number_id, length),
  KEY idx_mpnl_pn (production_number_id),
  CONSTRAINT fk_mpnl_pn FOREIGN KEY (production_number_id)
    REFERENCES m_production_numbers(id) ON DELETE CASCADE
);

INSERT INTO m_production_number_lengths (production_number_id, length, is_default)
SELECT id, production_length, 1
FROM m_production_numbers
WHERE production_length IS NOT NULL;
```

検証: `m_production_numbers`の`production_length IS NOT NULL`件数と`m_production_number_lengths`件数が751件で一致することを確認済み(ローカル環境で実行・成功)。**本番PCでも同じSQLを実行する必要あり。**

`m_production_numbers.production_length`列は既定値として変更せず維持、`get_machine_monthly.php`等の既存参照箇所への影響なし。`production_number.html`に「その他の定尺候補」UIを追加し、Chrome操作で追加・削除・保存・復元の一連の動作を確認済み。

副次的に、`production_number.html`の既存カテゴリ選択検証に、今回の変更と無関係の不具合(編集直後にカテゴリを触らず更新すると誤って弾かれることがある)を発見。原因未特定、今回は対応せず記録のみ。

# 2026/09/04

ここの移管数はどこの数字を積算している？

<figure style="text-align:center;">
  <img src="./img/20260904-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

複数の長さを持たせる方案

<figure style="text-align:center;">
  <img src="./img/20260904-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/09/06

Step 0の設計を見直し。生産指示は「長さ違いを含む品番コード」(例: `C2Q12A-AD367-30K`)を直接指定して来る実態が判明。この品番コードから実際に使う金型を逆引きする必要があるが、現行スキーマは`m_dies.production_number_id`が単一FKのため、`die_number`に`-ZZZ`を付けた複製金型(45件確認)で無理やり対応していた。

`-ZZZ`複製金型・重複品番の削除も検討したが、影響範囲がシステム全体に及ぶため見送り:

- `t_press`/`t_press_directive`合計約700件、`t_dies_status` 688件、`t_press_plan` 626件、`m_ordersheet` 159件など、削除には計1,700件超の履歴データの`dies_id`/`production_number_id`付け替えが必要
- **既存の`-ZZZ`金型・重複品番は今回一切削除しない**方針で確定

代わりに、**新規に登録するデータからこの問題を作らないようにする**方針を採用。9/1に作成した`m_production_number_lengths`を拡張・改名し、正式な品番コードを直接持てるようにした:

```SQL
RENAME TABLE m_production_number_lengths TO m_production_number_variants;

ALTER TABLE m_production_number_variants
  ADD COLUMN production_number VARCHAR(50) NULL AFTER length;

UPDATE m_production_number_variants v
JOIN m_production_numbers p ON v.production_number_id = p.id
SET v.production_number = p.production_number
WHERE v.is_default = 1;

ALTER TABLE m_production_number_variants
  MODIFY COLUMN production_number VARCHAR(50) NOT NULL,
  ADD UNIQUE KEY uq_mpnv_code (production_number),
  DROP FOREIGN KEY fk_mpnl_pn;

ALTER TABLE m_production_number_variants
  DROP INDEX uq_mpnl_pn_length,
  DROP INDEX idx_mpnl_pn;

ALTER TABLE m_production_number_variants
  ADD UNIQUE KEY uq_mpnv_pn_length (production_number_id, length),
  ADD KEY idx_mpnv_pn (production_number_id),
  ADD CONSTRAINT fk_mpnv_pn FOREIGN KEY (production_number_id) REFERENCES m_production_numbers(id) ON DELETE CASCADE;
```

ローカル環境で実行・成功。既存751件は全てis_default=1で、`production_number`列にはそれぞれの基準品番自身のコードを複製済み(NULL件数0を確認)。

**本番PCへの適用について:** 本番PCは9/1のStep 0(`m_production_number_lengths`作成)自体を未実行のため、上記の「作成→リネーム→ALTER」の履歴をそのまま再現する必要はない。最終形を直接作る統合SQLを`documents/die_production_number/2026-09-01_press_directive_length_step0.md`の「4.6 本番PC適用手順」に記載したので、本番PCではそちらを実行すること。

`production_number.html`のUIも「長さ」だけでなく「品番コード」も一緒に登録する形に変更(`php/ProductionNumber/production_number_common.php`の`saveVariantOptions()`/`parseVariantOptions()`、`SelLengthOptions.php`→`SelVariantOptions.php`にリネーム)。Chrome操作で品番コード+長さの追加・削除・保存・復元を確認済み。

**今後の運用:** `m_dies`⇔`m_production_numbers`は1:1のまま変更しない。新しく長さ違いの品番が必要になった場合は、`-ZZZ`複製金型を作るのではなく、`m_production_number_variants`に品番コード+長さの行を追加する形で対応する。生産指示からの品番コード→金型の逆引きは、将来のプレス指示画面(Step 1)で`m_production_number_variants`を参照して実装する想定。

**注記:** 09/04の手描き図(上記`20260904-02.png`)は、今回実装した`m_production_number_variants`とほぼ同じ設計(`m_dies` 1:1 `m_production_numbers` 1:多 サブテーブル)を先に構想していたもの。図中では仮に`m_production_number_sub`という名前だったが、DBには既に全く別目的(寸法データ、412件)の`m_production_numbers_sub`テーブルが存在するため、命名衝突を避けて`m_production_number_variants`とした(名前が紛らわしいだけで実体は無関係と確認済み)。

# 2026/09/08

追加したページ

<figure style="text-align:center;">
  <img src="./img/20260908-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

に以下のものを追加する。

- 最終押出の「押出形態〇／◎／●」
- 品質評価をしているなら歩留まり
- 移管の有／無
-

# 2026/09/10

金型能力の画面、まずは、金型が使えるのかどうかと言う情報と、
使えるとしたら、今保有の金型が、後何年分の能力を持っているのか、
を算出する。

# 2026/09/12

`extrusion_quantity_report.html`(押出重量 実績レポート)を作成。t_press×t_bundle(press_id)をJOINし、押出種別(試押／量産試押／量産)×ビレットサイズ×製造工場(Dubai/VN)別に、月次投入重量を集計。

重量計算式(`get_machine_monthly.php`の`extrusion_t`と同じ):

```sql
PI() * POWER(t_press.billet_size * 25.4 / 2, 2) * t_press.billet_length * t_bundle.quantity * 2.7 / 1000000000
```

billet_size(インチ)→mm変換、密度2.7g/cm³。mfg(製造工場)がNULL/0のレコードとbillet_size=0は集計除外。表示は4月始まり年度で、過去の完了年度は月平均1列に集約、当年度のみ月別展開(トグルボタンで全期間月別展開も可能)。

**手元の実績Excel(材料歩留管理シート)の「投入量」との突合結果:**

添付の`Clipboard02.png`(量産[A]=●量産カテゴリの年度別合計)と、上記システムの計算値(mfg全件込み、pressing_type_id=3)を比較。

| 年度                | Excel記載値 | システム計算値 |              差分 |
| ------------------- | ----------: | -------------: | ----------------: |
| FY22(2022/4-2023/3) |   2,089.9 t |      2,016.0 t |   -73.9 t (-3.5%) |
| FY23(2023/4-2024/3) |     666.3 t |        890.5 t | +224.2 t (+33.6%) |
| FY24(2024/4-2025/3) |   2,162.3 t |      2,222.0 t |   +59.7 t (+2.8%) |
| FY25(2025/4-2026/3) |   2,004.1 t |      2,024.7 t |   +20.6 t (+1.0%) |

わかったこと:

- FY24・FY25はほぼ一致(誤差1〜3%)。計算式(ビレット径インチ→mm換算)・分類の前提は概ね正しいと確認できた。Excel側にも「ビレット径(インチ)」の記載があり、単位の前提一致を確認済み。
- FY22の差(-3.5%)は、`t_bundle.mfg`が2022年4〜12月に集中してNULLになっている(1,284t分)ことが主因とほぼ特定。現行レポートは`mfg IN (1,2)`のみ集計のため、この期間のNULL分を含めると2,016.0tとなりExcelの2,089.9tにかなり近づく(残差73.9tは未解明)。
- FY23の差(+224.2t、システム側が多い)は未解明。偶然か、システム側の「量産テスト(◎)」FY23合計(217.9t)とほぼ同じ大きさであり、一部の押出がシステムでは「量産(●)」、Excel側では「量産テスト」に計上されている、といった分類境界のズレの可能性がある(要個別レコード確認)。
- 「量産テスト」「テスト」カテゴリの年度別合計は、画像内の数値(特にFY22〜24)が小さく不明瞭で正確に読み取れず、突合できていない。正確な比較には元Excelファイル(セル値)が必要。

# 2026/09/15

メニューで使いにくいところ、
・金型登録
・品番登録
の画面が違うグループに入っている。

各種設定→金型登録・管理
のページは、金型管理画面。

各種設定→金型到着日入力は必要なし。
各種設定→型検進捗一覧　は金型進捗一覧（到着から、移管まで）

http://10.163.50.17/ex0.20/production_number.html

の「比重」は「単重」に変更

新規、金型、品番登録のメニューは、
新規、金型、金型部品登録　に変更
部品の登録画面のnote2は、備考に変更

# 2026/09/15-2

| 日本語                                                         | ベトナム語                                                         | 修正ベトナム語                                                     |
| -------------------------------------------------------------- | ------------------------------------------------------------------ | ------------------------------------------------------------------ |
| プレス日報入力                                                 | Nhập báo cáo ngày (Press)                                          | BÁO CÁO HẰNG NGÀY                                                  |
| 押出日報                                                       | Báo cáo ép ngày                                                    | Báo cáo Đùn                                                        |
| 戻る                                                           | Quay lại                                                           | Trở lại                                                            |
| 生産指示書                                                     | Phiếu chỉ thị sản xuất                                             | CTSX                                                               |
| 日付                                                           | Ngày                                                               | Ngày                                                               |
| 金型番号                                                       | Số khuôn                                                           | Mã khuôn                                                           |
| 選択                                                           | Chọn                                                               | Chọn                                                               |
| 指示書選択                                                     | Chọn phiếu đặt hàng                                                | Chọn phiếu đùn                                                     |
| 発注書番号・品番で検索                                         | Tìm theo số phiếu / mã SP                                          | Tìm theo số phiếu / mã SP                                          |
| 発注書番号                                                     | Số phiếu                                                           | Số phiếu                                                           |
| 品番                                                           | Mã SP                                                              | Mã sản phẩm                                                        |
| 納期                                                           | Ngày giao                                                          | Kỳ hạn                                                             |
| キャンセル                                                     | Hủy bỏ                                                             | Hủy bỏ                                                             |
| 梱包済                                                         | Đã đóng gói                                                        | Đã đóng gói                                                        |
| 備考                                                           | Ghi chú                                                            | Ghi chú                                                            |
| 稼働ログ（PLCサンプリング）                                    | Nhật ký PLC (sampling)                                             | Nhật ký PLC (sampling)                                             |
| 設備                                                           | Máy                                                                | Máy                                                                |
| 開始                                                           | Bắt đầu                                                            | Bắt đầu                                                            |
| 終了                                                           | Kết thúc                                                           | Kết thúc                                                           |
| Billet数                                                       | SL Billet                                                          | SL Billet                                                          |
| この日のログはありません                                       | Không có log cho ngày này                                          | Không có log cho ngày này                                          |
| （納期基準）                                                   | （theo ngày giao）                                                 | （theo ngày giao）                                                 |
| 洗浄済み                                                       | Đã rửa?                                                            | Đã ngâm                                                            |
| プレス種別                                                     | Loại ép                                                            | Kiểu đùn                                                           |
| 設備番号                                                       | Số máy                                                             | Số máy                                                             |
| ビレットサイズ                                                 | Cỡ Billet                                                          | Size billet                                                        |
| ビレット長さ                                                   | Chiều dài Billet                                                   | Chiều dài Billet                                                   |
| 計画ビレット数                                                 | SL KH                                                              | Billet kế hoạch                                                    |
| 実績ビレット数                                                 | SL TT                                                              | Billet thực tế                                                     |
| プレス時間（開始 - 終了）                                      | Thời gian ép（bắt đầu - kết thúc）                                 | Thời gian đùn                                                      |
| ラム速度                                                       | Tốc độ Ram                                                         | Tốc độ                                                             |
| 実測金型温度                                                   | Nhiệt độ khuôn thực đo                                             | Nhiệt độ khuôn thực tế                                             |
| 担当者                                                         | Người phụ trách                                                    | Người phụ trách                                                    |
| 押出指示書                                                     | Phiếu chỉ thị ép                                                   | Phiếu đùn                                                          |
| 実測長さ（SP dài）                                             | SP dài (thực đo)                                                   | Chiều dài thực tế                                                  |
| ストレッチ                                                     | TL kéo                                                             | Tỉ lệ kéo                                                          |
| 特記事項                                                       | Ghi chú đặc biệt                                                   | Ghi chú                                                            |
| ファイル                                                       | Tệp                                                                | Tệp đính kèm                                                       |
| プレビュー                                                     | Xem trước                                                          | Xem trước                                                          |
| 図面プレビュー                                                 | Xem trước bản vẽ                                                   | Xem trước bản vẽ                                                   |
| この形式はプレビューできません。「開く」から確認してください。 | Không thể xem trước định dạng này. Vui lòng nhấn “Mở” để kiểm tra. | Không thể xem trước định dạng này. Vui lòng nhấn “Mở” để kiểm tra. |
| 開く                                                           | Mở                                                                 | Mở                                                                 |
| 温度・ラム速度測定                                             | Đo nhiệt độ / tốc độ Ram                                           | Đo nhiệt độ / tốc độ Ram                                           |
| コンテナ温度                                                   | Nhiệt độ Container                                                 | Nhiệt độ Container                                                 |
| ラム速度・圧力・温度                                           | Tốc độ / áp lực / nhiệt độ Ram                                     | Tốc độ/Áp suất/Nhiệt độ                                            |
| 速度                                                           | Tốc độ                                                             | Tốc độ                                                             |
| 圧力                                                           | Áp lực                                                             | Áp suất                                                            |
| 温度                                                           | Nhiệt độ                                                           | Nhiệt độ                                                           |
| ビレット情報                                                   | Thông tin Billet                                                   | Thông tin billet                                                   |
| 合計本数                                                       | Tổng SL                                                            | Tổng số lượng                                                      |
| バンドル                                                       | Bundle                                                             | Bundle                                                             |
| 数量                                                           | SL                                                                 | Số lượng                                                           |
| ロット                                                         | Lot                                                                | Lot                                                                |
| 製造                                                           | SX                                                                 | Nguồn                                                              |
| 検査                                                           | KT                                                                 | Kiểm tra                                                           |
| 登録データなし                                                 | Chưa có dữ liệu                                                    | Chưa có dữ liệu                                                    |
| バンドル番号                                                   | Số Bundle                                                          | Số bundle                                                          |
| 追加                                                           | Thêm                                                               | Thêm                                                               |
| ラック登録                                                     | Đăng ký Rack                                                       | Đăng ký rack                                                       |
| 順序                                                           | Thứ tự                                                             | Thứ tự                                                             |
| ラック                                                         | Rack                                                               | Rack                                                               |
| ラック番号                                                     | Số Rack                                                            | Số rack                                                            |
| 定尺・数量登録                                                 | Đăng ký chiều dài / SL                                             | Đăng ký chiều dài sản phẩm                                         |
| 長さ                                                           | Dài                                                                | Chiều dài                                                          |
| 合計                                                           | Tổng                                                               | Tổng                                                               |
| 本                                                             | thanh                                                              | thanh                                                              |
| 作業時間ログ                                                   | Nhật ký thời gian làm việc                                         | Thời gian thao tác                                                 |
| 押出時間                                                       | Thời gian ép                                                       | Thời gian đùn                                                      |
| ストレッチ時間                                                 | Thời gian kéo giãn                                                 | Thời gian kéo                                                      |
| 切断時間                                                       | Thời gian cắt                                                      | Thời gian cắt                                                      |
| 停止理由                                                       | Lý do dừng                                                         | Nguyên nhân dừng máy                                               |
| 保存                                                           | Lưu                                                                | Lưu                                                                |
| 更新                                                           | Cập nhật                                                           | Cập nhật                                                           |
| 編集中                                                         | Đang sửa                                                           | Chỉnh sửa                                                          |
| 設備                                                           | Máy                                                                | Máy                                                                |
| 種別                                                           | Loại                                                               | Loại                                                               |
| 期間                                                           | Khoảng thời gian                                                   | Khoảng thời gian                                                   |
| ダウンロード                                                   | Tải xuống                                                          | Tải xuống                                                          |
| 実績一覧                                                       | Danh sách kết quả                                                  | Danh sách thực tế                                                  |
| 金型                                                           | Khuôn                                                              | Khuôn                                                              |
| 指示書                                                         | Chỉ thị                                                            | Chỉ thị                                                            |
| 洗浄                                                           | Rửa                                                                | Ngâm khuôn                                                         |
| 計画数                                                         | SL KH                                                              | Kế hoạch                                                           |
| 実績数                                                         | SL TT                                                              | Thực tế                                                            |
| 添付                                                           | Tệp                                                                | Tệp                                                                |
| 実績データなし                                                 | Chưa có dữ liệu                                                    | Chưa có thực tích                                                  |
| \<br>                                                          | \<br>                                                              | \<br>                                                              |
| \<br aria-hidden="true">                                       | \<br aria-hidden="true">                                           | \<br aria-hidden="true">                                           |

# 20260918

T3とTを管理したい。

<figure style="text-align:center;">
  <img src="./img/20260918-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 20260924

品番の、カテゴリー2が新規追加できない

# 20260927

品質評価入力（quality_report.html）を新設。exd11 QualityReportV7 のリファイン版。
本番DBに `t_press.qc_check_date`・`t_press.qc_staff_id` の追加が必要（documents/2026-09-27_quality_report.md）。

評価サンプルの位置の名前を調べた（documents/2026-09-27_etching_inspection_rules.md）。

- エッチング・硬度・表面粗さは、同じサンプル位置（1H、1A、1E など）を別々のテーブルに文字列で記録している
- 名前は nBn（ビレット何本で押出材何本か）で決まる。作業者が付けるので統一性がない
  - 2B1 の表面粗さの「1M1」は2つ目の中央、1H1 は取り直し、と同じ書き方で意味が違う
- 名前の文字（H、E、A、B…）はテーブルの列名・キーに使わない。位置の意味で持ち、名前は表示のときに組み立てる
- 新しい名前の案：頭 T、尾 Z、継ぎ目のペア A・B、C・D、E・F、G・H …、中央 M（M、M2 …）
- テストページ：sample_map_test.html（品質 →（テスト）サンプル位置の図）

確認すること

- 表面粗さの中央 M は、どこ（何本目の製品）からサンプルを取っているか → 使っている人に確認する
- 取り直しの表示名（1T-1 のように区切るか）
- 4B1 でビレットが足りないとき（2本で終了）の尾の名前（記録は「1C」）
- エッチング判定の Rút・BH の意味

# 20260929

金型到着を、別の表と共有する。それと、切り替えの表を、品番の管理表に移し、その結果を金型に表現sる。

<figure style="text-align:center;">
  <img src="./img/20260929-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 20261001

同じレイアウトを希望する。

<figure style="text-align:center;">
  <img src="./img/20261001-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

押出日報の入力漏れチェックが出来るように、入力日を表示する。

## 宿題（Claude 追記）

- 似たような表が2つある（t_die_handover と t_die_handover_progress）。到着日は引き継ぎ一覧（t_die_handover）を正にして表示を一本化したが、表そのものの整理は今後の課題。m_dies.arrival_at も含めて整理する（documents/2026-10-01_work_summary.md）。
- 金型 到着日入力（die_arrival.html）は停止した。

# 20261006

品番登録画面に、今は、品番、材質、断面積、製品長さ
だけだけど、時効処理、比重も入れる。

<figure style="text-align:center;">
  <img src="./img/20261006-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->

</figure>

# 20261007

試押時、切断本数の入力を、不要とする。

<figure style="text-align:center;">
  <img src="./img/20261007-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->

</figure>

時間入力は、4桁数字＋Enterキーで入力が出来るようにする。

<figure style="text-align:center;">
  <img src="./img/20261007-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->

</figure>

日付でソートしたい。

<figure style="text-align:center;">
  <img src="./img/20261007-03.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->

</figure>

# 2026/10/08

order_sheet.html
このページ何も出ない、値が返ってきているらしいのだが、、、

http://10.163.50.17/ex0.20/press_daily_report.html

以前のデータを読みだしたとき、
添付ファイルを表示できない？

# 2026/10/09

型番登録画面もExcelファイルが読めるようになってほしい。

下記、フィルターにALLの追加。

<figure style="text-align:center;">
  <img src="./img/20261009-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/10/21

押出日報入力添付ファイル無でも保存できるように。
また、日報入力画面の下、一覧表、日付、入力日でソートできるようになってほしい。

品番管理ページ、比重ではなく、単重。

# 2026/10/23

赤枠部に、移管情報の追加

<figure style="text-align:center;">
  <img src="./img/20261023-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

以下、画面の追加

- 粗さ測定記録
- 硬さ測定記録
- エッチング評価記録

下記部分、削除

<figure style="text-align:center;">
  <img src="./img/20261023-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

日報の作成に工数がかかる。

<figure style="text-align:center;">
  <img src="./img/20261023-03.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/10/28

課題、金型到着日、が、3か所に散らばっており、統合できていない。
本来であれば、`m_die`基準で動くべきだが、新しい金型番号で、
部品で送ってしまうケースが有るため、`m_die`に直接登録できない。。。

もう少し、考えを整理しないとだめかも。。。

<figure style="text-align:center;">
  <img src="./img/20261028-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

重複あり。と言われるが、実際は重複していない。

<figure style="text-align:center;">
  <img src="./img/20261028-03.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

---

今、webで金型の発注から情報を共有しようとしていますが、

- もともとある金型の基本情報（ダイスサイズ、押し出す品番、穴数）のテーブル
- 以前Hieuさんが管理していた（V01、V02、V03とシートが分かれていたやつ）Excelを取りこんだテーブル
- 以前Ngaさんが管理していたInvoice別の固定資産登録日を管理するテーブル

の3つが混在し、情報の整合がとりにくい状態です。

統合しにくい理由が、新しい枝番（-V03D等）が部品で送られる場合（雌型だけ送るとか）です。

## やること

### m_staffのロール

以下のロールを追加する。

- 梱包
- 品管

---

### quality_report.html

- 押出時の「特記事項」を表示する。

---

### daily_report.html

- 副担当者を、すべてのスタッフから選択できるようにする。
- 添付ファイル読込後、「プレビュー」ボタンで内容確認できるようにする。

---

### quality_summary.html

- 「Die Handover」の右側に「製造評価完了」を追加する。

# 2026/10/29

`10/23 CXS15S3-V04D`の品質サマリー画面、
http://10.163.50.17/ex0.20/quality_summary.html
で`t_ng`と`t_ok`が計算されない。
品質入力画面
http://10.163.50.17/ex0.20/quality_report.html
では、検査完了が入っているが、ng品が0のケースの様。
また、品質入力が、例えば、エッチングの場合、
http://10.163.50.17/ex0.20/etching_record.html
でも、入力できる。二つの入力結果が異なっている可能性もある。
サマリー画面の`t_ng`と`t_ok`の計算条件、「どのデータが有るとき計算するのか」がおかしいか？でも、完了済みに入っているんだけどな。。。完了済みの判断と、計算条件が異なるのかな。

<figure style="text-align:center;">
  <img src="./img/20261029-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

<figure style="text-align:center;">
  <img src="./img/20261029-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

以下、現在は品質データを入力すると編集、削除が出来なくなるが、
編集は出来るようになるべき。

<figure style="text-align:center;">
  <img src="./img/20261029-03.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/11/02

下記、黄色塗り潰し部、必要なし。

<figure style="text-align:center;">
  <img src="./img/20261102-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

このページに品質記録を入力するところを設けたい。ただ、このページって、何かの`table`を見ているわけではないハズ。。。

<figure style="text-align:center;">
  <img src="./img/20261102-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/11/04

記録13.15と出ているが、`http://10.163.50.17/ex0.20/operation_report.html`で見ると、12.88になっている。見た感じ、12.88が正しそう。13.15はどうやって算出しているか？

<figure style="text-align:center;">
  <img src="./img/20261104-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

QCが完了するとOKと表示されるが、正しくは「完了」なので、
チェックマークとかが良いと思う。

<figure style="text-align:center;">
  <img src="./img/20261104-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

この画面で印刷できるようにならないか？

<figure style="text-align:center;">
  <img src="./img/20261104-03.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

更新日時？

<figure style="text-align:center;">
  <img src="./img/20261104-04.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

メモの表示が出来るようになったが、メモの有るレコードが分かりにくい。なんか、表示するか、色を変えるか。。。

<figure style="text-align:center;">
  <img src="./img/20261104-05.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

http://10.163.50.17/ex0.20/die_handover_progress.html
の表示に時間がかかる。

# 2026/11/05

`die_handover`と`die_handover_progress`のデータのズレ

```sql
WITH h AS (
  SELECT die_id,
         MAX(CASE WHEN IFNULL(is_accessory_item_flag, 0) = 0 THEN NULLIF(asset_registration_applied_at, '0000-00-00') END) AS main_asset,
         MAX(CASE WHEN is_accessory_item_flag = 1 THEN NULLIF(asset_registration_applied_at, '0000-00-00') END)              AS acc_asset,
         COUNT(CASE WHEN IFNULL(is_accessory_item_flag, 0) = 0 THEN 1 END)                                                  AS main_rows
  FROM t_die_handover
  GROUP BY die_id
)
SELECT
  SUM(h.main_asset IS NOT NULL AND p.die_handover_at IS NOT NULL AND h.main_asset =  p.die_handover_at) AS `一致`,
  SUM(h.main_asset IS NOT NULL AND p.die_handover_at IS NOT NULL AND h.main_asset <> p.die_handover_at) AS `食い違い`,
  SUM(h.main_asset IS NOT NULL AND p.die_handover_at IS NULL)                                          AS `一覧だけに日付`,
  SUM(h.main_asset IS NULL AND p.die_handover_at IS NOT NULL AND h.main_rows = 0)                      AS `進捗だけ_本体の行なし`,
  SUM(h.main_asset IS NULL AND p.die_handover_at IS NOT NULL AND h.main_rows > 0)                      AS `進捗だけ_本体の行あり`,
  SUM(h.main_rows > 1)                                                                                 AS `本体の行が2行以上`
FROM h
LEFT JOIN t_die_handover_progress p ON p.die_id = h.die_id;
```

```
+------+----------+----------------+-----------------------+-----------------------+-------------------+
| 一致 | 食い違い | 一覧だけに日付 | 進捗だけ*本体の行なし | 進捗だけ*本体の行あり | 本体の行が2行以上 |
+------+----------+----------------+-----------------------+-----------------------+-------------------+
| 734 | 0 | 0 | 69 | 12 | 0 |
+------+----------+----------------+-----------------------+-----------------------+-------------------+
1 row in set (0.12 sec)

mysql>
```

```sql
WITH h AS (
  SELECT die_id,
         MAX(CASE WHEN IFNULL(is_accessory_item_flag, 0) = 0 THEN NULLIF(asset_registration_applied_at, '0000-00-00') END) AS main_asset,
         MAX(CASE WHEN is_accessory_item_flag = 1 THEN NULLIF(asset_registration_applied_at, '0000-00-00') END)              AS acc_asset,
         COUNT(CASE WHEN IFNULL(is_accessory_item_flag, 0) = 0 THEN 1 END)                                                  AS main_rows
  FROM t_die_handover
  GROUP BY die_id
)
SELECT
  d.die_number,
  h.main_asset      AS asset_main,      -- 一覧：金型本体の行の固定資産登録日
  h.acc_asset       AS asset_accessory, -- 一覧：付属品の行の固定資産登録日（いちばん新しいもの）
  h.main_rows,
  p.die_handover_at AS progress_handover, -- 移管進捗の金型移管日
  CASE
    WHEN h.main_asset IS NOT NULL AND p.die_handover_at IS NOT NULL THEN '食い違い'
    WHEN h.main_asset IS NOT NULL                                    THEN '一覧だけに日付'
    WHEN h.main_rows = 0                                             THEN '進捗だけ_本体の行なし'
    ELSE                                                                  '進捗だけ_本体の行あり'
  END AS kind
FROM h
JOIN m_dies d ON d.id = h.die_id
LEFT JOIN t_die_handover_progress p ON p.die_id = h.die_id
WHERE NOT (h.main_asset <=> p.die_handover_at)
ORDER BY kind, d.die_number;
```

```sql
+---------------+------------+-----------------+-----------+-------------------+-----------------------+
| die_number    | asset_main | asset_accessory | main_rows | progress_handover | kind                  |
+---------------+------------+-----------------+-----------+-------------------+-----------------------+
| CP9632SG-V01D | NULL       | NULL            |         1 | 2026-03-20        | 進捗だけ_本体の行あり |
| CQ20T3-V02B   | NULL       | NULL            |         1 | 2026-03-20        | 進捗だけ_本体の行あり |
| CQ80T3-V02C   | NULL       | NULL            |         1 | 2026-03-20        | 進捗だけ_本体の行あり |
| CXS16S2-V01E  | NULL       | NULL            |         1 | 2026-03-20        | 進捗だけ_本体の行あり |
| MGPL50B2-V02D | NULL       | NULL            |         1 | 2026-03-20        | 進捗だけ_本体の行あり |
| MGPM50B2-V02D | NULL       | NULL            |         1 | 2026-03-20        | 進捗だけ_本体の行あり |
| MLU25LB-V01E  | NULL       | NULL            |         1 | 2026-03-20        | 進捗だけ_本体の行あり |
| MSQ20BB2-V01D | NULL       | NULL            |         1 | 2026-03-20        | 進捗だけ_本体の行あり |
| MSQ50B2-V03D  | NULL       | NULL            |         1 | 2020-01-01        | 進捗だけ_本体の行あり |
| MXQ12B-V02D   | NULL       | NULL            |         1 | 2020-01-01        | 進捗だけ_本体の行あり |
| MXQ16B-V01D   | NULL       | NULL            |         1 | 2026-03-20        | 進捗だけ_本体の行あり |
| RSQ12RC-V01D  | NULL       | NULL            |         1 | 2026-03-20        | 進捗だけ_本体の行あり |
| CA40S-V01D    | NULL       | 2024-06-21      |         0 | 2024-06-21        | 進捗だけ_本体の行なし |
| CA63S-V01D    | NULL       | 2024-03-22      |         0 | 2024-03-22        | 進捗だけ_本体の行なし |
| CG32H-V01C    | NULL       | 2022-06-24      |         0 | 2022-06-24        | 進捗だけ_本体の行なし |
| CG40H-V01C    | NULL       | 2022-06-24      |         0 | 2022-06-24        | 進捗だけ_本体の行なし |
| CJ06C-V01D    | NULL       | 2022-06-24      |         0 | 2022-06-24        | 進捗だけ_本体の行なし |
| CJ06C-V02D    | NULL       | 2026-07-02      |         0 | 2026-07-02        | 進捗だけ_本体の行なし |
| CJ06C2-V01D   | NULL       | 2022-06-20      |         0 | 2022-06-20        | 進捗だけ_本体の行なし |
| CJ06C2-V02D   | NULL       | 2026-03-13      |         0 | 2026-03-13        | 進捗だけ_本体の行なし |
| CJ06RT-V01D   | NULL       | 2022-06-20      |         0 | 2022-06-20        | 進捗だけ_本体の行なし |
| CJ06RT-V02D   | NULL       | 2026-07-02      |         0 | 2026-07-02        | 進捗だけ_本体の行なし |
| CJ10C-V01D    | NULL       | 2023-01-03      |         0 | 2023-01-03        | 進捗だけ_本体の行なし |
| CJ10C-V02D    | NULL       | 2024-02-01      |         0 | 2024-02-01        | 進捗だけ_本体の行なし |
| CJ16C-V01D    | NULL       | 2022-10-21      |         0 | 2022-10-21        | 進捗だけ_本体の行なし |
| CJ16C-V02D    | NULL       | 2024-02-01      |         0 | 2024-02-01        | 進捗だけ_本体の行なし |
| CJP10B-V01D   | NULL       | 2023-03-03      |         0 | 2023-03-03        | 進捗だけ_本体の行なし |
| CJP10B-V02D   | NULL       | 2023-10-24      |         0 | 2023-10-24        | 進捗だけ_本体の行なし |
| CJP16B-V01D   | NULL       | 2023-03-03      |         0 | 2023-03-03        | 進捗だけ_本体の行なし |
| CJP16B-V02D   | NULL       | 2023-10-24      |         0 | 2023-10-24        | 進捗だけ_本体の行なし |
| CP9632T-V04B  | NULL       | 2026-08-03      |         0 | 2026-08-03        | 進捗だけ_本体の行なし |
| CQ12G-V01C    | NULL       | 2022-02-22      |         0 | 2022-02-22        | 進捗だけ_本体の行なし |
| CQ16G-V01C    | NULL       | 2022-03-08      |         0 | 2022-03-08        | 進捗だけ_本体の行なし |
| CQ20G-V01C    | NULL       | 2022-03-08      |         0 | 2022-03-08        | 進捗だけ_本体の行なし |
| CQ20K-V01D    | NULL       | 2022-04-04      |         0 | 2022-04-04        | 進捗だけ_本体の行なし |
| CQ25G-V01C    | NULL       | 2022-02-22      |         0 | 2022-02-22        | 進捗だけ_本体の行なし |
| CQ32G-V01C    | NULL       | 2022-03-08      |         0 | 2022-03-08        | 進捗だけ_本体の行なし |
| CQ32R3-V01D   | NULL       | 2024-02-19      |         0 | 2024-02-19        | 進捗だけ_本体の行なし |
| CQ40G-V01C    | NULL       | 2022-03-08      |         0 | 2022-03-08        | 進捗だけ_本体の行なし |
| CQS12R-V01D   | NULL       | 2024-03-22      |         0 | 2024-03-22        | 進捗だけ_本体の行なし |
| CQS16R-V01E   | NULL       | 2025-02-25      |         0 | 2025-02-25        | 進捗だけ_本体の行なし |
| CQS20R-V01E   | NULL       | 2025-02-25      |         0 | 2025-02-25        | 進捗だけ_本体の行なし |
| CQS25R-V01E   | NULL       | 2025-02-25      |         0 | 2025-02-25        | 進捗だけ_本体の行なし |
| CX10P-V01D    | NULL       | 2024-03-22      |         0 | 2024-03-22        | 進捗だけ_本体の行なし |
| CX15P-V01D    | NULL       | 2024-03-22      |         0 | 2024-03-22        | 進捗だけ_本体の行なし |
| CXS06P-V01D   | NULL       | 2025-03-19      |         0 | 2025-03-19        | 進捗だけ_本体の行なし |
| CXS15P-V01D   | NULL       | 2025-03-19      |         0 | 2025-03-19        | 進捗だけ_本体の行なし |
| CXS20P-V01E   | NULL       | 2025-03-19      |         0 | 2025-03-19        | 進捗だけ_本体の行なし |
| CXS25P-V01E   | NULL       | 2025-03-19      |         0 | 2025-03-19        | 進捗だけ_本体の行なし |
| CXS32P-V01E   | NULL       | 2025-03-19      |         0 | 2025-03-19        | 進捗だけ_本体の行なし |
| CYB06C-V01D   | NULL       | 2024-08-15      |         0 | 2024-08-15        | 進捗だけ_本体の行なし |
| CYB10C-V01D   | NULL       | 2025-01-06      |         0 | 2025-01-06        | 進捗だけ_本体の行なし |
| CYB15C-V01D   | NULL       | 2025-01-06      |         0 | 2025-01-06        | 進捗だけ_本体の行なし |
| CYB32C-V01D   | NULL       | 2025-01-06      |         0 | 2025-01-06        | 進捗だけ_本体の行なし |
| CYB40C-V01D   | NULL       | 2024-08-15      |         0 | 2024-08-15        | 進捗だけ_本体の行なし |
| CYR06E-V01D   | NULL       | 2024-03-22      |         0 | 2024-03-22        | 進捗だけ_本体の行なし |
| CYR06SR-V01D  | NULL       | 2025-02-25      |         0 | 2025-02-25        | 進捗だけ_本体の行なし |
| CYR10E-V01D   | NULL       | 2024-03-22      |         0 | 2024-03-22        | 進捗だけ_本体の行なし |
| CYR15E-V01E   | NULL       | 2024-03-22      |         0 | 2024-03-22        | 進捗だけ_本体の行なし |
| CYR20E-V01E   | NULL       | 2024-03-22      |         0 | 2024-03-22        | 進捗だけ_本体の行なし |
| CYR25E-V01E   | NULL       | 2024-03-22      |         0 | 2024-03-22        | 進捗だけ_本体の行なし |
| CYR32E2-V01E  | NULL       | 2025-08-04      |         0 | 2025-08-04        | 進捗だけ_本体の行なし |
| MB32C-V01D    | NULL       | 2022-10-21      |         0 | 2022-10-21        | 進捗だけ_本体の行なし |
| MB32C-V02D    | NULL       | 2023-10-24      |         0 | 2023-10-24        | 進捗だけ_本体の行なし |
| MGJ06B-V01D   | NULL       | 2022-10-21      |         0 | 2022-10-21        | 進捗だけ_本体の行なし |
| MGJ06B-V02D   | NULL       | 2023-10-06      |         0 | 2023-10-06        | 進捗だけ_本体の行なし |
| MGJ10B-V01D   | NULL       | 2022-10-21      |         0 | 2022-10-21        | 進捗だけ_本体の行なし |
| MHKL12B-V01D  | NULL       | 2023-02-08      |         0 | 2023-02-08        | 進捗だけ_本体の行なし |
| MHKL12B-V02D  | NULL       | 2024-02-19      |         0 | 2024-02-19        | 進捗だけ_本体の行なし |
| MHZJ20B-V01D  | NULL       | 2023-10-24      |         0 | 2023-10-24        | 進捗だけ_本体の行なし |
| MRH16B2-V01D  | NULL       | 2024-01-04      |         0 | 2024-01-04        | 進捗だけ_本体の行なし |
| MSUB3B-V01D   | NULL       | 2024-01-05      |         0 | 2024-01-05        | 進捗だけ_本体の行なし |
| MSUB7B-V01D   | NULL       | 2024-01-04      |         0 | 2024-01-04        | 進捗だけ_本体の行なし |
| MXS06TB-V02D  | NULL       | 2021-08-27      |         0 | 2021-08-27        | 進捗だけ_本体の行なし |
| MXS08TB-V02D  | NULL       | 2021-08-27      |         0 | 2021-08-27        | 進捗だけ_本体の行なし |
| MXS12TB-V02D  | NULL       | 2021-08-27      |         0 | 2021-08-27        | 進捗だけ_本体の行なし |
| MXS12TB-V03D  | NULL       | 2023-10-05      |         0 | 2023-10-05        | 進捗だけ_本体の行なし |
| MXS16TB-V02D  | NULL       | 2021-08-27      |         0 | 2021-08-27        | 進捗だけ_本体の行なし |
| MXS16TB-V03D  | NULL       | 2023-10-05      |         0 | 2023-10-05        | 進捗だけ_本体の行なし |
| MXS20TB-V02D  | NULL       | 2021-08-27      |         0 | 2021-08-27        | 進捗だけ_本体の行なし |
| XT790C-V01E   | NULL       | 2025-08-04      |         0 | 2025-08-04        | 進捗だけ_本体の行なし |
+---------------+------------+-----------------+-----------+-------------------+-----------------------+
81 rows in set (0.12 sec)

mysql>
```

押出計画画面で、右側のテーブルをクリックすると、編集モードに入るが、
変種モードに入るか否か、ダイアログが欲しい。

<figure style="text-align:center;">
  <img src="./img/20261105-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

以下のページ。
・入力前／後のカテゴリ1、カテゴリ2のinput要素の幅が変わるのはやりにくい。
・品番を編集して、戻ってきたら、カテゴリでフィルターが解除されてしまう。品番で、ワイルドカードで抽出後、チェックボックスで選択、一括カテゴリー変更が出来るようにならないか？

http://10.163.50.17/ex0.20/production_number.html

それと、hand_overとhand_over_listの話は、到着日は同期しているが、
移管日は同期していないのではないか？

# 2026/11/06

```terminal
mysql> -- 1-A. 直す行の確認：本体の行が無い金型の、備考（note2）が空の部品の行（その金型に1行だけのもの）
mysql> SELECT d.die_number, h.id, h.note2, h.die_model_code, h.asset_registration_applied_at, p.die_handover_at
    -> FROM t_die_handover h
    -> JOIN m_dies d ON d.id = h.die_id
    -> LEFT JOIN t_die_handover_progress p ON p.die_id = h.die_id
    -> WHERE h.is_accessory_item_flag = 1
    ->   AND IFNULL(TRIM(h.note2), '') = ''
    ->   AND h.die_id IN (
    ->       SELECT die_id FROM t_die_handover
    ->       GROUP BY die_id
    ->       HAVING SUM(IFNULL(is_accessory_item_flag, 0) = 0) = 0                                   -- 本体の行が無い
    ->          AND SUM(is_accessory_item_flag = 1 AND IFNULL(TRIM(note2), '') = '') = 1             -- 備考が空の部品の行が1行だけ
    ->   )
    -> ORDER BY d.die_number;
ERROR 2013 (HY000): Lost connection to MySQL server during query
No connection. Trying to reconnect...
Connection id:    689815
Current database: extrusion

+--------------+------+-------+----------------+-------------------------------+-----------------+
| die_number   | id   | note2 | die_model_code | asset_registration_applied_at | die_handover_at |
+--------------+------+-------+----------------+-------------------------------+-----------------+
| APT2-V01C    |  422 |       | APT2-V01C      | NULL                          | NULL            |
| APT3-V01C    |  423 |       | APT3-V01C      | NULL                          | NULL            |
| CA40S-V01D   |  544 |       | CA40S-V01D     | 2024-06-21                    | 2024-06-21      |
| CA63S-V01D   |  545 |       | CA63S-V01D     | 2024-03-22                    | 2024-03-22      |
| CG20H-V01D   | 2053 | NULL  | CG20H-V01D     | NULL                          | NULL            |
| CG25H-V01D   | 2054 | NULL  | CG25H-V01D     | NULL                          | NULL            |
| CG32H-V01C   |   15 |       | CG32H-V01C     | 2022-06-24                    | 2022-06-24      |
| CG40H-V01C   |   18 |       | CG40H-V01C     | 2022-06-24                    | 2022-06-24      |
| CJ06C-V01D   |   27 |       | CJ06C-V01D     | 2022-06-24                    | 2022-06-24      |
| CJ06C-V02D   |  747 | NULL  | CJ06C-V02D     | 2026-07-02                    | 2026-07-02      |
| CJ06C2-V01D  |   26 |       | CJ06C2-V01D    | 2022-06-20                    | 2022-06-20      |
| CJ06C2-V02D  |  746 |       | CJ06C2-V02D    | 2026-03-13                    | 2026-03-13      |
| CJ06RT-V01D  |   28 |       | CJ06RT-V01D    | 2022-06-20                    | 2022-06-20      |
| CJ06RT-V02D  |  745 | NULL  | CJ06RT-V02D    | 2026-07-02                    | 2026-07-02      |
| CJ10C-V01D   |  190 |       | CJ10C-V01D     | 2023-01-03                    | 2023-01-03      |
| CJ10C-V02D   |  328 |       | CJ10C-V02D     | 2024-02-01                    | 2024-02-01      |
| CJ16C-V01D   |  191 |       | CJ16C-V01D     | 2022-10-21                    | 2022-10-21      |
| CJ16C-V02D   |  329 |       | CJ16C-V02D     | 2024-02-01                    | 2024-02-01      |
| CJP10B-V01D  |  323 |       | CJP10B-V01D    | 2023-03-03                    | 2023-03-03      |
| CJP10B-V02D  |  453 |       | CJP10B-V02D    | 2023-10-24                    | 2023-10-24      |
| CJP16B-V01D  |  324 |       | CJP16B-V01D    | 2023-03-03                    | 2023-03-03      |
| CJP16B-V02D  |  454 |       | CJP16B-V02D    | 2023-10-24                    | 2023-10-24      |
| CQ12G-V01C   |   41 |       | CQ12G-V01C     | 2022-02-22                    | 2022-02-22      |
| CQ12G-V01D   |  383 |       | CQ12G-V01D     | NULL                          | NULL            |
| CQ16G-V01C   |   43 |       | CQ16G-V01C     | 2022-03-08                    | 2022-03-08      |
| CQ16G-V01D   |  359 |       | CQ16G-V01D     | NULL                          | NULL            |
| CQ20G-V01C   |   45 |       | CQ20G-V01C     | 2022-03-08                    | 2022-03-08      |
| CQ20G-V01D   |  360 |       | CQ20G-V01D     | NULL                          | NULL            |
| CQ20K-V01D   |   46 |       | CQ20K-V01D     | 2022-04-04                    | 2022-04-04      |
| CQ25G-V01C   |   48 |       | CQ25G-V01C     | 2022-02-22                    | 2022-02-22      |
| CQ25G-V01D   |  361 |       | CQ25G-V01D     | NULL                          | NULL            |
| CQ32G-V01C   |   50 |       | CQ32G-V01C     | 2022-03-08                    | 2022-03-08      |
| CQ32G-V01D   |  843 |       | CQ32G-V01D     | NULL                          | NULL            |
| CQ32R3-V01D  |  424 |       | CQ32R3-V01D    | 2024-02-19                    | 2024-02-19      |
| CQ40G-V01C   |   54 |       | CQ40G-V01C     | 2022-03-08                    | 2022-03-08      |
| CQ40G-V01D   |  384 |       | CQ40G-V01D     | NULL                          | NULL            |
| CQS12R-V01D  |  553 |       | CQS12R-V01D    | 2024-03-22                    | 2024-03-22      |
| CQS16R-V01E  |  550 |       | CQS16R-V01E    | 2025-02-25                    | 2025-02-25      |
| CQS20R-V01E  |  549 |       | CQS20R-V01E    | 2025-02-25                    | 2025-02-25      |
| CQS25R-V01E  |  548 |       | CQS25R-V01E    | 2025-02-25                    | 2025-02-25      |
| CSB0S-V01D   |  543 |       | CSB0S-V01D     | NULL                          | NULL            |
| CX10P-V01D   |  551 |       | CX10P-V01D     | 2024-03-22                    | 2024-03-22      |
| CX15P-V01D   |  552 |       | CX15P-V01D     | 2024-03-22                    | 2024-03-22      |
| CXS06P-V01D  |  755 |       | CXS06P-V01D    | 2025-03-19                    | 2025-03-19      |
| CXS15P-V01D  |  754 |       | CXS15P-V01D    | 2025-03-19                    | 2025-03-19      |
| CXS20P-V01E  |  661 |       | CXS20P-V01E    | 2025-03-19                    | 2025-03-19      |
| CXS25P-V01E  |  662 |       | CXS25P-V01E    | 2025-03-19                    | 2025-03-19      |
| CXS32P-V01E  |  663 |       | CXS32P-V01E    | 2025-03-19                    | 2025-03-19      |
| CYB06C-V01D  |  594 |       | CYB06C-V01D    | 2024-08-15                    | 2024-08-15      |
| CYB10C-V01D  |  595 |       | CYB10C-V01D    | 2025-01-06                    | 2025-01-06      |
| CYB15C-V01D  |  596 |       | CYB15C-V01D    | 2025-01-06                    | 2025-01-06      |
| CYB32C-V01D  |  597 |       | CYB32C-V01D    | 2025-01-06                    | 2025-01-06      |
| CYB40C-V01D  |  598 |       | CYB40C-V01D    | 2024-08-15                    | 2024-08-15      |
| CYR06E-V01D  |  546 |       | CYR06E-V01D    | 2024-03-22                    | 2024-03-22      |
| CYR06SR-V01D |  660 |       | CYR06SR-V01D   | 2025-02-25                    | 2025-02-25      |
| CYR10E-V01D  |  547 |       | CYR10E-V01D    | 2024-03-22                    | 2024-03-22      |
| CYR15E-V01E  |  565 |       | CYR15E-V01E    | 2024-03-22                    | 2024-03-22      |
| CYR20E-V01E  |  563 |       | CYR20E-V01E    | 2024-03-22                    | 2024-03-22      |
| CYR25E-V01E  |  564 |       | CYR25E-V01E    | 2024-03-22                    | 2024-03-22      |
| CYR32E2-V01E |  566 |       | CYR32E2-V01E   | 2025-08-04                    | 2025-08-04      |
| MB32C-V01D   |  214 |       | MB32C-V01D     | 2022-10-21                    | 2022-10-21      |
| MB32C-V02D   |  485 |       | MB32C-V02D     | 2023-10-24                    | 2023-10-24      |
| MGJ06B-V01D  |  236 |       | MGJ06B-V01D    | 2022-10-21                    | 2022-10-21      |
| MGJ06B-V02D  |  457 |       | MGJ06B-V02D    | 2023-10-06                    | 2023-10-06      |
| MGJ10B-V01D  |  237 |       | MGJ10B-V01D    | 2022-10-21                    | 2022-10-21      |
| MHKL12B-V01D |  208 |       | MHKL12B-V01D   | 2023-02-08                    | 2023-02-08      |
| MHKL12B-V02D |  486 |       | MHKL12B-V02D   | 2024-02-19                    | 2024-02-19      |
| MHZJ20B-V01D |  345 |       | MHZJ20B-V01D   | 2023-10-24                    | 2023-10-24      |
| MRH16B2-V01D |  340 |       | MRH16B2-V01D   | 2024-01-04                    | 2024-01-04      |
| MSUB3B-V01D  |  342 |       | MSUB3B-V01D    | 2024-01-05                    | 2024-01-05      |
| MSUB7B-V01D  |  341 |       | MSUB7B-V01D    | 2024-01-04                    | 2024-01-04      |
| MXS06TB-V02D |  100 |       | MXS06TB-V02D   | 2021-08-27                    | 2021-08-27      |
| MXS08TB-V02D |  102 |       | MXS08TB-V02D   | 2021-08-27                    | 2021-08-27      |
| MXS12TB-V02D |  104 |       | MXS12TB-V02D   | 2021-08-27                    | 2021-08-27      |
| MXS12TB-V03D |  279 |       | MXS12TB-V03D   | 2023-10-05                    | 2023-10-05      |
| MXS16TB-V02D |  106 |       | MXS16TB-V02D   | 2021-08-27                    | 2021-08-27      |
| MXS16TB-V03D |  280 |       | MXS16TB-V03D   | 2023-10-05                    | 2023-10-05      |
| MXS20TB-V02D |  108 |       | MXS20TB-V02D   | 2021-08-27                    | 2021-08-27      |
| XT790C-V01E  |  559 |       | XT790C-V01E    | 2025-08-04                    | 2025-08-04      |
+--------------+------+-------+----------------+-------------------------------+-----------------+
79 rows in set (0.39 sec)

mysql>
```

```terminal
mysql> SELECT d.die_number, h.id, h.asset_registration_applied_at, p.die_handover_at
    -> FROM t_die_handover h
    -> JOIN m_dies d ON d.id = h.die_id
    -> JOIN t_die_handover_progress p ON p.die_id = h.die_id
    -> WHERE IFNULL(h.is_accessory_item_flag, 0) = 0
    ->   AND NULLIF(h.asset_registration_applied_at, '0000-00-00') IS NULL
    ->   AND p.die_handover_at IS NOT NULL
    -> ORDER BY d.die_number;
+---------------+-----+-------------------------------+-----------------+
| die_number    | id  | asset_registration_applied_at | die_handover_at |
+---------------+-----+-------------------------------+-----------------+
| CP9632SG-V01D | 800 | NULL                          | 2026-03-20      |
| CQ20T3-V02B   | 833 | NULL                          | 2026-03-20      |
| CQ80T3-V02C   | 882 | NULL                          | 2026-03-20      |
| CXS16S2-V01E  | 721 | NULL                          | 2026-03-20      |
| MGPL50B2-V02D | 914 | NULL                          | 2026-03-20      |
| MGPM50B2-V02D | 915 | NULL                          | 2026-03-20      |
| MLU25LB-V01E  | 910 | NULL                          | 2026-03-20      |
| MSQ20BB2-V01D | 973 | NULL                          | 2026-03-20      |
| MSQ50B2-V03D  | 611 | NULL                          | 2020-01-01      |
| MXQ12B-V02D   | 715 | NULL                          | 2020-01-01      |
| MXQ16B-V01D   | 864 | NULL                          | 2026-03-20      |
| RSQ12RC-V01D  | 954 | NULL                          | 2026-03-20      |
+---------------+-----+-------------------------------+-----------------+
12 rows in set (0.15 sec)

mysql>
```

```terminal
mysql> -- 2026-11-05 m_staff のロールに「梱包」(packing) と「品管」(quality_control) を追加する（memo 2026/10/28）
mysql> --   既存の値はそのまま。並びは既存の後ろに足すだけなので、今入っている値は変わらない
mysql> ALTER TABLE m_staff
    ->   MODIFY COLUMN role ENUM('operator','maintenance','inspector','die_setup','admin','die_engineer','packing','quality_control') NULL DEFAULT NULL
    ->   COMMENT 'Staff role (packing = packing staff, quality_control = QC staff)';
Query OK, 0 rows affected (0.19 sec)
Records: 0  Duplicates: 0  Warnings: 0

mysql>
```

ちょっと、移管日の統一の`SQL`は実行を見合わせる。
私自身の内容の理解が不足している。

http://10.163.50.17/ex0.20/production_number.html
のカテゴリー名を途中で制限するのやめた方が良いな。
広さが有るので、十分に表示できるはず。

押出日報入力htmlで、ビレット本数の確認。合わない場合、ポップアップを出すとか、上部に赤く点滅させるとか。

<figure style="text-align:center;">
  <img src="./img/20261106-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

ラックへの積載本数と、切断本数は一致させる。

<figure style="text-align:center;">
  <img src="./img/20261106-02.png" width="200">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

段取り時間の登録は必ず必要。

<figure style="text-align:center;">
  <img src="./img/20261106-03.png" width="200">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

切断時間、ストレッチ時間の登録は必ず必要。

<figure style="text-align:center;">
  <img src="./img/20261106-04.png" width="200">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/11/10

これは、新しい仕事。どうも製造は計画生産をしているらしく、
生産量を製造部署が決めているらしい。
それをExcelでやるというめんどくさい事をやっている。

やっていること
・在庫データ
・受注データ
ふたつのExcelから在庫が不足して、直ぐに出荷できないものは
別の係りの者が生産計画を立て、それに従った納期を入力する。
これをWeb化して、情報の共有を進めたい。

納期は、係りの者が自分で判断している。ただし、誰が、いつ、判断したかは、残すようにしたい。
この納期を元に、別の担当者が発注先に対しての納期を連絡するようにしている。

・在庫情報
・

```sql
CREATE TABLE stg_production_request (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '内部ID',

    source_file_date DATE NOT NULL COMMENT '取込元ファイル日付',

    production_number VARCHAR(100) NOT NULL COMMENT '品番',

    qty INT NULL COMMENT '数量',

    order_date DATE NULL COMMENT '受注日',

    shipping_deadline DATE NULL COMMENT '出荷期限',

    order_vn_no VARCHAR(50) NULL COMMENT 'Order VN No',

    customer_name VARCHAR(255) NULL COMMENT '顧客名',

    shipping_instruction_no VARCHAR(50) NULL COMMENT '出荷指示番号',

    transport_method VARCHAR(20) NULL COMMENT '輸送方法(SEA/AIR)',

    reply_pc VARCHAR(20) NULL COMMENT 'Reply PC',

    shipping_date DATE NULL COMMENT '出荷日',

    ab_status CHAR(1) NULL COMMENT 'A/B',

    ab_change_date DATE NULL COMMENT 'A⇔B変更日',

    order_jp_code VARCHAR(100) NULL COMMENT 'Mã Order JP',

    order_jp_no VARCHAR(50) NULL COMMENT 'Order JP No',

    process_name VARCHAR(100) NULL COMMENT '工程',

    die_name VARCHAR(100) NULL COMMENT '金型',

    machine_type VARCHAR(100) NULL COMMENT '機種',

    custom_status VARCHAR(50) NULL COMMENT 'Custom',

    country VARCHAR(50) NULL COMMENT '国',

    unit_weight DECIMAL(12,4) NULL COMMENT '単重(kg)',

    total_weight DECIMAL(12,4) NULL COMMENT '総重量(kg)',

    imported_at TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP
        COMMENT '取込日時',

    PRIMARY KEY (id),

    INDEX idx_source_file_date (source_file_date),
    INDEX idx_production_number (production_number),
    INDEX idx_order_vn_no (order_vn_no),
    INDEX idx_shipping_instruction_no (shipping_instruction_no),
    INDEX idx_order_date (order_date),
    INDEX idx_shipping_deadline (shipping_deadline),
    INDEX idx_shipping_date (shipping_date),
    INDEX idx_customer_name (customer_name),
    INDEX idx_country (country)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;
```

# 2026/11/11

http://10.163.50.17/ex0.20/production_number.html
この表に、一列追加で型番のハイフン手前までを表示できないか？

http://10.163.50.17/ex0.20/production_number.html
カテゴリー名が途中で切れちゃう。テーブルの問題か？表示の問題か？
テーブルの問題なし。表示の問題。
表示範囲に余裕が有るので、すべての文字列を表示するよう改造する。

```sql
CREATE TABLE stg_inventory_snapshot (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    source_file_date DATE NOT NULL COMMENT '在庫データ日付',

    production_number VARCHAR(100) NOT NULL COMMENT '品番',

    unallocated_inventory INT DEFAULT 0 COMMENT '未引当在庫数',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    INDEX idx_source_file_date (source_file_date),
    INDEX idx_production_number (production_number),
    INDEX idx_date_product (source_file_date, production_number)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;
```

このステージングテーブルを本番PCで作成済み。
当該、ExcelのB列、Z列を取り込む。

次は、受注データの取り込み用ステージングテーブル

```sql
CREATE TABLE stg_shipping_instruction (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

    source_file_date DATE NOT NULL COMMENT '取込日',

    production_number VARCHAR(100) NOT NULL COMMENT '品番',

    quantity INT NULL COMMENT '数量',

    order_date DATE NULL COMMENT '受注日付',

    due_date DATE NULL COMMENT '出荷期限',

    customer_name VARCHAR(255) NULL COMMENT '得意先名',

    shipping_instruction_no VARCHAR(50) NULL COMMENT '出荷指示番号',

    transportation_method VARCHAR(20) NULL COMMENT '搬送方法',

    reply_date DATE NULL COMMENT '出荷回答日',

    ab_status VARCHAR(10) NULL COMMENT 'AB',

    custom_status VARCHAR(50) NULL COMMENT 'OK/遅延/期限にならない',

    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    INDEX idx_file_date(source_file_date),
    INDEX idx_prod_no(production_number),
    INDEX idx_due_date(due_date),
    INDEX idx_ship_instruction(shipping_instruction_no),
    INDEX idx_status(custom_status)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4;
```

どちらのテーブルも作成済み。

---

# Excel取込機能 仕様書

## 1. 目的

Excelファイルをアップロードし、データをMySQLのステージングテーブルへ登録する。対象は以下の2種類のファイルとする。

- 在庫データ：261110 Aluminum Extrusion_IOB (1).xlsx 【1-ab5154】
- 出荷指示データ：261110_Aluminum Extrusion_Reply term data (1).xlsx 【2-b346bd】

---

## 2. 画面概要

### 画面名

Excel取込画面

### URL

```
/import
```

### 入力項目

| 項目          | 必須 | 説明                        |
| ------------- | ---- | --------------------------- |
| 取込種別      | ○    | 在庫データ / 出荷指示データ |
| 取込日付      | ○    | データ基準日                |
| Excelファイル | ○    | アップロード対象ファイル    |

### ボタン

- 取込開始

---

## 3. 在庫データ取込

### 取込先テーブル

```sql
stg_inventory_snapshot
```

### 対象列

| Excel列 | DB項目                |
| ------- | --------------------- |
| B       | production_number     |
| Z       | unallocated_inventory |

【1-ab5154】

### 取込ルール

- B列（品番）が空の場合はスキップ
- Z列が空白の場合は 0 として登録
- 取込前に同一取込日付のデータを削除して再登録する

---

## 4. 出荷指示データ取込

### 取込先テーブル

```sql
stg_shipping_instruction
```

### 対象列

| Excel列 | DB項目                  |
| ------- | ----------------------- |
| A       | production_number       |
| B       | quantity                |
| C       | order_date              |
| D       | due_date                |
| F       | customer_name           |
| G       | shipping_instruction_no |
| H       | transportation_method   |
| J       | reply_date              |
| K       | ab_status               |
| S       | custom_status           |

【2-b346bd】

### 取込ルール

- 品番が空の場合はスキップ
- 数量が空白の場合は 0 とする
- 日付項目はDATE型へ変換する
- 取込前に同一取込日付のデータを削除して再登録する

---

## 5. エラーチェック

### 共通

- ファイル未選択
- Excelファイル以外のアップロード
- 取込対象データなし
- 必須列が存在しない
- 日付変換エラー

### エラーメッセージ例

```
取込エラー
行番号：125
内容：日付形式が不正です
```

---

## 6. 処理結果表示

正常終了時

```
取込完了

登録件数：XXXX件
スキップ件数：XXXX件
```

異常終了時

```
取込失敗

エラー件数：XXXX件
```

---

## 7. 取込履歴

取込結果は履歴テーブルへ記録する。

推奨テーブル

```sql
t_import_history
```

記録項目

- 取込種別
- ファイル名
- 取込日付
- 登録件数
- エラー件数
- 実行日時
- 実行者

---

## 8. 権限

本機能は管理者権限ユーザーのみ実行可能とする。

```
ROLE_IMPORT
```

---

## 9. 使用テーブル

```sql
stg_inventory_snapshot
```

```sql
stg_shipping_instruction
```

本機能ではExcelデータのステージング登録のみを行い、在庫計算や不足数計算などの業務ロジックは実装対象外とする。

---

# 2026/11/12

更新が必要な金型が分からない。

<figure style="text-align:center;">
  <img src="./img/20261112-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

左側の型番が選択された状態で、
右側の品番が出ないことが有るか？
品番が紐づけられていない金型が有る？

<figure style="text-align:center;">
  <img src="./img/20261112-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

# 2026/11/17

在庫管理用テーブルの作成等。実行記録。

```terminal
mysql> CREATE TABLE t_backorder_followup (
    ->   id INT NOT NULL AUTO_INCREMENT,
    ->   shipping_instruction_no VARCHAR(50) NOT NULL COMMENT 'Order key: shipping instruction no. (order Excel column G)',
    ->   production_number VARCHAR(100) NOT NULL COMMENT 'Part number as written in the order Excel (for reference)',
    ->   staff_id INT NULL COMMENT 'Person in charge (m_staff.id)',
    ->   planned_date DATE NULL COMMENT 'Delivery date entered by the person in charge',
    ->   comment VARCHAR(1000) NULL COMMENT 'Comment',
    ->   updated_by INT NULL COMMENT 'Who saved last (m_staff.id)',
    ->   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ->   updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ->   PRIMARY KEY (id),
    ->   UNIQUE KEY uk_shipping_instruction_no (shipping_instruction_no),
    ->   KEY idx_production_number (production_number),
    ->   CONSTRAINT fk_backorder_staff FOREIGN KEY (staff_id) REFERENCES m_staff (id),
    ->   CONSTRAINT fk_backorder_updated_by FOREIGN KEY (updated_by) REFERENCES m_staff (id)
    -> ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Backorder follow-up: person in charge, delivery date and comment per order';
Query OK, 0 rows affected (0.26 sec)

mysql>


mysql> CREATE TABLE t_backorder_followup_log (
    ->   id INT NOT NULL AUTO_INCREMENT,
    ->   followup_id INT NOT NULL COMMENT 't_backorder_followup.id',
    ->   staff_id INT NULL COMMENT 'Person in charge after the change (m_staff.id)',
    ->   planned_date DATE NULL COMMENT 'Delivery date after the change',
    ->   comment VARCHAR(1000) NULL COMMENT 'Comment after the change',
    ->   changed_by INT NULL COMMENT 'Who saved (m_staff.id)',
    ->   changed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ->   PRIMARY KEY (id),
    ->   KEY idx_followup (followup_id, changed_at),
    ->   CONSTRAINT fk_backorder_log_followup FOREIGN KEY (followup_id) REFERENCES t_backorder_followup (id)
    -> ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='History of t_backorder_followup changes';
Query OK, 0 rows affected (0.49 sec)

mysql>

```

上記テーブルを作成後、
http://10.163.50.17/ex0.20/stock_import.html
で、出荷指示のExcelを詠み込むと、

```
取込開始
取込失敗
エラー件数：1件
SQLSTATE[42S22]: Column not found: 1054 Unknown column 'shipping_date' in 'field list'
```

のエラー。

```
mysql> ALTER TABLE stg_shipping_instruction
    ->   DROP INDEX idx_status,
    ->   DROP COLUMN custom_status,
    ->   MODIFY COLUMN reply_date DATE NULL COMMENT 'Shipping reply date (Excel column I)',
    ->   ADD COLUMN shipping_date DATE NULL COMMENT 'Actual shipping date (Excel column J, empty = not shipped yet)' AFTER reply_date,
    ->   ADD COLUMN country VARCHAR(50) NULL COMMENT 'Destination country (Excel column S)' AFTER ab_status,
    ->   ADD INDEX idx_shipping_date (shipping_date);
Query OK, 0 rows affected (0.32 sec)
Records: 0  Duplicates: 0  Warnings: 0

mysql>
```

を実行して。OK。

次、ラムのレコード、

```
mysql> SHOW VARIABLES LIKE 'event_scheduler';
+-----------------+-------+
| Variable_name   | Value |
+-----------------+-------+
| event_scheduler | OFF   |
+-----------------+-------+
1 row in set (0.09 sec)

mysql>
```

次のチェック項目

```
mysql> SELECT MIN(date_time) AS oldest, MAX(date_time) AS newest, COUNT(*) AS total_rows
    -> FROM t_press_ram_log;
+---------------------+---------------------+------------+
| oldest              | newest              | total_rows |
+---------------------+---------------------+------------+
| 2026-09-21 12:02:50 | 2026-11-17 10:41:04 |    4828034 |
+---------------------+---------------------+------------+
1 row in set (2.48 sec)

mysql> SELECT COUNT(*) AS rows_older_than_1_month
    -> FROM t_press_ram_log
    -> WHERE date_time < NOW() - INTERVAL 1 MONTH;
+-------------------------+
| rows_older_than_1_month |
+-------------------------+
|                 2146920 |
+-------------------------+
1 row in set (2.16 sec)

mysql> SELECT ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024) AS size_mb
    -> FROM information_schema.TABLES
    -> WHERE TABLE_SCHEMA = 'extrusion' AND TABLE_NAME = 't_press_ram_log';
+---------+
| size_mb |
+---------+
|     405 |
+---------+
1 row in set (0.40 sec)

mysql>
```

その次

```
mysql> ALTER TABLE t_press_ram_log ADD INDEX idx_date_time (date_time);
Query OK, 0 rows affected (13.82 sec)
Records: 0  Duplicates: 0  Warnings: 0

mysql> SET GLOBAL event_scheduler = ON;
Query OK, 0 rows affected (0.09 sec)

mysql> SHOW VARIABLES LIKE 'event_scheduler';
+-----------------+-------+
| Variable_name   | Value |
+-----------------+-------+
| event_scheduler | ON    |
+-----------------+-------+
1 row in set (0.09 sec)

mysql>
```

その先

```
mysql> SHOW VARIABLES LIKE 'event_scheduler';
+-----------------+-------+
| Variable_name   | Value |
+-----------------+-------+
| event_scheduler | ON    |
+-----------------+-------+
1 row in set (0.09 sec)

mysql> DELETE FROM t_press_ram_log WHERE date_time < NOW() - INTERVAL 1 MONTH LIMIT 50000;
Query OK, 50000 rows affected (1.73 sec)

mysql> CREATE EVENT IF NOT EXISTS ev_press_ram_log_purge
    ->   ON SCHEDULE EVERY 1 DAY
    ->   STARTS (CURRENT_DATE + INTERVAL 1 DAY + INTERVAL 195 MINUTE)
    ->   COMMENT 'Keep t_press_ram_log for 1 month: delete rows older than 1 month'
    ->   DO
    ->     DELETE FROM t_press_ram_log WHERE date_time < NOW() - INTERVAL 1 MONTH;
Query OK, 0 rows affected (0.15 sec)

mysql> SELECT EVENT_NAME, STATUS, INTERVAL_VALUE, INTERVAL_FIELD, STARTS, LAST_EXECUTED
    -> FROM information_schema.EVENTS
    -> WHERE EVENT_SCHEMA = 'extrusion' AND EVENT_NAME = 'ev_press_ram_log_purge';
+------------------------+---------+----------------+----------------+---------------------+---------------+
| EVENT_NAME             | STATUS  | INTERVAL_VALUE | INTERVAL_FIELD | STARTS              | LAST_EXECUTED |
+------------------------+---------+----------------+----------------+---------------------+---------------+
| ev_press_ram_log_purge | ENABLED | 1              | DAY            | 2026-11-18 03:15:00 | NULL          |
+------------------------+---------+----------------+----------------+---------------------+---------------+
1 row in set (0.10 sec)

mysql> SELECT MIN(date_time) AS oldest, COUNT(*) AS total_rows FROM t_press_ram_log;
+---------------------+------------+
| oldest              | total_rows |
+---------------------+------------+
| 2026-09-22 11:08:39 |    4779440 |
+---------------------+------------+
1 row in set (1.39 sec)

mysql>
```

`t_press`の最適化の模索

```terminal
    -> SELECT 'cutting_start' AS col, COUNT(*) AS rows_with_value, MAX(press_date_at) AS last_press_date,
    ->        SUM(press_date_at >= '2026-10-01') AS rows_since_oct
    -> FROM t_press WHERE cutting_start IS NOT NULL AND cutting_start <> '00:00:00'
    -> UNION ALL
    -> SELECT 'cutting_finish' AS col, COUNT(*) AS rows_with_value, MAX(press_date_at) AS last_press_date,
    ->        SUM(press_date_at >= '2026-10-01') AS rows_since_oct
    -> FROM t_press WHERE cutting_finish IS NOT NULL AND cutting_finish <> '00:00:00'
    -> UNION ALL
    -> SELECT 'qc_name_id' AS col, COUNT(*) AS rows_with_value, MAX(press_date_at) AS last_press_date,
    ->        SUM(press_date_at >= '2026-10-01') AS rows_since_oct
    -> FROM t_press WHERE qc_name_id IS NOT NULL AND qc_name_id <> 0;
+-------------------------+-----------------+-----------------+----------------+
| col                     | rows_with_value | last_press_date | rows_since_oct |
+-------------------------+-----------------+-----------------+----------------+
| production_directive_id |               0 | NULL            |           NULL |
| no1_work_length         |              21 | 2021-05-13      |              0 |
| no2_work_length         |               1 | 2021-04-27      |              0 |
| no3_work_length         |               0 | NULL            |           NULL |
| no4_work_length         |               0 | NULL            |           NULL |
| no5_work_length         |               0 | NULL            |           NULL |
| cutting_quantities      |               0 | NULL            |           NULL |
| counted_ok_works        |               0 | NULL            |           NULL |
| press_work_length       |               0 | NULL            |           NULL |
| die_heating_start       |               8 | 2024-09-18      |              0 |
| die_heating_finished    |               4 | 2024-09-18      |              0 |
| diering_temp            |               4 | 2024-09-18      |              0 |
| bolter_temp             |               4 | 2024-09-18      |              0 |
| billet_temp             |               4 | 2024-09-18      |              0 |
| press_date_time_at      |             303 | 2025-01-20      |              0 |
| billet_lot_number       |             906 | 2025-01-20      |              0 |
| press_stop_cause_id     |             906 | 2025-01-20      |              0 |
| aging_check_date        |            5435 | 2025-12-08      |              0 |
| scrap_weight            |            2555 | 2023-06-23      |              0 |
| cutting_staff_id        |               2 | 2024-09-05      |              0 |
| cutting_date            |               2 | 2024-09-05      |              0 |
| cutting_start           |               2 | 2024-09-05      |              0 |
| cutting_finish          |               2 | 2024-09-05      |              0 |
| qc_name_id              |            1958 | 2026-11-13      |            297 |
+-------------------------+-----------------+-----------------+----------------+
24 rows in set (0.20 sec)

mysql>
```

在庫品番と、webの品番の差がどの程度あるか？

```
mysql> SELECT @d AS latest_inventory_file;
+-----------------------+
| latest_inventory_file |
+-----------------------+
| 2026-11-17            |
+-----------------------+
1 row in set (0.09 sec)

mysql> SELECT
    ->   COUNT(*) AS inventory_part_numbers,
    ->   SUM(m1.id IS NOT NULL) AS exact_match,
    ->   SUM(m1.id IS NULL AND m2.id IS NOT NULL) AS match_ignoring_hyphen_space,
    ->   SUM(m1.id IS NULL AND m2.id IS NULL) AS no_match
    -> FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    -> LEFT JOIN m_production_numbers m1 ON m1.production_number = s.pn
    -> LEFT JOIN (SELECT MIN(id) AS id, REPLACE(REPLACE(production_number, '-', ''), ' ', '') AS k
    ->            FROM m_production_numbers GROUP BY k) m2
    ->        ON m2.k = REPLACE(REPLACE(s.pn, '-', ''), ' ', '');
+------------------------+-------------+-----------------------------+----------+
| inventory_part_numbers | exact_match | match_ignoring_hyphen_space | no_match |
+------------------------+-------------+-----------------------------+----------+
|                    733 |         692 |                           0 |       41 |
+------------------------+-------------+-----------------------------+----------+
1 row in set (0.10 sec)

mysql> SELECT candidates, COUNT(*) AS part_numbers
    -> FROM (
    ->   SELECT s.pn,
    ->          (SELECT COUNT(*) FROM m_production_numbers m
    ->            WHERE s.pn LIKE CONCAT(m.production_number, '%')
    ->               OR m.production_number LIKE CONCAT(s.pn, '%')) AS candidates
    ->   FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    ->   WHERE NOT EXISTS (SELECT 1 FROM m_production_numbers m WHERE m.production_number = s.pn)
    -> ) x
    -> GROUP BY candidates ORDER BY candidates;
+------------+--------------+
| candidates | part_numbers |
+------------+--------------+
|          0 |           40 |
|          1 |            1 |
+------------+--------------+
2 rows in set (0.11 sec)

mysql> SELECT s.pn AS excel_part_number,
    ->        COUNT(m.id) AS candidates,
    ->        GROUP_CONCAT(m.production_number ORDER BY m.production_number SEPARATOR ' / ') AS master_candidates
    -> FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    -> LEFT JOIN m_production_numbers m
    ->        ON s.pn LIKE CONCAT(m.production_number, '%') OR m.production_number LIKE CONCAT(s.pn, '%')
    -> WHERE NOT EXISTS (SELECT 1 FROM m_production_numbers e WHERE e.production_number = s.pn)
    -> GROUP BY s.pn
    -> ORDER BY candidates DESC, s.pn
    -> LIMIT 300;
+---------------------+------------+-------------------+
| excel_part_number   | candidates | master_candidates |
+---------------------+------------+-------------------+
| LEY63-1D            |          1 | LEY63-1D-30       |
| C96A0LBAZ038-20K    |          0 | NULL              |
| CQS12-04-F6462-30K  |          0 | NULL              |
| CQS12-04-F6464-30K  |          0 | NULL              |
| CQS16-04-F6463-30K  |          0 | NULL              |
| CQS16-04-F6465-30K  |          0 | NULL              |
| CXS06-03BAV630      |          0 | NULL              |
| EQY16A-YA096-25-K   |          0 | NULL              |
| EQY25A-YA096-25-K   |          0 | NULL              |
| EQY32A-YA096-25-K   |          0 | NULL              |
| MGZ63ABQ5434-30K    |          0 | NULL              |
| MYH40J-R6302-25K    |          0 | NULL              |
| N2A150-03-AV286-20K |          0 | NULL              |
| N2A200-02-AV287-20K |          0 | NULL              |
| N2A200-03-AV287-20K |          0 | NULL              |
| N2A250-02-AV288-20K |          0 | NULL              |
| N2A250-03-AV288-20K |          0 | NULL              |
| N2A325-02-AV289-20K |          0 | NULL              |
| N2A325-03-AV289-20K |          0 | NULL              |
| N2A400-02-AV290-20K |          0 | NULL              |
| N2A400-03-AV290-20K |          0 | NULL              |
| P4814101-M-1        |          0 | NULL              |
| P4814201-M-1        |          0 | NULL              |
| S165A63T110X100X30  |          0 | NULL              |
| S165A63T26X20X20    |          0 | NULL              |
| S165A63T31X25X20    |          0 | NULL              |
| S165A63T38X32X30    |          0 | NULL              |
| S165A63T47X40X30    |          0 | NULL              |
| S165A63T58X50X30    |          0 | NULL              |
| S165A63T72X63X30    |          0 | NULL              |
| S165A63T89X80X30    |          0 | NULL              |
| S184A63T108X102X30  |          0 | NULL              |
| S184A63T43X38X30    |          0 | NULL              |
| S184A63T56X51X30    |          0 | NULL              |
| S184A63T68X64X30    |          0 | NULL              |
| S184A63T89X83X30    |          0 | NULL              |
| S410A63T107X100X30  |          0 | NULL              |
| S410A63T36X32X30    |          0 | NULL              |
| S410A63T45X40X30    |          0 | NULL              |
| S410A63T55X50X30    |          0 | NULL              |
| S410A63T86X80X30    |          0 | NULL              |
+---------------------+------------+-------------------+
41 rows in set (0.13 sec)

mysql> -- Q4. Last part after the last hyphen, for part numbers with no exact match (which suffixes differ)
mysql> SELECT SUBSTRING_INDEX(s.pn, '-', -1) AS last_part, COUNT(*) AS part_numbers,
    ->        MIN(s.pn) AS example
    -> FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    -> WHERE NOT EXISTS (SELECT 1 FROM m_production_numbers m WHERE m.production_number = s.pn)
    ->   AND s.pn LIKE '%-%'
    -> GROUP BY last_part
    -> ORDER BY part_numbers DESC
    -> LIMIT 40;
+-----------+--------------+--------------------+
| last_part | part_numbers | example            |
+-----------+--------------+--------------------+
| 20K       |           10 | C96A0LBAZ038-20K   |
| 30K       |            5 | CQS12-04-F6462-30K |
| K         |            3 | EQY16A-YA096-25-K  |
| 1         |            2 | P4814101-M-1       |
| 03BAV630  |            1 | CXS06-03BAV630     |
| 1D        |            1 | LEY63-1D           |
| 25K       |            1 | MYH40J-R6302-25K   |
+-----------+--------------+--------------------+
7 rows in set (0.10 sec)

mysql> -- Q5. Master part numbers that are used by several Excel part numbers (one master -> many Excel numbers)
mysql> SELECT m.production_number AS master_part_number, COUNT(*) AS excel_part_numbers,
    ->        GROUP_CONCAT(s.pn ORDER BY s.pn SEPARATOR ' / ') AS excel_numbers
    -> FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    -> JOIN m_production_numbers m
    ->   ON s.pn LIKE CONCAT(m.production_number, '%') OR m.production_number LIKE CONCAT(s.pn, '%')
    -> WHERE NOT EXISTS (SELECT 1 FROM m_production_numbers e WHERE e.production_number = s.pn)
    -> GROUP BY m.id
    -> HAVING COUNT(*) > 1
    -> ORDER BY excel_part_numbers DESC
    -> LIMIT 100;
Empty set (0.11 sec)

mysql> -- Q6. For part numbers with no exact match: master part numbers with the same text before the last hyphen
mysql> --     (e.g. Excel ABC-123-30K and master ABC-123-20K). Up to 300 rows.
mysql> SELECT s.pn AS excel_part_number,
    ->        COUNT(m.id) AS candidates,
    ->        GROUP_CONCAT(m.production_number ORDER BY m.production_number SEPARATOR ' / ') AS master_candidates
    -> FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    -> JOIN m_production_numbers m
    ->   ON m.production_number LIKE '%-%'
    ->  AND s.pn LIKE '%-%'
    ->  AND LEFT(m.production_number, CHAR_LENGTH(m.production_number) - CHAR_LENGTH(SUBSTRING_INDEX(m.production_number, '-', -1)) - 1)
    ->    = LEFT(s.pn, CHAR_LENGTH(s.pn) - CHAR_LENGTH(SUBSTRING_INDEX(s.pn, '-', -1)) - 1)
    -> WHERE NOT EXISTS (SELECT 1 FROM m_production_numbers e WHERE e.production_number = s.pn)
    -> GROUP BY s.pn
    -> ORDER BY candidates DESC, s.pn
    -> LIMIT 300;
+--------------------+------------+-------------------+
| excel_part_number  | candidates | master_candidates |
+--------------------+------------+-------------------+
| C96A0LBAZ038-20K   |          1 | C96A0LBAZ038-30K  |
| CQS12-04-F6462-30K |          1 | CQS12-04-F6462-K  |
| CQS12-04-F6464-30K |          1 | CQS12-04-F6464-K  |
| CQS16-04-F6463-30K |          1 | CQS16-04-F6463-K  |
| CQS16-04-F6465-30K |          1 | CQS16-04-F6465-K  |
| MYH40J-R6302-25K   |          1 | MYH40J-R6302-30K  |
+--------------------+------------+-------------------+
6 rows in set (0.11 sec)

mysql>

```

在庫データの品番と、`m_production_number`の品番との突き合せについて

```sql
mysql> USE extrusion;
Database changed
mysql> -- (Part numbers are compared with COLLATE utf8mb4_general_ci, because the tables may use different collations.)
mysql>
mysql> SET @d = (SELECT MAX(source_file_date) FROM stg_inventory_snapshot);
Query OK, 0 rows affected (0.11 sec)

mysql> SELECT @d AS latest_inventory_file;
+-----------------------+
| latest_inventory_file |
+-----------------------+
| 2026-11-17            |
+-----------------------+
1 row in set (0.09 sec)

mysql>
mysql> -- Q1. Summary: how many inventory part numbers match the master exactly, or only when hyphens/spaces are ignored
mysql> SELECT
    ->   COUNT(*) AS inventory_part_numbers,
    ->   SUM(m1.id IS NOT NULL) AS exact_match,
    ->   SUM(m1.id IS NULL AND m2.id IS NOT NULL) AS match_ignoring_hyphen_space,
    ->   SUM(m1.id IS NULL AND m2.id IS NULL) AS no_match
    -> FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    -> LEFT JOIN m_production_numbers m1 ON m1.production_number = s.pn
    -> LEFT JOIN (SELECT MIN(id) AS id, REPLACE(REPLACE(production_number, '-', ''), ' ', '') AS k
    ->            FROM m_production_numbers GROUP BY k) m2
    ->        ON m2.k = REPLACE(REPLACE(s.pn, '-', ''), ' ', '');
+------------------------+-------------+-----------------------------+----------+
| inventory_part_numbers | exact_match | match_ignoring_hyphen_space | no_match |
+------------------------+-------------+-----------------------------+----------+
|                    733 |         692 |                           0 |       41 |
+------------------------+-------------+-----------------------------+----------+
1 row in set (0.12 sec)

mysql>
mysql> -- Q2. For part numbers with no exact match: how many master part numbers share the beginning
mysql> --     (master is the beginning of the Excel number, or the Excel number is the beginning of the master)
mysql> --     candidates = 0: nothing similar, 1: one-to-one candidate, 2+: ambiguous
mysql> SELECT candidates, COUNT(*) AS part_numbers
    -> FROM (
    ->   SELECT s.pn,
    ->          (SELECT COUNT(*) FROM m_production_numbers m
    ->            WHERE s.pn LIKE CONCAT(m.production_number, '%')
    ->               OR m.production_number LIKE CONCAT(s.pn, '%')) AS candidates
    ->   FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    ->   WHERE NOT EXISTS (SELECT 1 FROM m_production_numbers m WHERE m.production_number = s.pn)
    -> ) x
    -> GROUP BY candidates ORDER BY candidates;
+------------+--------------+
| candidates | part_numbers |
+------------+--------------+
|          0 |           40 |
|          1 |            1 |
+------------+--------------+
2 rows in set (0.10 sec)

mysql>
mysql> -- Q3. The list: Excel part number and the master candidates (up to 300 rows)
mysql> SELECT s.pn AS excel_part_number,
    ->        COUNT(m.id) AS candidates,
    ->        GROUP_CONCAT(m.production_number ORDER BY m.production_number SEPARATOR ' / ') AS master_candidates
    -> FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    -> LEFT JOIN m_production_numbers m
    ->        ON s.pn LIKE CONCAT(m.production_number, '%') OR m.production_number LIKE CONCAT(s.pn, '%')
    -> WHERE NOT EXISTS (SELECT 1 FROM m_production_numbers e WHERE e.production_number = s.pn)
    -> GROUP BY s.pn
    -> ORDER BY candidates DESC, s.pn
    -> LIMIT 300;
+---------------------+------------+-------------------+
| excel_part_number   | candidates | master_candidates |
+---------------------+------------+-------------------+
| LEY63-1D            |          1 | LEY63-1D-30       |
| C96A0LBAZ038-20K    |          0 | NULL              |
| CQS12-04-F6462-30K  |          0 | NULL              |
| CQS12-04-F6464-30K  |          0 | NULL              |
| CQS16-04-F6463-30K  |          0 | NULL              |
| CQS16-04-F6465-30K  |          0 | NULL              |
| CXS06-03BAV630      |          0 | NULL              |
| EQY16A-YA096-25-K   |          0 | NULL              |
| EQY25A-YA096-25-K   |          0 | NULL              |
| EQY32A-YA096-25-K   |          0 | NULL              |
| MGZ63ABQ5434-30K    |          0 | NULL              |
| MYH40J-R6302-25K    |          0 | NULL              |
| N2A150-03-AV286-20K |          0 | NULL              |
| N2A200-02-AV287-20K |          0 | NULL              |
| N2A200-03-AV287-20K |          0 | NULL              |
| N2A250-02-AV288-20K |          0 | NULL              |
| N2A250-03-AV288-20K |          0 | NULL              |
| N2A325-02-AV289-20K |          0 | NULL              |
| N2A325-03-AV289-20K |          0 | NULL              |
| N2A400-02-AV290-20K |          0 | NULL              |
| N2A400-03-AV290-20K |          0 | NULL              |
| P4814101-M-1        |          0 | NULL              |
| P4814201-M-1        |          0 | NULL              |
| S165A63T110X100X30  |          0 | NULL              |
| S165A63T26X20X20    |          0 | NULL              |
| S165A63T31X25X20    |          0 | NULL              |
| S165A63T38X32X30    |          0 | NULL              |
| S165A63T47X40X30    |          0 | NULL              |
| S165A63T58X50X30    |          0 | NULL              |
| S165A63T72X63X30    |          0 | NULL              |
| S165A63T89X80X30    |          0 | NULL              |
| S184A63T108X102X30  |          0 | NULL              |
| S184A63T43X38X30    |          0 | NULL              |
| S184A63T56X51X30    |          0 | NULL              |
| S184A63T68X64X30    |          0 | NULL              |
| S184A63T89X83X30    |          0 | NULL              |
| S410A63T107X100X30  |          0 | NULL              |
| S410A63T36X32X30    |          0 | NULL              |
| S410A63T45X40X30    |          0 | NULL              |
| S410A63T55X50X30    |          0 | NULL              |
| S410A63T86X80X30    |          0 | NULL              |
+---------------------+------------+-------------------+
41 rows in set (0.10 sec)

mysql>
mysql> -- Q4. Last part after the last hyphen, for part numbers with no exact match (which suffixes differ)
mysql> SELECT SUBSTRING_INDEX(s.pn, '-', -1) AS last_part, COUNT(*) AS part_numbers,
    ->        MIN(s.pn) AS example
    -> FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    -> WHERE NOT EXISTS (SELECT 1 FROM m_production_numbers m WHERE m.production_number = s.pn)
    ->   AND s.pn LIKE '%-%'
    -> GROUP BY last_part
    -> ORDER BY part_numbers DESC
    -> LIMIT 40;
+-----------+--------------+--------------------+
| last_part | part_numbers | example            |
+-----------+--------------+--------------------+
| 20K       |           10 | C96A0LBAZ038-20K   |
| 30K       |            5 | CQS12-04-F6462-30K |
| K         |            3 | EQY16A-YA096-25-K  |
| 1         |            2 | P4814101-M-1       |
| 03BAV630  |            1 | CXS06-03BAV630     |
| 1D        |            1 | LEY63-1D           |
| 25K       |            1 | MYH40J-R6302-25K   |
+-----------+--------------+--------------------+
7 rows in set (0.09 sec)

mysql>
mysql> -- Q5. Master part numbers that are used by several Excel part numbers (one master -> many Excel numbers)
mysql> SELECT m.production_number AS master_part_number, COUNT(*) AS excel_part_numbers,
    ->        GROUP_CONCAT(s.pn ORDER BY s.pn SEPARATOR ' / ') AS excel_numbers
    -> FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    -> JOIN m_production_numbers m
    ->   ON s.pn LIKE CONCAT(m.production_number, '%') OR m.production_number LIKE CONCAT(s.pn, '%')
    -> WHERE NOT EXISTS (SELECT 1 FROM m_production_numbers e WHERE e.production_number = s.pn)
    -> GROUP BY m.id
    -> HAVING COUNT(*) > 1
    -> ORDER BY excel_part_numbers DESC
    -> LIMIT 100;
Empty set (0.10 sec)

mysql>
mysql> -- Q6. For part numbers with no exact match: master part numbers with the same text before the last hyphen
mysql> --     (e.g. Excel ABC-123-30K and master ABC-123-20K). Up to 300 rows.
mysql> SELECT s.pn AS excel_part_number,
    ->        COUNT(m.id) AS candidates,
    ->        GROUP_CONCAT(m.production_number ORDER BY m.production_number SEPARATOR ' / ') AS master_candidates
    -> FROM (SELECT DISTINCT TRIM(production_number) COLLATE utf8mb4_general_ci AS pn FROM stg_inventory_snapshot WHERE source_file_date = @d) s
    -> JOIN m_production_numbers m
    ->   ON m.production_number LIKE '%-%'
    ->  AND s.pn LIKE '%-%'
    ->  AND LEFT(m.production_number, CHAR_LENGTH(m.production_number) - CHAR_LENGTH(SUBSTRING_INDEX(m.production_number, '-', -1)) - 1)
    ->    = LEFT(s.pn, CHAR_LENGTH(s.pn) - CHAR_LENGTH(SUBSTRING_INDEX(s.pn, '-', -1)) - 1)
    -> WHERE NOT EXISTS (SELECT 1 FROM m_production_numbers e WHERE e.production_number = s.pn)
    -> GROUP BY s.pn
    -> ORDER BY candidates DESC, s.pn
    -> LIMIT 300;
+--------------------+------------+-------------------+
| excel_part_number  | candidates | master_candidates |
+--------------------+------------+-------------------+
| C96A0LBAZ038-20K   |          1 | C96A0LBAZ038-30K  |
| CQS12-04-F6462-30K |          1 | CQS12-04-F6462-K  |
| CQS12-04-F6464-30K |          1 | CQS12-04-F6464-K  |
| CQS16-04-F6463-30K |          1 | CQS16-04-F6463-K  |
| CQS16-04-F6465-30K |          1 | CQS16-04-F6465-K  |
| MYH40J-R6302-25K   |          1 | MYH40J-R6302-30K  |
+--------------------+------------+-------------------+
6 rows in set (0.11 sec)

mysql>

```

実行結果

```
mysql> -- 2026-11-17 m_production_numbers: part number as written in the inventory / order Excel
mysql> --   Only filled when the Excel part number differs from production_number.
mysql> --   An Excel part number is linked to the master when it equals production_number OR stock_part_number.
mysql> --   Edited on the page stock_part_map.html (在庫管理 > 品番の対応表).
mysql> -- Local: run 2026-11-17. Production: run once (before using the new page).
mysql>
mysql> ALTER TABLE m_production_numbers
    ->   ADD COLUMN stock_part_number VARCHAR(100) NULL
    ->     COMMENT 'Part number in the inventory / order Excel, only when it differs from production_number',
    ->   ADD UNIQUE KEY uk_stock_part_number (stock_part_number);
Query OK, 0 rows affected (0.56 sec)
Records: 0  Duplicates: 0  Warnings: 0

mysql>
mysql> -- Check
mysql> SHOW COLUMNS FROM m_production_numbers LIKE 'stock_part_number';
+-------------------+--------------+------+-----+---------+-------+
| Field             | Type         | Null | Key | Default | Extra |
+-------------------+--------------+------+-----+---------+-------+
| stock_part_number | varchar(100) | YES  | UNI | NULL    |       |
+-------------------+--------------+------+-----+---------+-------+
1 row in set (0.10 sec)

mysql>
```

# 2026/11/18

Step3実行結果

<figure style="text-align:center;">
  <img src="./img/20261118-01.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

<figure style="text-align:center;">
  <img src="./img/20261118-02.png" width="300">
  <!-- <figcaption>測定進捗追加</figcaption> -->
</figure>

## ラム測定データの削除

確認SQL実行結果

```
mysql> SELECT EVENT_NAME, STATUS, INTERVAL_VALUE, INTERVAL_FIELD, STARTS, LAST_EXECUTED
    -> FROM information_schema.EVENTS
    -> WHERE EVENT_SCHEMA = 'extrusion' AND EVENT_NAME = 'ev_press_ram_log_purge';
+------------------------+---------+----------------+----------------+---------------------+---------------------+
| EVENT_NAME             | STATUS  | INTERVAL_VALUE | INTERVAL_FIELD | STARTS              | LAST_EXECUTED       |
+------------------------+---------+----------------+----------------+---------------------+---------------------+
| ev_press_ram_log_purge | ENABLED | 1              | DAY            | 2026-11-18 03:15:00 | 2026-11-18 03:15:00 |
+------------------------+---------+----------------+----------------+---------------------+---------------------+
1 row in set (0.10 sec)

mysql>
mysql> SELECT MIN(date_time) AS oldest, COUNT(*) AS total_rows FROM t_press_ram_log;
+---------------------+------------+
| oldest              | total_rows |
+---------------------+------------+
| 2026-10-19 06:41:11 |    2709892 |
+---------------------+------------+
1 row in set (1.06 sec)

mysql>

```

改善点、

１：ラムデータ、消しちゃったが、各ロット、ビレット3本目まで、保存したい。
２：Billet Checkページ、１～４号機の担当がそれぞれ入力して、それを、集計した結果を表示できるようにして欲しい。

# 2026/11/24

## TODO（本番の作業）

- [x] ラムデータの抜けの確認：11/25 に drop_old（STEP 0b あり）を本番で流したので不要になった（下の 11/25 の結果）
- [x] 使っていない 23列を消す：11/25 本番で実行（63 → 40）
- [x] 流したかどうか確認：11-05（ロール）は本番に入っていた。11-06（移管日の直し）はバックアップだけで、書き換えは取り消されていた（下の 11/25 の結果）
- [x] 移管日の直しを流し直す（11/25 完了）：`documents/2026-11-25_handover_date_fix_v2.sql`（COMMIT 入り。最後の rows_left_3A・rows_left_3B が 0 なら完了）
- [x] 金型の行の確認：`documents/2026-11-15_die_handover_rows_check.sql`（11/25 実行。結果は下）
- [x] （11/25 完了）CP9632T-V04B：handover の行 1091（備考 Nửa khuôn）を本体の行にする
- [ ] 複製の金型（-ZZZ・-20K など、本番 60型）の区別のしかたを決める（フラグ／元の金型の id を持たせる など）
- [ ] 在庫管理 →「品番の対応表」で、候補が出ている 7件を［つなぐ］

## TODO（切替業連 No. を品番に移す）

- [x] （11/25 実行：食い違い 0）食い違っている品番を出す：`documents/2026-11-24_change_notice_by_pn_check.sql` を本番で流す（読むだけ）。② に出た品番は、どの vol. が正しいか決める（ローカルでは PN0683 / DM245 の1件：vol.616 と vol.518）

# 2026/11/25


```
PS C:\Users\odaseiji\htdocs\ex0.20\documents> Get-Content .\2026-11-17_t_press_billet_ram_drop_old.sql | mysql -u root -p -h 10.163.50.17 extrusion
Enter password: ********
t_press_columns_before
93
presses_to_copy
2
t_press_billet_ram_rows
31434
backup_rows
12965
t_press_columns_after
63
PS C:\Users\odaseiji\htdocs\ex0.20\documents>
```

結果（Claude 確認）：ラムの古い 30列は消えた（93 → 63）。STEP 0b で、古い列にしか値が無かった押出 2件を t_press_billet_ram に写した。抜けは無い。

```
PS C:\Users\odaseiji\htdocs\ex0.20\documents> Get-Content .\2026-11-17_t_press_drop_unused_columns.sql | mysql -u root -p -h 10.163.50.17 extrusion
Enter password: ********
CONSTRAINT_NAME COLUMN_NAME     REFERENCED_TABLE_NAME
t_press_m_press_stop_code       press_stop_cause_id     m_press_stop_code
t_press_columns_before
63
backup_rows
12965
t_press_columns_after
40
PS C:\Users\odaseiji\htdocs\ex0.20\documents>
```

結果（Claude 確認）：外部キー名は `t_press_m_press_stop_code` で予定どおり。バックアップ 12,965行、列 63 → 40。**t_press のスリム化は本番も完了。**

```
PS C:\Users\odaseiji\htdocs\ex0.20\documents> Get-Content .\2026-11-06_handover_date_fix.sql | mysql -u root -p -h 10.163.50.17 extrusion
Enter password: ********
ERROR 1050 (42S01) at line 8: Table 't_die_handover_bak_20261106' already exists
PS C:\Users\odaseiji\htdocs\ex0.20\documents>
```

結果

```
PS C:\Users\odaseiji\htdocs\ex0.20\documents> Get-Content .\2026-11-25_handover_fix_and_role_check.sql | mysql -u root -p -h 10.163.50.17 extrusion
Enter password: ********
TABLE_NAME      TABLE_ROWS      CREATE_TIME
t_die_handover_bak_20261106     1393    2026-11-06 06:42:54
t_die_handover_progress_bak_20261106    1299    2026-11-06 06:43:02
rows_left_3A
79
rows_left_3B
17
COLUMN_TYPE
enum('operator','maintenance','inspector','die_setup','admin','die_engineer','packing','quality_control')
PS C:\Users\odaseiji\htdocs\ex0.20\documents>
```

結果（Claude 確認）：
- 11-05（m_staff.role に packing・quality_control）：**入っている。完了。**
- 11-06（移管日の直し）：バックアップは 11/06 06:42 に作られたが、**書き換えは入っていない**（3A 79行・3B 17行が残っている）。ファイルの COMMIT がコメントだったので、まとめて流したときに最後で取り消された。
  → `documents/2026-11-25_handover_date_fix_v2.sql` を流す（新しいバックアップを作る → 直す → COMMIT → 最後に残りの数（0 と 0）を出す）。


```
PS C:\Users\odaseiji\htdocs\ex0.20\documents> Get-Content .\2026-11-25_handover_date_fix_v2.sql | mysql -u root -p -h 10.163.50.17 extrusion
Enter password: ********
rows_3A_before
79
rows_3B_before
18
rows_left_3A
0
rows_left_3B
0
same_date       different       progress_only_no_body   progress_only_with_body
821     0       0       0
PS C:\Users\odaseiji\htdocs\ex0.20\documents>
```

結果（Claude 確認）：**移管日の直し、完了。** 3A 79行・3B 18行を直して、残りは 0 と 0。移管日と固定資産登録日は 821型で一致、食い違い 0、進捗だけに日付がある金型も 0。

次の結果
```
PS C:\Users\odaseiji\htdocs\ex0.20\documents> Get-Content .\2026-11-15_die_handover_rows_check.sql | mysql -u root -p -h 10.163.50.17 extrusion
Enter password: ********
registered_year dies
2023    1
2024    8
2025    20
2026    31
id      die_number      production_number       registered_at   m_dies_arrival_at       progress_arrival_at     progress_handover_at    progress_mass_production_start_at       lifecycle_status        die_condition   is_disable      asset_nobudget_id       die_note
606     CQ32T3-V01B-ZZZ C2Q32A-AD138A30K        2023-12-01      2022-07-26      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
628     CQ50T3-V01B-ZZZ C2Q50A-AD140A30K        2024-05-07      2022-06-16      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
634     CQ40T3-V01B-ZZZ C2Q40A-AD139A30K        2024-05-14      2024-05-14      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
635     CQ63T3-V01C-ZZZ C2Q63A-AD141A30K        2024-05-14      2024-05-14      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
636     CQ80T3-V01C-ZZZ C2Q80A-AD142-30K        2024-05-14      2024-05-14      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
637     CQA0T3-V01C-ZZZ C2QA0A-AD143-30K        2024-05-14      2024-05-14      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
683     CYV32K-V01D-ZZZ CYP32C-R5501A30K        2024-08-22      2024-08-22      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
727     CQ20T3-V01B-ZZZ C2Q20A-AD136A30K        2024-10-31      2022-07-16      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
728     CQ25T3-V01B-ZZZ C2Q25A-AD137A30K        2024-10-31      2024-10-31      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
746     CQ12T3L-V01B-ZZZ        C2Q12A-AD367-30K        2025-01-13      2025-01-13      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
745     CQ16T3L-V01B-ZZZ        C2Q16A-AD368-30K        2025-01-13      2025-01-13      NULL    NULL    NULL    NULL   Mass Production Trial    NULL    NULL    NULL    NULL
810     CQ40T3-V03B-ZZZ C2Q40A-AD139A30K        2025-04-21      2025-04-21      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
811     CQ32T3-V03B-ZZZ C2Q32A-AD138A30K        2025-04-25      2025-04-25      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
853     CQ50T3-V02B-ZZZ C2Q50A-AD140A30K        2025-05-23      2025-05-19      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
854     CQ50T3-V03B-ZZZ C2Q50A-AD140A30K        2025-05-23      2025-05-19      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
862     CQ32T3-V02B-ZZZ C2Q32A-AD138A30K        2025-05-27      2025-05-27      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
865     CQ20T3-V02B-ZZZ C2Q20A-AD136A30K        2025-06-05      2025-06-05      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
866     CQ20T3-V03B-ZZZ C2Q20A-AD136A30K        2025-06-05      2025-06-05      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
863     CQ25T3-V02B-ZZZ C2Q25A-AD137A30K        2025-06-05      2025-06-05      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
864     CQ25T3-V03B-ZZZ C2Q25A-AD137A30K        2025-06-05      2025-06-05      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
895     CQ40T3-V02B-ZZZ C2Q40A-AD139A30K        2025-06-18      2025-06-18      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
911     CQ80T3-V02C-ZZZ C2Q80A-AD142-30K        2025-07-16      2025-07-16      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
929     CQ63T3-V02C-ZZZ C2Q63A-AD141A30K        2025-08-20      2025-08-20      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
954     CQ12T3L-V02B-ZZZ        C2Q12A-AD367-30K        2025-09-09      2025-09-09      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
980     CQ16T3L-V02B-ZZZ        C2Q16A-AD368-30K        2025-09-16      2025-09-16      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
981     CYV32K-V01D-ZZZ-DUN     CYV32C-R5503A30K        2025-09-23      2024-08-22      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1002    VV13M1-V01D-ZZZ DXT192-11-44-30 2025-10-30      2024-10-28      NULL    NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL
1019    VV14M1-V01D-ZZZ DXT199-20-23-30 2025-11-24      2025-11-24      NULL    NULL    NULL    NULL    Trial   NULL   NULL     NULL    NULL
1020    VV14M1-V02D-ZZZ DXT199-20-23-30 2025-11-24      2025-11-24      NULL    NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL
1066    CQ20T-V01D-ZZZ  C2Q020K04-49998-30K     2026-01-16      2025-01-13      NULL    NULL    NULL    NULL    Mass Production Trial   NULL    NULL    NULL    NULL
1067    CQ25T-V01D-ZZZ  C2Q025K04-49999-30K     2026-01-16      2026-01-16      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1064    CQS20T-V01D-ZZZ CQS20-04-F6466-30K      2026-01-16      2026-01-16      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1065    CQS25T-V01D-ZZZ CQS25-04-F6467-30K      2026-01-16      2026-01-16      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1087    CQA0T3-V02C-ZZZ C2QA0A-AD143-30K        2026-02-03      2025-03-24      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1119    CQ63T3-V03C-ZZZ C2Q63A-AD141A30K        2026-03-17      2026-01-30      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1120    CQ63T3-V04C-ZZZ C2Q63A-AD141A30K        2026-03-17      2026-01-30      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1123    CYV32K-V02D-ZZZ-DUN     CYV32C-R5503A30K        2026-03-20      2026-03-10      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1124    CQ32T3-V04B-ZZZ C2Q32A-AD138A30K        2026-03-25      2026-02-03      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1125    CQ32T3-V05B-ZZZ C2Q32A-AD138A30K        2026-03-25      2026-02-03      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1141    CYV32K-V02D-ZZZ CYP32C-R5501A30K        2026-05-07      2026-03-10      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1151    CQA0T3-V03C-ZZZ C2QA0A-AD143-30K        2026-05-12      2026-03-30      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1223    MGPM32B2-V01D-20K       MGP32A-AC895-20K        2026-06-26      2020-01-01      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1224    MGPM32B2-V02D-20K       MGP32A-AC895-20K        2026-06-26      2023-05-24      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1231    VV13M1-V02D-ZZZ DXT192-11-44-30 2026-06-29      2026-04-23      NULL    NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL
1236    SY70M-V01B-ZZZ  SY7000-20-1-30  2026-07-09      2021-01-05      NULL    NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL
1235    VJ10M-V01D-ZZZ  VJ100-16-7-30   2026-07-09      2021-01-01      NULL    NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL
1234    VJ10M-V02D-ZZZ  VJ100-16-7-30   2026-07-09      2021-12-01      NULL    NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL
1239    CYV15C-V01D-ZZZ CYP15G-R5500-30K        2026-07-15      2023-09-20      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1238    CYV15K-V01D-ZZZ CYP15C-R5500A30K        2026-07-15      2023-09-20      NULL    NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL
1242    MGPL12B2-V01D-20K       MGP12A-AC901-20K        2026-07-20      2026-07-20      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1243    MGPL12B2-V02D-20K       MGP12A-AC901-20K        2026-07-20      2022-11-23      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1240    MGPM12B2-V01D-20K       MGP12A-AC891-20K        2026-07-20      2021-10-28      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1241    MGPM12B2-V02D-20K       MGP12A-AC891-20K        2026-07-20      2022-11-23      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1244    MGPM16B2-V01D-20K       MGP16A-AC892-20K        2026-07-20      2021-11-17      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1245    MGPM16B2-V02D-20K       MGP16A-AC892-20K        2026-07-20      2022-11-29      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1246    MGPM20B2-V01D-20K       MGP20A-AC893-20K        2026-07-20      2021-11-17      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1247    MGPM20B2-V02D-20K       MGP20A-AC893-20K        2026-07-20      2022-11-21      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1288    MGPL20B2-V01D-20K       MGP20A-AC903-20K        2026-07-28      2022-01-01      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1289    MGPM25B2-V02D-20K       MGP25A-AC894-20K        2026-07-28      2022-11-29      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
1331    MGPM25B2-V01D-20K       MGP25A-AC894-20K        2026-09-18      2021-11-17      NULL    NULL    NULL    NULL   NULL     NULL    NULL    NULL    NULL
die_number      base_die        looks_like_copy base_die_exists base_die_in_handover
CQ12T3L-V01B-ZZZ        CQ12T3L-V01B    1       1       1
CQ12T3L-V02B-ZZZ        CQ12T3L-V02B    1       1       1
CQ16T3L-V01B-ZZZ        CQ16T3L-V01B    1       1       1
CQ16T3L-V02B-ZZZ        CQ16T3L-V02B    1       1       1
CQ20T-V01D-ZZZ  CQ20T-V01D      1       1       1
CQ20T3-V01B-ZZZ CQ20T3-V01B     1       1       1
CQ20T3-V02B-ZZZ CQ20T3-V02B     1       1       1
CQ20T3-V03B-ZZZ CQ20T3-V03B     1       1       1
CQ25T-V01D-ZZZ  CQ25T-V01D      1       1       1
CQ25T3-V01B-ZZZ CQ25T3-V01B     1       1       1
CQ25T3-V02B-ZZZ CQ25T3-V02B     1       1       1
CQ25T3-V03B-ZZZ CQ25T3-V03B     1       1       1
CQ32T3-V01B-ZZZ CQ32T3-V01B     1       1       1
CQ32T3-V02B-ZZZ CQ32T3-V02B     1       1       1
CQ32T3-V03B-ZZZ CQ32T3-V03B     1       1       1
CQ32T3-V04B-ZZZ CQ32T3-V04B     1       1       1
CQ32T3-V05B-ZZZ CQ32T3-V05B     1       1       1
CQ40T3-V01B-ZZZ CQ40T3-V01B     1       1       1
CQ40T3-V02B-ZZZ CQ40T3-V02B     1       1       1
CQ40T3-V03B-ZZZ CQ40T3-V03B     1       1       1
CQ50T3-V01B-ZZZ CQ50T3-V01B     1       1       1
CQ50T3-V02B-ZZZ CQ50T3-V02B     1       1       1
CQ50T3-V03B-ZZZ CQ50T3-V03B     1       1       1
CQ63T3-V01C-ZZZ CQ63T3-V01C     1       1       1
CQ63T3-V02C-ZZZ CQ63T3-V02C     1       1       1
CQ63T3-V03C-ZZZ CQ63T3-V03C     1       1       1
CQ63T3-V04C-ZZZ CQ63T3-V04C     1       1       1
CQ80T3-V01C-ZZZ CQ80T3-V01C     1       1       1
CQ80T3-V02C-ZZZ CQ80T3-V02C     1       1       1
CQA0T3-V01C-ZZZ CQA0T3-V01C     1       1       1
CQA0T3-V02C-ZZZ CQA0T3-V02C     1       1       1
CQA0T3-V03C-ZZZ CQA0T3-V03C     1       1       1
CQS20T-V01D-ZZZ CQS20T-V01D     1       1       1
CQS25T-V01D-ZZZ CQS25T-V01D     1       1       1
CYV15C-V01D-ZZZ CYV15C-V01D     1       1       1
CYV15K-V01D-ZZZ CYV15K-V01D     1       1       1
CYV32K-V01D-ZZZ CYV32K-V01D     1       1       1
CYV32K-V01D-ZZZ-DUN     CYV32K-V01D     1       1       1
CYV32K-V02D-ZZZ CYV32K-V02D     1       1       1
CYV32K-V02D-ZZZ-DUN     CYV32K-V02D     1       1       1
MGPL12B2-V01D-20K       MGPL12B2-V01D   1       1       1
MGPL12B2-V02D-20K       MGPL12B2-V02D   1       1       1
MGPL20B2-V01D-20K       MGPL20B2-V01D   1       1       1
MGPM12B2-V01D-20K       MGPM12B2-V01D   1       1       1
MGPM12B2-V02D-20K       MGPM12B2-V02D   1       1       1
MGPM16B2-V01D-20K       MGPM16B2-V01D   1       1       1
MGPM16B2-V02D-20K       MGPM16B2-V02D   1       1       1
MGPM20B2-V01D-20K       MGPM20B2-V01D   1       1       1
MGPM20B2-V02D-20K       MGPM20B2-V02D   1       1       1
MGPM25B2-V01D-20K       MGPM25B2-V01D   1       1       1
MGPM25B2-V02D-20K       MGPM25B2-V02D   1       1       1
MGPM32B2-V01D-20K       MGPM32B2-V01D   1       1       1
MGPM32B2-V02D-20K       MGPM32B2-V02D   1       1       1
SY70M-V01B-ZZZ  SY70M-V01B      1       1       1
VJ10M-V01D-ZZZ  VJ10M-V01D      1       1       1
VJ10M-V02D-ZZZ  VJ10M-V02D      1       1       1
VV13M1-V01D-ZZZ VV13M1-V01D     1       1       1
VV13M1-V02D-ZZZ VV13M1-V02D     1       1       1
VV14M1-V01D-ZZZ VV14M1-V01D     1       1       1
VV14M1-V02D-ZZZ VV14M1-V02D     1       1       1
dies_with_parts_rows_only
1
die_number      handover_id     die_model_code  note2   die_arrived_at  asset_registration_applied_at
CP9632T-V04B    1091    CP9632T-V04B    N?a khu?n       2026-04-15      2026-08-03
CP9632T-V04B    2116    NULL    male die        2026-04-15      NULL
CP9632T-V04B    2117    NULL    female die      2026-06-09      NULL
CP9632T-V04B    2118    NULL    ring    NULL    NULL
PS C:\Users\odaseiji\htdocs\ex0.20\documents>
```

結果（Claude 確認）：
- A（t_die_handover に1行も無い金型）：60型。年ごとの数はローカルと同じ。**全部が複製の金型**（-ZZZ・-ZZZ-DUN・-20K）で、元の金型は t_die_handover にある → **問題なし（11/25 ユーザー）**。
  ただし複製に本体の行を作ると、固定資産の一覧に同じ型が2回出る。区別のしかたは検討中（ユーザー：フラグを作るか…）。
- B（部品の行しか無い金型）：**CP9632T-V04B の1型だけ**（移管日の直しのあと）。行 1091 は型番・到着日 2026-04-15・固定資産登録日 2026-08-03 が入っていて、中身は本体の行。備考が「Nửa khuôn」なので自動では直らなかった。

実行結果

```
PS C:\Users\odaseiji\htdocs\ex0.20\documents> Get-Content .\2026-11-24_change_notice_by_pn_check.sql | mysql -u root -p -h 10.163.50.17 extrusion
Enter password: ********
pn_with_value   same_on_all_dies        on_some_dies_only       different_values
522     172     350     0
PS C:\Users\odaseiji\htdocs\ex0.20\documents>
```

結果（Claude 確認）：切替業連 No. が入っている品番 522。全部の型で同じ 172、一部の型にだけ入っている 350、**型ごとに違う値 0**。
②〜④ は何も出なかった（違う値の品番なし・`vol.数字` の形でない値なし・品番の無い金型に値なし）。→ **そのまま品番に移せる。** 次は移す SQL とページの変更。

## TODO（本番の作業：11/25 Claude 作成）**この順番で**

- [x] （11/25 済み：522）① `documents/2026-11-25_change_notice_to_pn.sql`：切替業連 No. を品番（m_production_numbers.change_notice_no）に移す。まとめて流してよい（COMMIT 入り）。③ の数が **522**、④ は何も出なければ OK
- [x] （11/25 済み：1・0）② `documents/2026-11-25_cp9632t_v04b_body_row.sql`：CP9632T-V04B の行 1091 を本体の行にする。changed_rows **1**、最後の数が **0** なら OK
- [x] ③ **git pull**（① より先に pull すると、型検進捗管理が開けなくなる）
- [x] （11/25 ユーザー確認：表示もチェックボックスも問題なし）④ 型検進捗管理を開いて、切替業連 No. の列に値が出ているか見る


# 実施、もう少し

```
PS C:\Users\odaseiji\htdocs\ex0.20\documents> Get-Content .\2026-11-25_change_notice_to_pn.sql | mysql -u root -p -h 10.163.50.17 extrusion
Enter password: ********
pn_with_change_notice
522
PS C:\Users\odaseiji\htdocs\ex0.20\documents>
```

```
PS C:\Users\odaseiji\htdocs\ex0.20\documents> Get-Content .\2026-11-25_cp9632t_v04b_body_row.sql | mysql -u root -p -h 10.163.50.17 extrusion
Enter password: ********
changed_rows
1
id      is_accessory_item_flag  die_model_code  note2   die_arrived_at  asset_registration_applied_at
1091    0       CP9632T-V04B    N?a khu?n       2026-04-15      2026-08-03
2116    1       NULL    male die        2026-04-15      NULL
2117    1       NULL    female die      2026-06-09      NULL
2118    1       NULL    ring    NULL    NULL
dies_with_parts_rows_only
0
PS C:\Users\odaseiji\htdocs\ex0.20\documents>
```

結果（Claude 確認）：
- 切替業連 No.：**522品番に入った**（確認 SQL と同じ数）。④ は何も出なかった → 写せなかった品番は無い。**移すのは完了。**
- CP9632T-V04B：行 1091 が本体の行になった（changed_rows 1）。部品の行だけの金型は **0**。**完了。**
- 型検進捗管理：切替業連 No. の表示・チェックボックスのロック、どちらも問題なし（ユーザー確認）。**切替業連 No. の移動は全部完了。**

## 別件修正内容

新しく追加した、Excelの出力を、以下の表の様に修正できるか？

旧画面	press_date_at	pressing_time	die_number	production_number	specific_weight	production_length	production_weight	discard_thickness	discard_weight	pressing_type	plan_billet_quantities	actual_billet_quantities	billet_length	billet_size	work_quantity	total_ng	total_ok	dimension_check_date	etching_check_date	aging_check_date	packing_check_date	code_301	code_302	code_303	code_304	code_305	code_306	code_307	code_308	code_309	code_310	code_311	code_312	code_313	code_314	code_315	code_316	code_317	code_318	code_319	code_320	code_321	code_322	code_323	code_324	code_351	code_401	machine	mfg	productivity	total_time	time code 300	time code 200	ordersheet_number
新画面	NGÀY	MÃ KHUÔN	MÃ SẢN PHẨM	LOẠI	MÁY	KH	TT	SỐ LƯỢNG	NG	OK	%OK	K/THƯỚC	ETCHING	ĐỘ CỨNG	QC	Đ/GÓI	301	302	303	304	305	306	307	308	309	310	311	312	313	314	315	316	317	318	319	320	321	322	323	324	351	401	TON/H	CHU KỲ	IKAN	Total weight	Total time	Note	Quality note					



# 2026/11/25 残っていることのまとめ（Claude、ユーザーの返事を反映）

## 決まったこと（11/25 ユーザー）
- コンテナ温度4列：そのままでよい（確認 SQL は流さなくてよい）
- 押出日報の「指示書なし」：そのまま。問題が出るまでこのまま使う
- quality_note（1000文字）：そのまま

## 本番でやること
- [ ] 在庫管理 →「品番の対応表」で、候補の 7件を［つなぐ］（画面の操作）

## 悩み中（ユーザー）
- [ ] クローン金型（製品長さ違いの複製。-ZZZ・-ZZZ-DUN・-20K、本番 60型）の区別のしかた（案：m_dies に元の金型の id を持たせる）
- [ ] クローン金型を作ったとき、t_die_handover に行を足すか（InsDieV2.php）

## 改善の要望（11/24 memo、まだ手を付けていない）
- [ ] ラムデータ：今は 1か月で消える。各ロットのビレット 3本目までは、ずっと残したい
- [ ] Billet Check ページ：1〜4号機の担当がそれぞれ入力し、まとめた結果を表示したい

## 次の段取り（金型テーブルの整理）
- [ ] 到着日を t_die_handover に移す（m_dies.arrival_at の値を正にする。documents/2026-11-15_die_tables_reorganization.md）

## そのうち片付け（急がない）
- [ ] バックアップのテーブルを消す（bak_t_press_*_20261117、t_die_handover*_bak_20261106 / _20261125 など）。しばらく問題なければ
- [ ] t_die_handover_progress.production_site_change_notice（古い列）を消す。型検進捗管理がしばらく問題なく動いたら
- [ ] die_register の削除：社員番号のチェックをサーバー側でも
- 引き継ぎメモ（documents/2026-10-25_session_handover.md §4）の、現場の回答待ち（4〜8-2）・設計の相談（9・10・13・14）・データの直し（15〜19）・テーブルの整理（21・23〜25）はそのまま


# 2026/11/26

http://10.163.50.17/ex0.20/production_number.html
このページのカテゴリ2にフィルターボックス欲しい。
もう一つは、品番の検索でワイルドカードが正しく使えない。?は1文字のハズ。

# 2026/11/30

## ビレット在庫更新（billet_check.html）：号機ごとに入力したい（現場の要望）
- 現場（ベトナム語）：「1・2・3号機ごとに入力したい。3か所に分かれているので、1人で全部数えて回るのは大変」
- ユーザー：4号機の分も作る。今のカードの中に「まとめ・1号機・2号機・3号機・4号機」のタブ。まとめの上に「1号機：入力済み／2号機：未入力」を出す
- 作り方（11/30 決定・作成）：t_checkbillet に press_machine_no（1〜4、昔の行は NULL）を足す。同じ日・太さ・号機は 1行（上書き）
  - 号機のタブで、その置き場の本数を入れる。まとめのタブは見るだけ（号機の合計と、入力済み／未入力）
  - 押出計画の在庫：いちばん新しい調査日のまとめ。号機ごとの日は「2/4」のように入力済みの数を出す（そろうまでオレンジ）

## TODO（本番の作業：ビレット在庫更新の号機ごと）**この順番で**
- [x] ① `documents/2026-11-30_checkbillet_machine_no.sql` を流す（all_rows と machine_rows 0 が出れば OK）→ 12/01 実行済み（all_rows 2021、machine_rows 0、列 OK）
- [ ] ② git pull（① より先に pull すると、ビレット在庫更新と押出計画が開けなくなる）
- [ ] ③ 現場に伝える：号機のタブを選んで入力。まとめのタブは見るだけ

## メモ：t_checkbillet はあとで整理する
- 列名に太さ（228）が入っているのに、太さは billet_size_id で分けている。分かりにくい（ユーザー「センス無い」）
- 詳しくは documents/2026-10-25_session_handover.md §4 の 26


# 2026/12/01
実行結果。
```
PS C:\Users\odaseiji\htdocs\ex0.20\documents> Get-Content .\2026-11-30_checkbillet_machine_no.sql | mysql -u root -p -h 10.163.50.17 extrusion
Enter password: ********
all_rows        machine_rows
2021    0
Field   Type    Null    Key     Default Extra
press_machine_no        tinyint(4)      YES             NULL
PS C:\Users\odaseiji\htdocs\ex0.20\documents>
```

# 2026/12/05 ex0.11 の押出日報（DailyReportV30）を表示だけで ex0.20 へ

- 現場（Hiệu さん）の話：この画面から vnsystem へ自動で入力するツールを作っていた。ex0.11 が使えなくなって困る → 見るだけでいいから使いたい。
- ex0.11 で開けなくなった原因：11/25 に t_press の列を整理したので、SelSelData22（1件の詳細）と SelSummary14（一覧）がエラー。ほかの読み込みは動いていた。
- やったこと：`ex011/` に画面・JS・CSS・読み込みの PHP（23本）をコピー。URL は `http://harbor.local/ex0.20/ex011/DailyReportV30.html`（トップメニューにも追加）。
  - 画面の形・id・class・title・見出しの文字は元と同じ（現場はブラウザの拡張機能で画面を読んで、別の web 画面へ値をコピーしているらしい）。「Chỉ xem / 表示だけ」は CSS（header::after）で見せているだけで、要素は増やしていない。
  - 長さ No.1〜5・スクラップ・停止コード（t_press の列）は、元の V30 でも画面に出していなかった（JS でコメントアウト済み）。一覧の StopCu は t_error から出るので今まで通り。
  - SelSelData22：ラムは t_press_billet_ram から。長さ（no1〜5_work_length）・スクラップ・停止コードは列が無いので空。SelSummary14：billet_lot_number・停止コードは空（Bundle があればそちらが出る）。
  - 保存・更新・削除・アップロードは送らない（PHP もコピーしていない）。押すと「表示だけです」と出て止まる。
  - Download 4つ：サーバーにファイルを書かず、そのまま CSV を返すように変えた（ex0.20 のフォルダには書けないため）。入力の形チェックも足した（元は SQL に直接入っていた）。号機の絞り込みが P Type の値を見ていたのも直した。
  - Preview（スキャンした指示書）と OrdrNo の選択ウィンドウは、元の別ページがないので開かない。
- ex0.11（exd11）は触っていない。

# 2026/12/09
梱包数集計、基本SQL
```
WITH
packing_qty AS (
    SELECT
        packing_id,
        SUM(work_quantity) AS qty
    FROM t_packing_box
    GROUP BY packing_id
),
packing_worker AS (
    SELECT
        t_packing_id,
        COUNT(*) AS worker_cnt
    FROM t_packing_worker
    GROUP BY t_packing_id
)
SELECT
    o.ordersheet_number,
    pn.production_number,

    o.production_quantity AS ordered_quantity,

    o.delivery_date_at AS delivery_date,

    SUM(COALESCE(q.qty, 0)) AS packed_quantity,

    SUM(
        TIMESTAMPDIFF(
            MINUTE,
            p.packing_start,
            p.packing_end
        )
    ) AS packing_minutes,

    SUM(
        TIMESTAMPDIFF(
            MINUTE,
            p.packing_start,
            p.packing_end
        ) * COALESCE(w.worker_cnt, 0)
    ) AS man_minutes,

    COUNT(*) AS packing_count

FROM t_packing p

LEFT JOIN m_ordersheet o
    ON p.m_ordersheet_id = o.id

LEFT JOIN m_production_numbers pn
    ON o.production_numbers_id = pn.id

LEFT JOIN packing_qty q
    ON p.id = q.packing_id

LEFT JOIN packing_worker w
    ON p.id = w.t_packing_id

WHERE p.packing_date >= '2026-11-01'
  AND p.packing_date <  '2026-12-01'

GROUP BY
    o.ordersheet_number,
    pn.production_number,
    o.production_quantity,
    o.delivery_date_at

ORDER BY
    o.ordersheet_number;
```

## 梱包実績一覧（packing_report.html）を作った（Claude、12/09）
- 上の SQL を画面に。トップの「📈 実績」に「梱包実績一覧」。期間（〜日）を選んで OS ごとに集計。今月・先月・今年度のボタン、OS・品番の絞り込み、見出しで並べ替え、CSV。
- 列：OS・品番・受注数・納期・梱包数・梱包時間(分)・人・分・本/人・時・梱包回数・梱包日・確認。上に合計のカード。
- 時間がおかしい梱包（終了が開始より前、または 600 分より長い）は、梱包時間・人・分に入れない（梱包数・回数には入れる）。上に件数と一覧（開くと見える）。手元の DB では全体で 終了＜開始 60件、600分超 10件。8:00〜16:20 の 1日がかり（500分）はふつうにあるので 600分で区切った。
- 作業者なしの梱包は人・分 0 で、件数を上に出す。本/人・時 は、時間が正しく作業者もいる梱包だけで計算。
- PHP：php/report_php/get_packing_summary.php（梱包数の合計は元の SQL と一致：9月 38,005本・334回）

## カテゴリ別良品実績に Excel 出力（Claude、12/10）
- category_good_report.html の上のボタンに「📊 Excel出力」。1ファイルに 2シート（良品重量(t)・良品長さ(m)）。いま表示している形のまま（カテゴリ1/2、年度平均か月別か）。
- 数字は数値のセル（重量は小数2桁、長さは整数、桁区切り）。0 は空欄（画面と同じ）。CSV ボタンはそのまま残した。
- Excel は lib/xlsx.js（社内に置いてあるもの）を使う。

## 品番別良品実績に 良品長さ と 保有型数（Claude、12/10）
- pn_good_report.html の上に切り替え「✅ 良品重量（kg）／📏 良品長さ（m）」。長さはカテゴリ別と同じ計算（良品本数 × 1本の長さ）。CSV は表示中のほう。
- 品番の右に「保有型数」の列：m_dies でその品番の型のうち is_disable = 1 でないものの数（型選びの画面と同じ条件）。廃棄（die_lifecycle_status 8）はいまは全部 NULL なので見ていない。
- PHP：get_pn_good_monthly.php に length と dies を足した。合計はカテゴリ別と一致（21年度 月平均 36,167kg）。

## TODO：本番の ex0.20 と ex0.20-review を一つにする（12/14）
- 本番サーバーに ex0.20 と ex0.20-review の 2 つがあって、どっちを見ているか間違えやすい（12/14、pull したのに反映されないと思ったら review 側を見ていた）。
- いつか一つにまとめる。まとめる前に確かめること：review 側は誰が何に使っているか（Hiệu さんの確認用？）、どのブランチを pull しているか、DB は同じか。

## 型別の押出長さ・押出回数の実績 SQL（Claude、12/15、12/16 に押出長さを窒化と同じ計算に変えた）
- 期間は先頭の @from（この日から）・@to（この日の前日まで）で変える。下の例は 2026 年 4 月〜11 月。
- 押出回数 ＝ 押出（t_press）の件数。ビレット本数 ＝ actual_billet_quantities の合計。
- **押出長さ（km）は窒化処理の距離（php/DieMaitenance/SelNitriding.php）と同じ計算**：
  ビレットの重さ（π ×（ビレット径 inch × 25.4 ÷ 2）² × ビレット長さ × 2.70 × ビレット本数）÷ 単重（kg/m）÷ 穴数。
  型を通ったアルミ全部（ディスカード・切り捨て・スクラップ・NG も入る）。
  - π も SelNitriding.php と同じ 3.141459 にした（本当は 3.14159…。差は 0.004% だが、PI() にすると小数 2 桁目が窒化の画面とずれることがある）。
  - 窒化の画面と違うところ：窒化の画面は「最後の窒化の次の日から」、この SQL は @from〜@to の期間。
  - 穴数 m_dies.hole が NULL か 0 の型は 1 穴として計算し、「穴数」の列は空のまま（窒化の画面では 0 km になる）。単重が無い品番の型は押出長さが空。
- 製品長さ（m）＝ 時効ラックの本数 × 1本の長さ（NG 込み、穴数で割らない）。良品長さ（m）＝ NG を引いた本数 × 1本の長さ（カテゴリ別・品番別の良品実績と同じ）。1本の長さ ＝ 実測の長さ first_actual_length（mm）、無ければ品番の製品長 × 1000。
  - 製品長さ ÷ 穴数 は、押出長さより 1〜3 割短い（12/16、手元 4〜11 月で確認。例 DM106-V01B 押出長さ 29.28 km、製品長さ 25.62 km）。
- 型は使えない印（is_disable = 1）の付いていないものを全部出す（期間中に押出の無い型は 0 回）。0 回の型が要らなければ、最後の ORDER BY の前に `HAVING 押出回数 > 0` を足す。

```sql
SET @from = '2026-04-01';
SET @to   = '2026-12-01';

SELECT
    d.die_number                                   AS 型番号,
    pn.production_number                           AS 品番,
    NULLIF(d.hole, 0)                              AS 穴数,
    COUNT(x.press_id)                              AS 押出回数,
    IFNULL(SUM(x.billet_qty), 0)                   AS ビレット本数,
    ROUND(IFNULL(SUM(x.billet_kg), 0) / pn.specific_weight / IFNULL(NULLIF(d.hole, 0), 1) / 1000, 2) AS 押出長さ_km,
    IFNULL(SUM(x.work_qty), 0)                     AS 押出本数,
    IFNULL(SUM(x.ng_qty), 0)                       AS NG本数,
    ROUND(IFNULL(SUM(x.work_qty * x.len_mm), 0) / 1000, 1)                AS 製品長さ_m,
    ROUND(IFNULL(SUM((x.work_qty - x.ng_qty) * x.len_mm), 0) / 1000, 1)   AS 良品長さ_m,
    MIN(x.press_date_at)                           AS 最初の押出日,
    MAX(x.press_date_at)                           AS 最後の押出日
FROM m_dies d
LEFT JOIN m_production_numbers pn ON pn.id = d.production_number_id
LEFT JOIN (
    SELECT
        p.id                                       AS press_id,
        p.dies_id,
        p.press_date_at,
        IFNULL(p.actual_billet_quantities, 0)      AS billet_qty,
        -- ビレットの重さ（kg）：窒化処理の距離と同じ（π 3.141459、径 inch → mm、長さ mm、比重 2.70）
        3.141459 * POWER(p.billet_size * 25.4 / 2, 2) * p.billet_length * 0.001 * 2.70
            * IFNULL(p.actual_billet_quantities, 0) / 1000 AS billet_kg,
        IFNULL(r.work_qty, 0)                      AS work_qty,
        IFNULL(q.ng_qty, 0)                        AS ng_qty,
        COALESCE(p.first_actual_length, mpn.production_length * 1000, 0) AS len_mm
    FROM t_press p
    LEFT JOIN m_dies md ON md.id = p.dies_id
    LEFT JOIN m_production_numbers mpn ON mpn.id = md.production_number_id
    LEFT JOIN (
        SELECT t_press_id, SUM(work_quantity) AS work_qty
        FROM t_using_aging_rack
        GROUP BY t_press_id
    ) r ON r.t_press_id = p.id
    LEFT JOIN (
        SELECT ur.t_press_id, SUM(pq.ng_quantities) AS ng_qty
        FROM t_using_aging_rack ur
        JOIN t_press_quality pq ON pq.using_aging_rack_id = ur.id
        GROUP BY ur.t_press_id
    ) q ON q.t_press_id = p.id
    WHERE p.press_date_at >= @from
      AND p.press_date_at <  @to
      AND p.billet_size > 0
) x ON x.dies_id = d.id
WHERE IFNULL(d.is_disable, 0) = 0
GROUP BY d.id, d.die_number, pn.production_number, pn.specific_weight, d.hole
ORDER BY 押出長さ_km DESC, d.die_number;
```

## 型検進捗管理に「投入ビレット本数」の列（Claude、12/15）
- die_handover_progress.html の「切替業連 No.」の右。その型でこれまでに押出したビレットの本数（t_press.actual_billet_quantities の合計、期間なし・全部）。0 本は空欄。並べ替えでき、CSV にも入る。
- PHP：die_handover_progress_php/get_list.php に billet_total を足した（数字で並ぶように int にして返す）。

## 金型コンディション管理にカテゴリ1ごとの表示（Claude、12/15）
- die_condition_manage.html の上に切り替え「型番の頭で／カテゴリ1ごと（全部の型）」。カテゴリ1ごとは、品番のカテゴリ1 → カテゴリ2 → 型番（ハイフンの前）の順に開く。全部の型（手元 1,373 型）。品番の無い型・カテゴリの無い品番は最後に「（未分類）」。各カテゴリの見出しに過去 3 年の良品量。選んだ表示はブラウザが覚える。
- PHP：get_list.php に ?all=1（型番の頭で絞らない）とカテゴリ1・2 の名前を足した。
- ついでに直したもの：
  - 時効ラックに押出の番号（t_press_id）が空の行があると、一時テーブルの PRIMARY KEY に NULL が入って 500 エラーになっていた（手元で 33 行）。空の行は飛ばすようにした。
  - コンディションを変えたとき、表の「現在のコンディション」の表示が変わらず、金型移管日の欄を書き換えていた（列の位置違い）。id の比べ方も合っていなかった。両方直した。

## 金型登録：到着日・棚番が空でも更新・新規追加できるように（Claude、12/15）
- die_register.html のボタンが押せる条件から到着日を外した（棚番は元から条件に入っていない）。到着日の「*」も外した。
- 押せる条件：型番 3 文字以上・直径・Bolster・穴数 1〜6・品番を選んである。
- 到着日が空なら arrival_at は NULL で保存（UpdateDataV2.php / InsDieV2.php は元から空 → NULL に対応）。新規追加は到着日に今日が最初から入っている。

## 金型コンディションに「使用不可」（Claude、12/15）
- 決めたこと：is_disable は使わない。コンディションの値として足すだけ（型選びの画面には今までどおり出る）。
- 本番：先に documents/2026-12-15_die_condition_unusable.sql（m_die_conditions に 4 = Unusable）、その後 git pull。
- die_condition_manage.html のプルダウンに「使用不可」（バッジは赤）。他の画面（型検進捗一覧・金型不具合一覧・不具合進捗・金型ウォッチ）は DB の名前「Unusable」を赤のバッジで出す。
- 気をつけること：診断の承認で「修理が要る」になると、コンディションは Trial（1）に自動で変わる（approve_diagnosis.php）。使用不可の型でも同じ。使用不可のときは診断承認での昇格（1→2→3）はしない。

## 品番別良品実績：良品長さ → 良品本数（Claude、12/22）
- pn_good_report.html の切り替えを「✅ 良品重量（kg）／🔢 良品本数」に。良品本数 ＝ 時効ラックの本数 − NG（品番ごと・月ごと）。年度平均の列は月平均の本数。
- get_pn_good_monthly.php は length（m）をやめて count（本）を返す。

## 金型コンディション管理：今年の良品量も出す（Claude、12/25）
- グループの見出しの良品量が「去年〜3 年前」だけで、今年（2026）が出ていなかった。get_list.php の年に今年を足して「2026年(今年):… / 2025年:… / 2024年:… / 2023年:…」にした。
- 年は暦年（1〜12 月）。今年は 1/1〜今日まで。トライ（pressing_type_id = 1）は入れない（元の計算のまま）。
