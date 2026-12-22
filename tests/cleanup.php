<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
use App\Repositories\DB;
use App\Services\AccountDeletion;
if(PHP_SAPI!=='cli'||env('APP_ENV')==='production')throw new RuntimeException('Local tests only');
$removed=0;
foreach(DB::all('SELECT * FROM users') as $user){
 if(!preg_match('/^(?:vocalab-local-test-(?:learner|admin)|curriculum-path-[a-f0-9]+|race-test-[a-f0-9]+|load-test-[a-f0-9-]+|extended-[a-f0-9]+|vocalab-domain-[a-f0-9]+|offline-(?:domain|browser)-[a-f0-9]{16})$/D',$user['google_sub']))continue;
 $user['profile']=json_decode($user['profile'],true);AccountDeletion::delete($user);$removed++;
}
foreach(DB::all("SELECT id,slug FROM lessons WHERE slug LIKE 'extended-%' ORDER BY id DESC") as $lesson){
 if(!preg_match('/^extended-[a-f0-9]{12}(?:-dependent)?$/D',$lesson['slug']))continue;
 DB::run('DELETE FROM lesson_items WHERE lesson_id=?',[$lesson['id']]);DB::run('DELETE FROM lessons WHERE id=?',[$lesson['id']]);
}
DB::run("DELETE FROM curriculum_slug_versions WHERE slug REGEXP '^extended-[a-f0-9]{12}(-dependent)?$'");
echo "Removed $removed CLI test identities and their owned private files.\n";
