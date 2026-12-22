<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class ContentJobs {
    public static function estimate(string $kind,array $ids):array {
        if(!in_array($kind,['ai_classify','ai_generate'],true)||!$ids||count($ids)>20)throw new HttpError(422,'Chọn loại tác vụ và tối đa 20 nghĩa.');
        $ids=array_values(array_unique(array_map('intval',$ids)));$source=DictionaryRepository::active();$c=AI::config();$purpose=$kind==='ai_classify'?'classification':'generation';$c['model']=$c['models'][$purpose]??$c['model'];$input=0;$money=0;$known=true;
        foreach($ids as $id){$sense=DictionaryRepository::sense($source,$id);$tokens=strlen(json_encode_safe(['word'=>$sense['word'],'pos'=>$sense['pos'],'meaning'=>$sense['definition'],'example'=>$sense['example']]))+4096;$input+=$tokens;$quote=AIBudget::quote($c,$tokens);$known=$known&&$quote['price_snapshot']!==null;$money+=$quote['cost_reserved'];}
        return ['dry_run'=>true,'requests'=>count($ids),'model'=>$c['model'],'input_token_reservation_estimate'=>$input,'output_token_limit_total'=>count($ids)*min(1500,(int)($c['max_tokens']??700)),'estimate_usd'=>$known?$money:null,'money_estimate_known'=>$known,'policy'=>'Planning only: bytes plus prompt allowance estimate tokens conservatively. No AI request or job created; provider usage may differ.'];
    }
    public static function enqueue(int $actor,string $kind,array $ids): array {
        if(!in_array($kind,['ai_classify','ai_generate'],true))throw new HttpError(422,'Loại job không hợp lệ.');
        $ids=array_values(array_unique(array_map('intval',$ids)));if(!$ids||count($ids)>20)throw new HttpError(422,'Chọn từ 1 đến 20 nghĩa mỗi batch.');
        $source=DictionaryRepository::active();$count=0;
        foreach($ids as $id){DictionaryRepository::sense($source,$id);$payload=['source_id'=>$source,'sense_id'=>$id,'actor_id'=>$actor,'prompt_version'=>'editorial-ai-1'];$count+=DB::run('INSERT IGNORE INTO jobs(kind,payload,dedupe_key,available_at) VALUES(?,?,?,UTC_TIMESTAMP())',[$kind,json_encode_safe($payload),$kind.':'.$source.':'.$id.':1'])->rowCount();}
        Operations::audit($actor,'jobs.enqueue',$kind,['requested'=>count($ids),'queued'=>$count]);return ['queued'=>$count,'requested'=>count($ids)];
    }
    public static function process(array $job): array {
        if($job['kind']==='audio_prewarm'){$p=json_decode($job['payload'],true);return SenseAudio::synthesize($p['source_id'],(int)$p['sense_id'],$p['accent']);}
        if($job['kind']==='file_delete'){$p=json_decode($job['payload'],true);return AccountDeletion::removeFiles($p['files']??[]);}
        if($job['kind']==='dictionary_export'){$p=json_decode($job['payload'],true);return DictionaryExport::create($p['source_id'],(int)$job['id']);}
        $p=json_decode($job['payload'],true);$sense=DictionaryRepository::sense($p['source_id'],(int)$p['sense_id']);
        $input=json_encode_safe(['word'=>$sense['word'],'pos'=>$sense['pos'],'meaning'=>$sense['definition'],'example'=>$sense['example']]);
        if($job['kind']==='ai_classify'){
            $r=AI::chat((int)$p['actor_id'],'Phân loại ước lượng đúng một nghĩa sau. Chỉ trả JSON object {"cefr_level":null hoặc "A1"|"A2"|"B1"|"B2"|"C1"|"C2","confidence":số 0..1,"reason":"lý do tiếng Việt"}. Từ hiếm/chuyên ngành không mặc định C2. Dữ liệu: '.$input,'classification');
            $o=self::json($r['message']);if(!array_key_exists('cefr_level',$o)||!in_array($o['cefr_level'],[null,'A1','A2','B1','B2','C1','C2'],true)||!is_numeric($o['confidence']??null)||$o['confidence']<0||$o['confidence']>1||!is_string($o['reason']??null)||mb_strlen($o['reason'])>1000)throw new HttpError(502,'AI classification không đúng schema. Không cập nhật dữ liệu.');
            DB::run("UPDATE sense_classifications SET cefr_level=?,level_source='AI estimate: not a verified CEFR source',confidence=?,classification_method='ai_estimate',review_status='needs_review',classifier_version='ai-1',classified_at=UTC_TIMESTAMP(),reason=? WHERE source_id=? AND sense_id=? AND review_status<>'approved'",[$o['cefr_level'],$o['confidence'],$o['reason'],$p['source_id'],$p['sense_id']]);return $o;
        }
        $r=AI::chat((int)$p['actor_id'],'Tạo đúng một bài tập điền từ theo nghĩa dữ liệu, chưa xuất bản. Chỉ trả JSON object {"kind":"typing","prompt":"câu hướng dẫn tiếng Việt","sentence":"câu tiếng Anh có ____ thay đúng từ mục tiêu","accepted_answers":["từ mục tiêu"],"explanation":"lý do ngắn tiếng Việt"}. Không HTML. Dữ liệu: '.$input,'generation');
        $o=self::json($r['message']);self::validateExercise($o,$sense['word']);return $o+['source_id'=>$p['source_id'],'sense_id'=>$p['sense_id'],'word'=>$sense['word']];
    }
    public static function json(string $text): array {$text=preg_replace('/^```(?:json)?\s*|\s*```$/u','',trim($text));try{$o=json_decode($text,true,16,JSON_THROW_ON_ERROR);}catch(\JsonException){throw new HttpError(502,'AI trả JSON lỗi. Job không được xuất bản.');}if(!is_array($o)||array_is_list($o))throw new HttpError(502,'AI cần trả JSON object.');return $o;}
    public static function validateExercise(array $o,string $word): void {
        if(($o['kind']??'')!=='typing'||!is_string($o['prompt']??null)||!is_string($o['sentence']??null)||!str_contains($o['sentence'],'____')||mb_strlen($o['sentence'])>300||!is_array($o['accepted_answers']??null)||!in_array($word,$o['accepted_answers'],true)||!is_string($o['explanation']??null)||mb_strlen($o['explanation'])>1000)throw new HttpError(502,'Bài AI thiếu cấu trúc hoặc không khớp từ mục tiêu.');
        foreach($o['accepted_answers'] as $answer)if(!is_string($answer)||mb_strlen($answer)>100)throw new HttpError(502,'Đáp án AI không hợp lệ.');
        foreach(['prompt','sentence','explanation'] as $key)if(strip_tags($o[$key])!==$o[$key])throw new HttpError(502,'Nội dung AI có markup không được phép.');
    }
    public static function publish(int $jobId,int $actor): array {
        return DB::transaction(function()use($jobId,$actor){$job=DB::one("SELECT * FROM jobs WHERE id=? AND kind='ai_generate' FOR UPDATE",[$jobId]);if(!$job||$job['status']!=='review')throw new HttpError(409,'Job chưa ở trạng thái chờ duyệt.');$o=json_decode($job['result'],true);self::validateExercise($o,$o['word']);
            // Generated content stays in a separate elective track and never replaces the main curriculum.
            DB::run("INSERT INTO lessons(slug,version,track,level,unit_number,position,title,objective,status) VALUES(?,1,'elective','unverified',1,10000,?,?,'published')",['generated-'.$jobId,'Luyện thêm: '.$o['word'],'Bài tự chọn đã được editor duyệt, không cấp CEFR.']);$lesson=DB::connection()->lastInsertId();
            DB::run('INSERT INTO lesson_items(lesson_id,source_id,sense_id,position,kind,skill,prompt,payload,accepted_answers,explanation,provenance) VALUES(?,?,?,1,?,?,?,?,?,?,?)',[$lesson,$o['source_id'],$o['sense_id'],'typing','recall',$o['prompt'],json_encode_safe(['sentence'=>$o['sentence']]),json_encode_safe($o['accepted_answers']),$o['explanation'],'9router generated, editorial approval by user '.$actor.', job '.$jobId]);DB::run("UPDATE jobs SET status='published' WHERE id=?",[$jobId]);Operations::audit($actor,'generation.publish',(string)$jobId,['lesson_id'=>$lesson]);return ['lesson_id'=>$lesson];});
    }
}
