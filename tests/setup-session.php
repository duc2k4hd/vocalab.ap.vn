<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
use App\Services\Auth;
use App\Repositories\DB;
if(PHP_SAPI!=='cli'||env('APP_ENV')==='production')throw new RuntimeException('CLI local/test only');
Auth::startSession();
$role=$argv[1]??'learner';$sub='vocalab-local-test-'.$role;
if(in_array('--reset',$argv,true)){$old=DB::one('SELECT * FROM users WHERE google_sub=?',[$sub]);if($old){$old['profile']=json_decode($old['profile'],true);App\Services\AccountDeletion::delete($old);Auth::startSession();}}
if(in_array('--reset',$argv,true))DB::run('DELETE FROM rate_limits WHERE bucket=?',['oauth:127.0.0.1']);
$u=Auth::identity(['sub'=>$sub,'email'=>$role.'@vocalab.test','email_verified'=>true,'name'=>$role==='learner'?'Nguyễn Minh An':'VocaLab Test Admin']);
DB::run('UPDATE users SET role=? WHERE id=?',[$role==='admin'?'admin':'learner',$u['id']]);
if($role==='admin')DB::run('UPDATE users SET onboarding_step=7,permissions=? WHERE id=?',[json_encode_safe(['secrets'=>true]),$u['id']]);
session_regenerate_id(true);$_SESSION['user_id']=$u['id'];$session=['session_id'=>session_id(),'csrf'=>$_SESSION['csrf'],'user_id'=>$u['id'],'role'=>$role];session_write_close();
file_put_contents(ROOT.'/storage/private/test-session-'.$role.'.json',json_encode_safe($session));
echo 'Created CLI-only local test identity; session saved privately. User '.$u['id'].PHP_EOL;
