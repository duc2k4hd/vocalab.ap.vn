<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class MailSettings {
    public static function dryRunDirectory():string {
        $root=realpath(ROOT.'/storage/private');$path=realpath(env('MAIL_DRY_RUN_DIRECTORY',ROOT.'/storage/private'));
        if(!$root||!$path||($path!==$root&&!str_starts_with(str_replace('\\','/',$path),str_replace('\\','/',$root).'/')))throw new \RuntimeException('Dry-run mail directory must exist within private storage');return $path;
    }
    public static function config():array {return Operations::setting('mail')+['from_address'=>env('MAIL_FROM'),'from_name'=>env('MAIL_FROM_NAME','VocaLab'),'reply_to'=>''];}
    public static function save(array $p,int $actor):array {
        $c=self::config();$dsn=trim((string)($p['dsn']??''));
        if($dsn!==''){if(strlen($dsn)>4096||!preg_match('#^(smtps?|null)://#',$dsn))throw new HttpError(422,'DSN SMTP/SMTPS không hợp lệ.');try{\Symfony\Component\Mailer\Transport\Dsn::fromString($dsn);}catch(\Throwable){throw new HttpError(422,'Không đọc được DSN. Kiểm tra scheme, host, port và URL-encode credentials theo nhà cung cấp.');}$c['dsn_encrypted']=Operations::encrypt($dsn);}
        foreach(['from_address','reply_to'] as $key){$email=trim((string)($p[$key]??$c[$key]));if(($key==='from_address'||$email!=='')&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254))throw new HttpError(422,'Địa chỉ gửi/reply-to không hợp lệ.');$c[$key]=$email;}
        $name=trim((string)($p['from_name']??$c['from_name']));if(!$name||mb_strlen($name)>100||preg_match('/[\r\n]/',$name))throw new HttpError(422,'Tên người gửi cần từ 1 đến 100 ký tự, không chứa xuống dòng.');$c['from_name']=$name;Operations::saveSetting('mail',$c,$actor);return ['saved'=>true];
    }
    public static function retry(int $id,int $actor,bool $checked):array {
        return DB::transaction(function()use($id,$actor,$checked){$mail=DB::one('SELECT * FROM email_outbox WHERE id=? FOR UPDATE',[$id]);if(!$mail)throw new HttpError(404,'Không tìm thấy thư.');if(!in_array($mail['status'],['failed','uncertain'],true))throw new HttpError(409,'Chỉ thử lại thư failed hoặc uncertain. Không gửi lại thư đã được SMTP chấp nhận.');if($mail['status']==='uncertain'&&!$checked)throw new HttpError(422,'Cần kiểm tra message ID với nhà cung cấp trước khi gửi lại thư chưa rõ trạng thái.');if((int)$mail['resend_count']>=3)throw new HttpError(429,'Đã đạt 3 lần gửi lại thủ công. Cần xử lý nguyên nhân thay vì lặp gửi.');DB::run("UPDATE email_outbox SET status='queued',attempts=0,resend_count=resend_count+1,last_error=NULL,available_at=UTC_TIMESTAMP() WHERE id=?",[$id]);Operations::audit($actor,'mail.retry',(string)$id,['before'=>$mail['status'],'previous_attempts'=>$mail['attempts'],'provider_checked'=>$checked]);return ['queued'=>true];});
    }
}
