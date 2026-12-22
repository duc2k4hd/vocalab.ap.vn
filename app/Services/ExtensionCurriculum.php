<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;

final class ExtensionCurriculum {
    public const REVISION=1;
    public static function build(bool $dry=false,string $track='general'): array {
        if(!in_array($track,['general','specialist'],true))throw new \InvalidArgumentException('Unsupported curriculum track');
        $sets=require ROOT.'/database/seeds/'.($track==='specialist'?'specialist':'extension').'.php';$version=Curriculum::VERSION*100+self::REVISION;
        if($dry)return ['lessons'=>count($sets)*3,'steps'=>count($sets)*74,'new_senses'=>count($sets)*10,'version'=>$version,'level_policy'=>'Communicative goals only; dictionary sense CEFR remains unchanged.'];
        $source=DictionaryRepository::active();
        return DB::transaction(function()use($sets,$version,$source,$track){
            $foundation=DB::one("SELECT id,position,unit_number FROM lessons WHERE track='general' AND level=? AND status='published' AND is_checkpoint=1 ORDER BY position DESC LIMIT 1",[$track==='specialist'?'B1':'Foundation']);
            if(!$foundation)throw new \RuntimeException('Build the Foundation prerequisite first.');
            $previous=(int)$foundation['id'];$position=(int)$foundation['position'];$slugs=[];$count=0;$steps=0;
            foreach($sets as $unit=>$set){
                if($track==='specialist')$previous=(int)$foundation['id'];
                $map=[];foreach($set['words'] as $entry){[$word,$senseId,$pos]=$entry;$s=DictionaryRepository::sense($source,$senseId);if($s['word']!==$word||DictionaryImport::pos($s['pos'])!==$pos)throw new \RuntimeException('Extension source mapping mismatch: '.$word);$map[$word]=$entry;}
                $groups=[array_slice($set['words'],0,5),array_slice($set['words'],5,5),[]];
                foreach($set['checks'] as $check){$entry=$map[$check[0]];$entry[4]=$check[1];$entry[5]=$check[2];$groups[2][]=$entry;}
                foreach($groups as $part=>$entries){
                    $checkpoint=$part===2;$slug=($track==='specialist'?'specialist':strtolower($set['level'])).'-'.$set['slug'].'-'.($part+1);$slugs[]=$slug;$title=$checkpoint?'Checkpoint · '.$set['title']:$set['titles'][$part];
                    DB::run("INSERT IGNORE INTO lessons(slug,version,track,level,unit_number,position,title,objective,status,prerequisite_id,is_checkpoint) VALUES(?,?,?,?,?,?,?,?,'published',?,?)",[$slug,$version,$track,$set['level'],($track==='specialist'?100:(int)$foundation['unit_number'])+$unit+1,++$position,$title,$set['objective'],$previous,(int)$checkpoint]);
                    $lesson=DB::one('SELECT id FROM lessons WHERE slug=? AND version=?',[$slug,$version]);$n=0;
                    foreach($entries as $entry){
                        [$word,$senseId,$pos,$meaning,$chunks,$translation]=$entry;$sentence=implode(' ',$chunks);
                        if(count($chunks)!==3||!preg_match('/\b'.preg_quote($word,'/').'\b/iu',$sentence))throw new \RuntimeException('Missing exact target in extension sentence: '.$word);
                        $ipa=DB::all('SELECT ipa,region FROM pronunciations WHERE source_id=? AND word_id=(SELECT word_id FROM word_senses WHERE source_id=? AND id=?)',[$source,$source,$senseId]);
                        $base=['word'=>$word,'meaning'=>$meaning,'sentence'=>$sentence,'translation'=>$translation,'pos'=>$pos,'ipa'=>$ipa,'goal_level'=>$set['level']];
                        $options=[$meaning,'lời chào','bánh mì','cây bút'];$offset=abs(crc32($word))%4;$options=array_merge(array_slice($options,$offset),array_slice($options,0,$offset));
                        $reordered=array_merge(array_slice($chunks,1),array_slice($chunks,0,1));$accepted=[$sentence];
                        if($sentence==='Please explain your decision to the rest of the team.')$accepted[]='Please explain to the rest of the team your decision.';
                        $items=[
                            ['introduce','recognition','Nghĩa trong một ngữ cảnh cụ thể',$base,[$word],'Đọc nghĩa và đối chiếu câu ví dụ. '.$translation],
                            ['choice','recognition','Trong câu “'.$sentence.'”, chọn nghĩa đã học của “'.$word.'”.',['options'=>$options,'sentence'=>$sentence],[$meaning],$translation],
                            ['typing','recall','Điền từ vừa học, bắt đầu bằng “'.mb_substr($word,0,1).'”: '.$meaning,['sentence'=>preg_replace('/\b'.preg_quote($word,'/').'\b/iu','____',$sentence),'word_hint'=>mb_substr($word,0,1).'…'],[$word],'Dùng “'.$word.'” theo nghĩa '.$meaning.'. '.$translation],
                            ['listening','listening','Nghe câu và gõ từ vừa học có nghĩa “'.$meaning.'”.',['audio_text'=>$sentence,'sentence'=>preg_replace('/\b'.preg_quote($word,'/').'\b/iu','____',$sentence)],[$word],$translation],
                            ['reorder','recall','Ghép ba cụm theo mẫu câu trong bản dịch.',['tokens'=>$reordered,'translation'=>$translation],$accepted,$translation],
                        ];
                        if($checkpoint)array_shift($items);
                        foreach($items as $item){self::insert((int)$lesson['id'],$source,$senseId,++$n,$item,$version,$set['level']);$steps++;}
                    }
                    if(!$checkpoint){$entry=$entries[0];$payload=['word'=>$entry[0],'meaning'=>$entry[3],'sentence'=>implode(' ',$entry[4]),'optional'=>true];
                        foreach([['speaking','speaking','Đọc câu mẫu, chú ý cách nhóm ý; có thể để sau.'],['writing','writing','Viết một câu mới dùng từ đích trong đúng nghĩa đã học; có thể để sau.']] as [$kind,$skill,$prompt]){self::insert((int)$lesson['id'],$source,$entry[1],++$n,[$kind,$skill,$prompt,$payload,['practice_done'],'Bước luyện tập tùy chọn; không tự tạo điểm CEFR, phát âm hoặc viết.'],$version,$set['level']);$steps++;}
                    }
                    $previous=(int)$lesson['id'];$count++;
                }
            }
            foreach($slugs as $slug)DB::run("UPDATE lessons SET status='archived' WHERE slug=? AND version<?",[$slug,$version]);
            return ['lessons'=>$count,'steps'=>$steps,'new_senses'=>count($sets)*10,'version'=>$version,'level_policy'=>'Task goals, not verified sense CEFR or a CEFR qualification.'];
        });
    }
    private static function insert(int $lesson,string $source,int $sense,int $position,array $item,int $version,string $level):void {
        [$kind,$skill,$prompt,$payload,$answers,$explanation]=$item;
        DB::run('INSERT IGNORE INTO lesson_items(lesson_id,source_id,sense_id,position,kind,skill,prompt,payload,accepted_answers,explanation,provenance) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$lesson,$source,$sense,$position,$kind,$skill,$prompt,json_encode_safe($payload),json_encode_safe($answers),$explanation,'VocaLab editorial extension v'.$version.'; pinned source '.$source.'; '.$level.' task goal only; sense CEFR not inferred']);
    }
}
