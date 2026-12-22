<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
use App\Services\{Auth,Learning,DictionaryRepository};use App\Repositories\DB;
if(PHP_SAPI!=='cli'||env('APP_ENV')==='production')throw new RuntimeException('Local tests only');
$file=ROOT.'/storage/private/race-sessions.json';if(($argv[1]??'')==='cleanup'){$data=json_decode(file_get_contents($file),true);DB::run("DELETE FROM users WHERE id=? AND google_sub LIKE 'race-test-%'",[$data['user_id']]);echo "Race account removed\n";exit;}
Auth::startSession();$u=Auth::identity(['sub'=>'race-test-'.bin2hex(random_bytes(8)),'email'=>'race@example.test','email_verified'=>true,'name'=>'Race fixture']);$id=(int)$u['id'];DB::run("INSERT INTO review_cards(user_id,source_id,sense_id,skill,due_at) VALUES(?,?,388350,'recall',UTC_TIMESTAMP())",[$id,DictionaryRepository::active()]);$card=(int)DB::connection()->lastInsertId();$sessions=[];
for($i=0;$i<2;$i++){if(session_status()!==PHP_SESSION_ACTIVE)Auth::startSession();$_SESSION['user_id']=$id;Learning::reveal($id,$card);$sessions[]=['session_id'=>session_id(),'csrf'=>$_SESSION['csrf']];session_write_close();$_SESSION=[];session_id('');}
file_put_contents($file,json_encode_safe(['user_id'=>$id,'card_id'=>$card,'sessions'=>$sessions]));echo "Prepared two real server sessions for one learner/card\n";
