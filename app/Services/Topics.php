<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class Topics {
    public static function listing(bool $empty=false): array {
        return DB::all('SELECT t.*,COUNT(st.sense_id) AS sense_count FROM topics t LEFT JOIN sense_topics st ON st.topic_id=t.id AND st.source_id=? GROUP BY t.id'.($empty?'':' HAVING COUNT(st.sense_id)>0').' ORDER BY t.title',[DictionaryRepository::active()]);
    }
    public static function create(array $p,int $actor):array {
        $slug=$p['slug']??'';$title=trim((string)($p['title']??''));$description=trim((string)($p['description']??''));
        if(!is_string($slug)||!preg_match('/^[a-z0-9][a-z0-9-]{2,99}$/D',$slug)||mb_strlen($title)<2||mb_strlen($title)>150||mb_strlen($description)>500)throw new HttpError(422,'Cần slug 3–100 ký tự, tên 2–150 ký tự và mô tả tối đa 500 ký tự.');
        return DB::transaction(function()use($slug,$title,$description,$actor){if(DB::one('SELECT id FROM topics WHERE slug=?',[$slug]))throw new HttpError(409,'Slug chủ đề đã tồn tại.');DB::run('INSERT INTO topics(slug,title,description) VALUES(?,?,?)',[$slug,$title,$description]);$id=(int)DB::connection()->lastInsertId();Operations::audit($actor,'topic.create',(string)$id,['slug'=>$slug,'title'=>$title]);return ['id'=>$id,'created'=>true];});
    }
    public static function assign(array $p,int $actor):array {
        $source=(string)($p['source_id']??DictionaryRepository::active());$sense=(int)($p['sense_id']??0);DictionaryRepository::sense($source,$sense);$ids=$p['topic_ids']??null;
        if(!is_array($ids)||!array_is_list($ids)||count($ids)>10)throw new HttpError(422,'Chọn tối đa 10 chủ đề cho một nghĩa.');
        foreach($ids as $id)if(!is_int($id)||!DB::one('SELECT id FROM topics WHERE id=?',[$id]))throw new HttpError(422,'Có chủ đề không hợp lệ.');$ids=array_values(array_unique($ids));
        return DB::transaction(function()use($source,$sense,$ids,$actor){DB::one('SELECT id FROM word_senses WHERE source_id=? AND id=? FOR UPDATE',[$source,$sense]);$before=DB::all('SELECT topic_id FROM sense_topics WHERE source_id=? AND sense_id=?',[$source,$sense]);DB::run('DELETE FROM sense_topics WHERE source_id=? AND sense_id=?',[$source,$sense]);DB::run('INSERT INTO sense_topic_reviews VALUES(?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE editor_id=?,reviewed_at=UTC_TIMESTAMP()',[$source,$sense,$actor,$actor]);foreach($ids as $id)DB::run('INSERT INTO sense_topics VALUES(?,?,?,?,?,UTC_TIMESTAMP())',[$source,$sense,$id,'Editorial topic assignment',$actor]);Operations::audit($actor,'sense.topics',(string)$sense,['source_id'=>$source,'before'=>array_column($before,'topic_id'),'after'=>$ids]);return ['saved'=>true,'topic_ids'=>$ids];});
    }
    public static function seed():array {
        $foundation=require ROOT.'/database/seeds/foundation.php';$sets=[];$names=['Chào hỏi và gia đình','Đồ ăn và hoạt động hằng ngày','Đại từ và số lượng','Thời gian và đồ vật'];
        foreach(array_chunk($foundation,3) as $i=>$lessons)$sets[]=['slug'=>'foundation-unit-'.($i+1),'title'=>$names[$i],'slugs'=>array_column($lessons,'slug')];
        foreach(require ROOT.'/database/seeds/extension.php' as $unit)$sets[]=['slug'=>$unit['slug'],'title'=>$unit['title'],'slugs'=>array_map(fn($n)=>strtolower($unit['level']).'-'.$unit['slug'].'-'.$n,[1,2,3])];
        foreach(require ROOT.'/database/seeds/specialist.php' as $unit)$sets[]=['slug'=>$unit['slug'],'title'=>$unit['title'],'slugs'=>array_map(fn($n)=>'specialist-'.$unit['slug'].'-'.$n,[1,2,3])];
        return DB::transaction(function()use($sets){foreach($sets as $set){DB::run('INSERT IGNORE INTO topics(slug,title,description) VALUES(?,?,?)',[$set['slug'],$set['title'],'Gắn với những nghĩa đã chọn trong chương trình VocaLab. Không tự suy luận cho toàn bộ từ điển.']);$topic=DB::one('SELECT id FROM topics WHERE slug=?',[$set['slug']]);$marks=implode(',',array_fill(0,count($set['slugs']),'?'));DB::run("INSERT IGNORE INTO sense_topics(source_id,sense_id,topic_id,provenance,editor_id,updated_at) SELECT DISTINCT i.source_id,i.sense_id,?,'VocaLab editorial curriculum mapping',NULL,UTC_TIMESTAMP() FROM lesson_items i JOIN lessons l ON l.id=i.lesson_id WHERE l.status='published' AND l.slug IN ($marks) AND NOT EXISTS(SELECT 1 FROM sense_topic_reviews r WHERE r.source_id=i.source_id AND r.sense_id=i.sense_id)",array_merge([$topic['id']],$set['slugs']));}return ['topics'=>count($sets),'mapped_senses'=>(int)DB::run('SELECT COUNT(DISTINCT sense_id) FROM sense_topics WHERE source_id=?',[DictionaryRepository::active()])->fetchColumn()];});
    }
}
