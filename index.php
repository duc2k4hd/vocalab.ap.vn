<?php
declare(strict_types=1);
ini_set('display_errors','0');
// Only public static files may bypass the front controller under PHP's dev server.
$path=rawurldecode(parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/');
if(str_contains($path,"\0")||str_contains($path,'\\')||preg_match('#(?:^|/)\.\.(?:/|$)#',$path)){http_response_code(403);exit('Forbidden');}
$static=preg_match('#^/assets/(?:build|images|loaders)/[A-Za-z0-9_./-]+\.(?:css|js|svg|png|webp|avif|woff2|ico)$#',$path)||in_array($path,['/sw.js','/manifest.webmanifest','/robots.txt','/sitemap.xml','/offline.html'],true);
if(PHP_SAPI==='cli-server'&&$static&&is_file(__DIR__.$path))return false;
if($path!=='/index.php'&&(preg_match('#^/(?:\.[^/]*|app/[^/]+\.php|vendor|node_modules|storage|bootstrap|config|routes|database|tests|docs|resources|tools|bin|deploy)(?:/|$)#i',$path)||preg_match('#\.(?:php|env|sql|db|json|lock|md|map|ya?ml|ts|vue|ini|bak)$#i',$path))){http_response_code(403);exit('Forbidden');}
require __DIR__.'/bootstrap/app.php';
use App\Services\{Auth,HttpError,Operations};
use App\Repositories\DB;
$GLOBALS['request_id']=bin2hex(random_bytes(12));
$GLOBALS['csp_nonce']=base64_encode(random_bytes(18));
header('X-Request-ID: '.$GLOBALS['request_id']);header('X-Content-Type-Options: nosniff');header('Referrer-Policy: strict-origin-when-cross-origin');header('X-Frame-Options: DENY');header('Permissions-Policy: microphone=(self), camera=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-".$GLOBALS['csp_nonce']."'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://lh3.googleusercontent.com; font-src 'self'; connect-src 'self'; media-src 'self' blob:; worker-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
try {
 $method=$_SERVER['REQUEST_METHOD'];
 if($path==='/health/live'){header('Content-Type: application/json');echo '{"status":"alive"}';exit;}
 if($path==='/health/ready'){DB::run('SELECT 1');if(!DB::one('SELECT id FROM dictionary_sources WHERE active=1'))throw new HttpError(503,'Core data is not ready.');header('Content-Type: application/json');echo '{"status":"ready"}';exit;}
 Auth::startSession();
 if(str_starts_with($path,'/api/v1')){
  header('Content-Type: application/json; charset=utf-8');header('Cache-Control: private, no-store');
  if((int)($_SERVER['CONTENT_LENGTH']??0)>6*1024*1024)throw new HttpError(413,'Dữ liệu gửi quá lớn.');
  $p=[];if(!in_array($method,['GET','HEAD'],true)&&str_contains($_SERVER['CONTENT_TYPE']??'','application/json')){try{$raw=file_get_contents('php://input');$p=$raw===''?[]:json_decode($raw,true,32,JSON_THROW_ON_ERROR)??[];}catch(JsonException){throw new HttpError(400,'JSON không hợp lệ.');}if(!is_array($p))throw new HttpError(400,'Cần một JSON object.');}
  $result=(new App\Controllers\ApiController())->handle($method,substr($path,7)?:'/',$p);
  echo json_encode_safe(['data'=>$result,'meta'=>(object)[],'errors'=>[],'request_id'=>$GLOBALS['request_id']]);exit;
 }
 if($path==='/login'||str_starts_with($path,'/auth/')){header('X-Robots-Tag: noindex, nofollow');header('Cache-Control: private, no-store');}
 if($path==='/auth/google'&&$method==='GET')Auth::googleStart();
 if($path==='/auth/google/callback'&&$method==='GET')Auth::googleCallback();
 if($path==='/logout'&&$method==='POST'){Auth::csrf();$u=Auth::user(false);if($u)DB::run('UPDATE offline_packs SET revoked_at=UTC_TIMESTAMP() WHERE user_id=? AND revoked_at IS NULL',[$u['id']]);$_SESSION=[];session_destroy();header('Clear-Site-Data: "storage"');header('Location: /');exit;}
 if(preg_match('#^/verify-email/([a-f0-9]{64})$#',$path,$m)){
  header('X-Robots-Tag: noindex, nofollow, noarchive');header('Cache-Control: private, no-store');
  if($method==='POST'){Operations::verifyEmail($m[1]);$pageTitle='Email liên hệ đã được xác minh';$pageBody='Email đăng nhập Google không thay đổi. Có thể kiểm tra trong Cài đặt.';}else{$pageTitle='Xác minh email liên hệ';$pageBody='Xác nhận đây là email liên hệ của bạn. Link có hiệu lực trong 24 giờ và chỉ dùng một lần.';$verifyToken=$m[1];}require ROOT.'/app/Views/page.php';exit;
 }
 if(preg_match('#^/unsubscribe/([a-f0-9]{64})$#',$path,$m)){
  header('X-Robots-Tag: noindex, nofollow, noarchive');header('Cache-Control: private, no-store');
  if($method==='POST'){Operations::unsubscribe($m[1]);$pageTitle='Đã ngừng email học tập';$pageBody='Bạn vẫn nhận được thông báo bảo mật thiết yếu. Có thể bật lại lời nhắc trong Cài đặt.';}
  else{$pageTitle='Ngừng email học tập';$pageBody='Dừng lời nhắc và tổng kết tuần bằng một thao tác. Không cần đăng nhập.';$unsubscribeToken=$m[1];}
  require ROOT.'/app/Views/page.php';exit;
 }
 if($path==='/app'||str_starts_with($path,'/app/')||$path==='/admin'||str_starts_with($path,'/admin/')){
  header('Cache-Control: private, no-store');header('X-Robots-Tag: noindex, nofollow');$u=Auth::user(false);if(!$u){header('Location: /login?return='.rawurlencode(Auth::returnPath($_SERVER['REQUEST_URI']??'/app')));exit;}if($u['role']==='learner'&&(Operations::setting('site')['maintenance']??false))throw new HttpError(503,'Khu vực học đang bảo trì. Tiến độ được giữ nguyên; vui lòng quay lại sau.');if(str_starts_with($path,'/admin'))Auth::authorize('view');require ROOT.'/app/Views/app.php';exit;
 }
 (new App\Controllers\PublicController())->handle($path);
}catch(Throwable $ex){
 $status=$ex instanceof HttpError?$ex->status:500;http_response_code($status);$message=$ex instanceof HttpError?$ex->getMessage():'Hệ thống gặp lỗi. Vui lòng thử lại; tiến độ đã lưu được giữ nguyên.';
 if($status===429)header('Retry-After: 60');
 if($status>=500)error_log(json_encode_safe(['request_id'=>$GLOBALS['request_id'],'type'=>get_class($ex),'code'=>$ex->getCode(),'file'=>basename($ex->getFile()),'line'=>$ex->getLine()]).PHP_EOL,3,ROOT.'/storage/logs/app-'.gmdate('Y-m-d').'.log');
 if(str_starts_with($path,'/api/')){header('Content-Type: application/json; charset=utf-8');echo json_encode_safe(['data'=>null,'meta'=>(object)[],'errors'=>[['code'=>$status,'message'=>$message,'fields'=>$ex instanceof HttpError?$ex->fields:[]]],'request_id'=>$GLOBALS['request_id']]);}
 else{$pageTitle=$status.' · '.$message;$pageBody='Bạn có thể quay lại trang chủ hoặc thử đăng nhập lại.';$showLoginRetry=str_starts_with($path,'/auth/');require ROOT.'/app/Views/page.php';}
}
