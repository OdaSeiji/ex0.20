<?php
// Productivity Poka-Yoke; no schema change.
function ppError($ja,$vi){throw new InvalidArgumentException($ja.' / '.$vi);}
function ppInt($v,$min,$max){
 if(!is_scalar($v)||!preg_match('/^\d+$/D',(string)$v)||(float)$v<$min||(float)$v>$max)ppError('数量が不正です','Số lượng không hợp lệ');
 return (int)$v;
}
function ppCycle($p,$time,$historical=false){
 $n=ppInt($p['actual_billet_quantities']??null,1,50);
 $a=pressValidationSeconds($p['press_start_at']??'');$b=pressValidationSeconds($p['press_finish_at']??'');
 if($b<=$a)ppError('押出時間が不正です','Thời gian đùn không hợp lệ');
 $codes=[100,101,102,103,104,105,106,200,300,301,399,400,401,499,500,501,502,599,600,601,602,603,604,605,606,607,608,699,701,702,703,704,705,706,707,708,709,710,711,712,713,714,715,716,717,799,800,801,802,803,899,900,901,902,903,904,905,910,999];
 $ranges=[];$stop=0;$setup=0;$legacyWarning=false;
 foreach($time as $r){
  $code=ppInt($r['code']??null,1,999);
  if($historical&&$code===700)continue;
  if(!in_array($code,$codes,true)){if(!$historical)ppError('停止コードが不正です','Mã dừng không hợp lệ');$legacyWarning=true;}
  $x=pressValidationSeconds($r['time_start']??'');$y=pressValidationSeconds($r['time_end']??'');
  if($x<$a||$y>$b||$x>=$y)ppError('停止時間が押出時間範囲外です','Thời gian dừng phải nằm trong Start–End');
  if($code===300){$setup++;if($x!==$a||$y-$x>600){if(!$historical)ppError('コード300の時刻が不正です','Code 300 bắt đầu từ Start và tối đa 10 phút');$legacyWarning=true;}}
  foreach($ranges as [$s,$e])if($x<$e&&$y>$s)ppError('停止時間重複','Thời gian dừng chồng lấn');
  $ranges[]=[$x,$y];$stop+=$y-$x;
 }
 if($setup!==1){if(!$historical)ppError('コード300は1件必須です','Code 300 bắt buộc đúng một dòng');$legacyWarning=true;}
 $net=$b-$a-$stop;if($net<=0)ppError('正味押出時間が0以下です','Thời gian đùn thuần phải lớn hơn 0');
 return ['billets'=>$n,'gross_seconds'=>$b-$a,'stop_seconds'=>$stop,'net_seconds'=>$net,'cycle_minutes'=>$net/$n/60,'legacy_warning'=>$legacyWarning];
}
function ppReference($pdo,$p,$id=0){
 $q=$pdo->prepare('SELECT id,press_date_at,press_start_at,press_finish_at,actual_billet_quantities FROM t_press WHERE dies_id=:die AND press_machine_no=:machine AND billet_size=:size AND billet_length=:length AND id<>:id AND (press_date_at<:d1 OR (press_date_at=:d2 AND press_finish_at<=:start)) ORDER BY press_date_at DESC,press_start_at DESC,id DESC');
 $q->execute(['die'=>$p['dies_id'],'machine'=>$p['press_machine_no'],'size'=>$p['billet_size'],'length'=>$p['billet_length'],'id'=>$id,'d1'=>$p['press_date_at'],'d2'=>$p['press_date_at'],'start'=>$p['press_start_at']]);
 $rows=$q->fetchAll(PDO::FETCH_ASSOC);$t=$pdo->prepare('SELECT Code AS code,time_start,time_end FROM t_time_press WHERE press_id=:id');
 foreach($rows as $r){$t->execute(['id'=>$r['id']]);try{$c=ppCycle($r,$t->fetchAll(PDO::FETCH_ASSOC),true);}catch(InvalidArgumentException $e){continue;}return array_merge($c,['id'=>(int)$r['id'],'date'=>$r['press_date_at'],'start'=>$r['press_start_at']]);}
 return null;
}
function ppDirective($pdo,$p){
 $id=ppInt($p['press_directive_id']??null,1,PHP_INT_MAX);
 $q=$pdo->prepare('SELECT id FROM t_press_directive WHERE id=:id AND dies_id=:die AND plan_date_at=:day');$q->execute(['id'=>$id,'die'=>$p['dies_id'],'day'=>$p['press_date_at']]);
 if(!$q->fetchColumn())ppError('指示書なし・日付または金型が不一致','Không có phiếu đùn đúng ngày và mã khuôn');
}

