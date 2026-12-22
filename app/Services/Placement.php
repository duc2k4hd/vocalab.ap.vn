<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class Placement {
    public static function current(int $user): ?array {$s=DB::one('SELECT * FROM placement_sessions WHERE user_id=? ORDER BY started_at DESC,id DESC LIMIT 1',[$user]);return $s?self::present($s):null;}
    public static function start(int $user): array {
        return DB::transaction(function()use($user){DB::one('SELECT id FROM users WHERE id=? FOR UPDATE',[$user]);$existing=self::current($user);if($existing)return $existing;
            $items=[
                ['prompt'=>'“Hello, my name is Lan.” — hello có nghĩa gì?','kind'=>'choice','options'=>['Xin chào','Tạm biệt','Ngày mai'],'answers'=>['Xin chào']],
                ['prompt'=>'Điền từ tiếng Anh: nước (đồ uống).','kind'=>'typing','answers'=>['water']],
                ['prompt'=>'“My sister likes music.” — sister chỉ ai?','kind'=>'choice','options'=>['Chị hoặc em gái','Anh hoặc em trai','Cha'],'answers'=>['Chị hoặc em gái']],
                ['prompt'=>'Điền từ: I ____ a book every night. (đọc)','kind'=>'typing','answers'=>['read']],
                ['prompt'=>'“Please come here.” dùng để nói điều gì?','kind'=>'choice','options'=>['Xin hãy đến đây','Hãy đi ngủ','Tôi đang ăn'],'answers'=>['Xin hãy đến đây']],
                ['prompt'=>'Điền từ tiếng Anh cho hành động “uống”: I ____ tea.','kind'=>'typing','answers'=>['drink']],
            ];
            $id=Learning::uuid();DB::run('INSERT INTO placement_sessions(id,user_id,items,started_at) VALUES(?,?,?,UTC_TIMESTAMP())',[$id,$user,json_encode_safe($items)]);return self::present(DB::one('SELECT * FROM placement_sessions WHERE id=?',[$id]));
        });
    }
    private static function present(array $s): array {$items=json_decode($s['items'],true);$s['total']=count($items);if($s['status']==='in_progress'){$item=$items[(int)$s['step']];unset($item['answers']);$s['item']=$item;}unset($s['items']);$s['result']=$s['result']?json_decode($s['result'],true):null;return $s;}
    public static function answer(int $user,array $p): array {
        $event=Learning::eventId($p);$answer=trim(mb_substr((string)($p['answer']??''),0,500));
        return DB::transaction(function()use($user,$p,$event,$answer){$s=DB::one('SELECT * FROM placement_sessions WHERE id=? AND user_id=? FOR UPDATE',[$p['session_id']??'',$user]);if(!$s)throw new HttpError(404,'Không tìm thấy bài định hướng của bạn.');$old=DB::one('SELECT * FROM placement_attempts WHERE event_id=?',[$event]);if($old){if($old['session_id']!==$s['id']||$old['answer']!==$answer)throw new HttpError(409,'Mã trả lời đã được dùng với nội dung khác.');return self::present($s);}
            if($s['status']!=='in_progress'||(int)($p['state_version']??-1)!==(int)$s['state_version'])throw new HttpError(409,'Bài định hướng đã được cập nhật. Tải lại để tiếp tục.');$items=json_decode($s['items'],true);$item=$items[(int)$s['step']];$grade=Scheduler::grade($answer,$item['answers']);$step=(int)$s['step']+1;$correct=(int)$s['correct']+(int)$grade['correct'];$done=$step===count($items);$result=$done?['correct'=>$correct,'total'=>count($items),'recommendation'=>$correct>=4?'try_foundation_checkpoint':'start_foundation','label'=>$correct>=4?'Bạn có thể thử checkpoint Foundation để chọn điểm bắt đầu.':'Nên bắt đầu Foundation, từ những câu đầu tiên.','not_cefr_assessment'=>true]:null;
            DB::run('INSERT INTO placement_attempts VALUES(?,?,?,?,?,UTC_TIMESTAMP())',[$event,$s['id'],$s['step'],$answer,(int)$grade['correct']]);DB::run('UPDATE placement_sessions SET step=?,correct=?,state_version=state_version+1,status=?,result=?,completed_at=? WHERE id=?',[$step,$correct,$done?'completed':'in_progress',$result?json_encode_safe($result):null,$done?gmdate('Y-m-d H:i:s'):null,$s['id']]);
            if($done){$u=DB::one('SELECT profile FROM users WHERE id=? FOR UPDATE',[$user]);$profile=json_decode($u['profile'],true);$profile['placement']=$result+['version'=>'foundation-direction-1','completed_at'=>gmdate('c')];DB::run('UPDATE users SET profile=? WHERE id=?',[json_encode_safe($profile),$user]);}
            return self::present(DB::one('SELECT * FROM placement_sessions WHERE id=?',[$s['id']]));
        });
    }
}
