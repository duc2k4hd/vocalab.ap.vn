<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;

final class OfflineLearning {
    public static function create(int $user,array $p): array {
        RuntimeSettings::requireEnabled('offline_downloads_enabled');
        if(($p['consent']??false)!==true)throw new HttpError(422,'Cần đồng ý lưu nội dung và câu trả lời trên thiết bị này.');
        $session=Learning::start($user,(int)($p['lesson_id']??0));
        return DB::transaction(function()use($user,$session){
            $s=DB::one('SELECT * FROM study_sessions WHERE id=? AND user_id=? FOR UPDATE',[$session['id'],$user]);
            DB::one('SELECT id FROM users WHERE id=? FOR UPDATE',[$user]);
            $existing=DB::one('SELECT manifest FROM offline_packs WHERE user_id=? AND session_id=? AND revoked_at IS NULL AND expires_at>UTC_TIMESTAMP() ORDER BY created_at DESC LIMIT 1',[$user,$session['id']]);
            if($existing)return json_decode($existing['manifest'],true);
            if((int)DB::run("SELECT COUNT(*) FROM offline_packs p JOIN study_sessions s ON s.id=p.session_id WHERE p.user_id=? AND p.revoked_at IS NULL AND p.expires_at>UTC_TIMESTAMP() AND s.status='in_progress'",[$user])->fetchColumn()>=3)throw new HttpError(429,'Chỉ giữ tối đa 3 gói offline. Xóa một gói cũ trước khi tải thêm.');
            // Lock the same session row as online answers before taking a consistent snapshot.
            if(!$s||$s['status']!=='in_progress')throw new HttpError(409,'Phiên học đã kết thúc. Mở lại bài trước khi tải gói.');
            $lesson=DB::one('SELECT id,title,version FROM lessons WHERE id=?',[$s['lesson_id']]);
            $items=DB::all('SELECT id,source_id,sense_id,kind,skill,prompt,payload FROM lesson_items WHERE lesson_id=? ORDER BY position LIMIT 60 OFFSET '.(int)$s['step'],[$s['lesson_id']]);
            $remaining=(int)DB::run('SELECT COUNT(*) FROM lesson_items WHERE lesson_id=?',[$s['lesson_id']])->fetchColumn()-(int)$s['step'];
            if(!$items||$remaining!==count($items))throw new HttpError(422,'Bài này vượt giới hạn 60 bước cho gói offline.');
            $prefs=json_decode(DB::one('SELECT preferences FROM users WHERE id=?',[$user])['preferences'],true);
            $voice=($prefs['accent']??'US')==='UK'?'en-GB-SoniaNeural':'en-US-JennyNeural';$audio=[];
            foreach($items as &$item){$item['payload']=json_decode($item['payload'],true);
                foreach(['audio_text','sentence','word'] as $key){$text=$item['payload'][$key]??null;if(!is_string($text)||!trim($text))continue;
                    $hash=hash('sha256','azure-tts-1|'.$voice.'|'.$text);
                    $asset=DB::one('SELECT id,path,expires_at FROM audio_assets WHERE id=? AND expires_at>UTC_TIMESTAMP()',[$hash]);
                    if($asset&&is_file(ROOT.'/storage/cache/'.$asset['path']))$audio[$hash]=['hash'=>$hash,'text'=>$text,'voice'=>$voice,'url'=>'/api/v1/audio/'.$hash,'expires_at'=>gmdate('c',strtotime($asset['expires_at'].' UTC'))];
                }
            }unset($item);
            $id=Learning::uuid();$pack=['id'=>$id,'owner_id'=>$user,'session_id'=>$s['id'],'base_step'=>(int)$s['step'],'base_version'=>(int)$s['state_version'],'lesson'=>$lesson,'items'=>$items,'audio'=>array_values($audio),'created_at'=>gmdate('c'),'expires_at'=>gmdate('c',time()+7*86400),'schema_version'=>1,'grading'=>'server_after_sync'];
            $json=json_encode_safe($pack);if(strlen($json)>524288)throw new HttpError(422,'Nội dung vượt giới hạn 512 KB cho một bài offline.');
            DB::run('INSERT INTO offline_packs(id,user_id,session_id,base_step,base_version,item_ids,manifest,created_at,expires_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL 7 DAY))',[$id,$user,$s['id'],$s['step'],$s['state_version'],json_encode_safe(array_column($items,'id')),$json]);
            return $pack;
        });
    }
    public static function revoke(int $user,string $id): array {
        if(!DB::one('SELECT id FROM offline_packs WHERE id=? AND user_id=?',[$id,$user]))throw new HttpError(404,'Không tìm thấy gói offline của bạn.');
        DB::run('UPDATE offline_packs SET revoked_at=UTC_TIMESTAMP() WHERE id=? AND user_id=?',[$id,$user]);return ['revoked'=>true];
    }
    public static function sync(int $user,string $id,array $p): array {
        $pack=DB::one('SELECT * FROM offline_packs WHERE id=? AND user_id=?',[$id,$user]);
        if(!$pack)throw new HttpError(404,'Không tìm thấy gói offline của bạn.');
        if($pack['revoked_at']||strtotime($pack['expires_at'].' UTC')<=time())throw new HttpError(410,'Gói offline đã hết hạn hoặc bị xóa. Xuất câu trả lời chờ gửi trước khi tải gói mới.');
        $events=$p['events']??null;$ids=json_decode($pack['item_ids'],true);
        if(!is_array($events)||!array_is_list($events)||count($events)>count($ids))throw new HttpError(422,'Danh sách câu trả lời offline không hợp lệ.');
        $unique=[];
        foreach($events as $seq=>$event){
            if(!is_array($event)||($event['sequence']??null)!==$seq||(int)($event['item_id']??0)!==(int)$ids[$seq]||!is_string($event['answer']??null)||mb_strlen($event['answer'])>500)throw new HttpError(422,'Các bước phải đúng thứ tự gốc, mỗi câu tối đa 500 ký tự.');
            $uuid=Learning::eventId($event);if(isset($unique[$uuid]))throw new HttpError(422,'Không dùng lại mã sự kiện ở hai bước khác nhau.');$unique[$uuid]=true;
        }
        $confirmed=[];$status='synced';$blocked=null;
        // Each answer commits separately, exactly as an online answer. A retry includes the same
        // UUID prefix; already committed events replay. Never rebase unconfirmed answers silently.
        foreach($events as $seq=>$event){
            try{$r=Learning::answer($user,$pack['session_id'],['event_id'=>$event['event_id'],'item_id'=>$ids[$seq],'state_version'=>(int)$pack['base_version']+$seq,'answer'=>$event['answer'],'latency_ms'=>0]);
                $confirmed[]=['sequence'=>$seq,'event_id'=>$event['event_id'],'feedback'=>$r['feedback'],'replayed'=>$r['replayed']??false];
            }catch(HttpError $e){$status='blocked';$blocked=['sequence'=>$seq,'code'=>$e->status,'message'=>$e->getMessage()];break;}
        }
        return ['status'=>$status,'confirmed'=>$confirmed,'blocked'=>$blocked,'session'=>Learning::session($user,$pack['session_id']),'time_policy'=>'Official activity uses sync receipt time; offline client timestamps and durations are not trusted.'];
    }
}
