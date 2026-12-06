<?php
header('Content-Type: application/json; charset=UTF-8');
require_once '../db.php';
require_once 'press_common.php';
require_once 'productivity_rules.php';
try{
 $b=json_decode(file_get_contents('php://input'),true);if(!is_array($b)||!is_array($b['press']??null))throw new InvalidArgumentException('Invalid request');
 $p=$b['press'];foreach(['dies_id','press_machine_no','billet_size','billet_length','pressing_type_id'] as $key)ppInt($p[$key]??null,1,PHP_INT_MAX);
 $day=(string)($p['press_date_at']??'');$d=DateTimeImmutable::createFromFormat('!Y-m-d',$day);if(!$d||$d->format('Y-m-d')!==$day)throw new InvalidArgumentException('Invalid date');
 pressValidationSeconds($p['press_start_at']??'');ppDirective($pdo,$p);
 echo json_encode(['success'=>true,'reference'=>ppReference($pdo,$p,(int)($b['id']??0))],JSON_UNESCAPED_UNICODE);
}catch(InvalidArgumentException $e){http_response_code(422);echo json_encode(['success'=>false,'error'=>$e->getMessage()],JSON_UNESCAPED_UNICODE);}
catch(Throwable $e){error_log($e->getMessage());http_response_code(500);echo json_encode(['success'=>false,'error'=>'Reference unavailable / Không lấy được lịch sử']);}
