<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
use App\Services\{PaidRequests,HttpError};use App\Repositories\DB;
if(PHP_SAPI!=='cli'||env('APP_ENV')==='production')throw new RuntimeException('Local test only');
$database=$argv[1]??'';if(!preg_match('/^vocalab_contract_test_[a-f0-9]{12}$/D',$database)||$database===env('DB_DATABASE'))throw new RuntimeException('Isolated database required');$_ENV['DB_DATABASE']=$database;
try{$result=PaidRequests::run((int)$argv[2],$argv[3],'race',['message'=>'same request'],function(){DB::run("INSERT INTO notifications(user_id,title,body,created_at) VALUES(?,'paid-race-fixture','Claimed once',UTC_TIMESTAMP())",[(int)$GLOBALS['argv'][2]]);usleep(600000);return ['message'=>'finished'];});echo json_encode(['status'=>200,'replayed'=>$result['replayed']]);}catch(HttpError $e){echo json_encode(['status'=>$e->status]);}
