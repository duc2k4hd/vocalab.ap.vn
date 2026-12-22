<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
use App\Services\{Auth,Learning,DictionaryRepository};use App\Repositories\DB;
if(PHP_SAPI!=='cli'||env('APP_ENV')==='production')throw new RuntimeException('Local load test only');
$file=ROOT.'/storage/private/load-sessions.json';
if(($argv[1]??'')==='cleanup'){$data=json_decode(file_get_contents($file),true);foreach($data as $item)DB::run("DELETE FROM users WHERE id=? AND google_sub LIKE 'load-test-%'",[$item['user_id']]);echo "Load test identities removed.\n";exit;}
$data=[];$source=DictionaryRepository::active();$lesson=(int)DB::run("SELECT id FROM lessons WHERE track='general' AND status='published' ORDER BY position LIMIT 1")->fetchColumn();
for($i=0;$i<50;$i++){
    Auth::startSession();$u=Auth::identity(['sub'=>'load-test-'.bin2hex(random_bytes(8)),'email'=>'load'.$i.'@vocalab.test','email_verified'=>true,'name'=>'Load '.$i]);$id=(int)$u['id'];DB::run('UPDATE users SET onboarding_step=7 WHERE id=?',[$id]);$_SESSION['user_id']=$id;$s=Learning::start($id,$lesson);DB::run("INSERT INTO review_cards(user_id,source_id,sense_id,skill,due_at) VALUES(?,?,388350,'recall',UTC_TIMESTAMP())",[$id,$source]);$card=(int)DB::connection()->lastInsertId();Learning::reveal($id,$card);$data[]=['user_id'=>$id,'session_id'=>session_id(),'csrf'=>$_SESSION['csrf'],'study_session'=>$s['id'],'card_id'=>$card];session_write_close();$_SESSION=[];session_id('');
}
file_put_contents($file,json_encode_safe($data));echo "Created 50 independent local-only users/sessions.\n";
