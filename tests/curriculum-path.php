<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
use App\Repositories\DB;
use App\Services\{Auth,Learning,AccountDeletion};
if(PHP_SAPI!=='cli'||env('APP_ENV')==='production')throw new RuntimeException('Local tests only');
Auth::startSession();$u=Auth::identity(['sub'=>'curriculum-path-'.bin2hex(random_bytes(8)),'email'=>'path@example.test','email_verified'=>true,'name'=>'Curriculum path test']);$id=(int)$u['id'];$_SESSION['user_id']=$id;
// Fixture-only allowance to exercise the whole path in one run; normal profile limits remain enforced.
$p=json_decode($u['preferences'],true);$p['new_limit']=200;DB::run('UPDATE users SET preferences=? WHERE id=?',[json_encode_safe($p),$id]);$steps=0;$results=[];
try{
 foreach(DB::all("SELECT * FROM lessons WHERE status='published' ORDER BY CASE WHEN track='general' THEN 0 ELSE 1 END,position,id") as $lesson){$session=Learning::start($id,(int)$lesson['id']);while($session['status']!=='completed'){$item=$session['item'];if(isset($item['accepted_answers']))throw new RuntimeException('Leaked answer key');$stored=DB::one('SELECT kind,accepted_answers FROM lesson_items WHERE id=?',[$item['id']]);$answer=$stored['kind']==='introduce'?'seen':json_decode($stored['accepted_answers'],true)[0];$payload=['event_id'=>Learning::uuid(),'state_version'=>$session['state_version'],'item_id'=>$item['id'],'answer'=>$answer,'latency_ms'=>1500];$r=Learning::answer($id,$session['id'],$payload);if(!$r['feedback']['correct'])throw new RuntimeException('Editorial answer failed: '.$item['id']);$session=$r['session'];$steps++;}
  if($session['score']!==100)throw new RuntimeException('Unexpected score');$results[]=['lesson'=>$lesson['slug']??$lesson['title'],'status'=>'pass','score'=>$session['score']];
 }
 $main=Learning::path($id);if(count($main)!==(int)DB::run("SELECT COUNT(*) FROM lessons WHERE status='published' AND track='general'")->fetchColumn()||array_filter($main,fn($l)=>$l['track']!=='general'))throw new RuntimeException('Specialist lessons leaked into main path');
 $count=(int)DB::run('SELECT COUNT(*) FROM user_lesson_progress WHERE user_id=?',[$id])->fetchColumn();if($count!==count($results)||$steps!==(int)DB::run("SELECT COUNT(*) FROM lesson_items i JOIN lessons l ON l.id=i.lesson_id WHERE l.status='published'")->fetchColumn())throw new RuntimeException('Incomplete path');echo 'PASS full published general and specialist paths: '.count($results).' lessons, '.$steps." steps, checkpoints and prerequisites\n";
 file_put_contents(ROOT.'/storage/curriculum-path-results.json',json_encode_safe(['timestamp'=>gmdate('c'),'lessons'=>$results,'steps'=>$steps,'pass'=>true]));
}finally{$u=Auth::user();if($u)AccountDeletion::delete($u);}
