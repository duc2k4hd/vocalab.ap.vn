<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class Curriculum {
    public const VERSION=5;
    public static function build(bool $dry=false): array {
        $source=DictionaryRepository::active();$sets=require ROOT.'/database/seeds/foundation.php';
        if($dry)return ['lessons'=>count($sets),'version'=>self::VERSION,'published_only_editorial'=>true,'extensions'=>ExtensionCurriculum::build(true),'specialist'=>ExtensionCurriculum::build(true,'specialist'),'remaining_senses'=>'ranked, unverified; not automatically published'];
        $foundation=DB::transaction(function()use($source,$sets){$previous=null;$items=0;
            foreach($sets as $i=>$set){
                DB::run("INSERT IGNORE INTO lessons(slug,version,track,level,unit_number,position,title,objective,status,prerequisite_id,is_checkpoint) VALUES(?,?,'general','Foundation',?,?,?,?,'published',?,?)",[$set['slug'],self::VERSION,(int)floor($i/3)+1,$i+1,$set['title'],$set['objective'],$previous,(int)($set['checkpoint']??false)]);
                $lesson=DB::one('SELECT * FROM lessons WHERE slug=? AND version=?',[$set['slug'],self::VERSION]);$position=0;
                foreach($set['words'] as $entry){
                    [$word,$meaning,$sentence,$translation]=$entry;
                    $mapping=['hello'=>388350,'goodbye'=>522454,'please'=>328640,'sorry'=>399306,'thanks'=>415102,'mother'=>327762,'father'=>399953,'sister'=>178616,'brother'=>402341,'family'=>634240,'water'=>136396,'bread'=>323064,'milk'=>327645,'rice'=>176461,'apple'=>322301,'go'=>226536,'come'=>428067,'eat'=>634223,'drink'=>428537,'read'=>506750];
                    $mapping+=['I'=>633940,'you'=>427480,'we'=>253257,'they'=>181613,'she'=>430524,'one'=>328094,'two'=>425916,'three'=>181676,'four'=>326041,'five'=>159291,'morning'=>327755,'today'=>264338,'tomorrow'=>424820,'day'=>184100,'night'=>170732,'book'=>202217,'pen'=>328424,'door'=>399829,'table'=>634355,'chair'=>323546];
                    $s=DB::one('SELECT s.id,s.word_id,d.pos FROM words w JOIN word_senses s ON s.source_id=w.source_id AND s.word_id=w.id JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id WHERE w.source_id=? AND w.word=? AND s.id=?',[$source,$word,$mapping[$word]??0]);
                    if(!$s)throw new \RuntimeException('No matching reviewed sense: '.$word.' / '.$meaning);
                    $ipa=DB::all('SELECT ipa,region FROM pronunciations WHERE source_id=? AND word_id=?',[$source,$s['word_id']]);
                    $base=['word'=>$word,'meaning'=>$meaning,'sentence'=>$sentence,'translation'=>$translation,'ipa'=>$ipa,'pos'=>$s['pos']];
                    $base['usage_label']=['hello'=>'lời chào','goodbye'=>'lời tạm biệt','please'=>'lời nhờ lịch sự','sorry'=>'lời xin lỗi','thanks'=>'lời cảm ơn'][$word]??null;
                    $base['usage_label']??=['I'=>'đại từ chủ ngữ','one'=>'số lượng','two'=>'số lượng','three'=>'số lượng','four'=>'số lượng','five'=>'số lượng','table'=>'danh từ · cái bàn'][$word]??null;
                    $tokens=preg_split('/\s+/',$sentence);$tokens=array_merge(array_slice($tokens,2),array_slice($tokens,0,2));
                    $exercises=[
                        ['introduce','recognition','Làm quen với một nghĩa mới',$base,[$word],'Đọc nghĩa và ví dụ trước khi tiếp tục.'],
                        ['choice','recognition','Trong câu “'.$sentence.'”, “'.$word.'” có nghĩa gì?',['options'=>self::choices($meaning,$sets), 'sentence'=>$sentence,'word'=>$word],[$meaning],$translation],
                        ['typing','recall','Điền từ tiếng Anh: '.$meaning,['sentence'=>preg_replace('/\b'.preg_quote($word,'/').'\b/iu','____',$sentence),'word_hint'=>mb_substr($word,0,1).'…','case_sensitive'=>$word==='I'],[$word],'Đáp án: '.$word.'. '.$translation],
                        ['listening','listening','Nghe và gõ lại từ tiếng Anh.',['audio_text'=>$word,'sentence'=>''],[$word],'Từ vừa nghe là “'.$word.'”. '.$translation],
                        ['reorder','recall','Sắp xếp các phần để thành câu.',['tokens'=>$tokens,'translation'=>$translation],self::sentenceAnswers($sentence),$translation],
                    ];
                    if(($set['checkpoint']??false))array_shift($exercises);
                    foreach($exercises as [$kind,$skill,$prompt,$payload,$answers,$explanation]){DB::run('INSERT IGNORE INTO lesson_items(lesson_id,source_id,sense_id,position,kind,skill,prompt,payload,accepted_answers,explanation,provenance) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$lesson['id'],$source,$s['id'],++$position,$kind,$skill,$prompt,json_encode_safe($payload),json_encode_safe($answers),$explanation,'VocaLab editorial Foundation v'.self::VERSION.'; sense mapping from '.$source]);$items++;}
                }
                if(empty($set['checkpoint'])){
                    [$word,$meaning,$sentence,$translation]=$set['words'][0];$sense=DB::one('SELECT source_id,sense_id FROM lesson_items WHERE lesson_id=? ORDER BY position LIMIT 1',[$lesson['id']]);
                    foreach([['speaking','speaking','Đọc lại câu. Có thể để sau nếu chưa tiện dùng micro.'],['writing','writing','Thử viết một câu của riêng bạn.']] as [$kind,$skill,$prompt]){DB::run('INSERT IGNORE INTO lesson_items(lesson_id,source_id,sense_id,position,kind,skill,prompt,payload,accepted_answers,explanation,provenance) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$lesson['id'],$source,$sense['sense_id'],++$position,$kind,$skill,$prompt,json_encode_safe(['word'=>$word,'sentence'=>$sentence,'meaning'=>$meaning,'optional'=>true]),'["practice_done"]','Bước luyện tập tùy chọn, không tự tạo điểm hay mastery.','VocaLab editorial Foundation v'.self::VERSION]);$items++;}
                }
                $previous=$lesson['id'];
            }
            foreach($sets as $set)DB::run("UPDATE lessons SET status='archived' WHERE slug=? AND version<?",[$set['slug'],self::VERSION]);
            return ['lessons'=>count($sets),'items'=>$items,'version'=>self::VERSION,'remaining'=>'Unverified senses remain searchable and ranked; excluded from published curriculum until review.'];
        });
        $extensions=ExtensionCurriculum::build();$specialist=ExtensionCurriculum::build(false,'specialist');return $foundation+['extensions'=>$extensions,'specialist'=>$specialist,'topics'=>Topics::seed()];
    }
    private static function choices(string $correct,array $sets): array {
        $all=[];foreach($sets as $set)foreach($set['words'] as $word)if($word[1]!==$correct)$all[]=$word[1];$all=array_values(array_unique($all));
        $n=abs(crc32($correct));$choices=[$correct,$all[$n%count($all)],$all[($n+3)%count($all)],$all[($n+7)%count($all)]];$choices=array_values(array_unique($choices));sort($choices);return $choices;
    }
    private static function sentenceAnswers(string $sentence): array {
        $variants=['I will come tomorrow.'=>'Tomorrow I will come.','She will read tomorrow.'=>'Tomorrow she will read.','Her book is on the chair.'=>'On the chair is her book.','Please close the door.'=>'Close the door, please.','Please open the door.'=>'Open the door, please.','Please come here.'=>'Come here, please.','I drink water every day.'=>'Every day I drink water.','I drink tea in the morning.'=>'In the morning I drink tea.','I read a book every night.'=>'Every night I read a book.','I eat bread for breakfast.'=>'For breakfast I eat bread.','We cook rice every day.'=>'Every day we cook rice.','She buys bread at the shop.'=>'At the shop she buys bread.','They eat dinner at home.'=>'At home they eat dinner.','Goodbye, see you tomorrow.'=>'See you tomorrow. Goodbye.'];
        return isset($variants[$sentence])?[$sentence,$variants[$sentence]]:[$sentence];
    }
}
