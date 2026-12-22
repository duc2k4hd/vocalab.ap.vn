<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
use App\Repositories\DB;
use App\Services\DictionaryRepository;
$source=DictionaryRepository::active();$r=['timestamp'=>gmdate('c'),'php'=>PHP_VERSION,'mysql'=>DB::connection()->getAttribute(PDO::ATTR_SERVER_VERSION),'source_id'=>$source];
foreach(['words','definitions','word_senses','pronunciations','sense_classifications'] as $table)$r['counts'][$table]=(int)DB::run('SELECT COUNT(*) FROM '.$table.' WHERE source_id=?',[$source])->fetchColumn();
$r['classifications']=DB::all('SELECT classification_method,review_status,classifier_version,COUNT(*) total,SUM(cefr_level IS NOT NULL) verified_cefr FROM sense_classifications WHERE source_id=? GROUP BY classification_method,review_status,classifier_version',[$source]);
$r['curriculum']=DB::one("SELECT COUNT(DISTINCT l.id) lessons,COUNT(i.id) steps,COUNT(DISTINCT i.sense_id) senses,MIN(l.version) version FROM lessons l JOIN lesson_items i ON i.lesson_id=l.id WHERE l.status='published' AND l.track='general'");
$r['curriculum_by_track']=DB::all("SELECT l.track,COUNT(DISTINCT l.id) lessons,COUNT(i.id) steps,COUNT(DISTINCT i.sense_id) senses FROM lessons l JOIN lesson_items i ON i.lesson_id=l.id WHERE l.status='published' GROUP BY l.track");
$r['topics']=DB::one('SELECT COUNT(DISTINCT t.id) topics,COUNT(st.sense_id) mapped_senses FROM topics t LEFT JOIN sense_topics st ON st.topic_id=t.id');
$r['rank_coverage']=DB::one('SELECT COUNT(DISTINCT rank_position) ranks,MIN(rank_position) first_rank,MAX(rank_position) last_rank FROM sense_classifications WHERE source_id=?',[$source]);
file_put_contents(ROOT.'/storage/report-snapshot.json',json_encode($r,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));echo json_encode($r,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),PHP_EOL;
