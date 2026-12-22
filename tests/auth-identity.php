<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';require __DIR__.'/isolated.php';
use App\Repositories\DB;
use App\Services\Auth;
$results=[];
function identityCheck(string $name,callable $f):void{global $results;try{$f();$results[]=['case'=>$name,'status'=>'pass'];echo "PASS $name\n";}catch(Throwable $e){$results[]=['case'=>$name,'status'=>'fail','error'=>$e->getMessage()];echo "FAIL $name: ",$e->getMessage(),"\n";}}
function identityAssert(bool $v):void{if(!$v)throw new RuntimeException('Identity assertion failed');}
identityCheck('same subject refreshes verified Google email and preserves customized profile',function(){
    $u=Auth::identity(['sub'=>'same-sub','email'=>'old@example.test','email_verified'=>true,'name'=>'Original']);
    DB::run('UPDATE users SET name=?,avatar=?,profile=? WHERE id=?',['Tên riêng','/api/v1/avatar/custom',json_encode_safe(['contact_email'=>'contact@example.test','contact_verified_at'=>'2026-12-22']),$u['id']]);
    $next=Auth::identity(['sub'=>'same-sub','email'=>'new@example.test','email_verified'=>true,'name'=>'Changed Google','picture'=>'https://example.test/picture']);
    identityAssert($next['id']===$u['id']&&$next['email']==='new@example.test'&&$next['name']==='Tên riêng'&&$next['avatar']==='/api/v1/avatar/custom'&&json_decode($next['profile'],true)['contact_email']==='contact@example.test');
    $unverified=Auth::identity(['sub'=>'same-sub','email'=>'unverified@example.test','email_verified'=>false]);identityAssert($unverified['email']==='new@example.test');
    identityAssert((int)DB::run("SELECT COUNT(*) FROM email_outbox WHERE user_id=? AND kind='welcome'",[$u['id']])->fetchColumn()===1);
});
identityCheck('matching email never merges distinct Google subjects',function(){
    $a=Auth::identity(['sub'=>'subject-a','email'=>'shared@example.test','email_verified'=>true]);$b=Auth::identity(['sub'=>'subject-b','email'=>'shared@example.test','email_verified'=>true]);identityAssert($a['id']!==$b['id']);
});
identityCheck('return path keeps learner deep links and rejects external or malformed destinations',function(){
    foreach(['/app','/app/lesson/123?resume=1','/app/dictionary?q=bank#sense-1'] as $path)identityAssert(Auth::returnPath($path)===$path);
    foreach(['//evil.test/app','https://evil.test/app','/admin','/application','/app\\evil',"/app\r\nLocation: https://evil.test",'/app/%0d%0aevil','/app/%5cevil',[],null] as $path)identityAssert(Auth::returnPath($path)==='/app');
});
file_put_contents(ROOT.'/storage/auth-identity-results.json',json_encode(['timestamp'=>gmdate('c'),'environment'=>'isolated MySQL; identity policy only, no live Google consent','results'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));exit(count(array_filter($results,fn($r)=>$r['status']!=='pass'))?1:0);
