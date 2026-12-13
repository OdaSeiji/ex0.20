(()=>{
const root=document.getElementById('dailyPacking');
let date=today(), data=null, seq=0, error=false;
const lang=(vi,ja)=>currentLang==='vi'?vi:ja;
const n=(v,d=1)=>v==null?'—':Number(v).toLocaleString('en-US',{minimumFractionDigits:d,maximumFractionDigits:d});
const value=(r,k)=>!r?null:k==='kg'&&r.missing?null:k==='mh'&&r.invalid?null:r[k];
const keys=['pcs','kg','mh','kg_mh','pcs_mh'],labels=['PCS','Kg','MH','Kg/MH','PCS/MH'];
const style=document.createElement('style');style.textContent=`#dailyPacking .daily-nav{display:flex;gap:6px;align-items:center;flex-wrap:wrap}#dailyPacking input{padding:5px;border:1px solid #aac4e8;border-radius:4px}#dailyPacking .daily-kpis{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:8px;padding:8px 12px}#dailyPacking .daily-kpis>div{border-left:2px solid #b7cce2;padding:4px 10px}#dailyPacking small{display:block;color:#667788}#dailyPacking strong{font-size:20px;color:#164e80}#dailyPacking details,#dailyPacking .daily-note{padding:0 12px 8px;font-size:12px}#dailyPacking .daily-table{max-height:220px;overflow:auto}#dailyPacking td:not(:first-child){text-align:right}@media(max-width:800px){#dailyPacking .daily-kpis{grid-template-columns:repeat(2,1fr)}}`;document.head.append(style);
function render(){const a=data?.total,p=data?.previous,open=root.querySelector('details')?.open||false;
 const diff=k=>a?.[k]!=null&&p?.[k]>0?(a[k]/p[k]-1)*100:null;
 const change=k=>{const d=diff(k);return d==null?'—':(d>0?'+':'')+n(d)+'%'};
 root.innerHTML=`<div class="card-header"><span>${lang('THỰC TÍCH ĐÓNG GÓI','梱包日別実績')}</span><div class="daily-nav"><button class="btn btn-sub btn-sm" data-daily="-1">◀</button><input type="date" id="dailyDate" min="2000-01-01" value="${esc(date)}"><button class="btn btn-sub btn-sm" data-daily="1">▶</button><button class="btn btn-sub btn-sm" data-daily="today">${lang('Hôm nay','今日')}</button><button class="btn btn-csv btn-sm" data-daily="csv" ${a?'':'disabled'}>CSV</button></div></div><div class="daily-kpis">${keys.map((k,i)=>`<div><small>${labels[i]}</small><strong>${n(value(a,k),i===0?0:i===2?2:1)}</strong></div>`).join('')}</div><div class="daily-note">${error?lang('Không tải được dữ liệu','取得失敗'):!a?lang('Đang tải…','読込中…'):lang('So với ngày trước: ','前日比：')+' Kg/MH '+change('kg_mh')+' · PCS/MH '+change('pcs_mh')}${a?.missing?' · '+lang('Thiếu khối lượng: ','重量未登録：')+a.missing+' pcs':''}${a?.invalid?' · '+lang('Công số không hợp lệ: ','工数不正：')+a.invalid:''}</div><details ${open?'open':''}><summary>${lang('Chi tiết theo mã sản phẩm','品番別実績')}</summary><div class="daily-table"><table><thead><tr><th>${lang('Mã SP','品番')}</th>${labels.map(k=>'<th>'+k+'</th>').join('')}</tr></thead><tbody>${(data?.products||[]).map(r=>'<tr><td>'+esc(r.product)+'</td>'+keys.map((k,i)=>'<td>'+n(value(r,k),i===0?0:i===2?2:1)+'</td>').join('')+'</tr>').join('')}</tbody></table></div></details>`;
}
async function load(){const id=++seq;data=null;error=false;render();try{const result=await getJson(API+'get_daily.php?date='+encodeURIComponent(date));if(id===seq){data=result;render();}}catch(e){if(id===seq){error=true;render();}}}
function refreshHistory(){state.from=date;state.to=date;state.recent=null;if(!state.orderId)renderRight();loadRecent().catch(e=>showMsg(e.message,true));}
function choose(d){if(!/^\d{4}-\d{2}-\d{2}$/.test(d)||d<'2000-01-01')return;date=d;refreshHistory();load();}
root.addEventListener('change',e=>{if(e.target.id==='dailyDate')choose(e.target.value)});
root.addEventListener('click',e=>{const b=e.target.closest('[data-daily]');if(!b)return;const action=b.dataset.daily;if(action==='today')return choose(today());if(action==='csv'){if(!data)return;const safe=v=>{let x=String(v??'');if(typeof v==='string'&&/^[=+@-]/.test(x))x="'"+x;return '"'+x.replace(/"/g,'""')+'"'};const row=(name,r)=>[date,name,...keys.map(k=>value(r,k)),r.missing,r.invalid];const rows=[['Date','Product',...labels,'Missing weight PCS','Invalid jobs'],row('TOTAL',data.total),...data.products.map(r=>row(r.product,r))];const url=URL.createObjectURL(new Blob(['\uFEFF'+rows.map(r=>r.map(safe).join(',')).join('\r\n')],{type:'text/csv;charset=utf-8'}));const a=document.createElement('a');a.href=url;a.download='packing_daily_'+date+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);return;}const d=new Date(date+'T12:00:00');d.setDate(d.getDate()+Number(action));choose(ymd(d));});
root.addEventListener('toggle',()=>fitHeights(),true);
if(typeof ResizeObserver!=='undefined') new ResizeObserver(()=>fitHeights()).observe(root);
document.addEventListener('packing-saved',()=>{load();refreshHistory()});document.querySelector('.lang-buttons').addEventListener('click',render);load();
})();

(()=>{
 const root=document.getElementById('dailyPacking');
 const panel=document.createElement('section');panel.className='card';panel.style.cssText='margin:0 0 10px;padding:8px 12px;font-size:13px';root.after(panel);
 const lang=(v,j)=>currentLang==='vi'?v:j;
 let seq=0;
 function store(k,v){try{if(v!==undefined)localStorage.setItem(k,v);return localStorage.getItem(k)||''}catch(e){return ''}}
 async function render(){const day=document.getElementById('dailyDate')?.value||today();const id=++seq;try{const d=await getJson(API+'get_daily.php?date='+encodeURIComponent(day));if(id!==seq)return;
 const target=Number(store('packing.local.target'))||0;const rate=d.total.kg_mh;const warning=target>0&&rate!=null&&rate<target;
 const fmt=v=>v==null?'—':Number(v).toFixed(1);
 panel.innerHTML=`<details><summary>${lang('Cải tiến năng suất · mục tiêu và xu hướng','生産性改善・目標と推移')} ${warning?'⚠':''}</summary><div style="padding:8px 0">${lang('Mục tiêu Kg/MH (chỉ trên trình duyệt này)','目標 Kg/MH（この端末のみ）')} <input id="pkTarget" type="number" min="0" step="0.1" value="${target||''}" style="width:90px"> ${warning?lang('Dưới mục tiêu','目標未達'):''}<br>${lang('Nguyên nhân / hành động (lưu local theo ngày)','原因・対策（端末内の日別保存）')}<textarea id="pkAction" style="display:block;width:100%;min-height:44px">${esc(store('packing.local.action.'+day))}</textarea><div style="max-height:180px;overflow:auto"><table><thead><tr><th>${lang('Ngày','日付')}</th><th>PCS</th><th>Kg/MH</th></tr></thead><tbody>${d.trend.map(x=>'<tr><td>'+esc(x.date)+'</td><td>'+x.pcs+'</td><td>'+fmt(x.kg_mh)+'</td></tr>').join('')}</tbody></table></div><table><thead><tr><th>${lang('Mã SP','品番')}</th><th>Kg/MH</th><th>${lang('Lần trước','前回')}</th><th>${lang('Ngày','日付')}</th></tr></thead><tbody>${d.products.map(x=>'<tr><td>'+esc(x.product)+'</td><td>'+fmt(x.kg_mh)+'</td><td>'+fmt(x.prior)+'</td><td>'+esc(x.prior_date||'—')+'</td></tr>').join('')}</tbody></table></div></details>`;
 panel.querySelector('#pkTarget').onchange=e=>{store('packing.local.target',e.target.value);render()};panel.querySelector('#pkAction').oninput=e=>store('packing.local.action.'+day,e.target.value);
 }catch(e){if(id===seq)panel.textContent=lang('Không tải được xu hướng','推移取得失敗')}}
 root.addEventListener('change',e=>{if(e.target.id==='dailyDate')render()});root.addEventListener('click',e=>{if(e.target.closest('[data-daily]:not([data-daily=csv])'))render()});document.addEventListener('packing-saved',render);document.querySelector('.lang-buttons').addEventListener('click',render);render();
})();
