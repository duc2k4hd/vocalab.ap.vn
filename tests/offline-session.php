<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
use App\Repositories\DB;
use App\Services\{Auth,AccountDeletion};
if(PHP_SAPI!=='cli'||env('APP_ENV')==='production')throw new RuntimeException('Local tests only');
$file=ROOT.'/storage/private/offline-sessions.json';
if(($argv[1]??'')==='cleanup'){foreach(json_decode(file_get_contents($file),true) as $entry){$u=DB::one('SELECT * FROM users WHERE id=?',[$entry['user_id']]);if($u&&preg_match('/^offline-browser-[a-f0-9]{16}$/D',$u['google_sub'])){$u['profile']=json_decode($u['profile'],true);AccountDeletion::delete($u);}}echo "Offline browser fixtures cleaned\n";exit;}
$sessions=[];
foreach(['a','b'] as $label){Auth::startSession();$u=Auth::identity(['sub'=>'offline-browser-'.bin2hex(random_bytes(8)),'email'=>$label.'@offline.test','email_verified'=>true,'name'=>'Offline browser fixture']);DB::run('UPDATE users SET onboarding_step=7 WHERE id=?',[$u['id']]);session_regenerate_id(true);$_SESSION['user_id']=$u['id'];$sessions[$label]=['user_id'=>(int)$u['id'],'session_id'=>session_id(),'csrf'=>$_SESSION['csrf']];session_write_close();$_SESSION=[];session_id('');}
file_put_contents($file,json_encode_safe($sessions));echo "Created CLI-only offline browser fixtures\n";
