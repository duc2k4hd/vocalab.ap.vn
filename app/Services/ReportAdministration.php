<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class ReportAdministration {
    public static function update(int $id,array $p,int $actor):array {
        Auth::authorize('reports');$status=$p['status']??'';$reply=trim((string)($p['reply']??''));if(!in_array($status,['open','resolved','rejected'],true)||mb_strlen($reply)>2000)throw new HttpError(422,'Trạng thái không hợp lệ hoặc phản hồi vượt 2000 ký tự.');
        return DB::transaction(function()use($id,$status,$reply,$actor){$report=DB::one('SELECT * FROM content_reports WHERE id=? FOR UPDATE',[$id]);if(!$report)throw new HttpError(404,'Không tìm thấy báo lỗi.');$changed=$report['status']!==$status||($reply!==''&&$reply!==($report['staff_reply']??''));if(!$changed)return ['saved'=>true,'changed'=>false];if($reply==='')$reply=$report['staff_reply']??'';
            DB::run('UPDATE content_reports SET status=?,staff_reply=?,updated_at=UTC_TIMESTAMP() WHERE id=?',[$status,$reply?:null,$id]);Operations::audit($actor,'reports.reply',(string)$id,['before'=>$report['status'],'after'=>$status,'reply_changed'=>$reply!==($report['staff_reply']??'')]);
            DB::run('INSERT INTO notifications(user_id,title,body,created_at) VALUES(?,?,?,UTC_TIMESTAMP())',[$report['user_id'],'Báo lỗi nội dung đã được cập nhật','Báo lỗi #'.$id.' · '.$status.($reply!==''?"\n".$reply:'')]);
            DB::run("INSERT IGNORE INTO email_outbox(user_id,kind,period_key,available_at,payload) VALUES(?,'support',?,UTC_TIMESTAMP(),?)",[$report['user_id'],'report-'.$id.'-'.$status.'-'.substr(hash('sha256',$reply),0,16),json_encode_safe(['report_id'=>$id,'status'=>$status,'reply'=>$reply])]);return ['saved'=>true,'changed'=>true,'response_queued'=>true];
        });
    }
}
