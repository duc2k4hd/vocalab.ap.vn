<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class Auth {
    public static function startSession(): void {
        if(session_status()===PHP_SESSION_ACTIVE)return;
        ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
        session_save_path(ROOT.'/storage/sessions');session_name('vocalab_session');
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>env('SESSION_SECURE','false')==='true','httponly'=>true,'samesite'=>'Lax']);session_start();
        $_SESSION['csrf']??=bin2hex(random_bytes(32));
    }
    public static function user(bool $required=true): ?array {
        $u=isset($_SESSION['user_id'])?DB::one('SELECT * FROM users WHERE id=?',[$_SESSION['user_id']]):null;
        if($u&&$u['blocked_reason'])throw new HttpError(403,'Tài khoản đã bị khóa. Vui lòng liên hệ hỗ trợ.');
        if(!$u&&$required)throw new HttpError(401,'Phiên đăng nhập đã hết. Đăng nhập lại để tiếp tục bài đã lưu.');
        if($u){$u['profile']=json_decode($u['profile'],true);$u['preferences']=json_decode($u['preferences'],true);$u['permissions']=json_decode($u['permissions']??'{}',true)??[];$u['permissions']['secrets']=(bool)($u['permissions']['secrets']??false);unset($u['google_sub']);}return $u;
    }
    public static function authorize(string $permission): array {
        $u=self::user();$allowed=match($permission){'secrets','users','system'=>['admin'],'content'=>['admin','editor'],'reports'=>['admin','editor','support'],default=>['admin','editor','support']};
        if($permission==='secrets'&&empty($u['permissions']['secrets']))throw new HttpError(403,'Quyền quản lý API key cần được cấp riêng bởi người vận hành.');
        if(!in_array($u['role'],$allowed,true))throw new HttpError(403,'Bạn không có quyền thực hiện thao tác này.');return $u;
    }
    public static function csrf(): void {
        $token=$_SERVER['HTTP_X_CSRF_TOKEN']??$_POST['_csrf']??'';
        if(!is_string($token)||!hash_equals($_SESSION['csrf']??'', $token))throw new HttpError(403,'Phiên bảo vệ đã thay đổi. Tải lại trang rồi thử lại.');
    }
    public static function googleClient(): \Google\Client {
        if(!env('GOOGLE_CLIENT_ID')||!env('GOOGLE_CLIENT_SECRET'))throw new HttpError(503,'Chưa cấu hình Google OAuth. Quản trị viên cần điền GOOGLE_CLIENT_ID và GOOGLE_CLIENT_SECRET.');
        $c=new \Google\Client();$c->setClientId(env('GOOGLE_CLIENT_ID'));$c->setClientSecret(env('GOOGLE_CLIENT_SECRET'));$c->setRedirectUri(env('GOOGLE_REDIRECT_URI'));$c->setScopes(['openid','email','profile']);return $c;
    }
    public static function googleStart(): never {
        Operations::limit('oauth:'.($_SERVER['REMOTE_ADDR']??'cli'),20,600);
        $_SESSION['oauth_return']=self::returnPath($_GET['return']??'/app');
        $c=self::googleClient();$_SESSION['oauth_state']=bin2hex(random_bytes(32));$_SESSION['oauth_nonce']=bin2hex(random_bytes(32));$_SESSION['oauth_started']=time();$c->setState($_SESSION['oauth_state']);
        $_SESSION['oauth_verifier']=$c->getOAuth2Service()->generateCodeVerifier();
        $url=$c->createAuthUrl(null,['nonce'=>$_SESSION['oauth_nonce']]);header('Location: '.$url);exit;
    }
    public static function googleCallback(): never {
        $state=$_SESSION['oauth_state']??null;$nonce=$_SESSION['oauth_nonce']??null;$started=$_SESSION['oauth_started']??0;$verifier=$_SESSION['oauth_verifier']??null;
        $return=self::returnPath($_SESSION['oauth_return']??'/app');
        unset($_SESSION['oauth_state'],$_SESSION['oauth_nonce'],$_SESSION['oauth_started'],$_SESSION['oauth_verifier'],$_SESSION['oauth_return']);
        if(!$state||!isset($_GET['state'])||!hash_equals($state,(string)$_GET['state'])||time()-$started>600)throw new HttpError(400,'Phiên Google không hợp lệ hoặc đã dùng. Vui lòng đăng nhập lại.');
        if(isset($_GET['error']))throw new HttpError(400,'Bạn đã hủy đăng nhập Google. Có thể thử lại khi sẵn sàng.');
        $c=self::googleClient();$token=$c->fetchAccessTokenWithAuthCode((string)($_GET['code']??''),$verifier);
        if(isset($token['error'])||empty($token['id_token']))throw new HttpError(400,'Google không xác nhận đăng nhập. Vui lòng thử lại.');
        $payload=$c->verifyIdToken($token['id_token']);
        if(!$payload||!in_array($payload['iss']??'', ['https://accounts.google.com','accounts.google.com'],true)||($payload['aud']??'')!==env('GOOGLE_CLIENT_ID')||($payload['exp']??0)<time()||!is_string($payload['nonce']??null)||!hash_equals((string)$nonce,$payload['nonce']))throw new HttpError(400,'Token Google không hợp lệ.');
        $u=self::identity($payload);session_regenerate_id(true);$_SESSION['user_id']=$u['id'];$_SESSION['csrf']=bin2hex(random_bytes(32));header('Location: '.((int)$u['onboarding_step']>=7?$return:'/app/onboarding'));exit;
    }
    public static function returnPath(mixed $path):string {
        if(!is_string($path)||strlen($path)>1000||preg_match('/[\x00-\x20\x7f\\\\]/',$path)||preg_match('/%(?:0[0-9a-f]|1[0-9a-f]|7f|5c)/i',$path))return '/app';
        $parts=parse_url($path);if($parts===false||isset($parts['scheme'])||isset($parts['host'])||!preg_match('#^/app(?:/|$)#',$parts['path']??''))return '/app';
        return $path;
    }
    public static function identity(array $p): array {
        return DB::transaction(function()use($p){
            $u=DB::one('SELECT * FROM users WHERE google_sub=? FOR UPDATE',[$p['sub']]);
            if(!$u){DB::run('INSERT INTO users(google_sub,email,email_verified,name,avatar,profile,preferences,created_at,last_seen_at) VALUES(?,?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())',[$p['sub'],$p['email'],(int)($p['email_verified']??false),mb_substr($p['name']??'Bạn',0,100),$p['picture']??null,'{}',json_encode_safe(RuntimeSettings::newUserPreferences())]);$id=DB::connection()->lastInsertId();DB::run("INSERT IGNORE INTO email_outbox(user_id,kind,period_key,available_at) VALUES(?,'welcome','once',UTC_TIMESTAMP())",[$id]);DB::run('INSERT INTO notifications(user_id,title,body,created_at) VALUES(?,?,?,UTC_TIMESTAMP())',[$id,'Chào mừng đến VocaLab','Bắt đầu với một bài ngắn. Tiến độ được lưu sau mỗi câu trả lời.']);$u=DB::one('SELECT * FROM users WHERE id=?',[$id]);}
            else {
                // Only the same verified Google subject can refresh its identity email.
                // User-edited name, avatar and contact profile remain independent.
                if(!empty($p['email_verified'])&&filter_var($p['email']??'',FILTER_VALIDATE_EMAIL)){
                    DB::run('UPDATE users SET email=?,email_verified=1,last_seen_at=UTC_TIMESTAMP() WHERE id=?',[$p['email'],$u['id']]);$u['email']=$p['email'];$u['email_verified']=1;
                }else DB::run('UPDATE users SET last_seen_at=UTC_TIMESTAMP() WHERE id=?',[$u['id']]);
            }return $u;
        });
    }
}
