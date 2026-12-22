<?php
require dirname(__DIR__).'/bootstrap/app.php';
foreach(['APP_ENV','GOOGLE_CLIENT_ID','GOOGLE_CLIENT_SECRET','AI_BASE_URL','AI_API_KEY','SPEECH_KEY','MAIL_LIVE_ENABLED'] as $key)echo $key,': ',in_array($key,['APP_ENV','MAIL_LIVE_ENABLED'],true)?env($key):((bool)env($key)?'configured':'missing'),PHP_EOL;
