// Productivity controls; invoked by the existing daily-report form.
let ppKey='',ppRef=null,ppState='idle',ppSerial=0,ppBusy=false,ppDirectiveSerial=0,ppDirectivePending=false;
const ppTr=(ja,vi)=>currentLang==='vi'?vi:ja;
function ppSeconds(t){let s=String(t??'').trim();if(/^\d{4}$/.test(s))s=s.slice(0,2)+':'+s.slice(2);const m=/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/.exec(s);return m?+m[1]*3600+ +m[2]*60+ +(m[3]||0):NaN;}
function ppReset(){ppKey='';ppRef=null;ppState='idle';ppSerial++;ppDirectiveSerial++;ppDirectivePending=false;ppRestoreReason('');document.querySelector('.layout').inert=false;}
function ppSetReference(p){
 const key=JSON.stringify([p.dies_id,p.press_directive_id,p.billet_size,p.press_date_at,p.press_start_at,editingPressId]);
 if(key===ppKey)return;ppKey=key;ppRef=null;ppState='loading';const serial=++ppSerial;
 fetch('./php/press_daily_report/get_cycle_reference.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({press:p,id:editingPressId||0})})
 .then(async r=>{const d=await r.json();if(!r.ok||!d.success)throw Error(d.error||'reference');return d.reference;})
 .then(r=>{if(serial!==ppSerial)return;ppRef=r;ppState='ready';checkAllRequiredFields();})
 .catch(()=>{if(serial!==ppSerial)return;ppState='error';checkAllRequiredFields();});
}

// Workpiece ranges are inclusive; never infer a total number of bars from billets.
function ppRangeStamp(day,time){
 const d=String(day??''),sec=ppSeconds(time);
 if(!/^\d{4}-\d{2}-\d{2}$/.test(d)||!Number.isFinite(sec))return NaN;
 const ms=Date.parse(d+'T00:00:00Z');
 if(!Number.isFinite(ms)||new Date(ms).toISOString().slice(0,10)!==d)return NaN;
 return ms/1000+sec;
}
function ppRangeReport(p,pull,cut){
 const errors=[],warnings=[];
 const start=ppRangeStamp(p.press_date_at,p.press_start_at);
 const rangeText=(a,b)=>a===b?String(a):a+'–'+b;
 function normalize(rows,name){
  const result=[];
  for(const r of rows){
   const lo=Number(r.no1),hi=Number(r.no2),a=ppRangeStamp(r.date,r.start),b=ppRangeStamp(r.date,r.end);
   if(!Number.isInteger(lo)||!Number.isInteger(hi)||lo<1||hi<lo||hi>2147483647||!Number.isFinite(a)||!Number.isFinite(b)||a>=b){
    errors.push(name+ppTr('：本数または時刻が不正','：số cây hoặc thời gian không hợp lệ'));continue;
   }
   if(Number.isFinite(start)&&a<start)errors.push(name+' '+rangeText(lo,hi)+ppTr('：押出開始前','：trước thời điểm bắt đầu đùn'));
   result.push({lo,hi,a,b});
  }
  result.sort((a,b)=>a.lo-b.lo||a.hi-b.hi);
  let next=1;const gaps=[];
  for(const r of result){
   if(r.lo<next)errors.push(name+' '+rangeText(r.lo,r.hi)+ppTr('：本数重複','：trùng số cây'));
   if(r.lo>next)gaps.push(rangeText(next,r.lo-1));
   next=Math.max(next,r.hi+1);
  }
  if(gaps.length)warnings.push(name+ppTr('：未記録 ','：thiếu cây ')+gaps.join(', '));
  return result;
 }
 const pr=normalize(pull,ppTr('矯正','Kéo')),cr=normalize(cut,ppTr('切断','Cắt'));
 const unrecorded=[],wrongOrder=[];
 for(const c of cr){
  let next=c.lo;
  for(const r of pr){
   if(r.hi<c.lo||r.lo>c.hi)continue;
   const lo=Math.max(c.lo,r.lo),hi=Math.min(c.hi,r.hi);
   if(lo>next)unrecorded.push(rangeText(next,lo-1));
   if(c.a<r.b)wrongOrder.push(rangeText(lo,hi));
   next=Math.max(next,hi+1);
  }
  if(next<=c.hi)unrecorded.push(rangeText(next,c.hi));
 }
 if(wrongOrder.length)errors.push(ppTr('矯正完了前の切断：','Cắt trước khi kéo xong cây ')+wrongOrder.join(', '));
 if(unrecorded.length)warnings.push(ppTr('矯正記録未確認：','Chưa có bản ghi kéo của cây ')+unrecorded.join(', '));
 return {errors:[...new Set(errors)],warnings:[...new Set(warnings)]};
}
function ppMetrics(gross=0,stop=0,net=0,n=0){
 const set=(id,v)=>document.getElementById(id).textContent=v;
 const fmt=(v,d=1)=>v.toLocaleString(currentLang==='vi'?'vi-VN':'ja-JP',{minimumFractionDigits:d,maximumFractionDigits:d});
 const minute=ppTr(' 分',' phút');
 set('pp-gross-label',ppTr('総押出','Tổng TG'));set('pp-stop-label',ppTr('停止','Dừng'));set('pp-net-label',ppTr('正味押出','Đùn liên tục'));
 const valid=gross>0&&net>0&&n>0;
 set('pp-gross',valid?fmt(gross/60)+minute:'—');set('pp-stop',valid?fmt(stop/60)+minute:'—');set('pp-net',valid?fmt(net/60)+minute:'—');
 const pct=valid?net/gross*100:0;
 set('pp-share',valid?fmt(pct)+'%':'—');
 document.getElementById('pp-share-fill').style.width=pct+'%';
 set('pp-green-label',ppTr('連続押出','Đùn liên tục'));
 set('pp-yellow-label',ppTr('停止','Dừng máy'));
}

function ppRender(){
 const box=document.getElementById('pp-cycle');if(!box)return true;
 const msg=document.getElementById('pp-cycle-msg'),reason=document.getElementById('pp-reason'),wrap=document.getElementById('pp-reason-wrap');
 const p=collectPressData(null),a=ppSeconds(p.press_start_at),b=ppSeconds(p.press_finish_at),n=Number(p.actual_billet_quantities);
 const hasDirective=Number(p.press_directive_id)>0&&!ppDirectivePending;
 document.querySelector('.layout').inert=ppBusy||(!hasDirective&&!!editingPressId&&!ppDirectivePending);
 document.querySelector('#summary__table').inert=ppBusy;document.getElementById('cancel-edit__button').disabled=ppBusy;
 const set=(id,x)=>document.getElementById(id).textContent=x;
 set('pp-cycle-label',ppTr('ビレット1本当たりの押出時間（分）','Thời gian đùn 1 Billet (phút)'));set('pp-prev-label',ppTr('前回','Lần trước'));set('pp-now-label',ppTr('今回','Lần này'));set('pp-diff-label',ppTr('差','Chênh lệch'));set('pp-reason-label',ppTr('押出時間が長くなった理由（必須）','Lý do đùn lâu hơn (bắt buộc)'));

 set('pp-prev','—');set('pp-now','—');set('pp-diff','—');wrap.hidden=true;box.dataset.state='idle';box.dataset.trend='equal';box.dataset.explained='no';msg.textContent='';
 ppMetrics();
 const retry=document.getElementById('pp-retry');retry.hidden=true;retry.textContent=ppTr('再取得','Thử lại');
 if(!hasDirective){msg.textContent=ppTr('指示書を選択してください','Chọn phiếu đùn hợp lệ');return false;}
 if(![p.dies_id,p.press_machine_no,p.billet_size,p.billet_length,p.pressing_type_id].every(x=>Number(x)>0)||!p.press_date_at||!Number.isFinite(a)||!Number.isFinite(b)||b<=a||!Number.isInteger(n)||n<1||n>50){msg.textContent=ppTr('押出時間・ビレット数を入力してください','Nhập đủ thời gian và số Billet');return false;}
 const rows=collectTimeRows();let stop=0,ranges=[];
 for(const r of rows){const x=ppSeconds(r.time_start),y=ppSeconds(r.time_end),code=String(r.code);if(!STOP_CODES.some(c=>c[0]===code)||!Number.isFinite(x)||!Number.isFinite(y)||x<a||y>b||x>=y||ranges.some(([s,e])=>x<e&&y>s)){msg.textContent=ppTr('停止時間を確認してください','Kiểm tra mã dừng và thời gian dừng');box.dataset.state='bad';return false;}ranges.push([x,y]);stop+=y-x;}
 if(b-a-stop<=0){msg.textContent=ppTr('正味押出時間を確認してください','Thời gian đùn liên tục phải lớn hơn 0');return false;}
 const net=b-a-stop,cycle=net/n/60;ppMetrics(b-a,stop,net,n);set('pp-now',cycle.toFixed(2)+ppTr(' 分',' phút'));
 ppSetReference({...p,press_start_at:new Date(a*1000).toISOString().slice(11,19)});
 if(ppState==='loading'){msg.textContent=ppTr('前回実績を取得中…','Đang lấy lịch sử…');return false;}
 if(ppState==='error'){msg.textContent=ppTr('前回実績の取得に失敗しました','Không lấy được lịch sử. Thử lại.');retry.hidden=false;box.dataset.state='bad';return false;}
 if(!ppRef){msg.textContent=ppTr('比較できる前回実績なし','Không có lịch sử tương đương');return true;}
 const old=Number(ppRef.cycle_minutes),diff=(cycle/old-1)*100,slow=100*net*Number(ppRef.billets)>105*Number(ppRef.net_seconds)*n;
 const fast=100*net*Number(ppRef.billets)<80*Number(ppRef.net_seconds)*n;
 const needsReason=slow||fast;
 const comparison=net*Number(ppRef.billets)-Number(ppRef.net_seconds)*n;
 const pct=Math.abs(diff).toLocaleString(currentLang==='vi'?'vi-VN':'ja-JP',{minimumFractionDigits:1,maximumFractionDigits:1});
 const refDate=String(ppRef.date??'').slice(0,10);
 const dateParts=/^(\d{4})-(\d{2})-(\d{2})$/.exec(refDate);
 if(dateParts) set('pp-prev-label',ppTr('前回 '+dateParts[1]+'/'+dateParts[2]+'/'+dateParts[3],'Lần trước '+dateParts[3]+'/'+dateParts[2]+'/'+dateParts[1]));
 set('pp-prev',old.toFixed(2)+ppTr(' 分',' phút'));
 set('pp-diff',comparison>0?ppTr(pct+'% 長い','Lâu hơn '+pct+'%'):comparison<0?ppTr(pct+'% 短い','Nhanh hơn '+pct+'%'):ppTr('同じ 0.0%','Bằng nhau 0,0%'));
 box.dataset.trend=comparison>0?'slower':comparison<0?'faster':'equal';
 box.dataset.state=needsReason?'bad':'ok';wrap.hidden=!needsReason;
 const reasonGiven=!!ppReasonValue();
 box.dataset.explained=needsReason&&reasonGiven?'yes':'no';
 set('pp-reason-label',ppTr('詳細（必須）','Giải thích chi tiết (bắt buộc)'));
 reason.placeholder=ppTr('現象、対象ビレットNo.、原因、変更があれば変更前後の内容を記入','Ghi hiện tượng, số billet, nguyên nhân và thay đổi trước → sau (nếu có).');
 msg.textContent=(slow?ppTr('前回より5%超長い。停止時間の記録を確認し、減速の有無・対象ビレット・理由を記入してください。','Lâu hơn lần trước trên 5%. Kiểm tra thời gian dừng và giải thích nguyên nhân.'):(fast?ppTr('前回比20%超短縮。時刻・停止時間・数量を確認し、理由を入力してください。','Giảm trên 20%. Kiểm tra Start/End, thời gian dừng, số Billet; nhập lý do nếu đúng.'):ppTr('前回比-20%～+5%以内','OK — Trong giới hạn -20% đến +5%')));
 if(ppRef.legacy_warning)msg.textContent+=ppTr('\n前回の停止記録は旧基準です。','\nLịch sử: mã dừng theo dữ liệu cũ, cần đối chiếu.');
 if(needsReason&&reasonGiven)msg.textContent+=ppTr('\n理由入力済み：サイクルチェックOK。','\nĐã ghi lý do — đạt kiểm tra năng suất.');
 return !needsReason||reasonGiven;
}
function ppCauseLabels(){
 const select=document.getElementById('pp-causes');
 const labels=[
   ppTr('要因を選択','Chọn nguyên nhân'),
   ppTr('人','Con người'),
   ppTr('設備','Máy móc'),
   ppTr('方法','Phương pháp')
 ];
 document.getElementById('pp-cause-title').textContent=ppTr('主な要因（必須）','Nguyên nhân chính *');
 Array.from(select.options).forEach((option,i)=>option.textContent=labels[i]);
 ppCauseHint();
}
function ppCauseHint(){
 const select=document.getElementById('pp-causes');
 const hints={
   '4M-MAN':ppTr('作業者が訓練中、または機械調整に補助が必要。','Người vận hành đang học việc hoặc cần hỗ trợ khi chỉnh máy.'),
   '4M-MACHINE':ppTr('設備の不具合、切断用ラックの不足など。','Lỗi thiết bị, thiếu rack cắt…'),
   '4M-METHOD':ppTr('押出速度の低減、押出方法の変更。','Giảm tốc, thay đổi phương pháp đùn.')
 };
 document.getElementById('pp-cause-hint').textContent=hints[select.value] ||
   (select.dataset.legacy ? ppTr('旧分類：材料。要因を再選択してください。','Nhóm cũ là Nguyên vật liệu. Vui lòng chọn lại nguyên nhân.') : '');
}
function ppReasonValue(){
 const group=document.getElementById('pp-causes');
 const detail=document.getElementById('pp-reason').value.trim();
 return group.value && detail && !document.getElementById('pp-reason-wrap').hidden
   ? '[PP-'+group.value+'] '+detail : '';
}
function ppRestoreReason(saved){
 const match=saved.match(/^\[PP-(4M-(?:MAN|MACHINE|MATERIAL|METHOD))\] (.*)$/);
 const select=document.getElementById('pp-causes');
 select.dataset.legacy=match?.[1]==='4M-MATERIAL'?'1':'';
 select.value=select.dataset.legacy?'':(match?.[1]||'');
 ppCauseHint();
 document.getElementById('pp-reason').value=match?match[2]:saved;
}
function ppLoadNote(){const el=document.getElementById('special_note');const m=el.value.match(/(?:\r?\n)?\[PP_CYCLE\] ID \d+: [\d.]+ -> [\d.]+ min\/B; ([^\r\n]*)$/);ppRestoreReason(m?m[1]:'');if(m)el.value=el.value.slice(0,m.index);}
function ppInit(){
 document.getElementById('pp-causes').addEventListener('change',()=>{ppCauseHint();checkAllRequiredFields();});
 document.getElementById('pp-retry').addEventListener('click',()=>{ppKey='';checkAllRequiredFields();});new MutationObserver(()=>checkAllRequiredFields()).observe(document.querySelector('#time__table tbody'),{childList:true,subtree:true});document.getElementById('pp-reason').addEventListener('input',checkAllRequiredFields);}
