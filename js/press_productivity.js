// Productivity controls; invoked by the existing daily-report form.
let ppKey='',ppRef=null,ppState='idle',ppSerial=0,ppBusy=false,ppDirectiveSerial=0,ppDirectivePending=false;
const ppTr=(ja,vi)=>currentLang==='vi'?vi:ja;
function ppSeconds(t){let s=String(t??'').trim();if(/^\d{4}$/.test(s))s=s.slice(0,2)+':'+s.slice(2);const m=/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/.exec(s);return m?+m[1]*3600+ +m[2]*60+ +(m[3]||0):NaN;}
function ppReset(){ppKey='';ppRef=null;ppState='idle';ppSerial++;ppDirectiveSerial++;ppDirectivePending=false;document.getElementById('pp-reason').value='';document.querySelector('.layout').inert=false;}
function ppSetReference(p){
 const key=JSON.stringify([p.dies_id,p.press_directive_id,p.press_machine_no,p.billet_size,p.billet_length,p.press_date_at,p.press_start_at,editingPressId]);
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
function ppMetrics(gross=0,stop=0,net=0,n=0,reference=null){
 const set=(id,v)=>document.getElementById(id).textContent=v;
 const fmt=(v,d=1)=>v.toLocaleString(currentLang==='vi'?'vi-VN':'ja-JP',{minimumFractionDigits:d,maximumFractionDigits:d});
 const minute=ppTr(' 分',' phút');
 set('pp-gross-label',ppTr('総押出','Tổng TG'));set('pp-stop-label',ppTr('停止','Dừng'));set('pp-net-label',ppTr('正味押出','Đùn liên tục'));
 set('pp-rate-label',ppTr('押出生産性','Năng suất'));set('pp-impact-label',ppTr('前回比換算','So với lần trước'));
 const valid=gross>0&&net>0&&n>0;
 set('pp-gross',valid?fmt(gross/60)+minute:'—');set('pp-stop',valid?fmt(stop/60)+minute:'—');set('pp-net',valid?fmt(net/60)+minute:'—');
 const pct=valid?net/gross*100:0;
 set('pp-share',valid?fmt(pct)+'%':'—');
 document.getElementById('pp-share-fill').style.width=pct+'%';
 set('pp-rate',valid?fmt(n*3600/net,2)+' B/h':'—');
 const impact=valid&&reference?Number(reference.cycle_minutes)*n-net/60:null;
 set('pp-impact',impact===null?'—':Math.abs(impact)<0.00001?ppTr('差なし','Không đổi'):impact>0?ppTr('短縮 ','Tiết kiệm ')+fmt(impact)+minute:ppTr('増加 ','Tăng ')+fmt(-impact)+minute);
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
 reason.placeholder=ppTr('停止時間の記録を確認した上で理由を入力','Kiểm tra mã dừng còn thiếu trước khi nhập lý do');
 set('pp-prev','—');set('pp-now','—');set('pp-diff','—');set('pp-ref','');wrap.hidden=true;box.dataset.state='idle';box.dataset.trend='equal';box.dataset.explained='no';box.dataset.setupWarning='no';msg.textContent='';
 ppMetrics();
 const retry=document.getElementById('pp-retry');retry.hidden=true;retry.textContent=ppTr('再取得','Thử lại');
 if(!hasDirective){msg.textContent=ppTr('指示書を選択してください','Chọn phiếu đùn hợp lệ');return false;}
 if(![p.dies_id,p.press_machine_no,p.billet_size,p.billet_length,p.pressing_type_id].every(x=>Number(x)>0)||!p.press_date_at||!Number.isFinite(a)||!Number.isFinite(b)||b<=a||!Number.isInteger(n)||n<1||n>50){msg.textContent=ppTr('押出時間・ビレット数を入力してください','Nhập đủ thời gian và số Billet');return false;}
 const rows=collectTimeRows();let stop=0,setup=0,setupInvalid=false,ranges=[];
 for(const r of rows){const x=ppSeconds(r.time_start),y=ppSeconds(r.time_end),code=String(r.code);if(!STOP_CODES.some(c=>c[0]===code)||!Number.isFinite(x)||!Number.isFinite(y)||x<a||y>b||x>=y||ranges.some(([s,e])=>x<e&&y>s)){msg.textContent=ppTr('停止時間を確認してください','Kiểm tra mã dừng, thời gian dừng, Code 300');box.dataset.state='bad';return false;}if(code==='300'){setup++;if(x!==a||y-x>600)setupInvalid=true;}ranges.push([x,y]);stop+=y-x;}
 if(b-a-stop<=0){msg.textContent=ppTr('正味押出時間を確認してください','Thời gian đùn liên tục phải lớn hơn 0');return false;}
 const setupOk=setup===1&&!setupInvalid;
 const setupNote=setupOk?'':ppTr('\nコード300未達：暫定計算。保存前に修正してください。','\nCode 300 chưa đạt — vẫn tính theo thời gian đã ghi; cần sửa trước khi lưu.');
 box.dataset.setupWarning=setupOk?'no':'yes';
 const net=b-a-stop,cycle=net/n/60;ppMetrics(b-a,stop,net,n);set('pp-now',cycle.toFixed(2)+ppTr(' 分',' phút'));
 set('pp-ref',ppTr('正味押出時間：','Thời gian đùn liên tục: ')+(net/3600).toFixed(2)+ppTr(' 時間',' tiếng'));
 const qtyNote=Number(p.plan_billet_quantities)!==n?ppTr('\n計画数と実績数が異なります。','\nBillet KH và TT khác nhau. Kiểm tra lại.'):'';
 ppSetReference({...p,press_start_at:new Date(a*1000).toISOString().slice(11,19)});
 if(ppState==='loading'){msg.textContent=ppTr('前回実績を取得中…','Đang lấy lịch sử…')+setupNote;return false;}
 if(ppState==='error'){msg.textContent=ppTr('前回実績の取得に失敗しました','Không lấy được lịch sử. Thử lại.')+setupNote;retry.hidden=false;box.dataset.state='bad';return false;}
 if(!ppRef){msg.textContent=ppTr('比較できる前回実績なし','Không có lịch sử tương đương')+qtyNote+setupNote;return setupOk;}
 ppMetrics(b-a,stop,net,n,ppRef);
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
 const reasonGiven=!!reason.value.trim();
 box.dataset.state=needsReason?'bad':'ok';wrap.hidden=!needsReason;
 box.dataset.explained=needsReason&&reasonGiven?'yes':'no';
 if(fast){set('pp-reason-label',ppTr('押出時間が短くなった理由（必須）','Lý do đùn nhanh hơn (bắt buộc)'));reason.placeholder=ppTr('開始・終了時刻、停止時間、ビレット数を確認し、短縮理由を入力','Kiểm tra Start/End, thời gian dừng và số Billet trước khi nhập lý do');}
 msg.textContent=(slow?ppTr('前回比+5%超。停止時間の漏れを確認し、理由を入力してください。','Tăng trên 5%. Kiểm tra thời gian dừng; nếu đã đủ, nhập lý do.'):(fast?ppTr('前回比20%超短縮。時刻・停止時間・数量を確認し、理由を入力してください。','Giảm trên 20%. Kiểm tra Start/End, thời gian dừng, số Billet; nhập lý do nếu đúng.'):ppTr('前回比-20%～+5%以内','OK — Trong giới hạn -20% đến +5%')))+qtyNote;
 if(ppRef.legacy_warning)msg.textContent+=ppTr('\n前回の停止記録は旧基準です。','\nLịch sử: mã dừng theo dữ liệu cũ, cần đối chiếu.');
 if(needsReason&&reasonGiven)msg.textContent+=ppTr('\n理由入力済み：サイクルチェックOK。','\nĐã ghi lý do — đạt kiểm tra năng suất.');
 msg.textContent+=setupNote;
 return setupOk&&(!needsReason||reasonGiven);
}
function ppLoadNote(){const el=document.getElementById('special_note');const m=el.value.match(/(?:\r?\n)?\[PP_CYCLE\] ID \d+: [\d.]+ -> [\d.]+ min\/B; ([^\r\n]*)$/);document.getElementById('pp-reason').value=m?m[1]:'';if(m)el.value=el.value.slice(0,m.index);}
function ppInit(){document.getElementById('pp-retry').addEventListener('click',()=>{ppKey='';checkAllRequiredFields();});new MutationObserver(()=>checkAllRequiredFields()).observe(document.querySelector('#time__table tbody'),{childList:true,subtree:true});document.getElementById('pp-reason').addEventListener('input',checkAllRequiredFields);}
