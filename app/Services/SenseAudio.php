<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class SenseAudio {
    public const VOICES=['US'=>['en-US-JennyNeural','en-US-GuyNeural'],'UK'=>['en-GB-SoniaNeural','en-GB-RyanNeural']];
    public static function save(array $p,int $actor):array {
        $source=(string)($p['source_id']??DictionaryRepository::active());$id=(int)($p['sense_id']??0);$sense=DictionaryRepository::sense($source,$id);
        $accent=(string)($p['accent']??'');$voice=(string)($p['voice']??'');$text=trim((string)($p['spoken_text']??''));$ipa=trim((string)($p['ipa']??''));$note=trim((string)($p['review_note']??''));
        if(!isset(self::VOICES[$accent])||!in_array($voice,self::VOICES[$accent],true))throw new HttpError(422,'Chọn voice Azure phù hợp UK/US trong danh sách cho phép.');
        if(mb_strlen($text)<1||mb_strlen($text)>300||mb_strlen($ipa)>100||preg_match('/[<>\x00-\x1f]/u',$text.$ipa)||!$note||mb_strlen($note)>500||!is_bool($p['approved']??null))throw new HttpError(422,'Cần nội dung đọc 1–300 ký tự, IPA tối đa 100 ký tự, ghi chú duyệt và trạng thái boolean.');
        if($ipa!==''&&mb_strtolower($text)!==mb_strtolower($sense['word']))throw new HttpError(422,'IPA cưỡng chế chỉ áp dụng khi nội dung đọc đúng headword của nghĩa. Câu ngữ cảnh dùng IPA trống.');
        DB::run('INSERT INTO sense_audio_mappings(source_id,sense_id,accent,voice,spoken_text,ipa,review_note,approved,editor_id,updated_at) VALUES(?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE voice=VALUES(voice),spoken_text=VALUES(spoken_text),ipa=VALUES(ipa),review_note=VALUES(review_note),approved=VALUES(approved),editor_id=VALUES(editor_id),updated_at=UTC_TIMESTAMP()',[$source,$id,$accent,$voice,$text,$ipa,$note,(int)$p['approved'],$actor]);
        Operations::audit($actor,'audio.mapping',$source.':'.$id.':'.$accent,['approved'=>$p['approved'],'voice'=>$voice]);return ['saved'=>true];
    }
    public static function mappings(string $source,int $id,bool $onlyApproved=true):array {
        return DB::all('SELECT accent,voice,spoken_text,ipa,review_note,approved,updated_at FROM sense_audio_mappings WHERE source_id=? AND sense_id=?'.($onlyApproved?' AND approved=1':''),[$source,$id]);
    }
    public static function synthesize(string $source,int $id,string $accent):array {
        DictionaryRepository::sense($source,$id);$r=DB::one('SELECT * FROM sense_audio_mappings WHERE source_id=? AND sense_id=? AND accent=? AND approved=1',[$source,$id,$accent]);
        if(!$r)throw new HttpError(404,'Nghĩa này chưa có mapping giọng đọc được duyệt cho vùng đã chọn. Không dùng một audio chung cho các cách đọc khác nhau.');
        return Speech::tts($r['spoken_text'],$accent,['voice'=>$r['voice'],'ipa'=>$r['ipa'],'mapping'=>$source.':'.$id.':'.$r['updated_at']]);
    }
    public static function reserve(int $characters):void {
        $c=array_replace(Operations::setting('speech'),Operations::setting('runtime'));$maxRequests=(int)($c['tts_daily_requests']??200);$maxCharacters=(int)($c['tts_daily_characters']??50000);
        DB::transaction(function()use($characters,$maxRequests,$maxCharacters){DB::run('INSERT IGNORE INTO tts_daily_usage(usage_day) VALUES(UTC_DATE())');$r=DB::one('SELECT * FROM tts_daily_usage WHERE usage_day=UTC_DATE() FOR UPDATE');if((int)$r['requests']>=$maxRequests||(int)$r['characters']+$characters>$maxCharacters)throw new HttpError(429,'Đã đạt hạn mức TTS toàn hệ thống hôm nay. Có thể dùng giọng thiết bị hoặc học không âm thanh.');DB::run('UPDATE tts_daily_usage SET requests=requests+1,characters=characters+? WHERE usage_day=UTC_DATE()',[$characters]);});
    }
    public static function enqueue(int $actor,string $source,int $id,string $accent):array {
        $r=DB::one('SELECT updated_at,voice,spoken_text,ipa FROM sense_audio_mappings WHERE source_id=? AND sense_id=? AND accent=? AND approved=1',[$source,$id,$accent]);if(!$r)throw new HttpError(422,'Duyệt mapping đúng nghĩa và accent trước khi tạo audio.');
        $key='audio_prewarm:'.hash('sha256',$source.':'.$id.':'.$accent.':'.json_encode_safe($r).':'.gmdate('Y-m-d'));$count=DB::run("INSERT IGNORE INTO jobs(kind,payload,dedupe_key,available_at) VALUES('audio_prewarm',?,?,UTC_TIMESTAMP())",[json_encode_safe(['source_id'=>$source,'sense_id'=>$id,'accent'=>$accent]),$key])->rowCount();Operations::audit($actor,'audio.prewarm',$source.':'.$id.':'.$accent);return ['queued'=>(bool)$count];
    }
}