function ppWorkRanges($rows,$pressDate,$pressStart,$ja,$vi){
 $result=[];
 foreach($rows as $r){
  $lo=ppInt($r['no1']??null,1,2147483647);$hi=ppInt($r['no2']??null,1,2147483647);
  $day=(string)($r['date']??'');$d=DateTimeImmutable::createFromFormat('!Y-m-d',$day);
  $a=pressValidationSeconds($r['start']??'');$b=pressValidationSeconds($r['end']??'');
  if(!$d||$d->format('Y-m-d')!==$day||$hi<$lo||$day<$pressDate||($day===$pressDate&&$a<$pressStart)||$a>=$b)ppError($ja.'：本数・日時が不正',$vi.': số thứ tự cây hoặc thời gian không hợp lệ');
  $result[]=['lo'=>$lo,'hi'=>$hi,'day'=>$day,'a'=>$a,'b'=>$b];
 }
 usort($result,fn($x,$y)=>($x['lo']<=>$y['lo'])?:($x['hi']<=>$y['hi']));
 $last=0;foreach($result as $r){if($r['lo']<=$last)ppError($ja.'：本数重複',$vi.': trùng số thứ tự cây');$last=$r['hi'];}
 return $result;
}
function ppValidateWorkOrder($p,$pull,$cut){
 $day=$p['press_date_at'];$start=pressValidationSeconds($p['press_start_at']);
 $pr=ppWorkRanges($pull,$day,$start,'矯正','Kéo');$cr=ppWorkRanges($cut,$day,$start,'切断','Cắt');
 foreach($cr as $c)foreach($pr as $r){
  if($r['hi']<$c['lo']||$r['lo']>$c['hi'])continue;
  if($c['day']<$r['day']||($c['day']===$r['day']&&$c['a']<$r['b'])){
   $lo=max($c['lo'],$r['lo']);$hi=min($c['hi'],$r['hi']);
   ppError('矯正完了前の切断：'.$lo.'–'.$hi,'Cắt trước khi kéo xong cây '.$lo.'–'.$hi);
  }
 }
 // Unrecorded bars are warnings in the UI; partial operation records may be saved.
}

function ppValidate($pdo,&$p,$time,$bundle,$rack,$work,$pull,$cut,$staff,$reason,$id=0,$rackLocked=false){
 ppDirective($pdo,$p);$c=ppCycle($p,$time);$n=$c['billets'];
 ppInt($p['plan_billet_quantities']??null,0,50);
 $sum=0;foreach($bundle as $r)$sum+=ppInt($r['quantity']??null,1,50);
 if($sum!==$n)ppError('ビレット数量不一致','Tổng Bundle không bằng Billet thực tế');
 $w=0;foreach($work as $r){if(($r['work_quantity']??'')===''&&($r['work_length']??'')==='')continue;$w+=ppInt($r['work_quantity']??null,0,PHP_INT_MAX);}
 if($rackLocked){$q=$pdo->prepare('SELECT rack_number,work_quantity FROM t_using_aging_rack WHERE t_press_id=:id');$q->execute(['id'=>$id]);$rack=$q->fetchAll(PDO::FETCH_ASSOC);}
 $qty=0;$seen=[];foreach($rack as $r){$rn=ppInt($r['rack_number']??null,1,PHP_INT_MAX);if(isset($seen[$rn]))ppError('ラック番号重複','Trùng Rack');$seen[$rn]=true;$qty+=ppInt($r['work_quantity']??null,0,PHP_INT_MAX);}
 if($qty!==$w)ppError('ラック数量不一致','Tổng Rack không bằng Work Qty');
 ppValidateWorkOrder($p,$pull,$cut);
 if(!is_array($staff)||count($staff)<1)ppError('副担当者を1名以上選択してください','Bắt buộc chọn ít nhất một người phụ trách phụ');
 $seen=[ppInt($p['staff_id']??null,1,PHP_INT_MAX)=>true];foreach($staff as $s){$s=ppInt($s,1,PHP_INT_MAX);if(isset($seen[$s]))ppError('担当者重複','Trùng người phụ trách');$seen[$s]=true;}
 $ref=ppReference($pdo,$p,$id); // Compare unrounded cycle times, allowing -20% to +5% inclusively.
 $slow=$ref&&100*$c['net_seconds']*$ref['billets']>105*$ref['net_seconds']*$c['billets'];
 $fast=$ref&&100*$c['net_seconds']*$ref['billets']<80*$ref['net_seconds']*$c['billets'];
 $note=(string)($p['special_note']??'');$note=preg_replace('/(?:\r?\n)?\[PP_CYCLE\][^\r\n]*$/u','',$note);
 if($slow||$fast){$reason=trim(preg_replace('/\s+/u',' ',(string)$reason));if($reason===''){if($fast)ppError('押出時間が20%超短縮。時刻・停止時間・数量を確認し、理由を入力してください','Thời gian đùn 1 Billet giảm trên 20%. Kiểm tra thời gian đùn, thời gian dừng, số Billet và nhập lý do đùn nhanh hơn');ppError('停止時間を確認し、サイクル増加理由を入力してください','Thời gian đùn 1 Billet tăng trên 5%. Kiểm tra thời gian dừng hoặc nhập lý do đùn lâu hơn');}if(strlen($reason)>600)ppError('理由が長すぎます','Lý do quá dài');$note=rtrim($note).($note!==''?"\n":'').sprintf('[PP_CYCLE] ID %d: %.4f -> %.4f min/B; %s',$ref['id'],$ref['cycle_minutes'],$c['cycle_minutes'],$reason);}
 $q=$pdo->query("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='t_press' AND COLUMN_NAME='special_note'");$max=$q->fetchColumn();if($max&&function_exists('mb_strlen')&&mb_strlen($note,'UTF-8')>(int)$max)ppError('特記事項が長すぎます','Ghi chú vượt dung lượng hiện tại');
 $p['special_note']=$note;
}
