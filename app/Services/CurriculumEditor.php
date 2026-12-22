<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class CurriculumEditor {
    public static function draft(array $p,int $actor): array {
        $slug=$p['slug']??'';$title=trim((string)($p['title']??''));$objective=trim((string)($p['objective']??''));
        if(!is_string($slug)||!preg_match('/^[a-z0-9][a-z0-9-]{2,99}$/',$slug)||mb_strlen($title)<3||mb_strlen($title)>200||!$objective||mb_strlen($objective)>1000)throw new HttpError(422,'Cần slug 3–100 ký tự, tiêu đề và mục tiêu hợp lệ.');
        $track=$p['track']??'elective';$level=$p['level']??'unverified';if(!in_array($track,['general','elective','specialist'],true)||!in_array($level,['Foundation','A1','A2','B1','B2','C1','C2','unverified'],true))throw new HttpError(422,'Track hoặc mức tham khảo không hợp lệ.');
        $items=$p['items']??null;if(!is_array($items)||count($items)<1||count($items)>60)throw new HttpError(422,'Mỗi bản nháp cần từ 1 đến 60 bước.');
        $source=$p['source_id']??DictionaryRepository::active();$normalized=[];
        foreach($items as $item){
            if(!is_array($item))throw new HttpError(422,'Mỗi bước cần là JSON object.');$kind=$item['kind']??'';$skill=$item['skill']??'';
            if(!in_array($kind,['introduce','choice','typing','listening','reorder','speaking','writing'],true)||!in_array($skill,['recognition','recall','listening','speaking','writing'],true))throw new HttpError(422,'Dạng bài hoặc kỹ năng chưa được hỗ trợ.');
            $sense=DictionaryRepository::sense($source,(int)($item['sense_id']??0));$payload=$item['payload']??[];$answers=$item['accepted_answers']??[];
            if(!is_array($payload)||!is_array($answers)||!$answers||count($answers)>20)throw new HttpError(422,'Payload/đáp án phải là cấu trúc hợp lệ.');foreach($answers as $answer)if(!is_string($answer)||mb_strlen($answer)>500||!trim($answer))throw new HttpError(422,'Mỗi đáp án là văn bản không rỗng, tối đa 500 ký tự.');
            $prompt=trim((string)($item['prompt']??''));$explanation=trim((string)($item['explanation']??''));if(!$prompt||mb_strlen($prompt)>1000||!$explanation||mb_strlen($explanation)>2000)throw new HttpError(422,'Cần prompt và giải thích trong giới hạn độ dài.');
            if($kind==='choice'){if(!is_array($payload['options']??null)||count($payload['options'])<2||count($payload['options'])>6)throw new HttpError(422,'Trắc nghiệm cần 2–6 lựa chọn.');foreach($payload['options'] as $option)if(!is_string($option)||mb_strlen($option)>500)throw new HttpError(422,'Lựa chọn phải là văn bản.');if(array_diff($answers,$payload['options']))throw new HttpError(422,'Đáp án cần nằm trong các lựa chọn.');}
            if($kind==='reorder'&&(!is_array($payload['tokens']??null)||count($payload['tokens'])<2||count($payload['tokens'])>30))throw new HttpError(422,'Bài sắp xếp cần từ 2 đến 30 phần.');
            if($kind==='listening'&&(!is_string($payload['audio_text']??null)||mb_strlen($payload['audio_text'])>300))throw new HttpError(422,'Bài nghe cần audio_text không quá 300 ký tự.');
            if($kind==='introduce')$payload+=['word'=>$sense['word'],'meaning'=>$sense['definition'],'sentence'=>$sense['example'],'translation'=>'','pos'=>$sense['pos'],'ipa'=>[]];
            if(in_array($kind,['speaking','writing'],true))$payload+=['word'=>$sense['word'],'sentence'=>$sense['example'],'optional'=>true];
            $normalized[]=['source'=>$source,'sense'=>$sense['id'],'kind'=>$kind,'skill'=>$skill,'prompt'=>$prompt,'payload'=>$payload,'answers'=>$answers,'explanation'=>$explanation];
        }
        return DB::transaction(function()use($p,$slug,$title,$objective,$track,$level,$normalized,$actor){DB::one('SELECT id FROM users WHERE id=? FOR UPDATE',[$actor]);$version=(int)DB::run('SELECT COALESCE(MAX(version),0)+1 FROM lessons WHERE slug=?',[$slug])->fetchColumn();$prereq=!empty($p['prerequisite_id'])?(int)$p['prerequisite_id']:null;if($prereq&&!DB::one('SELECT id FROM lessons WHERE id=?',[$prereq]))throw new HttpError(422,'Không tìm thấy bài tiên quyết.');
            DB::run("INSERT INTO lessons(slug,version,track,level,unit_number,position,title,objective,status,prerequisite_id,is_checkpoint) VALUES(?,?,?,?,?,?,?,?,'draft',?,?)",[$slug,$version,$track,$level,max(1,min(999,(int)($p['unit_number']??1))),max(1,min(100000,(int)($p['position']??10000))),$title,$objective,$prereq,(int)($p['is_checkpoint']??false)]);$id=(int)DB::connection()->lastInsertId();
            foreach($normalized as $index=>$item)DB::run('INSERT INTO lesson_items(lesson_id,source_id,sense_id,position,kind,skill,prompt,payload,accepted_answers,explanation,provenance) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$id,$item['source'],$item['sense'],$index+1,$item['kind'],$item['skill'],$item['prompt'],json_encode_safe($item['payload']),json_encode_safe($item['answers']),$item['explanation'],'VocaLab editorial draft; approved creator '.$actor]);
            Operations::audit($actor,'curriculum.draft',(string)$id,['slug'=>$slug,'version'=>$version,'items'=>count($normalized)]);return ['id'=>$id,'version'=>$version,'status'=>'draft'];
        });
    }
    public static function status(int $id,string $status,int $actor): array {
        if(!in_array($status,['draft','review','published','archived'],true))throw new HttpError(422,'Trạng thái không hợp lệ.');
        return DB::transaction(function()use($id,$status,$actor){$lesson=DB::one('SELECT * FROM lessons WHERE id=? FOR UPDATE',[$id]);if(!$lesson)throw new HttpError(404,'Không tìm thấy bài học.');
            if($status==='published'){$count=(int)DB::run('SELECT COUNT(*) FROM lesson_items WHERE lesson_id=?',[$id])->fetchColumn();$minimum=$lesson['track']==='elective'?1:3;if($count<$minimum)throw new HttpError(422,'Bài chưa đủ nội dung để xuất bản.');if($lesson['prerequisite_id']&&!DB::one("SELECT id FROM lessons WHERE id=? AND status='published'",[$lesson['prerequisite_id']]))throw new HttpError(409,'Cần xuất bản bài tiên quyết trước.');}
            if($status==='archived'&&DB::one("SELECT id FROM lessons WHERE prerequisite_id=? AND status='published' LIMIT 1",[$id]))throw new HttpError(409,'Còn bài đang xuất bản phụ thuộc vào phiên bản này. Hoàn tất chuỗi phiên bản mới và lưu trữ các bài phụ thuộc trước.');
            DB::run('UPDATE lessons SET status=? WHERE id=?',[$status,$id]);Operations::audit($actor,'curriculum.status',(string)$id,['before'=>$lesson['status'],'after'=>$status]);return ['saved'=>true,'status'=>$status];});
    }
}
