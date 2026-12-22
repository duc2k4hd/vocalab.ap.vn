<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
use Symfony\Component\Mailer\{Mailer,Transport};
use Symfony\Component\Mime\{Email,Address};
final class OutboundMail {
    public static function send(array $mail):void {try{self::dispatch($mail);}catch(\Throwable){DB::run("UPDATE email_outbox SET status='failed',last_error='Email preparation failed; verify template/sender/private payload without logging credentials' WHERE id=?",[$mail['id']]);}}
    private static function suppress(int $id,string $reason):void {DB::run("UPDATE email_outbox SET status='suppressed',last_error=? WHERE id=?",[$reason,$id]);}
    private static function dispatch(array $m):void {
        $u=DB::one('SELECT * FROM users WHERE id=?',[$m['user_id']]);if(!$u)return;$p=json_decode($u['preferences'],true);$profile=json_decode($u['profile'],true);$payload=json_decode($m['payload']??'{}',true)??[];$kind=$m['kind'];$id=(int)$m['id'];
        $day=Scheduler::day($p['timezone']??'Asia/Ho_Chi_Minh');
        if($kind==='reminder'){$activity=DB::one('SELECT lessons,reviews,completed_sessions FROM daily_activity WHERE user_id=? AND study_day=?',[$u['id'],$day]);if(empty($p['reminders'])||$day!==$m['period_key']||($activity&&((int)$activity['lessons']>0||(int)$activity['completed_sessions']>0||(int)$activity['reviews']>=5))){self::suppress($id,'Reminder no longer needed');return;}}
        if($kind==='weekly'&&empty($p['weekly'])){self::suppress($id,'Weekly email disabled');return;}
        $recipient=!empty($profile['contact_verified_at'])&&!empty($profile['contact_email'])?$profile['contact_email']:$u['email'];$app=rtrim(env('APP_URL'),'/');$context=['display_name'=>$u['name'],'app_url'=>$app,'unsubscribe_url'=>'','verify_url'=>'','weekly_lessons'=>0,'weekly_reviews'=>0,'security_notice'=>$payload['notice']??'Thông tin tài khoản đã được cập nhật.','report_id'=>$payload['report_id']??'','report_status'=>match($payload['status']??''){'open'=>'đang tiếp nhận','reviewing'=>'đang xem xét','resolved'=>'đã xử lý','dismissed'=>'đã đóng',default=>'đã cập nhật'},'support_reply'=>$payload['reply']??''];
        if($kind==='security')$recipient=$u['email'];
        if($kind==='test')$recipient=$payload['recipient']??$u['email'];
        if($kind==='contact_verification'){
            $token=Operations::decrypt($payload['token_encrypted']??'');$verification=DB::one('SELECT email FROM email_verifications WHERE token_hash=? AND user_id=? AND expires_at>UTC_TIMESTAMP()',[hash('sha256',$token),$u['id']]);
            if(!$verification||($profile['contact_pending']??'')!==$verification['email']||($payload['email']??'')!==$verification['email']){self::suppress($id,'Verification expired or superseded; request a new link');return;}
            $recipient=$verification['email'];$context['verify_url']=$app.'/verify-email/'.$token;
        }
        if(!filter_var($recipient,FILTER_VALIDATE_EMAIL))throw new \RuntimeException('Invalid recipient');
        if(in_array($kind,['welcome','reminder','weekly'],true)){$token=bin2hex(random_bytes(32));DB::run('INSERT INTO unsubscribe_tokens VALUES(?,?,?,UTC_TIMESTAMP())',[hash('sha256',$token),$u['id'],'learning_email']);$context['unsubscribe_url']=$app.'/unsubscribe/'.$token;}
        if($kind==='weekly'){$start=(new \DateTimeImmutable($day))->modify('-6 days')->format('Y-m-d');$stats=DB::one('SELECT COALESCE(SUM(lessons),0) lessons,COALESCE(SUM(reviews),0) reviews FROM daily_activity WHERE user_id=? AND study_day>=? AND study_day<=?',[$u['id'],$start,$day]);$context['weekly_lessons']=$stats['lessons'];$context['weekly_reviews']=$stats['reviews'];}
        $content=MailTemplates::render($kind,$context);$c=MailSettings::config();$message=(new Email())->from(new Address($c['from_address'],$c['from_name']))->to($recipient)->subject($content['subject'])->text($content['text'])->html($content['html']);if($c['reply_to']!=='')$message->replyTo($c['reply_to']);
        $messageId='vocalab-'.$id.'@'.(parse_url(env('APP_URL'),PHP_URL_HOST)?:'localhost');$message->getHeaders()->addIdHeader('Message-ID',$messageId);
        if($context['unsubscribe_url']!==''){$message->getHeaders()->addTextHeader('List-Unsubscribe','<'.$context['unsubscribe_url'].'>');$message->getHeaders()->addTextHeader('List-Unsubscribe-Post','List-Unsubscribe=One-Click');}
        if(env('MAIL_LIVE_ENABLED','false')!=='true'){if(file_put_contents(MailSettings::dryRunDirectory().'/mail-'.$id.'.eml',$message->toString())===false)throw new \RuntimeException('Private mail storage unavailable');DB::run("UPDATE email_outbox SET status='dry_run',message_id=? WHERE id=?",[$messageId,$id]);return;}
        $dsn=isset($c['dsn_encrypted'])?Operations::decrypt($c['dsn_encrypted']):env('MAIL_DSN','null://null');
        if(!preg_match('#^smtps?://#',$dsn)){DB::run("UPDATE email_outbox SET status='failed',last_error='Live mail requires a real SMTP transport; null/dry-run transport is never treated as sent' WHERE id=?",[$id]);return;}
        try{(new Mailer(Transport::fromDsn($dsn)))->send($message);DB::run("UPDATE email_outbox SET status='sent',sent_at=UTC_TIMESTAMP(),message_id=?,last_error=NULL WHERE id=?",[$messageId,$id]);}
        catch(\Throwable){DB::run('UPDATE email_outbox SET status=?,last_error=?,available_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 5 MINUTE) WHERE id=?',[(int)$m['attempts']>=2?'failed':'queued','SMTP transport failed; inspect provider without exposing credentials',$id]);}
    }
}
