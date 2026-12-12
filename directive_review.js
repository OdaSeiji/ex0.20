// Directive review uses the same linked production records for the table and the trend.
const purposes = [
  ["Mục đích thay đổi *", "変更目的 *"],
  ["Tăng năng suất", "生産性向上"],
  ["Cải thiện kích thước", "寸法改善"],
  ["Cải thiện ngoại quan", "外観改善"],
  ["Tăng tỷ lệ thu hồi", "歩留まり向上"],
  ["Sau sửa khuôn", "修正後確認"],
  ["Xác nhận khuôn dự bị", "予備型確認"],
  ["Giữ điều kiện đã duyệt", "承認条件維持"],
];
let reviewSource = "",
  savedReason = "",
  versions = [],
  versionToken = 0,
  refToken = 0;
function element(tag, text, cls) {
  const e = document.createElement(tag);
  if (text != null) e.textContent = text;
  if (cls) e.className = cls;
  return e;
}
function button(label, run) {
  const b = element("button", label);
  b.type = "button";
  b.onclick = run;
  return b;
}
function invalidateReview() {
  byId("reviewed").checked = false;
}
function initReview() {
  byId("formCard").addEventListener(
    "input",
    (e) => {
      if (
        !["reviewed", "fNote", "fIncharge"].includes(e.target.id) &&
        e.target.matches("input,textarea,select")
      )
        invalidateReview();
    },
    true,
  );
  for (const id of ["purpose", "reviewed"])
    byId(id).onchange = checkAllComplete;
  byId("refDialog").onclose = () => {
    refToken++;
  };
}
function localizeReview() {
  const p = byId("purpose"),
    v = p.value;
  p.replaceChildren(
    ...purposes.map(
      (pair, i) => new Option(queueText(...pair), i ? "0" + i : ""),
    ),
  );
  p.value = v;
  byId("reviewLabel").textContent = queueText(
    "Đã kiểm tra điều kiện đùn và chất lượng",
    "押出条件・品質確認済",
  );
  byId("fNote").placeholder = queueText(
    "Ghi hành động cụ thể hoặc lý do chưa thể cải tiến và đối sách.",
    "改善内容または理由と対策を記入",
  );
  drawVersions();
}
function validAction(s) {
  return (
    [...s.trim()].length >= 3 &&
    /[\p{L}\p{N}]/u.test(s) &&
    !/^\[(?:REF|RAM-|ACT-)/m.test(s)
  );
}
function loadReview(row) {
  const note = row?.previous_press_note || "";
  byId("purpose").value = note.match(/^\[ACT-(0[1-7])\]/)?.[1] || "";
  savedReason = note.match(/^\[RAM-0[123]\].*$/m)?.[0] || "";
  reviewSource = note.match(/^\[REF\] (.*)$/m)?.[1] || "";
  byId("sourceLabel").textContent = reviewSource;
  invalidateReview();
  document
    .querySelectorAll(".from-ref")
    .forEach((e) => e.classList.remove("from-ref"));
  return stripRamReason(note.replace(/^\[(ACT-0[1-7]|REF)\].*$/gm, ""));
}
function reviewNote() {
  const code = byId("purpose").value;
  return [
    "[ACT-" + code + "] " + purposes[Number(code)][0],
    reviewSource ? "[REF] " + reviewSource : "",
    currentExisting && !ramWasEdited() ? savedReason : "",
    ramNote(),
  ]
    .filter(Boolean)
    .join("\n");
}
function measure(r, rows) {
  const unique = [
    ...new Map(
      rows
        .filter((x) => String(x.press_directive_id) === String(r.id))
        .map((x) => [String(x.id), x]),
    ).values(),
  ];
  const sum = (list, k) => list.reduce((a, x) => a + (Number(x[k]) || 0), 0);
  const valid = unique.filter(
    (x) => x.productivity_net_seconds > 0 && x.productivity_weight_kg > 0,
  );
  const sec = sum(valid, "productivity_net_seconds"),
    kg = sum(valid, "productivity_weight_kg");
  const complete =
    unique.length > 0 &&
    unique.every(
      (x) =>
        x.total_ng != null &&
        String(x.total_ng).trim() !== "" &&
        Number.isFinite(Number(x.total_ng)) &&
        x.work_quantity > 0,
    );
  const work = sum(unique, "work_quantity"),
    good = work - sum(unique, "total_ng") + sum(unique, "code_401");
  const codes = [
    ...Array.from({ length: 24 }, (_, i) => 301 + i),
    351,
    401,
  ].filter((c) => sum(unique, "code_" + c) > 0);
  const defects = codes
    .map((c) => c + ": " + sum(unique, "code_" + c))
    .join(" / ");
  const notes = [
    ...new Set(
      unique.map((x) => String(x.quality_note ?? "").trim()).filter(Boolean),
    ),
  ].join(" | ");
  const day = unique
    .map((x) => normalizedPressDate(x.prs_d))
    .sort()
    .pop();
  const billets = sum(valid, "actual_billet_quantities");
  return {
    r,
    unique,
    day,
    sec,
    kg,
    complete,
    work,
    good,
    codes,
    defects,
    notes,
    ton: sec ? (kg * 3.6) / sec : null,
    mins:
      sec && valid.every((x) => x.actual_billet_quantities > 0)
        ? sec / 60 / billets
        : null,
    ok: complete ? (good / work) * 100 : null,
    ram:
      [
        ...new Set(unique.map((x) => x.actual_ram_speed).filter((v) => v > 0)),
      ].join("/") || "—",
  };
}
function beforePlan(rows, actual, date) {
  const linked = new Map();
  for (const x of actual) {
    const k = String(x.press_directive_id);
    if (!linked.has(k)) linked.set(k, []);
    linked.get(k).push(x);
  }
  return rows
    .filter((r) => normalizedPressDate(r.plan_date_at) < date)
    .map((r) => measure(r, linked.get(String(r.id)) || []))
    .filter((x) => !x.unique.length || (x.day && x.day < date))
    .sort(
      (a, b) =>
        (b.day || b.r.plan_date_at).localeCompare(a.day || a.r.plan_date_at) ||
        b.r.id - a.r.id,
    );
}
function signed(n) {
  return (n > 0 ? "+" : "") + n.toFixed(1);
}
let trendCache = {};
function renderTrend(el, add) {
  const t = queueText,
    watch = byId("qualityWatch"),
    date = byId("fPlanDate").value;
  if (
    actualStatus !== "ready" ||
    String(actualDieId) !== String(selectedDie.id)
  ) {
    watch.textContent =
      actualStatus === "error"
        ? t(
            "Không tải được báo cáo. Kiểm tra thủ công.",
            "実績取得エラー。手動確認してください。",
          )
        : t("Đang tải báo cáo…", "実績取得中…");
    return;
  }
  if (
    trendCache.h !== historyRows ||
    trendCache.a !== actualRows ||
    trendCache.date !== date
  ) {
    trendCache = {
      h: historyRows,
      a: actualRows,
      date,
      list: beforePlan(historyRows, actualRows, date),
    };
  }
  const list = trendCache.list,
    runs = list.filter((x) => x.unique.length);
  const [a, b, c] = runs.filter((x) => x.ton != null);
  const warnings = [];
  if (list.length && list[0].ton == null)
    warnings.push(
      list[0].r.plan_date_at + t(" · Chờ số liệu năng suất", " · 実績待ち"),
    );
  const chip = element("span", null, "prior-productivity");
  chip.append(
    element("small", t("TON/H LẦN TRƯỚC", "前回 TON/H")),
    element("strong", a ? a.ton.toFixed(2) : "—"),
  );
  el.append(chip);
  if (a) {
    el.append(element("span", a.day + " · M" + a.r.press_machine));
    add(
      t("So với", "前々回") + " " + (b?.day || ""),
      b ? b.ton.toFixed(2) : "—",
    );
    if (b) {
      const delta = (a.ton / b.ton - 1) * 100;
      el.append(
        element(
          "b",
          signed(delta) + "%",
          delta > 0 ? "gain" : delta < 0 ? "loss" : "",
        ),
      );
    }
    add("OK", a.ok == null ? "—" : a.ok.toFixed(0) + "%");
    if (a.ok != null && b?.ok != null)
      el.append(
        element(
          "b",
          signed(a.ok - b.ok) + t(" đ%", " pt"),
          a.ok > b.ok ? "gain" : a.ok < b.ok ? "loss" : "",
        ),
      );
    add(t("Ram TT", "実速度"), (b?.ram || "—") + " → " + a.ram);
    add(
      t("Phút/billet", "分/本"),
      [b, a].map((x) => x?.mins?.toFixed(2) ?? "—").join(" → "),
    );
    for (const [key, id, label] of [
      ["press_machine", "fMachine", t("máy", "号機")],
      ["pressing_type_id", "fPressingType", t("loại đùn", "種別")],
      ["billet_size", "fBilletSize", "billet"],
    ]) {
      if ([a, b].some((x) => x && String(x.r[key]) !== byId(id).value))
        warnings.push(t("Khác ", "相違 ") + label);
    }
    if (
      [a, b].some(
        (x) =>
          x &&
          x.r.variant_production_number !== selectedVariant.production_number,
      )
    )
      warnings.push(t("Khác hoặc thiếu mã SP", "品番相違・未登録"));
    if (c && a.ton < b.ton && b.ton < c.ton)
      warnings.push(t("Ton/h giảm 2 lần liên tiếp", "生産性が2回連続低下"));
  }
  if (a?.r.previous_press_note?.startsWith("[ACT-")) {
    const details = element("details"),
      summary = element(
        "summary",
        t("Đánh giá hành động ngày ", "改善確認 ") + a.r.plan_date_at,
      );
    const result = b
      ? t("Biến động năng suất ", "生産性変化 ") +
        signed((a.ton / b.ton - 1) * 100) +
        "%" +
        (a.ok != null && b.ok != null
          ? " · OK " + signed(a.ok - b.ok) + " pt"
          : " · OK —")
      : t("Chưa có mốc so sánh", "比較対象なし");
    details.append(
      summary,
      element("div", a.r.previous_press_note),
      element("b", result),
    );
    watch.append(details);
  }
  const recent = runs.slice(0, 3);
  if (recent.length === 3) {
    const recurring = recent[0].codes.filter(
      (k) => k !== 401 && recent.every((x) => x.codes.includes(k)),
    );
    if (recurring.length)
      warnings.push(
        t("Lỗi 3 lần liên tiếp ", "3回連続不良 ") + recurring.join(", "),
      );
  }
  for (const x of recent) {
    const flags = [
      x.unique.some((o) => !o.dcd) ? t("Thiếu ngày DIM", "寸法日なし") : "",
      x.unique.some((o) => !o.ett)
        ? t("Thiếu ngày Etching", "エッチング日なし")
        : "",
      x.defects,
      x.notes,
      !x.complete ? t("Thiếu kết quả QC", "品質未確認") : "",
    ].filter(Boolean);
    if (flags.length) warnings.push(x.day + " · " + flags.join(" · "));
  }
  if (warnings.length) watch.prepend(element("div", warnings.join("   |   ")));
}
function familyOf(code) {
  return code.replace(/-V\d+[A-Z]*$/i, "");
}
async function getRows(path) {
  const res = await fetch("./php/" + path);
  if (!res.ok) throw Error("HTTP " + res.status);
  const rows = await res.json();
  if (!Array.isArray(rows)) throw Error("Data");
  return rows;
}
async function findVersions(die) {
  const token = ++versionToken,
    base = familyOf(die.die_number);
  versions = [die];
  drawVersions();
  try {
    const opts = await getRows(
      "press_directive/get_dies.php?q=" + encodeURIComponent(base + "-V"),
    );
    if (token !== versionToken) return;
    versions.push(
      ...opts.filter(
        (d) =>
          familyOf(d.die_number) === base && String(d.id) !== String(die.id),
      ),
    );
    versions.sort((x, y) =>
      x.die_number.localeCompare(y.die_number, undefined, { numeric: true }),
    );
    drawVersions();
  } catch {
    if (token === versionToken)
      byId("refBar").append(queueText("Lỗi tải phiên bản", "型一覧の取得失敗"));
  }
}
function drawVersions() {
  const bar = byId("refBar");
  bar.replaceChildren();
  if (!selectedDie) return;
  const t = queueText;
  bar.append(
    element("b", t("Tham chiếu", "条件参照")),
    button(t("Tất cả", "全型"), () => browse(versions)),
  );
  for (const die of versions) {
    const b = button(
      die.die_number.slice(familyOf(die.die_number).length + 1) ||
        die.die_number,
      () => browse([die]),
    );
    b.title = die.die_number;
    if (String(die.id) === String(selectedDie.id)) b.className = "chosen";
    bar.append(b);
  }
  bar.append(button(t("Tìm khuôn khác…", "他型検索…"), searchReference));
}
function dialogStart(title) {
  const dlg = byId("refDialog");
  if (!dlg.open) dlg.showModal();
  byId("refHead").replaceChildren(
    element(
      "b",
      title +
        "   ·   " +
        queueText("Đang tạo ", "対象 ") +
        selectedDie.die_number,
    ),
    button(queueText("Đóng", "閉じる"), () => dlg.close()),
  );
  byId("refList").replaceChildren();
  byId("refCompare").replaceChildren();
  return ++refToken;
}
function searchReference() {
  dialogStart(queueText("Tìm khuôn khác", "他型検索"));
  const input = element("input"),
    list = element("div");
  input.placeholder = "MGPL32-V01";
  input.maxLength = 80;
  async function search() {
    const q = input.value.trim();
    if (!q) return;
    const token = ++refToken;
    list.replaceChildren();
    try {
      const results = await getRows(
        "press_directive/get_dies.php?q=" + encodeURIComponent(q),
      );
      if (token !== refToken) return;
      if (!results.length)
        list.textContent = queueText("Không tìm thấy", "該当なし");
      for (const d of results)
        list.append(button(d.die_number, () => browse([d])));
    } catch {
      list.textContent = queueText("Không tải được khuôn", "取得失敗");
    }
  }
  input.onkeydown = (e) => {
    if (e.key === "Enter") search();
  };
  byId("refList").append(input, button(queueText("Tìm", "検索"), search), list);
  input.focus();
}
function table(parent, headers) {
  const tab = element("table"),
    tr = tab.createTHead().insertRow();
  headers.forEach((h) => tr.append(element("th", h)));
  parent.append(tab);
  return tab.createTBody();
}
function line(body, items) {
  const tr = body.insertRow();
  items.forEach((x) => {
    const cell = tr.insertCell();
    if (x instanceof Node) cell.append(x);
    else cell.textContent = x ?? "—";
  });
  return tr;
}
async function browse(dies) {
  if (saving || queueBusy) return;
  const t = queueText,
    token = dialogStart(t("Lịch sử tham chiếu", "参照履歴")),
    root = byId("refList");
  const filter = element("select"),
    same = element("input"),
    label = element("label"),
    status = element("span"),
    grid = element("div");
  same.type = "checkbox";
  label.append(same, t(" Cùng máy", " 同一号機"));
  for (const text of [
    t("Gần nhất", "最新"),
    t(
      "Ton/h cao nhất · OK 100%, có ngày DIM/Etching, không ghi chú QC",
      "最高生産性 · 良品100%・寸法/エッチング日あり・品質メモなし",
    ),
    t("Tỷ lệ OK cao nhất", "最高良品率"),
  ])
    filter.add(new Option(text));
  root.append(
    filter,
    label,
    status,
    element(
      "p",
      t(
        "Tối đa 100 phiếu và 400 báo cáo mỗi khuôn trước ngày kế hoạch. OK% không thay thế xác nhận chất lượng.",
        "計画日前の各型の指示書100件・実績400件まで。良品率とは別に品質確認が必要です。",
      ),
    ),
    grid,
  );
  const date = byId("fPlanDate").value,
    groups = [];
  function draw() {
    grid.replaceChildren();
    byId("refCompare").replaceChildren();
    const summary = table(grid, [
      t("Khuôn", "金型"),
      t("Lượt có Ton/h", "実績数"),
      t("TB t/h", "平均 t/h"),
      t("Max t/h", "最高 t/h"),
      "OK%",
    ]);
    const rows = [];
    for (const g of groups) {
      const items = g.items.filter(
        (x) =>
          !same.checked || String(x.r.press_machine) === byId("fMachine").value,
      );
      const measured = items.filter((x) => x.ton != null),
        sum = (k) => measured.reduce((s, x) => s + x[k], 0);
      line(summary, [
        g.die.die_number,
        measured.length,
        measured.length ? ((sum("kg") * 3.6) / sum("sec")).toFixed(2) : "—",
        measured.length
          ? Math.max(...measured.map((x) => x.ton)).toFixed(2)
          : "—",
        measured.length && measured.every((x) => x.complete)
          ? ((sum("good") / sum("work")) * 100).toFixed(1) + "%"
          : "—",
      ]);
      rows.push(...items.map((x) => ({ ...x, die: g.die })));
    }
    const body = table(grid, [
      t("Ngày KH", "計画日"),
      t("Khuôn", "金型"),
      t("Mã SP", "品番"),
      t("Máy", "号機"),
      t("Loại đùn", "種別"),
      "Ram CT / TT",
      "t/h",
      "OK%",
      t("Lỗi và ghi chú", "不良・メモ"),
      "",
    ]);
    const mode = filter.selectedIndex;
    const show = rows.filter((x) =>
      mode === 1
        ? x.ok === 100 &&
          !x.notes &&
          x.ton != null &&
          x.unique.every((o) => o.dcd && o.ett)
        : mode === 2
          ? x.ok != null
          : true,
    );
    show.sort(
      (a, b) =>
        (mode === 1 ? b.ton - a.ton : mode === 2 ? b.ok - a.ok : 0) ||
        (b.day || b.r.plan_date_at).localeCompare(a.day || a.r.plan_date_at),
    );
    if (!show.length) line(body, [t("Chưa có dữ liệu", "データなし")]);
    for (const x of show) {
      const r = x.r;
      line(body, [
        r.plan_date_at,
        x.die.die_number,
        r.variant_production_number,
        r.press_machine,
        dict[currentLang()]["pt_" + r.pressing_type_id] || r.pressing_type_id,
        r.ram_speed + " / " + x.ram,
        x.ton?.toFixed(2),
        x.ok == null ? "—" : x.ok.toFixed(1) + "%",
        [x.defects, x.notes].filter(Boolean).join(" · "),
        button(t("So sánh", "比較"), () => openComparison(x.die, r)),
      ]);
    }
  }
  let index = 0,
    errors = [];
  async function worker() {
    while (index < dies.length && token === refToken) {
      const die = dies[index++];
      try {
        const [h, a] = await Promise.all([
          getRows(
            "press_directive/get_directive_history.php?dies_id=" +
              Number(die.id),
          ),
          getRows(
            "quality_summary/get_summary.php?exact=1&die_number=" +
              encodeURIComponent(die.die_number),
          ),
        ]);
        groups.push({
          die,
          items: beforePlan(
            h,
            a.filter((x) => x.die_number === die.die_number),
            date,
          ),
        });
      } catch {
        errors.push(die.die_number);
      }
      status.textContent =
        " " + (groups.length + errors.length) + " / " + dies.length;
    }
  }
  await Promise.all([worker(), worker()]);
  if (token !== refToken) return;
  if (errors.length)
    status.textContent += t(" · Lỗi tải ", " · 取得失敗 ") + errors.join(", ");
  groups.sort((a, b) => a.die.die_number.localeCompare(b.die.die_number));
  filter.onchange = same.onchange = draw;
  draw();
}
const copyFields = {
  fRamSpeed: "ram_speed",
  fBilletSize: "billet_size",
  fBilletLength: "billet_length",
  fBilletTemp: "billet_temperature",
  fBilletTaper: "billet_taper_heating",
  fDiscardThickness: "discard_thickness",
  fDieTemp: "die_temperature",
  fDieHeatTime: "die_heating_time",
  fStretchRatio: "stretch_ratio",
  fCooling: "cooling_type",
  fSubInitial: "sub_initial",
  fInitial: "initial",
};
function openComparison(die, r) {
  const t = queueText,
    dlg = byId("refDialog");
  if (!dlg.open) dialogStart(t("So sánh", "比較"));
  const box = byId("refCompare"),
    source = die.die_number + " · " + r.plan_date_at + " #" + r.id;
  const canApply =
    !!(activePlan || currentExisting) &&
    normalizedPressDate(r.plan_date_at) < byId("fPlanDate").value;
  const caution = [];
  if (String(die.id) !== String(selectedDie.id))
    caution.push(t("khác khuôn", "他型"));
  if (String(r.press_machine) !== byId("fMachine").value)
    caution.push(t("khác máy", "号機相違"));
  if (String(r.pressing_type_id) !== byId("fPressingType").value)
    caution.push(t("khác loại đùn", "種別相違"));
  if (
    !r.variant_production_number ||
    r.variant_production_number !== selectedVariant?.production_number
  )
    caution.push(t("khác hoặc thiếu mã SP", "品番相違・不明"));
  if (String(r.billet_size) !== byId("fBilletSize").value)
    caution.push(t("khác billet", "ビレット相違"));
  box.replaceChildren(
    element("h3", source + " → " + selectedDie.die_number),
    element(
      "p",
      canApply
        ? t("Kiểm tra tiêu chuẩn trước khi áp dụng. ", "適用前に基準を確認。") +
            caution.join(" · ")
        : t(
            "Chỉ xem. Chọn kế hoạch và nguồn trước ngày kế hoạch.",
            "参照のみ。計画と過去の条件を選択。",
          ),
      "warn",
    ),
  );
  const body = table(box, [
      t("Thông số", "項目"),
      t("Hiện tại", "現在"),
      t("Tham chiếu", "参照"),
      t("Chọn", "選択"),
    ]),
    choices = [];
  for (const [id, k] of Object.entries(copyFields)) {
    const field = byId(id),
      v = String(r[k] ?? ""),
      check = element("input"),
      diff = field.value !== v;
    const display = (s) =>
      field.options
        ? Array.from(field.options).find((o) => o.value === s)?.textContent ||
          "—"
        : s || "—";
    const locked =
      id === "fBilletLength" && Number(activePlan?.billet_length) > 0;
    check.type = "checkbox";
    check.disabled =
      !canApply ||
      locked ||
      !validators[id](v) ||
      (!!field.options &&
        !Array.from(field.options).some((o) => o.value === v && !o.disabled));
    const name = fieldGroup(id).querySelector(".fi-label").textContent.trim();
    check.setAttribute("aria-label", name);
    const tr = line(body, [
      name,
      display(field.value),
      display(v),
      check.disabled ? (locked ? t("Theo KH", "計画固定") : "—") : check,
    ]);
    if (diff) tr.className = "different";
    choices.push({ field, v, check, diff });
  }
  const apply = button(t("Áp dụng đã chọn", "選択を適用"), () => {
    if (saving || queueBusy || !canApply) return;
    const chosen = choices.filter((x) => x.check.checked && !x.check.disabled);
    if (!chosen.length) return;
    if (
      caution.length &&
      !confirm(
        t("Đã kiểm tra tính tương thích? ", "互換性を確認しましたか？ ") +
          caution.join(", "),
      )
    )
      return;
    for (const x of chosen) {
      x.field.value = x.v;
      x.field.classList.add("from-ref");
    }
    reviewSource = [
      ...new Set([...reviewSource.split(" | ").filter(Boolean), source]),
    ].join(" | ");
    byId("sourceLabel").textContent = reviewSource;
    byId("ramReason").value = "";
    invalidateReview();
    recalcWorkLength();
    checkAllComplete();
    dlg.close();
  });
  apply.className = "chosen";
  apply.disabled = true;
  function refresh() {
    apply.disabled = !choices.some((x) => x.check.checked && !x.check.disabled);
  }
  box.onchange = refresh;
  function select(mode) {
    choices.forEach(
      (x) =>
        (x.check.checked =
          !x.check.disabled && (mode === 1 || (mode === 2 && x.diff))),
    );
    refresh();
  }
  box.append(
    button(t("Chọn tất cả", "全選択"), () => select(1)),
    button(t("Chỉ khác biệt", "差分選択"), () => select(2)),
    button(t("Bỏ chọn", "解除"), () => select(0)),
    apply,
  );
  box.scrollIntoView({ block: "nearest" });
}
