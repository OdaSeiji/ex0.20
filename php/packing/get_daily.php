<?php
require_once __DIR__ . '/common.php';
$date=$_GET['date']??'';
if(!pkIsDate($date)) pkFail(400,'Invalid date');
$prev=(new DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d');
function dailyEmpty(){return ['pcs'=>0,'kg'=>0.0,'mh'=>0.0,'missing'=>0,'invalid'=>0];}
function dailyFinish($v){$v['kg_mh']=$v['mh']>0&&!$v['missing']&&!$v['invalid']?$v['kg']/$v['mh']:null;$v['pcs_mh']=$v['mh']>0&&!$v['invalid']?$v['pcs']/$v['mh']:null;return $v;}
try {
$q=$pdo->prepare("SELECT k.id,k.packing_date,k.packing_start,k.packing_end,pn.id AS product_id,pn.production_number,pn.specific_weight*pn.production_length AS unit_kg,(SELECT COUNT(DISTINCT w.m_staff_id) FROM t_packing_worker w WHERE w.t_packing_id=k.id) AS workers,(SELECT COALESCE(SUM(b.work_quantity),0) FROM t_packing_box b WHERE b.packing_id=k.id) AS pcs FROM t_packing k LEFT JOIN m_ordersheet o ON o.id=k.m_ordersheet_id LEFT JOIN m_production_numbers pn ON pn.id=o.production_numbers_id WHERE k.packing_date BETWEEN :p AND :d");
$q->execute([':d'=>$date,':p'=>(new DateTimeImmutable($date))->modify('-30 days')->format('Y-m-d')]);
$days=[$date=>dailyEmpty(),$prev=>dailyEmpty()];$products=[];$historyProducts=[];
foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
$d=substr($r['packing_date'],0,10);$pcs=(int)$r['pcs'];$workers=(int)$r['workers'];
$valid=preg_match('/^(?:[01]?[0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/',(string)$r['packing_start'])&&preg_match('/^(?:[01]?[0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/',(string)$r['packing_end']);
$sec=0;if($valid){$a=explode(':',$r['packing_start']);$b=explode(':',$r['packing_end']);$sec=((int)$b[0]-(int)$a[0])*3600+((int)$b[1]-(int)$a[1])*60+((int)($b[2]??0)-(int)($a[2]??0));if($sec<0)$sec+=86400;}
$invalid=!$valid||$sec<=0||$workers<=0;$weight=is_numeric($r['unit_kg'])&&$r['unit_kg']>0;
$v=['pcs'=>$pcs,'kg'=>$weight?$pcs*(float)$r['unit_kg']:0,'mh'=>$invalid?0:$sec*$workers/3600,'missing'=>$weight?0:$pcs,'invalid'=>$invalid?1:0];
if(!isset($days[$d]))$days[$d]=dailyEmpty();
foreach($v as $k=>$n)$days[$d][$k]+=$n;
if($d!==$date){$key=(string)($r['product_id']??'unknown');if(!isset($historyProducts[$key][$d]))$historyProducts[$key][$d]=dailyEmpty();foreach($v as $k=>$n)$historyProducts[$key][$d][$k]+=$n;}
if($d===$date){$key=(string)($r['product_id']??'unknown');if(!isset($products[$key]))$products[$key]=array_merge(dailyEmpty(),['product'=>$r['production_number']??'—']);foreach($v as $k=>$n)$products[$key][$k]+=$n;}
}
foreach($products as $key=>&$product){$h=$historyProducts[$key]??[];krsort($h);$product['prior']=null;$product['prior_date']=null;foreach($h as $day=>$record){$f=dailyFinish($record);if($f['kg_mh']!==null){$product['prior']=$f['kg_mh'];$product['prior_date']=$day;break;}}}unset($product);
$trend=[];ksort($days);foreach($days as $day=>$record)$trend[]=array_merge(['date'=>$day],dailyFinish($record));
$rows=array_values(array_map('dailyFinish',$products));usort($rows,fn($a,$b)=>strcmp($a['product'],$b['product']));
echo json_encode(['date'=>$date,'previous_date'=>$prev,'total'=>dailyFinish($days[$date]),'previous'=>dailyFinish($days[$prev]),'products'=>$rows,'trend'=>$trend],JSON_UNESCAPED_UNICODE);
}catch(PDOException $e){pkFail(500,'Daily packing query failed');}
