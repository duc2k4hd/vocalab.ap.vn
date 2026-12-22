<?php
declare(strict_types=1);
namespace App\Services;
use App\Controllers\AdminController;
use App\Repositories\DB;
use App\Services\{Auth,HttpError,Learning,DictionaryRepository,DictionaryImport,Operations,AI,Scheduler};
final class ApplicationService {
    public function handle(string $method,string $path,array $p,array $u): mixed {
        $id=(int)$u['id'];
        if($path==='/logout'&&$method==='POST'){DB::run('UPDATE offline_packs SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL',[$id]);$_SESSION=[];session_destroy();setcookie(session_name(),'',time()-3600,'/');return ['logged_out'=>true];}
        if(str_starts_with($path,'/admin'))return (new AdminController())->handle($method,substr($path,6)?:'/',$p,$u);
        if($path==='/profile'&&$method==='GET')return $u;
        if($path==='/profile'&&$method==='PATCH')return $this->profile($u,$p);
        if($path==='/profile/contact-email'&&$method==='POST')return Operations::requestContactEmail($u,trim((string)($p['email']??'')));
        if($path==='/profile/avatar'&&$method==='POST')return \App\Services\Avatar::upload($u);
        if($path==='/avatar'&&$method==='GET')\App\Services\Avatar::serve($u);
        if($path==='/onboarding'&&$method==='POST')return $this->onboarding($u,$p);
        if($path==='/placement'&&$method==='GET')return Placement::current($id);
        if($path==='/placement'&&$method==='POST')return Placement::start($id);
        if($path==='/placement/answers'&&$method==='POST')return Placement::answer($id,$p);
        if($path==='/tour'&&$method==='POST'){DB::run('UPDATE users SET tour_version=? WHERE id=?',[1,$id]);return ['saved'=>true];}
        if($path==='/capabilities'&&$method==='GET'){$speech=Operations::setting('speech',['provider'=>env('SPEECH_PROVIDER',''),'region'=>env('SPEECH_REGION',''),'verified'=>false]);return ['speech_configured'=>RuntimeSettings::config()['speech_enabled']&&($speech['provider']??'')==='azure'&&(!empty($speech['key_encrypted'])||(bool)env('SPEECH_KEY')),'speech_provider'=>($speech['provider']??'')?:null,'speech_verified'=>(bool)($speech['verified']??false),'browser_tts'=>true];}
        if($path==='/sense-audio'&&$method==='POST'){Operations::limit('sense-audio:'.$id,30,86400);return SenseAudio::synthesize((string)($p['source_id']??''),(int)($p['sense_id']??0),$u['preferences']['accent']??'US');}
        if($path==='/tts'&&$method==='POST'){Operations::limit('tts:'.$id,30,86400);$text=trim((string)($p['text']??''));if(mb_strlen($text)<1||mb_strlen($text)>300)throw new HttpError(422,'Audio mẫu cần từ 1 đến 300 ký tự.');$exists=DB::one("SELECT i.id FROM lesson_items i JOIN lessons l ON l.id=i.lesson_id WHERE l.status='published' AND (JSON_UNQUOTE(JSON_EXTRACT(i.payload,'$.sentence'))=? OR JSON_UNQUOTE(JSON_EXTRACT(i.payload,'$.audio_text'))=? OR JSON_UNQUOTE(JSON_EXTRACT(i.payload,'$.word'))=?) LIMIT 1",[$text,$text,$text]);if(!$exists)throw new HttpError(422,'Chỉ tạo TTS cho nội dung bài học đã xuất bản.');return \App\Services\Speech::tts($text,$u['preferences']['accent']??'US');}
        if(preg_match('#^/audio/([a-f0-9]{64})$#',$path,$m)&&$method==='GET')\App\Services\Speech::serve($m[1]);
        if($path==='/dashboard'&&$method==='GET')return Learning::dashboard($id);
        if($path==='/curriculum'&&$method==='GET')return Learning::path($id);
        if($path==='/offline/packs'&&$method==='POST'){Operations::limit('offline-pack:'.$id,12,3600);return OfflineLearning::create($id,$p);}
        if($path==='/offline/packs'&&$method==='GET')return DB::all('SELECT p.id,p.created_at,p.expires_at,s.lesson_id,l.title FROM offline_packs p JOIN study_sessions s ON s.id=p.session_id JOIN lessons l ON l.id=s.lesson_id WHERE p.user_id=? AND p.revoked_at IS NULL AND p.expires_at>UTC_TIMESTAMP() ORDER BY p.created_at DESC',[$id]);
        if(preg_match('#^/offline/packs/([a-f0-9-]{36})$#',$path,$m)&&$method==='DELETE')return OfflineLearning::revoke($id,$m[1]);
        if(preg_match('#^/offline/packs/([a-f0-9-]{36})/sync$#',$path,$m)&&$method==='POST')return OfflineLearning::sync($id,$m[1],$p);
        if($path==='/electives'&&$method==='GET')return DB::all("SELECT l.id,l.title,l.objective,l.version,p.completed_at,p.score FROM lessons l LEFT JOIN user_lesson_progress p ON p.lesson_id=l.id AND p.user_id=? WHERE l.status='published' AND l.track='elective' ORDER BY l.id DESC LIMIT 20",[$id]);
        if($path==='/specialist'&&$method==='GET')return DB::all("SELECT l.id,l.title,l.objective,l.level,l.unit_number,l.position,l.version,l.is_checkpoint,p.completed_at,p.score,(l.prerequisite_id IS NOT NULL AND pr.completed_at IS NULL) AS locked FROM lessons l LEFT JOIN user_lesson_progress p ON p.lesson_id=l.id AND p.user_id=? LEFT JOIN user_lesson_progress pr ON pr.lesson_id=l.prerequisite_id AND pr.user_id=? WHERE l.status='published' AND l.track='specialist' ORDER BY l.unit_number,l.position LIMIT 100",[$id,$id]);
        if($path==='/practice/mistakes'&&in_array($method,['GET','POST'],true))return Learning::mistakes($id,$method==='POST');
        if(preg_match('#^/lessons/(\d+)/sessions$#',$path,$m)&&$method==='POST')return Learning::start($id,(int)$m[1]);
        if(preg_match('#^/lessons/(\d+)/challenges$#',$path,$m)&&$method==='POST')return Learning::start($id,(int)$m[1],true);
        if(preg_match('#^/sessions/([a-f0-9-]{36})$#',$path,$m)&&$method==='GET')return Learning::session($id,$m[1]);
        if(preg_match('#^/sessions/([a-f0-9-]{36})/answers$#',$path,$m)&&$method==='POST')return Learning::answer($id,$m[1],$p);
        if($path==='/reviews'&&$method==='GET')return Learning::due($id);
        if(preg_match('#^/reviews/(\d+)/reveal$#',$path,$m)&&$method==='POST')return Learning::reveal($id,(int)$m[1]);
        if(preg_match('#^/reviews/(\d+)$#',$path,$m)&&$method==='POST')return Learning::review($id,(int)$m[1],$p);
        if($path==='/dictionary'&&$method==='GET')return DictionaryRepository::search($_GET,$id);
        if($path==='/topics'&&$method==='GET')return Topics::listing();
        if(preg_match('#^/words/(\d+)$#',$path,$m)&&$method==='GET')return DictionaryRepository::word((int)$m[1],$id);
        if($path==='/notebook'&&$method==='GET')return DB::all('SELECT sw.*,w.word,s.word_id,d.definition,d.pos FROM saved_words sw JOIN word_senses s ON s.source_id=sw.source_id AND s.id=sw.sense_id JOIN words w ON w.source_id=s.source_id AND w.id=s.word_id JOIN definitions d ON d.source_id=s.source_id AND d.id=s.definition_id WHERE sw.user_id=? ORDER BY sw.created_at DESC LIMIT 200',[$id]);
        if($path==='/notebook'&&$method==='POST')return $this->saveWord($id,$p);
        if($path==='/notebook'&&$method==='DELETE'){DB::run('DELETE FROM saved_words WHERE user_id=? AND source_id=? AND sense_id=?',[$id,$p['source_id']??'',(int)($p['sense_id']??0)]);return ['deleted'=>true];}
        if($path==='/collections'&&$method==='GET')return DB::all('SELECT * FROM personal_collections WHERE user_id=? ORDER BY name',[$id]);
        if($path==='/collections'&&$method==='POST'){$name=trim(mb_substr((string)($p['name']??''),0,100));if(!$name)throw new HttpError(422,'Nhập tên bộ từ.');DB::run('INSERT IGNORE INTO personal_collections(user_id,name) VALUES(?,?)',[$id,$name]);return ['saved'=>true];}
        if($path==='/progress'&&$method==='GET')return ['summary'=>Learning::dashboard($id),'archived_lessons'=>DB::all("SELECT l.title,l.version,p.completed_at FROM user_lesson_progress p JOIN lessons l ON l.id=p.lesson_id WHERE p.user_id=? AND l.status='archived' ORDER BY p.completed_at DESC LIMIT 50",[$id]),'archived_cards'=>(int)DB::run('SELECT COUNT(*) FROM review_cards r JOIN dictionary_sources s ON s.id=r.source_id WHERE r.user_id=? AND s.active=0',[$id])->fetchColumn(),'days'=>DB::all('SELECT * FROM daily_activity WHERE user_id=? ORDER BY study_day DESC LIMIT 60',[$id]),'skills'=>DB::all('SELECT skill,COUNT(*) AS cards,SUM(repetitions>=3 AND interval_days>=21) AS stable FROM review_cards WHERE user_id=? GROUP BY skill',[$id]),'reviews'=>DB::all('SELECT rating,skill,reviewed_at,scheduler_version FROM review_events WHERE user_id=? ORDER BY id DESC LIMIT 30',[$id])];
        if($path==='/reports'&&$method==='POST'){$source=(string)($p['source_id']??DictionaryRepository::active());DictionaryRepository::sense($source,(int)($p['sense_id']??0));$category=(string)($p['category']??'meaning');if(!in_array($category,['meaning','example','ipa','other'],true))throw new HttpError(422,'Loại báo lỗi không hợp lệ.');DB::run('INSERT INTO content_reports(user_id,source_id,sense_id,category,message,created_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP())',[$id,$source,$p['sense_id'],$category,mb_substr((string)($p['message']??''),0,2000)]);return ['sent'=>true];}
        if($path==='/notifications'&&$method==='GET')return DB::all('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 50',[$id]);
        if(preg_match('#^/notifications/(\d+)/read$#',$path,$m)&&$method==='POST'){if(!DB::one('SELECT id FROM notifications WHERE id=? AND user_id=?',[$m[1],$id]))throw new HttpError(404,'Không tìm thấy thông báo của bạn.');DB::run('UPDATE notifications SET read_at=UTC_TIMESTAMP() WHERE id=? AND user_id=?',[$m[1],$id]);return ['read'=>true];}
        if($path==='/tutor'&&$method==='GET')return ['configured'=>RuntimeSettings::config()['ai_enabled']&&(bool)(AI::config()['base_url']??false),'messages'=>DB::all('SELECT role,content,created_at FROM tutor_messages WHERE user_id=? ORDER BY id DESC LIMIT 30',[$id])];
        if($path==='/tutor'&&$method==='POST'){if(empty($u['preferences']['ai_consent']))throw new HttpError(422,'Bật đồng ý gửi nội dung tới dịch vụ AI trong Cài đặt trước khi dùng.');$message=(string)($p['message']??'');return PaidRequests::run($id,(string)($p['event_id']??''),'tutor',['message'=>$message],fn()=>AI::chat($id,$message));}
        if($path==='/tutor/stream'&&$method==='POST'){if(empty($u['preferences']['ai_consent']))throw new HttpError(422,'Cần đồng ý gửi nội dung tới AI trong Cài đặt.');\App\Services\AIStream::serve($id,(string)($p['message']??''),(string)($p['event_id']??''));}
        if($path==='/writing-feedback'&&$method==='POST'){if(empty($u['preferences']['ai_consent']))throw new HttpError(422,'Cần đồng ý gửi câu tới AI trong Cài đặt.');$text=trim((string)($p['text']??''));$word=mb_substr((string)($p['word']??''),0,100);if(mb_strlen($text)<3||mb_strlen($text)>500)throw new HttpError(422,'Câu tự viết từ 3 đến 500 ký tự.');return PaidRequests::run($id,(string)($p['event_id']??''),'writing',['text'=>$text,'word'=>$word],fn()=>AI::chat($id,'Góp ý câu sau theo rubric: 1) từ mục tiêu dùng đúng nghĩa không, 2) ngữ pháp, 3) diễn đạt tự nhiên. Nêu câu sửa và tối đa 3 lý do tiếng Việt. Không tự tạo điểm. Từ mục tiêu: '.$word.'; Câu người học: '.$text,'writing'));}
        if($path==='/tutor'&&$method==='DELETE'){DB::transaction(function()use($id){DB::one('SELECT id FROM users WHERE id=? FOR UPDATE',[$id]);if(DB::one("SELECT 1 FROM paid_request_replays WHERE user_id=? AND status='processing' AND created_at>DATE_SUB(UTC_TIMESTAMP(),INTERVAL 2 MINUTE)",[$id]))throw new HttpError(409,'Đợi yêu cầu AI đang chạy kết thúc rồi xóa hội thoại.');DB::run('DELETE FROM tutor_messages WHERE user_id=?',[$id]);DB::run("UPDATE paid_request_replays SET status='cleared',response=NULL WHERE user_id=?",[$id]);});return ['deleted'=>true];}
        if(preg_match('#^/speaking/([a-f0-9-]{36})/assess$#',$path,$m)&&$method==='POST'){Operations::limit('assessment:'.$id,10,86400);if(empty($p['consent']))throw new HttpError(422,'Cần đồng ý gửi bản ghi đến Azure Speech.');return \App\Services\Speech::assess($id,$m[1]);}
        if($path==='/speaking'&&$method==='POST')return $this->upload($u);
        if($path==='/speaking'&&$method==='GET')return DB::all('SELECT id,reference_text,mime,provider,result,created_at,expires_at FROM speaking_attempts WHERE user_id=? ORDER BY created_at DESC LIMIT 20',[$id]);
        if(preg_match('#^/speaking/([a-f0-9-]{36})$#',$path,$m)&&$method==='DELETE'){$a=DB::one('SELECT path FROM speaking_attempts WHERE id=? AND user_id=?',[$m[1],$id]);if(!$a)throw new HttpError(404,'Không tìm thấy bản ghi.');$file=ROOT.'/storage/private/'.$a['path'];if(is_file($file))unlink($file);DB::run('DELETE FROM speaking_attempts WHERE id=? AND user_id=?',[$m[1],$id]);return ['deleted'=>true];}
        if($path==='/account'&&$method==='DELETE'){if(($p['confirmation']??'')!=='DELETE')throw new HttpError(422,'Nhập DELETE để xác nhận xóa tài khoản.');AccountDeletion::delete($u);return ['deleted'=>true];}
        throw new HttpError(404,'API không tồn tại.');
    }
    private function profile(array $u,array $p): array {
        if(isset($p['name'])&&!is_string($p['name']))throw new HttpError(422,'Tên phải là văn bản.');
        if(isset($p['preferences'])&&!is_array($p['preferences']))throw new HttpError(422,'Tùy chọn phải là một object.');
        if(isset($p['preferences']['days'])&&!is_array($p['preferences']['days']))throw new HttpError(422,'Ngày học phải là danh sách.');
        $name=trim((string)($p['name']??$u['name']));if(mb_strlen($name)<1||mb_strlen($name)>100)throw new HttpError(422,'Tên từ 1 đến 100 ký tự.',['name'=>'Tên không hợp lệ.']);
        $prefs=$u['preferences'];$input=$p['preferences']??[];
        foreach(['theme','accent','timezone','minutes','new_limit','reminders','weekly','reminder_time','days','ai_consent'] as $key)if(array_key_exists($key,$input))$prefs[$key]=$input[$key];
        if(!in_array($prefs['theme']??'system',['light','dark','system'],true)||!in_array($prefs['accent']??'US',['UK','US'],true))throw new HttpError(422,'Tùy chọn hiển thị không hợp lệ.');
        if(!in_array($prefs['timezone']??'',\DateTimeZone::listIdentifiers(),true))throw new HttpError(422,'Múi giờ không hợp lệ.');
        $prefs['minutes']=(int)($prefs['minutes']??10);$prefs['new_limit']=(int)($prefs['new_limit']??5);
        if($prefs['minutes']<5||$prefs['minutes']>60||$prefs['new_limit']<0||$prefs['new_limit']>20)throw new HttpError(422,'Mục tiêu 5–60 phút và tối đa 20 nghĩa mới/ngày.');
        if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/',(string)($prefs['reminder_time']??'19:00')))throw new HttpError(422,'Giờ nhắc không hợp lệ.');
        $prefs['days']=array_values(array_unique(array_map('intval',$prefs['days']??[1,2,3,4,5,6,7])));foreach($prefs['days'] as $day)if($day<1||$day>7)throw new HttpError(422,'Ngày học không hợp lệ.');
        foreach(['reminders','weekly','ai_consent'] as $key)$prefs[$key]=(bool)($prefs[$key]??false);
        // Prevent immediate timezone switches from counting the same UTC day twice.
        if(($prefs['timezone']??'')!==($u['preferences']['timezone']??'')&&!empty($u['profile']['timezone_changed_at'])&&time()-strtotime($u['profile']['timezone_changed_at'])<86400)throw new HttpError(409,'Mỗi 24 giờ chỉ đổi múi giờ một lần để giữ ngày học nhất quán.');
        $profile=$u['profile'];if(($prefs['timezone']??'')!==($u['preferences']['timezone']??''))$profile['timezone_changed_at']=gmdate('c');
        if(isset($p['profile'])&&is_array($p['profile'])){foreach(['goal','interests','occupation','notes','start_level'] as $key)if(isset($p['profile'][$key]))$profile[$key]=mb_substr((string)$p['profile'][$key],0,500);if(isset($p['profile']['goals'])){if(!is_array($p['profile']['goals'])||!$p['profile']['goals'])throw new HttpError(422,'Chọn ít nhất một mục tiêu.');$goals=array_values(array_unique($p['profile']['goals']));foreach($goals as $goal)if(!in_array($goal,['foundation','conversation','work','travel','academic'],true))throw new HttpError(422,'Mục tiêu không hợp lệ.');if(!in_array($profile['goal']??'foundation',$goals,true))throw new HttpError(422,'Mục tiêu chính cần nằm trong các mục tiêu đã chọn.');$profile['goals']=$goals;}}
        DB::run('UPDATE users SET name=?,preferences=?,profile=? WHERE id=?',[$name,json_encode_safe($prefs),json_encode_safe($profile),$u['id']]);return Auth::user();
    }
    private function onboarding(array $u,array $p): array {
        $step=(int)($p['step']??0);if($step<1||$step>7||$step>(int)$u['onboarding_step']+1)throw new HttpError(422,'Bước thiết lập không hợp lệ.');
        if($step===7&&empty($p['accept_terms']))throw new HttpError(422,'Cần đồng ý điều khoản để tạo kế hoạch học.');
        $updated=$this->profile($u,$p);if($step===7){$profile=$updated['profile'];$profile['terms_accepted_at']=gmdate('c');$profile['terms_version']='2026-12-22';DB::run('UPDATE users SET profile=? WHERE id=?',[json_encode_safe($profile),$u['id']]);}DB::run('UPDATE users SET onboarding_step=GREATEST(onboarding_step,?) WHERE id=?',[$step,$u['id']]);return Auth::user();
    }
    private function saveWord(int $id,array $p): array {
        $source=(string)($p['source_id']??DictionaryRepository::active());$sense=(int)($p['sense_id']??0);DictionaryRepository::sense($source,$sense);$existing=DB::one('SELECT note,collection_id FROM saved_words WHERE user_id=? AND source_id=? AND sense_id=?',[$id,$source,$sense]);$collection=array_key_exists('collection_id',$p)?(!empty($p['collection_id'])?(int)$p['collection_id']:null):($existing['collection_id']??null);
        if($collection&&!DB::one('SELECT 1 FROM personal_collections WHERE id=? AND user_id=?',[$collection,$id]))throw new HttpError(404,'Không tìm thấy bộ từ của bạn.');
        $note=mb_substr((string)($p['note']??$existing['note']??''),0,4000);DB::run('INSERT INTO saved_words(user_id,source_id,sense_id,collection_id,note,created_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE note=?,collection_id=?',[$id,$source,$sense,$collection,$note,$note,$collection]);
        if(!empty($p['add_review'])){Operations::limit('new-review:'.$id,20,86400);$skill=(string)($p['skill']??'recall');if(!in_array($skill,['recognition','recall','listening'],true))throw new HttpError(422,'Chiều ôn không hợp lệ.');DB::run('INSERT IGNORE INTO review_cards(user_id,source_id,sense_id,skill,due_at) VALUES(?,?,?,?,UTC_TIMESTAMP())',[$id,$source,$sense,$skill]);}
        return ['saved'=>true];
    }
    private function upload(array $u): array {
        Operations::limit('audio:'.$u['id'],20,3600);$file=$_FILES['audio']??null;if(!$file||$file['error']!==UPLOAD_ERR_OK||$file['size']>5*1024*1024)throw new HttpError(422,'Chọn bản ghi hợp lệ, tối đa 5MB.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);if(!in_array($mime,['audio/webm','video/webm','audio/ogg','audio/mp4','video/mp4','audio/x-wav','audio/wav'],true))throw new HttpError(422,'Định dạng ghi âm không được hỗ trợ.');
        \App\Services\Speech::inspectAudio($file['tmp_name']);
        $id=Learning::uuid();$path='audio-'.$id.'.bin';if(!move_uploaded_file($file['tmp_name'],ROOT.'/storage/private/'.$path))throw new HttpError(500,'Không lưu được âm thanh.');
        DB::run('INSERT INTO speaking_attempts(id,user_id,reference_text,path,mime,provider,created_at,expires_at) VALUES(?,?,?,?,?,?,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(),INTERVAL ? HOUR))',[$id,$u['id'],mb_substr((string)($_POST['reference_text']??''),0,500),$path,$mime,'local-recording',RuntimeSettings::config()['audio_retention_hours']]);return ['id'=>$id,'assessment'=>null,'message'=>'Đã lưu tạm. Chưa có dịch vụ đánh giá phát âm; không tạo điểm.'];
    }
}
