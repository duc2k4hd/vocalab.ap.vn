<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
if(PHP_SAPI!=='cli'||env('APP_ENV')==='production')throw new RuntimeException('Local tests only');
$file=realpath($argv[1]??'');$private=realpath(ROOT.'/storage/private');if(!$file||!$private||!str_starts_with(str_replace('\\','/',$file),str_replace('\\','/',$private).'/budget-race-'))throw new RuntimeException('Unsafe fixture path');
$fixture=json_decode(file_get_contents($file),true,32,JSON_THROW_ON_ERROR);$database=$fixture['database'];if(!preg_match('/^vocalab_contract_test_[a-f0-9]{12}$/D',$database)||$database===env('DB_DATABASE'))throw new RuntimeException('Isolated database required');$_ENV['DB_DATABASE']=$database;
try{App\Services\AI::reserve((int)$argv[2],'budget_race',$fixture['config']);echo json_encode(['status'=>200]);}catch(App\Services\HttpError $e){echo json_encode(['status'=>$e->status]);}
