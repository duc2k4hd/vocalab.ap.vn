<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
use Symfony\Component\Process\Process;
final class Speech {
    public static function inspectAudio(string $path): array {
        $process=new Process([env('FFPROBE_BIN','ffprobe'),'-v','error','-show_entries','format=duration:stream=codec_type','-of','json',$path],null,null,null,10);
        try{$process->mustRun();$data=json_decode($process->getOutput(),true,16,JSON_THROW_ON_ERROR);}catch(\Throwable){throw new HttpError(422,'Không đọc được file âm thanh. Máy chủ cần ffprobe để xác minh định dạng/thời lượng.');}
        $duration=(float)($data['format']['duration']??0);
        if($duration<=0){$decode=new Process([env('FFMPEG_BIN','ffmpeg'),'-nostdin','-v','error','-i',$path,'-t','31','-vn','-ac','1','-ar','16000','-f','s16le','pipe:1'],null,null,null,10);try{$decode->mustRun();$duration=strlen($decode->getOutput())/32000;}catch(\Throwable){throw new HttpError(422,'Không đọc được thời lượng bản ghi.');}}
        if($duration<.3||$duration>30.5)throw new HttpError(422,'Bản ghi cần dài từ 0,3 đến 30 giây.');
        $audio=false;foreach($data['streams']??[] as $stream){if(($stream['codec_type']??'')==='video')throw new HttpError(422,'Không chấp nhận video trong bản ghi.');if(($stream['codec_type']??'')==='audio')$audio=true;}if(!$audio)throw new HttpError(422,'Không có luồng âm thanh trong file.');
        $volume=new Process([env('FFMPEG_BIN','ffmpeg'),'-nostdin','-hide_banner','-i',$path,'-t','31','-af','volumedetect','-f','null','-'],null,null,null,10);try{$volume->mustRun();if(preg_match('/mean_volume:\s*(-?[\d.]+) dB/',$volume->getErrorOutput(),$m)&&(float)$m[1]<-50)throw new HttpError(422,'Âm thanh quá nhỏ hoặc im lặng. Hãy ghi lại gần micro hơn.');}catch(\Symfony\Component\Process\Exception\ProcessFailedException){throw new HttpError(422,'Không giải mã được âm thanh.');}
        return ['duration'=>$duration];
    }
    public static function assess(int $user,string $id): array {
        RuntimeSettings::requireEnabled('speech_enabled');
        $a=DB::one('SELECT * FROM speaking_attempts WHERE id=? AND user_id=?',[$id,$user]);if(!$a)throw new HttpError(404,'Không tìm thấy bản ghi của bạn.');
        $c=Operations::setting('speech',['provider'=>env('SPEECH_PROVIDER',''),'region'=>env('SPEECH_REGION',''),'verified'=>false]);
        if(($c['provider']??'')!=='azure'||empty($c['region']))throw new HttpError(503,'Chưa cấu hình dịch vụ đánh giá phát âm. Bạn vẫn có thể nghe lại bản ghi.');
        $key=isset($c['key_encrypted'])?Operations::decrypt($c['key_encrypted']):env('SPEECH_KEY','');if(!$key)throw new HttpError(503,'Thiếu khóa Azure Speech.');
        $region=$c['region'];if(!preg_match('/^[a-z0-9-]{3,40}$/',$region))throw new HttpError(422,'Azure region không hợp lệ.');
        $source=ROOT.'/storage/private/'.$a['path'];self::inspectAudio($source);$wav=ROOT.'/storage/private/'.$id.'.wav';
        try {
            $process=new Process([env('FFMPEG_BIN','ffmpeg'),'-nostdin','-v','error','-i',$source,'-t','30','-vn','-ac','1','-ar','16000','-c:a','pcm_s16le','-y',$wav],null,null,null,15);$process->mustRun();
            $config=['ReferenceText'=>$a['reference_text'],'GradingSystem'=>'HundredMark','Granularity'=>'Phoneme','Dimension'=>'Comprehensive','EnableMiscue'=>true];
            $client=new \GuzzleHttp\Client(['timeout'=>40,'connect_timeout'=>5,'allow_redirects'=>false,'http_errors'=>false]);
            $response=$client->post('https://'.$region.'.stt.speech.microsoft.com/speech/recognition/conversation/cognitiveservices/v1',['query'=>['language'=>'en-US','format'=>'detailed'],'headers'=>['Ocp-Apim-Subscription-Key'=>$key,'Pronunciation-Assessment'=>base64_encode(json_encode_safe($config)),'Content-Type'=>'audio/wav; codecs=audio/pcm; samplerate=16000'],'body'=>fopen($wav,'rb')]);
            if($response->getStatusCode()!==200)throw new HttpError(502,'Dịch vụ đánh giá phát âm chưa phản hồi hợp lệ. Có thể thử lại sau.');
            $r=json_decode($response->getBody()->read(1048576),true,32,JSON_THROW_ON_ERROR);if(($r['RecognitionStatus']??'')!=='Success'||empty($r['NBest'][0]))throw new HttpError(422,'Không nhận được lời nói rõ. Hãy ghi lại ở nơi yên hơn.');
            $best=$r['NBest'][0];$assessment=$best['PronunciationAssessment']??null;if(!is_array($assessment))throw new HttpError(502,'Provider chưa trả đánh giá phát âm. Không tạo điểm từ transcript.');
            $result=['transcript'=>$best['Display']??$best['Lexical']??'','provider'=>'Azure Speech','assessment'=>$assessment,'words'=>$best['Words']??[],'verified_live_at'=>gmdate('c')];
            DB::run('UPDATE speaking_attempts SET provider=?,result=? WHERE id=? AND user_id=?',['azure',json_encode_safe($result),$id,$user]);$c['verified']=true;Operations::saveSetting('speech',$c,$user);return $result;
        }catch(\GuzzleHttp\Exception\GuzzleException){throw new HttpError(504,'Dịch vụ giọng nói mất kết nối. Bài học vẫn có thể tiếp tục.');}catch(\Symfony\Component\Process\Exception\ProcessFailedException){throw new HttpError(422,'Không chuyển đổi được định dạng ghi âm.');}finally{if(is_file($wav))unlink($wav);}
    }
    public static function tts(string $text,string $accent,array $mapping=[]): array {
        RuntimeSettings::requireEnabled('speech_enabled');
        $c=Operations::setting('speech',['provider'=>env('SPEECH_PROVIDER',''),'region'=>env('SPEECH_REGION','')]);
        if(($c['provider']??'')!=='azure'||!preg_match('/^[a-z0-9-]{3,40}$/',(string)($c['region']??'')))throw new HttpError(503,'Chưa cấu hình TTS cloud. Có thể dùng giọng trên thiết bị.');
        $key=isset($c['key_encrypted'])?Operations::decrypt($c['key_encrypted']):env('SPEECH_KEY','');if(!$key)throw new HttpError(503,'Thiếu khóa Speech.');
        if(!in_array($accent,['UK','US'],true)||mb_strlen($text)<1||mb_strlen($text)>300)throw new HttpError(422,'Nội dung TTS hoặc accent không hợp lệ.');
        $voice=$mapping['voice']??($accent==='UK'?'en-GB-SoniaNeural':'en-US-JennyNeural');if(!in_array($voice,SenseAudio::VOICES[$accent],true))throw new HttpError(422,'Voice không được phép.');
        $hash=hash('sha256',json_encode_safe(['azure-tts-2',$voice,$text,$mapping['ipa']??'',$mapping['mapping']??'',1]));$path=ROOT.'/storage/cache/tts-'.$hash.'.mp3';
        $lock=fopen(ROOT.'/storage/cache/tts-'.$hash.'.lock','c');if(!$lock||!flock($lock,LOCK_EX|LOCK_NB)){if($lock)fclose($lock);throw new HttpError(409,'Audio đang được chuẩn bị. Đợi vài giây rồi nghe lại.');}
        try{
            clearstatcache(true,$path);if(is_file($path)&&filemtime($path)<time()-30*86400)unlink($path);
            if(!is_file($path)){
                SenseAudio::reserve(mb_strlen($text));$xml=self::ssml($text,$accent,$voice,(string)($mapping['ipa']??''));
                try{$r=(new \GuzzleHttp\Client(['timeout'=>30,'connect_timeout'=>5,'allow_redirects'=>false]))->post('https://'.$c['region'].'.tts.speech.microsoft.com/cognitiveservices/v1',['headers'=>['Ocp-Apim-Subscription-Key'=>$key,'Content-Type'=>'application/ssml+xml','X-Microsoft-OutputFormat'=>'audio-24khz-48kbitrate-mono-mp3'],'body'=>$xml]);$bytes=$r->getBody()->read(2097153);if(strlen($bytes)<100||strlen($bytes)>2097152||!str_starts_with(strtolower($r->getHeaderLine('Content-Type')),'audio/'))throw new HttpError(502,'TTS chưa trả audio hợp lệ.');
                    $temporary=$path.'.'.bin2hex(random_bytes(6)).'.tmp';try{if(file_put_contents($temporary,$bytes,LOCK_EX)===false)throw new HttpError(503,'Không lưu được cache audio.');self::inspectAudio($temporary);if(!rename($temporary,$path))throw new HttpError(503,'Không hoàn tất cache audio.');}finally{if(is_file($temporary))unlink($temporary);}
                }catch(\GuzzleHttp\Exception\GuzzleException){throw new HttpError(502,'TTS cloud tạm gián đoạn. Dùng giọng trên thiết bị để tiếp tục.');}
            }
            self::registerCache($hash,$voice,$path,mb_strlen($text));return ['voice'=>$voice,'hash'=>$hash,'url'=>'/api/v1/audio/'.$hash];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function ssml(string $text,string $accent,string $voice,string $ipa=''):string {
        if(!isset(SenseAudio::VOICES[$accent])||!in_array($voice,SenseAudio::VOICES[$accent],true))throw new HttpError(422,'Voice không hợp lệ.');
        $content=htmlspecialchars($text,ENT_XML1|ENT_QUOTES,'UTF-8');if($ipa!=='')$content='<phoneme alphabet="ipa" ph="'.htmlspecialchars($ipa,ENT_XML1|ENT_QUOTES,'UTF-8').'">'.$content.'</phoneme>';
        return '<speak version="1.0" xml:lang="'.($accent==='UK'?'en-GB':'en-US').'"><voice name="'.$voice.'">'.$content.'</voice></speak>';
    }
    public static function registerCache(string $hash,string $voice,string $path,int $length): void {
        $created=gmdate('Y-m-d H:i:s',filemtime($path));$expires=gmdate('Y-m-d H:i:s',filemtime($path)+30*86400);
        DB::run('INSERT INTO audio_assets(id,provider,voice,path,text_length,created_at,expires_at) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE created_at=?,expires_at=?',[$hash,'azure',$voice,basename($path),$length,$created,$expires,$created,$expires]);
    }
    public static function serve(string $hash): never {
        $a=DB::one('SELECT * FROM audio_assets WHERE id=? AND expires_at>UTC_TIMESTAMP()',[$hash]);if(!$a)throw new HttpError(404,'Audio không còn trong cache.');$path=ROOT.'/storage/cache/'.$a['path'];if(!is_file($path))throw new HttpError(404,'Audio cần tạo lại.');header('Content-Type: audio/mpeg');header('Cache-Control: private, no-store');readfile($path);exit;
    }
}
