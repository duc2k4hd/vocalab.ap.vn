<?php
require dirname(__DIR__).'/bootstrap/app.php';
$path=ROOT.'/.env';$text=file_get_contents($path);if(!env('APP_KEY')){$text=str_replace("APP_KEY=\n",'APP_KEY='.Defuse\Crypto\Key::createNewRandomKey()->saveToAsciiSafeString()."\n",str_replace("\r\n","\n",$text));file_put_contents($path,$text);}
echo "Local application key configured without displaying it.\n";
