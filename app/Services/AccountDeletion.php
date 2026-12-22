<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class AccountDeletion {
    public static function delete(array $user): void {
        $id=(int)$user['id'];$files=[];
        foreach(DB::all('SELECT path FROM speaking_attempts WHERE user_id=?',[$id]) as $a)$files[]=$a['path'];
        foreach(DB::all('SELECT id FROM email_outbox WHERE user_id=?',[$id]) as $m)$files[]='mail-'.$m['id'].'.eml';
        if(!empty($user['profile']['avatar_local']))$files[]=$user['profile']['avatar_local'];
        DB::transaction(function()use($id,$files){DB::run('UPDATE audit_logs SET actor_id=NULL WHERE actor_id=?',[$id]);DB::run('UPDATE dictionary_overrides SET editor_id=NULL WHERE editor_id=?',[$id]);DB::run('DELETE FROM users WHERE id=?',[$id]);DB::run("INSERT INTO jobs(kind,payload,available_at) VALUES('file_delete',?,UTC_TIMESTAMP())",[json_encode_safe(['files'=>$files])]);});
        self::removeFiles($files);
        $_SESSION=[];if(session_status()===PHP_SESSION_ACTIVE)session_destroy();if(PHP_SAPI!=='cli')setcookie(session_name(),'',time()-3600,'/');
    }
    public static function removeFiles(array $files): array {
        $removed=0;foreach($files as $file){if(!is_string($file)||!preg_match('/^(?:audio-[a-f0-9-]{36}\.bin|avatar-[a-f0-9-]{36}\.webp|mail-\d+\.eml)$/',$file))continue;$path=(str_starts_with($file,'mail-')?MailSettings::dryRunDirectory():ROOT.'/storage/private').'/'.$file;if(is_file($path)){if(!unlink($path))throw new \RuntimeException('Private file cleanup failed');$removed++;}}return ['removed'=>$removed];
    }
}
