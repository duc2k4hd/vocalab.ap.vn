<?php
require dirname(__DIR__).'/bootstrap/app.php';
use App\Repositories\DB;
$sets=require ROOT.'/database/seeds/foundation.php';$done=[];
foreach($sets as $set)foreach($set['words'] as $entry){if(isset($done[$entry[0]]))continue;$done[$entry[0]]=true;echo $entry[0],"\n";echo json_encode(DB::all('SELECT s.id,d.pos,d.definition,s.example FROM words w JOIN word_senses s ON s.source_id=w.source_id AND s.word_id=w.id JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id WHERE w.word=? ORDER BY s.id LIMIT 12',[$entry[0]]),JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),"\n";}
