<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class VocabularyProfile {
    public const COMMIT='d4e45b75b38f27b30dfc5c44d8c571aec7e7092f';
    public static function import(): array {
        $dir=ROOT.'/storage/imports/cefrj-'.self::COMMIT;if(!is_dir($dir))mkdir($dir,0750,true);$base='https://raw.githubusercontent.com/openlanguageprofiles/olp-en-cefrj/'.self::COMMIT.'/';$client=new \GuzzleHttp\Client(['timeout'=>40,'allow_redirects'=>false]);
        foreach(['README.md','cefrj-vocabulary-profile-1.5.csv'] as $file)if(!is_file($dir.'/'.$file))$client->get($base.$file,['sink'=>$dir.'/'.$file]);
        $readme=file_get_contents($dir.'/README.md');if(!str_contains($readme,'research and commercial purposes'))throw new \RuntimeException('Upstream terms changed; review license before import');
        copy($dir.'/README.md',ROOT.'/docs/licenses/CEFRJ-TERMS.md');
        $file=fopen($dir.'/cefrj-vocabulary-profile-1.5.csv','r');$header=fgetcsv($file,0,',','"','');if(array_slice($header,0,3)!==['headword','pos','CEFR'])throw new \RuntimeException('Unexpected CEFR-J schema');$count=0;
        DB::transaction(function()use($file,&$count){while(($row=fgetcsv($file,0,',','"',''))!==false){if(count($row)<3||!in_array($row[2],['A1','A2','B1','B2','C1','C2'],true))continue;DB::run('INSERT IGNORE INTO vocabulary_profiles(source,source_version,headword,pos,cefr_level) VALUES(?,?,?,?,?)',['CEFR-J Wordlist 1.5, Yukio Tono/TUFS',self::COMMIT,$row[0],$row[1],$row[2]]);$count++;}});fclose($file);
        $source=DictionaryRepository::active();
        // Keep sense CEFR null: the profile annotates only a headword + POS, not the individual meaning.
        DB::run("UPDATE sense_classifications c JOIN word_senses s ON s.source_id=c.source_id AND s.id=c.sense_id JOIN words w ON w.source_id=s.source_id AND w.id=s.word_id JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id JOIN vocabulary_profiles p ON p.headword=w.word AND p.pos=CASE d.pos WHEN 'N' THEN 'noun' WHEN 'V' THEN 'verb' WHEN 'A' THEN 'adjective' WHEN 'D' THEN 'adverb' WHEN 'E' THEN 'preposition' WHEN 'C' THEN 'conjunction' WHEN 'P' THEN 'pronoun' WHEN 'O' THEN 'interjection' ELSE d.pos END SET c.level_source=CONCAT('CEFR-J 1.5 headword+POS only: ',p.cefr_level),c.classification_method='headword_pos_reference',c.confidence=0.5,c.difficulty_score=CASE p.cefr_level WHEN 'A1' THEN 10 WHEN 'A2' THEN 20 WHEN 'B1' THEN 30 WHEN 'B2' THEN 40 WHEN 'C1' THEN 60 ELSE 70 END,c.reason='Có mức tham khảo cho headword + POS; chưa xác minh riêng từng nghĩa. CEFR của nghĩa vẫn để trống.' WHERE c.source_id=? AND c.review_status<>'approved'",[$source]);
        DB::run('UPDATE sense_classifications c JOIN (SELECT sense_id,ROW_NUMBER() OVER (ORDER BY difficulty_score,sense_id) r FROM sense_classifications WHERE source_id=?) ranked ON ranked.sense_id=c.sense_id SET c.rank_position=ranked.r WHERE c.source_id=?',[$source,$source]);
        $result=['source'=>'CEFR-J Wordlist 1.5; compiled by Yukio Tono, TUFS; retrieved via Open Language Profiles','commit'=>self::COMMIT,'rows_read'=>$count,'sha256'=>hash_file('sha256',$dir.'/cefrj-vocabulary-profile-1.5.csv'),'granularity'=>'headword_pos','mapped_senses'=>(int)DB::run("SELECT COUNT(*) FROM sense_classifications WHERE source_id=? AND classification_method='headword_pos_reference'",[$source])->fetchColumn(),'sense_cefr_verified'=>false];file_put_contents($dir.'/manifest.json',json_encode_safe($result));return $result;
    }
}
