<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class PaidRequests {
    /** Claim before contacting a paid provider; retries never start a second call. */
    public static function run(int $user,string $event,string $purpose,array $input,callable $request):array {
        Learning::eventId(['event_id'=>$event]);$hash=hash('sha256',json_encode_safe($input));
        $old=DB::transaction(function()use($user,$event,$purpose,$hash){
            if(!DB::one('SELECT id FROM users WHERE id=? FOR SHARE',[$user]))throw new HttpError(401,'Tài khoản không còn hoạt động.');
            $inserted=DB::run("INSERT IGNORE INTO paid_request_replays(user_id,event_id,purpose,input_hash,created_at) VALUES(?,?,?,?,UTC_TIMESTAMP())",[$user,$event,$purpose,$hash])->rowCount();
            if($inserted)return null;
            $r=DB::one('SELECT * FROM paid_request_replays WHERE user_id=? AND event_id=? FOR UPDATE',[$user,$event]);
            if(!$r||$r['purpose']!==$purpose||!hash_equals($r['input_hash'],$hash))throw new HttpError(409,'Mã yêu cầu đã được dùng với nội dung khác.');return $r;
        });
        if($old){
            if($old['status']==='completed')return json_decode($old['response'],true)+['replayed'=>true];
            if($old['status']==='failed'){$error=json_decode($old['response'],true);throw new HttpError((int)$error['code'],$error['message']);}
            if($old['status']==='cleared')throw new HttpError(410,'Kết quả đã được xóa cùng lịch sử. Mã này không gọi lại provider.');
            throw new HttpError(409,'Yêu cầu đang xử lý hoặc chưa xác định kết quả. Thử lại cùng mã để kiểm tra; không tự gửi thêm tới provider.');
        }
        try{
            $result=$request();
            DB::run("UPDATE paid_request_replays SET status='completed',response=? WHERE user_id=? AND event_id=?",[json_encode_safe($result),$user,$event]);return $result+['replayed'=>false];
        }catch(\Throwable $e){
            $error=$e instanceof HttpError?$e:new HttpError(502,'Yêu cầu AI chưa hoàn tất. Kiểm tra hội thoại trước khi chủ động gửi yêu cầu mới.');
            DB::run("UPDATE paid_request_replays SET status='failed',response=? WHERE user_id=? AND event_id=?",[json_encode_safe(['code'=>$error->status,'message'=>$error->getMessage()]),$user,$event]);throw $error;
        }
    }
}
