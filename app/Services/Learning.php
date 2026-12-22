<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class Learning {
    public static function uuid(): string {$x=bin2hex(random_bytes(16));return substr($x,0,8).'-'.substr($x,8,4).'-4'.substr($x,13,3).'-a'.substr($x,17,3).'-'.substr($x,20,12);}
    public static function eventId(array $p): string {$id=$p['event_id']??'';if(!is_string($id)||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',$id))throw new HttpError(422,'Thiếu mã sự kiện hợp lệ.');return $id;}
    public static function path(int $user): array {
        $rows=DB::all("SELECT l.*,p.completed_at,p.score,pr.completed_at AS prerequisite_completed FROM lessons l LEFT JOIN user_lesson_progress p ON p.lesson_id=l.id AND p.user_id=? LEFT JOIN user_lesson_progress pr ON pr.lesson_id=l.prerequisite_id AND pr.user_id=? WHERE l.status='published' AND l.track='general' ORDER BY l.position",[$user,$user]);
        foreach($rows as &$r)$r['locked']=$r['prerequisite_id']&&!$r['prerequisite_completed'];return $rows;
    }
    public static function start(int $user,int $lessonId,bool $challenge=false): array {
        return DB::transaction(function()use($user,$lessonId,$challenge){
            DB::one('SELECT id FROM users WHERE id=? FOR UPDATE',[$user]);
            $lesson=DB::one("SELECT * FROM lessons WHERE id=? AND status='published'",[$lessonId]);if(!$lesson)throw new HttpError(404,'Không tìm thấy bài học.');
            if($challenge&&!$lesson['is_checkpoint'])throw new HttpError(422,'Chỉ checkpoint mới có chế độ thử vượt unit.');
            if(!$challenge&&$lesson['prerequisite_id']&&!DB::one('SELECT 1 FROM user_lesson_progress WHERE user_id=? AND lesson_id=?',[$user,$lesson['prerequisite_id']]))throw new HttpError(403,'Hoàn thành bài trước để mở bài này.');
            $mode=$challenge?'challenge':'lesson';
            $session=DB::one("SELECT * FROM study_sessions WHERE user_id=? AND lesson_id=? AND status='in_progress' AND mode=? ORDER BY started_at DESC LIMIT 1",[$user,$lessonId,$mode]);
            if(!$session){$id=self::uuid();DB::run('INSERT INTO study_sessions(id,user_id,lesson_id,started_at,mode) VALUES(?,?,?,UTC_TIMESTAMP(),?)',[$id,$user,$lessonId,$mode]);}else $id=$session['id'];return self::session($user,$id);
        });
    }
    public static function session(int $user,string $id): array {
        $s=DB::one('SELECT s.*,l.title,l.objective,l.is_checkpoint FROM study_sessions s JOIN lessons l ON l.id=s.lesson_id WHERE s.id=? AND s.user_id=?',[$id,$user]);if(!$s)throw new HttpError(404,'Không tìm thấy phiên học của bạn.');
        $s['total']=self::itemCount($s);$s['graded_total']=self::itemCount($s,true);
        if($s['mode']==='mistakes'){$s['title']='Luyện lại lỗi đã gặp';$s['objective']='Các câu từng trả lời sai, không ghi hoàn thành chương trình chính.';}
        if($s['status']==='in_progress'){$i=self::currentItem($s);if($i){$i['payload']=json_decode($i['payload'],true);unset($i['accepted_answers'],$i['explanation'],$i['provenance']);}$s['item']=$i;}
        else{$s['score']=(int)round((int)$s['correct']/max(1,$s['graded_total'])*100);$s['mistakes']=DB::all("SELECT i.prompt,a.result FROM exercise_attempts a JOIN lesson_items i ON i.id=a.item_id WHERE a.session_id=? AND JSON_EXTRACT(a.result,'$.correct')=false AND i.kind IN('choice','typing','listening','reorder')",[$id]);}
        return $s;
    }
    public static function answer(int $user,string $id,array $p): array {
        $event=self::eventId($p);
        return DB::transaction(function()use($user,$id,$p,$event){
            $s=DB::one('SELECT * FROM study_sessions WHERE id=? AND user_id=? FOR UPDATE',[$id,$user]);if(!$s)throw new HttpError(404,'Phiên học không tồn tại.');
            $existing=DB::one('SELECT * FROM exercise_attempts WHERE event_id=?',[$event]);
            if($existing){if($existing['session_id']!==$id||(int)$existing['item_id']!==(int)($p['item_id']??0)||$existing['answer']!==mb_substr((string)($p['answer']??''),0,500))throw new HttpError(409,'Mã trả lời đã được dùng với nội dung khác.');return ['feedback'=>json_decode($existing['result'],true),'session'=>self::session($user,$id),'replayed'=>true];}
            if((int)($p['state_version']??-1)!==(int)$s['state_version'])throw new HttpError(409,'Phiên đã được cập nhật ở thiết bị khác. Tải lại để tiếp tục.');
            if($s['status']!=='in_progress')throw new HttpError(409,'Bài đã kết thúc.');
            $i=self::currentItem($s);
            if(!$i||(int)($p['item_id']??0)!==(int)$i['id'])throw new HttpError(409,'Câu hỏi không đúng bước hiện tại.');
            DB::one('SELECT id FROM users WHERE id=? FOR UPDATE',[$user]);
            if(!DB::one('SELECT 1 FROM learned_senses WHERE user_id=? AND source_id=? AND sense_id=?',[$user,$i['source_id'],$i['sense_id']])){
                $u=DB::one('SELECT preferences FROM users WHERE id=?',[$user]);$prefs=json_decode($u['preferences'],true);$dayStats=self::newSenseCount($user,$prefs);
                if($dayStats>=(int)($prefs['new_limit']??5))throw new HttpError(429,'Đã đạt số nghĩa mới hôm nay. Tiếp tục ôn từ đã học hoặc quay lại bài vào ngày mai. Có thể điều chỉnh mục tiêu trong Cài đặt.');
                DB::run('INSERT INTO learned_senses VALUES(?,?,?,UTC_TIMESTAMP())',[$user,$i['source_id'],$i['sense_id']]);
            }
            $answer=mb_substr((string)($p['answer']??''),0,500);$graded=in_array($i['kind'],['choice','typing','listening','reorder'],true);
            $result=$graded?Scheduler::grade($answer,json_decode($i['accepted_answers'],true),json_decode($i['payload'],true)):['correct'=>true,'near'=>false,'ungraded'=>true];
            $result+=['explanation'=>$i['explanation'],'accepted_answers'=>json_decode($i['accepted_answers'],true)];
            DB::run('INSERT INTO exercise_attempts(event_id,session_id,item_id,answer,result,created_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())',[$event,$id,$i['id'],$answer,json_encode_safe($result)]);
            if($graded)DB::run('INSERT IGNORE INTO review_cards(user_id,source_id,sense_id,skill,due_at) VALUES(?,?,?,?,UTC_TIMESTAMP())',[$user,$i['source_id'],$i['sense_id'],$i['skill']]);
            $total=self::itemCount($s);$step=(int)$s['step']+1;$complete=$step===$total;
            DB::run('UPDATE study_sessions SET step=?,correct=correct+?,state_version=state_version+1,status=?,completed_at=? WHERE id=?',[$step,(int)($graded&&$result['correct']),$complete?'completed':'in_progress',$complete?gmdate('Y-m-d H:i:s'):null,$id]);
            $newCompletion=false;
            if($complete&&$s['mode']!=='mistakes'){$gradedTotal=self::itemCount($s,true);$score=(int)round(((int)$s['correct']+(int)($graded&&$result['correct']))/max(1,$gradedTotal)*100);$checkpoint=DB::one('SELECT is_checkpoint FROM lessons WHERE id=?',[$s['lesson_id']]);
                if(!$checkpoint['is_checkpoint']||$score>=70){$newCompletion=DB::run('INSERT IGNORE INTO user_lesson_progress(user_id,lesson_id,score,completed_at) VALUES(?,?,?,UTC_TIMESTAMP())',[$user,$s['lesson_id'],$score])->rowCount()>0;}
            }
            self::activity($user,'attempts',1,(int)min(120,max(0,(int)($p['latency_ms']??0)/1000)));
            if($newCompletion)self::activity($user,'lessons');
            if($complete)self::activity($user,'completed_sessions');
            return ['feedback'=>$result,'session'=>self::session($user,$id),'replayed'=>false];
        });
    }
    public static function activity(int $user,string $type,int $count=1,int $seconds=0): void {
        if(!in_array($type,['attempts','reviews','lessons','completed_sessions'],true))throw new \LogicException('Invalid activity');
        $u=DB::one('SELECT preferences FROM users WHERE id=?',[$user]);$pref=json_decode($u['preferences'],true);$tz=$pref['timezone']??'Asia/Ho_Chi_Minh';$day=Scheduler::day($tz);
        DB::run("INSERT INTO daily_activity(user_id,study_day,timezone,$type,seconds) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE $type=$type+?,seconds=seconds+?",[$user,$day,$tz,$count,$seconds,$count,$seconds]);
    }
    public static function due(int $user): array {
        $rows=DB::all('SELECT id,source_id,sense_id,skill,state_version,due_at,repetitions,interval_days,lapses FROM review_cards WHERE user_id=? AND due_at<=UTC_TIMESTAMP() ORDER BY due_at,id LIMIT 20',[$user]);
        foreach($rows as &$r){$s=DictionaryRepository::sense($r['source_id'],(int)$r['sense_id']);$r['prompt']=$r['skill']==='recall'?$s['definition']:$s['word'];$r['audio_text']=$s['word'];}return $rows;
    }
    public static function reveal(int $user,int $card): array {
        $c=DB::one('SELECT * FROM review_cards WHERE id=? AND user_id=?',[$card,$user]);if(!$c)throw new HttpError(404,'Không tìm thấy thẻ của bạn.');$_SESSION['revealed'][$card]=(int)$c['state_version'];$sense=DictionaryRepository::sense($c['source_id'],(int)$c['sense_id']);return ['word'=>$sense['word'],'definition'=>$sense['definition'],'example'=>$sense['example'],'state_version'=>$c['state_version']];
    }
    public static function review(int $user,int $id,array $p): array {
        $event=self::eventId($p);
        return DB::transaction(function()use($user,$id,$p,$event){
            $c=DB::one('SELECT * FROM review_cards WHERE id=? AND user_id=? FOR UPDATE',[$id,$user]);if(!$c)throw new HttpError(404,'Không tìm thấy thẻ của bạn.');
            $old=DB::one('SELECT * FROM review_events WHERE event_id=?',[$event]);if($old){if((int)$old['user_id']!==$user||(int)$old['card_id']!==$id||(int)$old['rating']!==(int)($p['rating']??0))throw new HttpError(409,'Mã sự kiện đã được sử dụng với nội dung khác.');return ['card'=>json_decode($old['after_state'],true),'replayed'=>true];}
            if((int)($p['state_version']??-1)!==(int)$c['state_version'])throw new HttpError(409,'Thẻ đã được ôn trên thiết bị khác. Làm mới danh sách ôn.');
            if(strtotime($c['due_at'].' UTC')>time())throw new HttpError(409,'Thẻ chưa đến hạn. Luyện tự chọn không được tăng lịch ôn hoặc mastery trước hạn.');
            if(($_SESSION['revealed'][$id]??-1)!==(int)$c['state_version'])throw new HttpError(422,'Hãy thử nhớ và xem đáp án trước khi đánh giá.');
            $rating=(int)($p['rating']??0);$next=Scheduler::next($c,$rating);$next['due_at']=gmdate('Y-m-d H:i:s',time()+$next['interval_days']*86400);
            DB::run('UPDATE review_cards SET repetitions=?,ease=?,interval_days=?,lapses=?,state_version=?,due_at=? WHERE id=?',[$next['repetitions'],$next['ease'],$next['interval_days'],$next['lapses'],$next['state_version'],$next['due_at'],$id]);
            DB::run('INSERT INTO review_events(event_id,user_id,card_id,rating,latency_ms,skill,scheduler_version,before_state,after_state,reviewed_at) VALUES(?,?,?,?,?,?,?,?,?,UTC_TIMESTAMP())',[$event,$user,$id,$rating,min(600000,max(0,(int)($p['latency_ms']??0))),$c['skill'],Scheduler::VERSION,json_encode_safe($c),json_encode_safe($next)]);
            self::activity($user,'reviews',1,(int)min(120,max(0,(int)($p['latency_ms']??0)/1000)));unset($_SESSION['revealed'][$id]);return ['card'=>$next,'replayed'=>false];
        });
    }
    public static function dashboard(int $user): array {
        $u=Auth::user();$day=Scheduler::day($u['preferences']['timezone']??'Asia/Ho_Chi_Minh');$path=self::path($user);$next=null;foreach($path as $l)if(!$l['completed_at']&&!$l['locked']){$next=$l;break;}
        $due=(int)DB::run('SELECT COUNT(*) FROM review_cards WHERE user_id=? AND due_at<=UTC_TIMESTAMP()',[$user])->fetchColumn();
        $activity=DB::one('SELECT * FROM daily_activity WHERE user_id=? AND study_day=?',[$user,$day]);
        $new=self::newSenseCount($user,$u['preferences']);$remaining=$due>50?0:max(0,($u['preferences']['new_limit']??5)-$new);
        $activeSession=DB::one("SELECT s.id,s.lesson_id,l.title FROM study_sessions s JOIN lessons l ON l.id=s.lesson_id WHERE s.user_id=? AND s.status='in_progress' AND s.mode='lesson' ORDER BY s.started_at DESC LIMIT 1",[$user]);
        $goalComplete=!$activeSession&&$due===0&&$activity&&((int)$activity['attempts']>0||(int)$activity['reviews']>0)&&($remaining===0||(int)$activity['seconds']>=($u['preferences']['minutes']??10)*60);
        $days=DB::all('SELECT study_day FROM daily_activity WHERE user_id=? AND (lessons>0 OR completed_sessions>0 OR reviews>=5) ORDER BY study_day DESC LIMIT 366',[$user]);$streak=0;$expected=new \DateTimeImmutable($day);if($days&&$days[0]['study_day']!==$day)$expected=$expected->modify('-1 day');foreach($days as $row){if($row['study_day']!==$expected->format('Y-m-d'))break;$streak++;$expected=$expected->modify('-1 day');}
        return ['due'=>$due,'next_lesson'=>$next,'active_session'=>$activeSession,'goal_complete'=>(bool)$goalComplete,'activity'=>$activity,'new_senses_today'=>$new,'new_recommended'=>$remaining,'backlog'=>$due>50,'streak'=>$streak,'day'=>$day,'completed_lessons'=>(int)DB::run("SELECT COUNT(*) FROM user_lesson_progress p JOIN lessons l ON l.id=p.lesson_id WHERE p.user_id=? AND l.track='general'",[$user])->fetchColumn(),'cards'=>(int)DB::run('SELECT COUNT(*) FROM review_cards WHERE user_id=?',[$user])->fetchColumn(),'stable_cards'=>(int)DB::run('SELECT COUNT(*) FROM review_cards WHERE user_id=? AND repetitions>=3 AND interval_days>=21',[$user])->fetchColumn()];
    }
    public static function newSenseCount(int $user,array $preferences): int {
        $zone=new \DateTimeZone($preferences['timezone']??'Asia/Ho_Chi_Minh');$start=new \DateTimeImmutable('today',$zone);$end=$start->modify('+1 day');$utc=new \DateTimeZone('UTC');
        return (int)DB::run('SELECT COUNT(*) FROM learned_senses WHERE user_id=? AND first_seen_at>=? AND first_seen_at<?',[$user,$start->setTimezone($utc)->format('Y-m-d H:i:s'),$end->setTimezone($utc)->format('Y-m-d H:i:s')])->fetchColumn();
    }
    private static function selected(array $session): ?array {return $session['selected_items']!==null?array_map('intval',json_decode($session['selected_items'],true)):null;}
    private static function currentItem(array $session): ?array {
        $selected=self::selected($session);if($selected!==null){$id=$selected[(int)$session['step']]??null;return $id?DB::one('SELECT * FROM lesson_items WHERE id=?',[$id]):null;}
        return DB::one('SELECT * FROM lesson_items WHERE lesson_id=? ORDER BY position LIMIT 1 OFFSET '.(int)$session['step'],[$session['lesson_id']]);
    }
    private static function itemCount(array $session,bool $graded=false): int {
        $selected=self::selected($session);$filter=$graded?" AND kind IN('choice','typing','listening','reorder')":'';
        if($selected!==null){if(!$selected)return 0;return (int)DB::run('SELECT COUNT(*) FROM lesson_items WHERE id IN ('.implode(',',array_fill(0,count($selected),'?')).')'.$filter,$selected)->fetchColumn();}
        return (int)DB::run('SELECT COUNT(*) FROM lesson_items WHERE lesson_id=?'.$filter,[$session['lesson_id']])->fetchColumn();
    }
    public static function mistakes(int $user,bool $start=false): array {
        $items=DB::all("SELECT i.id,i.lesson_id,i.prompt,i.skill,MAX(a.created_at) last_mistake FROM exercise_attempts a JOIN study_sessions s ON s.id=a.session_id JOIN lesson_items i ON i.id=a.item_id WHERE s.user_id=? AND i.kind IN('choice','typing','listening','reorder') AND JSON_EXTRACT(a.result,'$.correct')=false GROUP BY i.id,i.lesson_id,i.prompt,i.skill ORDER BY last_mistake DESC LIMIT 20",[$user]);
        if(!$start)return $items;if(!$items)throw new HttpError(422,'Chưa có lỗi cần luyện lại. Bạn có thể tiếp tục bài mới hoặc ôn đến hạn.');
        return DB::transaction(function()use($user,$items){DB::one('SELECT id FROM users WHERE id=? FOR UPDATE',[$user]);$existing=DB::one("SELECT id FROM study_sessions WHERE user_id=? AND mode='mistakes' AND status='in_progress' ORDER BY started_at DESC LIMIT 1",[$user]);if($existing)return self::session($user,$existing['id']);$id=self::uuid();DB::run("INSERT INTO study_sessions(id,user_id,lesson_id,mode,selected_items,started_at) VALUES(?,?,?,'mistakes',?,UTC_TIMESTAMP())",[$id,$user,$items[0]['lesson_id'],json_encode_safe(array_column($items,'id'))]);return self::session($user,$id);});
    }
}
