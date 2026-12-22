<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
use App\Services\{AI,Operations,MailSettings,RuntimeSettings};
if(PHP_SAPI!=='cli')throw new RuntimeException('CLI only');
$ai=AI::config();$speech=Operations::setting('speech');$mail=MailSettings::config();
echo json_encode(['timestamp'=>gmdate('c'),'google_configured'=>(bool)(env('GOOGLE_CLIENT_ID')&&env('GOOGLE_CLIENT_SECRET')&&env('GOOGLE_REDIRECT_URI')),'ai_configured'=>(bool)(!empty($ai['base_url'])&&!empty($ai['model'])&&(!empty($ai['key_encrypted'])||env('AI_API_KEY'))),'speech_configured'=>(bool)((($speech['provider']??env('SPEECH_PROVIDER'))==='azure')&&($speech['region']??env('SPEECH_REGION'))&&(!empty($speech['key_encrypted'])||env('SPEECH_KEY'))),'smtp_configured'=>(bool)(!empty($mail['dsn_encrypted'])||preg_match('#^smtps?://#',env('MAIL_DSN',''))),'mail_live_enabled'=>env('MAIL_LIVE_ENABLED','false')==='true','runtime_flags'=>array_intersect_key(RuntimeSettings::config(),array_flip(['ai_enabled','speech_enabled','offline_downloads_enabled'])),'meaning'=>'Configuration presence only. Does not establish provider connectivity or successful live requests.'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),PHP_EOL;
