<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
use App\Repositories\DB;
$words=explode(' ','home school shop room park have want work help need travel ticket station journey arrive healthy exercise appointment advice borrow experience decision opportunity environment responsibility improve achieve avoid explain consider evidence approach impact benefit challenge assess maintain require establish adapt assumption implication perspective consensus constraint advocate justify undermine subtle coherent nuance ambiguity concession discrepancy paradox albeit notwithstanding ostensibly unequivocal mitigate');
$words=array_slice($argv,1)?:$words;
$source=App\Services\DictionaryRepository::active();
foreach($words as $word){$rows=DB::all('SELECT s.id,d.pos,d.definition FROM words w JOIN word_senses s ON s.source_id=w.source_id AND s.word_id=w.id JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id WHERE w.source_id=? AND w.word=? ORDER BY s.id',[$source,$word]);echo $word,': ',json_encode($rows,JSON_UNESCAPED_UNICODE),PHP_EOL;}
