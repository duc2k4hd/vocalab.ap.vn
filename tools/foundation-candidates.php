<?php
require dirname(__DIR__).'/bootstrap/app.php';
use App\Repositories\DB;
$source=App\Services\DictionaryRepository::active();
foreach(['I','you','we','they','she','one','two','three','four','five','morning','today','tomorrow','day','night','book','pen','door','table','chair','have','be','do','like','want','home','school','shop','room','park'] as $word){echo $word,': ',json_encode(DB::all('SELECT s.id,d.pos,d.definition FROM words w JOIN word_senses s ON s.source_id=w.source_id AND s.word_id=w.id JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id WHERE w.source_id=? AND w.word=? ORDER BY s.id LIMIT 8',[$source,$word]),JSON_UNESCAPED_UNICODE),PHP_EOL;}
