<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class DictionaryRepository {
    public static function active(): string { $r=DB::one('SELECT id FROM dictionary_sources WHERE active=1');if(!$r)throw new HttpError(503,'Từ điển đang được nhập. Vui lòng thử lại sau.');return $r['id']; }
    public static function sense(string $source,int $id): array {
        $r=DB::one('SELECT s.*,w.word,w.kind,d.pos,COALESCE(o.definition,d.definition) AS definition,c.cefr_level,c.review_status,c.difficulty_score FROM word_senses s JOIN words w ON w.source_id=s.source_id AND w.id=s.word_id JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id LEFT JOIN dictionary_overrides o ON o.source_id=s.source_id AND o.sense_id=s.id LEFT JOIN sense_classifications c ON c.source_id=s.source_id AND c.sense_id=s.id WHERE s.source_id=? AND s.id=?',[$source,$id]);
        if(!$r)throw new HttpError(404,'Không tìm thấy nghĩa này.');unset($r['raw']);$r['topics']=DB::all('SELECT t.id,t.slug,t.title FROM sense_topics st JOIN topics t ON t.id=st.topic_id WHERE st.source_id=? AND st.sense_id=? ORDER BY t.title',[$source,$id]);return $r;
    }
    public static function word(int $id,?int $userId=null): array {
        $source=self::active();$w=DB::one('SELECT id,word,kind,source_id FROM words WHERE source_id=? AND id=?',[$source,$id]);if(!$w)throw new HttpError(404,'Không tìm thấy từ.');
        $w['senses']=DB::all('SELECT s.id,COALESCE(o.definition,d.definition) AS definition,d.pos,s.example,c.cefr_level,c.review_status,c.difficulty_score FROM word_senses s JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id LEFT JOIN dictionary_overrides o ON o.source_id=s.source_id AND o.sense_id=s.id LEFT JOIN sense_classifications c ON c.source_id=s.source_id AND c.sense_id=s.id WHERE s.source_id=? AND s.word_id=? ORDER BY s.id',[$source,$id]);
        $audio=DB::all('SELECT sense_id,accent,voice,spoken_text,ipa FROM sense_audio_mappings WHERE source_id=? AND approved=1 AND sense_id IN (SELECT id FROM word_senses WHERE source_id=? AND word_id=?)',[$source,$source,$id]);foreach($w['senses'] as &$sense)$sense['audio_mappings']=array_values(array_filter($audio,fn($a)=>(int)$a['sense_id']===(int)$sense['id']));unset($sense);
        $w['pronunciations']=DB::all('SELECT ipa,region FROM pronunciations WHERE source_id=? AND word_id=?',[$source,$id]);
        $topics=DB::all('SELECT st.sense_id,t.id,t.slug,t.title FROM sense_topics st JOIN topics t ON t.id=st.topic_id JOIN word_senses s ON s.source_id=st.source_id AND s.id=st.sense_id WHERE st.source_id=? AND s.word_id=? ORDER BY t.title',[$source,$id]);foreach($w['senses'] as &$sense)$sense['topics']=array_values(array_filter($topics,fn($t)=>(int)$t['sense_id']===(int)$sense['id']));unset($sense);
        $w['related']=DB::all('SELECT id,word FROM words WHERE source_id=? AND search_key LIKE ? ESCAPE \'!\' ORDER BY search_key LIMIT 10',[$source,self::escape(mb_strtolower($w['word'])).' %']);
        if($userId!==null)$w['saved']=DB::all('SELECT sw.sense_id,sw.note,sw.collection_id FROM saved_words sw JOIN word_senses s ON s.source_id=sw.source_id AND s.id=sw.sense_id WHERE sw.user_id=? AND sw.source_id=? AND s.word_id=?',[$userId,$source,$id]);
        return $w;
    }
    public static function escape(string $s): string { return strtr($s,['!'=>'!!','%'=>'!%','_'=>'!_']); }
    public static function search(array $p,int $userId): array {
        $source=self::active();$q=mb_substr(DictionaryImport::normalize((string)($p['q']??'')),0,120);$page=max(1,min(10000,(int)($p['page']??1)));$size=20;$offset=($page-1)*$size;
        $params=[$source];$where='w.source_id=?';
        if($q!==''){
            $key=mb_strtolower($q);
            if(($p['language']??'en')==='vi'){
                if(mb_strlen($q)<3){$where.=" AND EXISTS(SELECT 1 FROM word_senses s JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id WHERE s.source_id=w.source_id AND s.word_id=w.id AND d.definition LIKE ? ESCAPE '!')";$params[]=self::escape($q).'%';}
                else{$where.=' AND EXISTS(SELECT 1 FROM word_senses s JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id WHERE s.source_id=w.source_id AND s.word_id=w.id AND MATCH(d.definition) AGAINST(? IN NATURAL LANGUAGE MODE))';$params[]=$q;}
            }
            else{$where.=" AND w.search_key LIKE ? ESCAPE '!'";$params[]=self::escape($key).'%';}
        }
        if(!empty($p['kind'])){$where.=' AND w.kind=?';$params[]=$p['kind'];}
        if(!empty($p['topic'])){$where.=' AND EXISTS(SELECT 1 FROM sense_topics st JOIN topics t ON t.id=st.topic_id JOIN word_senses ts ON ts.source_id=st.source_id AND ts.id=st.sense_id WHERE st.source_id=w.source_id AND ts.word_id=w.id AND t.slug=?)';$params[]=mb_substr((string)$p['topic'],0,100);}
        if(!empty($p['pos'])){$where.=' AND EXISTS(SELECT 1 FROM word_senses sp JOIN definitions dp ON dp.source_id=sp.source_id AND dp.id=sp.definition_id WHERE sp.source_id=w.source_id AND sp.word_id=w.id AND dp.normalized_pos=?)';$params[]=DictionaryImport::pos((string)$p['pos']);}
        if(($p['learned']??'')==='1'){$where.=' AND EXISTS(SELECT 1 FROM learned_senses ls JOIN word_senses sl ON sl.source_id=ls.source_id AND sl.id=ls.sense_id WHERE ls.user_id=? AND sl.source_id=w.source_id AND sl.word_id=w.id)';$params[]=$userId;}
        if(!empty($p['level'])){$where.=' AND EXISTS(SELECT 1 FROM vocabulary_profiles vp WHERE vp.headword=w.word AND vp.cefr_level=?)';$params[]=mb_substr((string)$p['level'],0,2);}
        if(($p['saved']??'')==='1'){$where.=' AND EXISTS(SELECT 1 FROM saved_words sw JOIN word_senses ss ON ss.source_id=sw.source_id AND ss.id=sw.sense_id WHERE sw.user_id=? AND ss.source_id=w.source_id AND ss.word_id=w.id)';$params[]=$userId;}
        $order='w.search_key,w.id';if($q!==''&&($p['language']??'en')==='en'){$order='(w.search_key=?) DESC,w.search_key,w.id';$params[]=mb_strtolower($q);}
        $snippet='';$snippetParams=[];if(!empty($p['topic'])){$snippet=' AND EXISTS(SELECT 1 FROM sense_topics st JOIN topics t ON t.id=st.topic_id WHERE st.source_id=s.source_id AND st.sense_id=s.id AND t.slug=?)';$snippetParams[]=mb_substr((string)$p['topic'],0,100);}
        $rows=DB::all("SELECT w.id,w.word,w.kind,w.source_id,(SELECT COALESCE(o.definition,d.definition) FROM word_senses s JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id LEFT JOIN dictionary_overrides o ON o.source_id=s.source_id AND o.sense_id=s.id WHERE s.source_id=w.source_id AND s.word_id=w.id $snippet ORDER BY s.id LIMIT 1) AS definition FROM words w WHERE $where ORDER BY $order LIMIT ".($size+1)." OFFSET $offset",array_merge($snippetParams,$params));
        $fuzzy=false;
        if(!$rows&&$page===1&&($p['language']??'en')==='en'&&empty($p['pos'])&&empty($p['kind'])&&empty($p['saved'])&&empty($p['learned'])&&empty($p['level'])&&empty($p['topic'])&&preg_match('/^[a-z]{3,30}$/i',$q)){
            $candidates=DB::all("SELECT id,word,kind,source_id,search_key FROM words WHERE source_id=? AND search_key LIKE ? ESCAPE '!' ORDER BY search_key LIMIT 100",[$source,self::escape(mb_strtolower(substr($q,0,2))).'%']);
            foreach($candidates as $candidate)if(levenshtein(mb_strtolower($q),$candidate['search_key'])<=1){unset($candidate['search_key']);$candidate['definition']='Gợi ý gần đúng · mở để xem đúng nghĩa';$rows[]=$candidate;}$fuzzy=(bool)$rows;
        }
        return ['items'=>array_slice($rows,0,$size),'page'=>$page,'has_more'=>count($rows)>$size&&!$fuzzy,'query'=>$q,'fuzzy'=>$fuzzy];
    }
    public static function diff(string $old,string $new): array {
        $r=['old'=>$old,'new'=>$new,'tables'=>[]];foreach(['words','definitions','word_senses','pronunciations'] as $table){$r['tables'][$table]=['added'=>(int)DB::run('SELECT COUNT(*) FROM '.$table.' n LEFT JOIN '.$table.' o ON o.id=n.id AND o.source_id=? WHERE n.source_id=? AND o.id IS NULL',[$old,$new])->fetchColumn(),'removed'=>(int)DB::run('SELECT COUNT(*) FROM '.$table.' o LEFT JOIN '.$table.' n ON n.id=o.id AND n.source_id=? WHERE o.source_id=? AND n.id IS NULL',[$new,$old])->fetchColumn(),'changed'=>(int)DB::run('SELECT COUNT(*) FROM '.$table.' o JOIN '.$table.' n ON n.id=o.id WHERE o.source_id=? AND n.source_id=? AND o.raw<>n.raw',[$old,$new])->fetchColumn()];}return $r;
    }
}
