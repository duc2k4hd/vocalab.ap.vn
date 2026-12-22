<?php
declare(strict_types=1);
namespace App\Services;
final class RuntimeSettings {
    public static function defaults():array{$hours=filter_var(env('AUDIO_RETENTION_HOURS',24),FILTER_VALIDATE_INT);return ['ai_enabled'=>true,'speech_enabled'=>true,'offline_downloads_enabled'=>true,'default_minutes'=>10,'default_new_limit'=>5,'default_accent'=>'US','default_timezone'=>'Asia/Ho_Chi_Minh','audio_retention_hours'=>$hours===false?24:max(1,min(24,$hours)),'tts_daily_requests'=>200,'tts_daily_characters'=>50000];}
    public static function config():array{return array_replace(self::defaults(),Operations::setting('runtime'));}
    public static function requireEnabled(string $key):void{if(empty(self::config()[$key]))throw new HttpError(503,'Chức năng này đang được quản trị viên tạm tắt. Tiến độ đã lưu được giữ; bạn vẫn có thể học và ôn thông thường.');}
    public static function save(array $p,int $actor):array{
        $c=self::config();foreach(['ai_enabled','speech_enabled','offline_downloads_enabled'] as $key){if(!is_bool($p[$key]??null))throw new HttpError(422,'Cờ tính năng phải là boolean.');$c[$key]=$p[$key];}
        foreach(['default_minutes'=>[5,60],'default_new_limit'=>[1,30],'audio_retention_hours'=>[1,24],'tts_daily_requests'=>[1,10000],'tts_daily_characters'=>[1,1000000]] as $key=>[$min,$max]){if(filter_var($p[$key]??null,FILTER_VALIDATE_INT)===false||$p[$key]<$min||$p[$key]>$max)throw new HttpError(422,$key.' phải từ '.$min.' đến '.$max.'.');$c[$key]=(int)$p[$key];}
        if(!in_array($p['default_accent']??'', ['US','UK'],true)||!in_array($p['default_timezone']??'',\DateTimeZone::listIdentifiers(),true))throw new HttpError(422,'Giọng mặc định hoặc múi giờ không hợp lệ.');$c['default_accent']=$p['default_accent'];$c['default_timezone']=$p['default_timezone'];Operations::saveSetting('runtime',$c,$actor);return ['saved'=>true,'config'=>$c];
    }
    public static function newUserPreferences():array{$c=self::config();return ['timezone'=>$c['default_timezone'],'minutes'=>$c['default_minutes'],'new_limit'=>$c['default_new_limit'],'accent'=>$c['default_accent'],'theme'=>'system','reminders'=>false,'weekly'=>false,'reminder_time'=>'19:00','days'=>[1,2,3,4,5,6,7]];}
}
