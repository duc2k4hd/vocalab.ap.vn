<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
use PDO;
use Normalizer;
final class DictionaryImport {
    public const COMMIT='68a5594836e6df8a3fab6eae5efda870ec8044f1';
    private const TABLES=['words'=>'words','definitions'=>'definitions','word_definitions'=>'word_senses','pronunciations'=>'pronunciations'];
    public function __construct(public readonly string $version=self::COMMIT){if(!preg_match('/^[a-f0-9]{40}$/',$version))throw new \InvalidArgumentException('Pin a full 40-character commit SHA');}
    public function sourcePath(): string {return ROOT.'/storage/imports/'.$this->version.'.db';}
    public function source(): PDO {
        $path=realpath($this->sourcePath()); if(!$path)throw new \RuntimeException('Run dictionary:download first');
        $d=new PDO('sqlite:file:'.str_replace('\\','/',$path).'?mode=ro',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        $d->exec('PRAGMA query_only=ON');return $d;
    }
    public function download(): array {
        $client=new \GuzzleHttp\Client(['timeout'=>180,'headers'=>['User-Agent'=>'VocaLab/1.0']]);
        $base='https://raw.githubusercontent.com/skypediacode/english-vietnamese-dictionary/'.$this->version.'/';
        $metaDir=ROOT.'/storage/imports/source/'.$this->version;if(!is_dir($metaDir))mkdir($metaDir,0750,true);
        foreach(['README.md','LICENSE','ATTRIBUTION.md','schema.sql'] as $file){$client->request('GET',$base.$file,['sink'=>$metaDir.'/'.$file]);copy($metaDir.'/'.$file,ROOT.'/storage/imports/source/'.$file);}
        $temp=$this->sourcePath().'.part';$client->request('GET',$base.'dictionary_en_vi.db',['sink'=>$temp]);
        $test=new PDO('sqlite:file:'.str_replace('\\','/',$temp).'?mode=ro');
        if($test->query('PRAGMA integrity_check')->fetchColumn()!=='ok')throw new \RuntimeException('Source integrity failed');
        $test=null;
        if(file_exists($this->sourcePath())) {if(hash_file('sha256',$temp)!==hash_file('sha256',$this->sourcePath()))throw new \RuntimeException('Pinned source changed');unlink($temp);} else rename($temp,$this->sourcePath());
        $meta=['source'=>'https://github.com/skypediacode/english-vietnamese-dictionary','commit'=>$this->version,'downloaded_at'=>gmdate('c'),'bytes'=>filesize($this->sourcePath()),'sha256'=>hash_file('sha256',$this->sourcePath()),'supplied_sha256'=>is_file(ROOT.'/docs/dictionary_en_vi.db')?hash_file('sha256',ROOT.'/docs/dictionary_en_vi.db'):null];
        file_put_contents($metaDir.'/manifest.json',json_encode_safe($meta));file_put_contents(ROOT.'/storage/imports/source/manifest.json',json_encode_safe($meta));return $meta;
    }
    public function inspect(): array {
        $d=$this->source();$result=['integrity'=>$d->query('PRAGMA integrity_check')->fetchColumn(),'foreign_key_errors'=>$d->query('PRAGMA foreign_key_check')->fetchAll(),'tables'=>[]];
        foreach(self::TABLES as $source=>$target) $result['tables'][$source]=['count'=>(int)$d->query('SELECT COUNT(*) FROM '.$source)->fetchColumn(),'schema'=>$d->query("SELECT sql FROM sqlite_master WHERE name='$source'")->fetchColumn()];
        return $result;
    }
    public static function normalize(string $s): string {return trim(preg_replace('/\s+/u',' ',Normalizer::normalize($s,Normalizer::FORM_C) ?: $s));}
    public static function pos(?string $pos): string {$pos=mb_strtolower(trim($pos??'other'));return ['n'=>'noun','name'=>'noun','v'=>'verb','phrasal_verb'=>'verb','a'=>'adjective','adj'=>'adjective','d'=>'adverb','adv'=>'adverb','e'=>'preposition','c'=>'conjunction','p'=>'pronoun','pron'=>'pronoun','o'=>'interjection','m'=>'numeral','z'=>'affix','prefix'=>'affix','s'=>'phrase','idiom'=>'idiom'][$pos]??$pos;}
    public function import(int $batch=500,int $maxBatches=0): array {
        $d=$this->source();$id=$this->version;
        DB::run('INSERT IGNORE INTO dictionary_sources (id,commit_sha,checksum,file_size,downloaded_at,checkpoints) VALUES (?,?,?,?,UTC_TIMESTAMP(),?)',[$id,$id,hash_file('sha256',$this->sourcePath()),filesize($this->sourcePath()),'{}']);
        $run=DB::one('SELECT * FROM dictionary_sources WHERE id=?',[$id]);
        if(!hash_equals($run['checksum'],hash_file('sha256',$this->sourcePath())))throw new \RuntimeException('Pinned source checksum changed. Import requires a new source version; existing normalized/raw data was not modified.');
        if(in_array($run['status'],['paused','canceled'],true))throw new \RuntimeException('Import is '.$run['status'].'; use dictionary:resume');
        $points=json_decode($run['checkpoints'],true);$batches=0;
        foreach(self::TABLES as $source=>$target){
            while(true){
                $state=DB::one('SELECT status FROM dictionary_sources WHERE id=?',[$id]);
                if(in_array($state['status'],['paused','canceled'],true)) return ['status'=>$state['status'],'checkpoints'=>$points];
                $s=$d->prepare('SELECT * FROM '.$source.' WHERE id > ? ORDER BY id LIMIT ?');$s->bindValue(1,$points[$source]??PHP_INT_MIN,PDO::PARAM_INT);$s->bindValue(2,$batch,PDO::PARAM_INT);$s->execute();$rows=$s->fetchAll();if(!$rows)break;
                DB::transaction(function()use($rows,$source,$target,$id,&$points){
                    foreach($rows as $row){
                        $raw=json_encode_safe($row);$r=$row;
                        if($source==='words'){$r['search_key']=mb_strtolower(self::normalize($r['word']));$r['kind']=str_contains($r['word'],' ')?'phrase':(preg_match('/^\p{Lu}/u',$r['word'])?'proper_noun':'headword');$r['word']=self::normalize($r['word']);}
                        elseif($source==='definitions'){$r['definition']=self::normalize($r['definition']);$r['normalized_pos']=self::pos($r['pos']);}
                        $r=['source_id'=>$id]+$r+['raw'=>$raw];
                        try {DB::run('INSERT INTO '.$target.' (`'.implode('`,`',array_keys($r)).'`) VALUES ('.implode(',',array_fill(0,count($r),'?')).') ON DUPLICATE KEY UPDATE id=id',array_values($r));}
                        catch(\PDOException $e){DB::run('INSERT IGNORE INTO import_errors(source_id,table_name,external_id,reason,raw) VALUES(?,?,?,?,?)',[$id,$source,$row['id'],'Database constraint: '.$e->getCode(),$raw]);}
                        $points[$source]=(int)$row['id'];
                    }
                    DB::run('UPDATE dictionary_sources SET checkpoints=? WHERE id=?',[json_encode_safe($points),$id]);
                });
                $batches++;if($batches%20===0)echo $source.': '.$points[$source].PHP_EOL;
                if($maxBatches>0&&$batches>=$maxBatches)return ['status'=>'checkpointed','checkpoints'=>$points];
            }
        }
        DB::run("UPDATE words w JOIN (SELECT s.word_id,MAX(d.pos='idiom') idiom,MAX(d.pos IN('abbrev','abbreviation')) abbreviation,MAX(d.pos='name') proper,MIN(d.definition REGEXP '^(Động từ chia|Số nhiều của|Dạng quá khứ)') inflected FROM word_senses s JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id WHERE s.source_id=? GROUP BY s.word_id) flags ON flags.word_id=w.id SET w.kind=CASE WHEN flags.idiom THEN 'idiom' WHEN flags.abbreviation THEN 'abbreviation' WHEN flags.proper THEN 'proper_noun' WHEN flags.inflected THEN 'inflection' ELSE w.kind END WHERE w.source_id=?",[$id,$id]);
        // Carry editorial overrides only when the same external sense still maps to the same word and definition.
        DB::run('INSERT IGNORE INTO dictionary_overrides(source_id,sense_id,definition,reason,editor_id,updated_at) SELECT n.source_id,n.id,o.definition,o.reason,o.editor_id,o.updated_at FROM word_senses n JOIN word_senses old ON old.id=n.id AND old.word_id=n.word_id AND old.definition_id=n.definition_id JOIN words nw ON nw.source_id=n.source_id AND nw.id=n.word_id JOIN words ow ON ow.source_id=old.source_id AND ow.id=old.word_id JOIN definitions nd ON nd.source_id=n.source_id AND nd.id=n.definition_id JOIN definitions od ON od.source_id=old.source_id AND od.id=old.definition_id JOIN dictionary_overrides o ON o.source_id=old.source_id AND o.sense_id=old.id WHERE n.source_id=? AND old.source_id<>? AND BINARY nw.word=BINARY ow.word AND BINARY nd.definition=BINARY od.definition AND nd.pos<=>od.pos ORDER BY o.updated_at DESC',[$id,$id]);
        DB::run("INSERT IGNORE INTO editorial_conflicts(old_source,new_source,sense_id,reason,created_at) SELECT o.source_id,?,o.sense_id,'Source mapping changed or disappeared; old override retained and requires editorial remapping.',UTC_TIMESTAMP() FROM dictionary_overrides o LEFT JOIN dictionary_overrides n ON n.source_id=? AND n.sense_id=o.sense_id WHERE o.source_id<>? AND n.sense_id IS NULL",[$id,$id,$id]);
        $audit=$this->audit();DB::run('UPDATE dictionary_sources SET status=IF(active=1,\'active\',?),audit=? WHERE id=?',[$audit['balanced']?'ready':'failed',json_encode_safe($audit),$id]);return $audit;
    }
    public function audit(): array {
        $d=$this->source();$r=['commit'=>$this->version,'sha256'=>hash_file('sha256',$this->sourcePath()),'balanced'=>true,'tables'=>[]];
        foreach(self::TABLES as $s=>$t){$count=(int)$d->query('SELECT COUNT(*) FROM '.$s)->fetchColumn();$got=(int)DB::run('SELECT COUNT(*) FROM '.$t.' WHERE source_id=?',[$this->version])->fetchColumn();$bad=(int)DB::run('SELECT COUNT(*) FROM import_errors WHERE source_id=? AND table_name=?',[$this->version,$s])->fetchColumn();$r['tables'][$s]=['source'=>$count,'imported'=>$got,'quarantined'=>$bad,'ignored'=>0];$r['balanced']=$r['balanced']&&$count===$got+$bad;}
        $r['examples_source']=(int)$d->query("SELECT COUNT(*) FROM word_definitions WHERE example IS NOT NULL AND example<>''")->fetchColumn();
        $r['examples_imported']=(int)DB::run("SELECT COUNT(*) FROM word_senses WHERE source_id=? AND example IS NOT NULL AND example<>''",[$this->version])->fetchColumn();
        $r['examples_quarantined']=(int)DB::run("SELECT COUNT(*) FROM import_errors WHERE source_id=? AND table_name='word_definitions' AND JSON_TYPE(JSON_EXTRACT(raw,'$.example'))='STRING' AND JSON_UNQUOTE(JSON_EXTRACT(raw,'$.example'))<>''",[$this->version])->fetchColumn();
        $r['balanced']=$r['balanced']&&$r['examples_source']===$r['examples_imported']+$r['examples_quarantined'];
        $r['raw_integrity']=[];
        foreach(self::TABLES as $from=>$to){
            $sourceHash=hash_init('sha256');foreach($d->query('SELECT * FROM '.$from.' ORDER BY id') as $row){ksort($row);hash_update($sourceHash,json_encode_safe($row)."\n");}
            $targetHash=hash_init('sha256');$connection=DB::connection();$connection->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
            try{$statement=DB::run('SELECT raw,id FROM '.$to.' WHERE source_id=? UNION ALL SELECT raw,external_id AS id FROM import_errors WHERE source_id=? AND table_name=? ORDER BY id',[$this->version,$this->version,$from]);while($row=$statement->fetch()){$raw=json_decode($row['raw'],true,32,JSON_THROW_ON_ERROR);ksort($raw);hash_update($targetHash,json_encode_safe($raw)."\n");}$statement->closeCursor();}finally{$connection->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,true);}
            $sourceDigest=hash_final($sourceHash);$targetDigest=hash_final($targetHash);$r['raw_integrity'][$from]=['source_sha256'=>$sourceDigest,'accounted_sha256'=>$targetDigest,'includes_quarantine'=>$r['tables'][$from]['quarantined']>0,'identical'=>$sourceDigest===$targetDigest];
            $r['balanced']=$r['balanced']&&$sourceDigest===$targetDigest;
        }
        $auditDir=ROOT.'/storage/imports/audits';if(!is_dir($auditDir))mkdir($auditDir,0750,true);file_put_contents($auditDir.'/'.$this->version.'.json',json_encode_safe($r));
        if($this->version===self::COMMIT)file_put_contents(ROOT.'/storage/imports/source/audit.json',json_encode_safe($r));return $r;
    }
    public function activate(string $id): void {
        DB::transaction(function()use($id){$s=DB::one('SELECT * FROM dictionary_sources WHERE id=? FOR UPDATE',[$id]);if(!$s||!in_array($s['status'],['ready','active'],true))throw new \RuntimeException('Only fully audited source can be activated');DB::run('UPDATE dictionary_sources SET active=0');DB::run("UPDATE dictionary_sources SET active=1,status='active' WHERE id=?",[$id]);});
    }
    public function classify(): array {
        $id=$this->version;
        // Stable source fields only: mutable word.kind must never change the same version's ranking.
        DB::run("INSERT IGNORE INTO sense_classifications(source_id,sense_id,cefr_level,level_source,confidence,classification_method,difficulty_score,review_status,classifier_version,classified_at,reason)
        SELECT s.source_id,s.id,NULL,NULL,0.15,'heuristic',
        50 + IF(w.word LIKE '% %',8,0) + IF(d.pos='name',15,0) + IF(d.definition REGEXP 'vật lý|hoá học|hóa học|kỹ thuật|toán học|y học',30,0) + IF(d.pos IN ('V','verb'),5,0),
        'unverified','internal-2',UTC_TIMESTAMP(),'Ước lượng nội bộ theo cấu trúc/cụm từ và dấu hiệu chuyên ngành; chưa có nguồn CEFR/tần suất đã xác minh.'
        FROM word_senses s JOIN words w ON w.source_id=s.source_id AND w.id=s.word_id JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id WHERE s.source_id=?",[$id]);
        DB::run("UPDATE sense_classifications c JOIN word_senses s ON s.source_id=c.source_id AND s.id=c.sense_id JOIN words w ON w.source_id=s.source_id AND w.id=s.word_id JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id SET c.difficulty_score=50+IF(w.word LIKE '% %',8,0)+IF(d.pos='name',15,0)+IF(d.definition REGEXP 'vật lý|hoá học|hóa học|kỹ thuật|toán học|y học',30,0)+IF(d.pos IN ('V','verb'),5,0),c.classifier_version='internal-2',c.classified_at=UTC_TIMESTAMP() WHERE c.source_id=? AND c.classification_method='heuristic' AND c.review_status='unverified' AND c.classifier_version<>'internal-2'",[$id]);
        DB::run('UPDATE sense_classifications c JOIN (SELECT sense_id,ROW_NUMBER() OVER (ORDER BY difficulty_score,sense_id) AS r FROM sense_classifications WHERE source_id=?) x ON c.sense_id=x.sense_id SET c.rank_position=x.r WHERE c.source_id=?',[$id,$id]);
        return DB::one('SELECT COUNT(*) AS total,SUM(cefr_level IS NULL) AS without_cefr FROM sense_classifications WHERE source_id=?',[$id]);
    }
}
