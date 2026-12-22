<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Email;
final class Operations {
    public static function limit(string $bucket,int $max,int $seconds): void {
        DB::transaction(function()use($bucket,$max,$seconds){DB::run('INSERT IGNORE INTO rate_limits(bucket,hits,expires_at) VALUES(?,0,DATE_ADD(UTC_TIMESTAMP(),INTERVAL ? SECOND))',[$bucket,$seconds]);$r=DB::one('SELECT * FROM rate_limits WHERE bucket=? FOR UPDATE',[$bucket]);if(strtotime($r['expires_at'].' UTC')<=time())DB::run('UPDATE rate_limits SET hits=1,expires_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL ? SECOND) WHERE bucket=?',[$seconds,$bucket]);else {if((int)$r['hits']>=$max)throw new HttpError(429,'Đã đạt giới hạn. Vui lòng thử lại sau.');DB::run('UPDATE rate_limits SET hits=hits+1 WHERE bucket=?',[$bucket]);}});
    }
    public static function setting(string $name,array $default=[]): array {$r=DB::one('SELECT value FROM settings WHERE name=?',[$name]);return $r?json_decode($r['value'],true):$default;}
    public static function saveSetting(string $name,array $value,int $actor): void {
        $save=function()use($name,$value,$actor){$before=self::setting($name);DB::run('INSERT INTO settings(name,value,updated_at) VALUES(?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE value=?,updated_at=UTC_TIMESTAMP()',[$name,json_encode_safe($value),json_encode_safe($value)]);self::audit($actor,'settings.update',$name,['before'=>self::redact($before),'after'=>self::redact($value)]);};
        if(DB::connection()->inTransaction())$save();else DB::transaction($save);
    }
    private static function redact(array $value): array {foreach($value as $key=>&$item){if(preg_match('/key|secret|password|dsn|token/i',(string)$key))$item=$item?'[configured]':'[empty]';elseif(is_array($item))$item=self::redact($item);}return $value;}
    public static function audit(?int $actor,string $action,string $target,array $changes=[]): void {DB::run('INSERT INTO audit_logs(actor_id,action,target,changes,request_id,created_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())',[$actor,$action,$target,json_encode_safe($changes),$GLOBALS['request_id']??'cli']);}
    public static function encrypt(string $secret): string {if(!env('APP_KEY'))throw new HttpError(503,'Chưa cấu hình APP_KEY.');return \Defuse\Crypto\Crypto::encrypt($secret,\Defuse\Crypto\Key::loadFromAsciiSafeString(env('APP_KEY')));}
    public static function decrypt(string $secret): string {return \Defuse\Crypto\Crypto::decrypt($secret,\Defuse\Crypto\Key::loadFromAsciiSafeString(env('APP_KEY')));}
    public static function schedule(): array {
        $lock=fopen(ROOT.'/storage/cache/scheduler.lock','c');if(!flock($lock,LOCK_EX|LOCK_NB))return ['locked'=>true];
        $queued=0;
        try {
            foreach(DB::all('SELECT id,preferences,onboarding_step FROM users WHERE blocked_reason IS NULL') as $u){$p=json_decode($u['preferences'],true);if((int)$u['onboarding_step']<7)continue;
                $now=new \DateTimeImmutable('now',new \DateTimeZone($p['timezone']??'Asia/Ho_Chi_Minh'));$day=$now->format('Y-m-d');$hour=$now->format('H:i');
                if(!empty($p['weekly'])&&(int)$now->format('N')===7&&$hour>='18:00'&&$hour<'21:00')$queued+=DB::run("INSERT IGNORE INTO email_outbox(user_id,kind,period_key,available_at) VALUES(?,'weekly',?,UTC_TIMESTAMP())",[$u['id'],$now->format('o-W')])->rowCount();
                if(empty($p['reminders'])||!in_array((int)$now->format('N'),$p['days']??[1,2,3,4,5,6,7],true)||$hour<($p['reminder_time']??'19:00')||$hour>='21:00'||$hour<'08:00')continue;
                $done=DB::one('SELECT lessons,reviews,completed_sessions FROM daily_activity WHERE user_id=? AND study_day=?',[$u['id'],$day]);if($done&&((int)$done['lessons']>0||(int)$done['completed_sessions']>0||(int)$done['reviews']>=5))continue;
                $queued+=DB::run("INSERT IGNORE INTO email_outbox(user_id,kind,period_key,available_at) VALUES(?,'reminder',?,UTC_TIMESTAMP())",[$u['id'],$day])->rowCount();
            }
            foreach(DB::all('SELECT id,path FROM speaking_attempts WHERE expires_at<=UTC_TIMESTAMP()') as $a){$path=ROOT.'/storage/private/'.$a['path'];if(is_file($path))unlink($path);DB::run('DELETE FROM speaking_attempts WHERE id=?',[$a['id']]);}
            foreach([ROOT.'/storage/private/mail-*.eml'=>7,ROOT.'/storage/exports/dictionary-*.zip'=>7,ROOT.'/storage/backups/vocalab-*.sql'=>30,ROOT.'/storage/cache/tts-*.mp3'=>30] as $pattern=>$days)foreach(glob($pattern) as $file)if(is_file($file)&&filemtime($file)<time()-$days*86400)unlink($file);
            DB::run('DELETE FROM rate_limits WHERE expires_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 DAY)');
            // A crash after SMTP acceptance is ambiguous. Do not automatically send these again.
            DB::run("UPDATE email_outbox SET status='uncertain',last_error='Worker interrupted during send; check provider delivery before manual resend' WHERE status='sending' AND available_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 10 MINUTE)");
            DB::run("UPDATE jobs SET status='failed',last_error='Worker interrupted; inspect before retry to avoid repeated paid requests' WHERE status='running' AND reserved_at<DATE_SUB(UTC_TIMESTAMP(),INTERVAL 5 MINUTE)");
            return ['queued'=>$queued,'retention'=>'processed'];
        }finally{flock($lock,LOCK_UN);fclose($lock);}
    }
    public static function work(bool $once=false): array {
        $processed=0;$limit=$once?1:100;
        while($processed<$limit){$mail=DB::transaction(function(){ $m=DB::one("SELECT * FROM email_outbox WHERE status='queued' AND available_at<=UTC_TIMESTAMP() AND attempts<3 ORDER BY id LIMIT 1 FOR UPDATE SKIP LOCKED");if($m)DB::run("UPDATE email_outbox SET status='sending',attempts=attempts+1,available_at=UTC_TIMESTAMP() WHERE id=?",[$m['id']]);return $m; });if(!$mail)break;
            self::sendMail($mail);$processed++;
        }
        $jobs=0;
        while($jobs<$limit){$job=DB::transaction(function(){$j=DB::one("SELECT * FROM jobs WHERE status='queued' AND available_at<=UTC_TIMESTAMP() AND attempts<3 ORDER BY id LIMIT 1 FOR UPDATE SKIP LOCKED");if($j)DB::run("UPDATE jobs SET status='running',attempts=attempts+1,reserved_at=UTC_TIMESTAMP() WHERE id=?",[$j['id']]);return $j;});if(!$job)break;
            try{$result=ContentJobs::process($job);DB::run('UPDATE jobs SET status=?,result=?,last_error=NULL WHERE id=?',[in_array($job['kind'],['dictionary_export','file_delete'],true)?'completed':'review',json_encode_safe($result),$job['id']]);}
            catch(\Throwable $e){$retry=$e instanceof HttpError&&in_array($e->status,[429,502,504],true)&&(int)$job['attempts']<2;DB::run('UPDATE jobs SET status=?,last_error=?,available_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 10 MINUTE) WHERE id=?',[$retry?'queued':'failed',$e instanceof HttpError?$e->getMessage():'Job failed; see sanitized operational log',$job['id']]);}
            $jobs++;
        }
        return ['processed_mail'=>$processed,'processed_jobs'=>$jobs];
    }
    private static function sendMail(array $m): void {
        $u=DB::one('SELECT * FROM users WHERE id=?',[$m['user_id']]);if(!$u)return;$p=json_decode($u['preferences'],true);
        if($m['kind']==='reminder'){$day=Scheduler::day($p['timezone']??'Asia/Ho_Chi_Minh');$activity=DB::one('SELECT lessons,reviews,completed_sessions FROM daily_activity WHERE user_id=? AND study_day=?',[$u['id'],$day]);if(empty($p['reminders'])||$day!==$m['period_key']||($activity&&((int)$activity['lessons']>0||(int)$activity['completed_sessions']>0||(int)$activity['reviews']>=5))){DB::run("UPDATE email_outbox SET status='suppressed' WHERE id=?",[$m['id']]);return;}}
        if($m['kind']==='weekly'&&empty($p['weekly'])){DB::run("UPDATE email_outbox SET status='suppressed' WHERE id=?",[$m['id']]);return;}
        $token=bin2hex(random_bytes(32));DB::run('INSERT INTO unsubscribe_tokens VALUES(?,?,?,UTC_TIMESTAMP())',[hash('sha256',$token),$u['id'],'learning_email']);$url=rtrim(env('APP_URL'),'/').'/unsubscribe/'.$token;
        $title=match($m['kind']){'welcome'=>'Chào mừng bạn đến VocaLab','reminder'=>'Một bài học ngắn đang chờ bạn','contact_verification'=>'Xác minh email liên hệ',default=>'Bản tin học tập VocaLab'};
        $text='Chào '.$u['name'].",\n\nDành một chút thời gian cho tiếng Anh hôm nay. Bạn có thể tiếp tục bài đã lưu tại ".env('APP_URL')."/app\n\nQuản lý email: $url\nVocaLab";
        $html='<div style="font:16px/1.7 Arial,sans-serif;max-width:560px;margin:auto;padding:24px;color:#17273a"><h1 style="font-size:24px">VocaLab</h1><h2>'.e($title).'</h2><p>Chào '.e($u['name']).',</p><p>Một bài ngắn, từng bước rõ ràng. Tiếp tục từ nơi bạn đã dừng.</p><p><a href="'.e(env('APP_URL')).'/app">Mở bài học của bạn</a></p><hr><a href="'.e($url).'">Ngừng email học tập</a><p>'.e(env('APP_URL')).'/app</p></div>';
        $profile=json_decode($u['profile'],true);$recipient=!empty($profile['contact_verified_at'])&&!empty($profile['contact_email'])?$profile['contact_email']:$u['email'];
        if($m['kind']==='contact_verification'){$payload=json_decode($m['payload']??'{}',true);$recipient=$payload['email'];$link=rtrim(env('APP_URL'),'/').'/verify-email/'.self::decrypt($payload['token_encrypted']);$text="Xác minh email liên hệ của bạn tại $link . Link có hiệu lực 24 giờ. Nếu không phải bạn yêu cầu, hãy bỏ qua thư này.";$html='<div style="font:16px/1.8 Arial,sans-serif;max-width:560px;margin:auto;padding:24px"><h1>VocaLab</h1><h2>Xác minh email liên hệ</h2><p><a href="'.e($link).'">Xác minh email</a></p><p>Link có hiệu lực 24 giờ. Nếu không phải bạn yêu cầu, hãy bỏ qua thư này.</p><p>'.e($link).'</p></div>';}
        elseif($m['kind']==='weekly'){$stats=DB::one('SELECT COALESCE(SUM(lessons),0) lessons,COALESCE(SUM(reviews),0) reviews FROM daily_activity WHERE user_id=? AND study_day>=DATE_SUB(UTC_DATE(),INTERVAL 6 DAY)',[$u['id']]);$text="Chào ".$u['name'].". Trong 7 ngày gần đây: ".$stats['lessons']." bài hoàn thành, ".$stats['reviews']." lượt ôn. Tiếp tục tại ".env('APP_URL')."/app . Quản lý email: $url";$html.='<p style="font:14px Arial">7 ngày gần đây: '.(int)$stats['lessons'].' bài · '.(int)$stats['reviews'].' lượt ôn.</p>';}
        $id='vocalab-'.$m['id'].'@'.(parse_url(env('APP_URL'),PHP_URL_HOST)?:'localhost');
        $message=(new Email())->from(new \Symfony\Component\Mime\Address(env('MAIL_FROM'),env('MAIL_FROM_NAME','VocaLab')))->to($recipient)->subject($title)->text($text)->html($html);
        $message->getHeaders()->addIdHeader('Message-ID',$id);$message->getHeaders()->addTextHeader('List-Unsubscribe','<'.$url.'>');$message->getHeaders()->addTextHeader('List-Unsubscribe-Post','List-Unsubscribe=One-Click');
        $s=self::setting('mail');$dsn=isset($s['dsn_encrypted'])?self::decrypt($s['dsn_encrypted']):env('MAIL_DSN','null://null');
        $live=env('MAIL_LIVE_ENABLED','false')==='true';
        if(!$live){file_put_contents(ROOT.'/storage/private/mail-'.$m['id'].'.eml',$message->toString());DB::run("UPDATE email_outbox SET status='dry_run',message_id=? WHERE id=?",[$id,$m['id']]);return;}
        if(!preg_match('#^smtps?://#',$dsn)){DB::run("UPDATE email_outbox SET status='failed',last_error='Live mail requires a real SMTP transport; null/dry-run transport is never treated as sent' WHERE id=?",[$m['id']]);return;}
        try{(new Mailer(Transport::fromDsn($dsn)))->send($message);DB::run("UPDATE email_outbox SET status='sent',sent_at=UTC_TIMESTAMP(),message_id=? WHERE id=?",[$id,$m['id']]);}
        catch(\Throwable $e){DB::run('UPDATE email_outbox SET status=?,last_error=?,available_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 5 MINUTE) WHERE id=?',[(int)$m['attempts']>=2?'failed':'queued','SMTP transport failed; inspect provider connection without exposing credentials',$m['id']]);}
    }
    public static function unsubscribe(string $token): void {
        if(!preg_match('/^[a-f0-9]{64}$/',$token))throw new HttpError(404,'Link không hợp lệ.');$r=DB::one("SELECT * FROM unsubscribe_tokens WHERE token_hash=? AND purpose='learning_email'",[hash('sha256',$token)]);if(!$r)throw new HttpError(404,'Link không hợp lệ.');
        $u=DB::one('SELECT preferences FROM users WHERE id=?',[$r['user_id']]);$p=json_decode($u['preferences'],true);$p['reminders']=false;$p['weekly']=false;DB::run('UPDATE users SET preferences=? WHERE id=?',[json_encode_safe($p),$r['user_id']]);
    }
    public static function requestContactEmail(array $u,string $email): array {
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254)throw new HttpError(422,'Email liên hệ không hợp lệ.');self::limit('contact-email:'.$u['id'],3,3600);$token=bin2hex(random_bytes(32));
        DB::transaction(function()use($u,$email,$token){DB::run('INSERT INTO email_verifications VALUES(?,?,?,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 24 HOUR),UTC_TIMESTAMP())',[hash('sha256',$token),$u['id'],$email]);$profile=$u['profile'];$profile['contact_pending']=$email;DB::run('UPDATE users SET profile=? WHERE id=?',[json_encode_safe($profile),$u['id']]);DB::run("INSERT INTO email_outbox(user_id,kind,period_key,available_at,payload) VALUES(?,'contact_verification',?,UTC_TIMESTAMP(),?)",[$u['id'],bin2hex(random_bytes(10)),json_encode_safe(['email'=>$email,'token_encrypted'=>self::encrypt($token)])]);});return ['queued'=>true,'pending'=>$email,'login_identity_changed'=>false];
    }
    public static function verifyEmail(string $token): void {
        if(!preg_match('/^[a-f0-9]{64}$/',$token))throw new HttpError(404,'Link không hợp lệ.');
        DB::transaction(function()use($token){$v=DB::one('SELECT * FROM email_verifications WHERE token_hash=? AND expires_at>UTC_TIMESTAMP() FOR UPDATE',[hash('sha256',$token)]);if(!$v)throw new HttpError(410,'Link đã hết hạn hoặc đã sử dụng. Yêu cầu lại trong Cài đặt.');$u=DB::one('SELECT profile FROM users WHERE id=? FOR UPDATE',[$v['user_id']]);$profile=json_decode($u['profile'],true);if(($profile['contact_pending']??'')!==$v['email'])throw new HttpError(409,'Email đang chờ xác minh đã thay đổi.');$profile['contact_email']=$v['email'];$profile['contact_verified_at']=gmdate('c');unset($profile['contact_pending']);DB::run('UPDATE users SET profile=? WHERE id=?',[json_encode_safe($profile),$v['user_id']]);DB::run('DELETE FROM email_verifications WHERE user_id=?',[$v['user_id']]);});
    }
}
