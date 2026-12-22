<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Services\{Auth,Operations,ApplicationService};
final class ApiController {
 public function handle(string $method,string $path,array $payload): mixed {
  if($path==='/session'&&$method==='GET')return ['user'=>Auth::user(false),'csrf'=>$_SESSION['csrf'],'google_configured'=>(bool)env('GOOGLE_CLIENT_ID')];
  $user=Auth::user();Operations::limit('api:'.$user['id'],300,60);
  if($user['role']==='learner'&&!in_array($path,['/logout'],true)&&(Operations::setting('site')['maintenance']??false))throw new \App\Services\HttpError(503,'Khu vực học đang bảo trì. Tiến độ được giữ nguyên; vui lòng quay lại sau.');
  if($method!=='GET')Auth::csrf();
  if($method==='POST'&&(in_array($path,['/tutor','/writing-feedback','/tts','/speaking','/admin/ai/test','/admin/ai/probe'],true)||preg_match('#^/speaking/[a-f0-9-]{36}/(?:assess|explain)$#',$path))&&session_status()===PHP_SESSION_ACTIVE)session_write_close();
  return (new ApplicationService())->handle($method,$path,$payload,$user);
 }
}
