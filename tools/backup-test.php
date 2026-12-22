<?php
require dirname(__DIR__).'/bootstrap/app.php';
if(env('APP_ENV')==='production')throw new RuntimeException('Local test only');
$_ENV['MYSQLDUMP_BIN']='D:/Data/wamp64/bin/mysql/mysql9.1.0/bin/mysqldump.exe';$_ENV['MYSQL_BIN']='D:/Data/wamp64/bin/mysql/mysql9.1.0/bin/mysql.exe';
$backup=App\Services\Backup::create();echo 'Backup created: ',$backup['bytes']," bytes\n";
$result=App\Services\Backup::restoreTest($backup['file']);file_put_contents(ROOT.'/storage/restore-results.json',json_encode_safe($result));echo json_encode($result,JSON_PRETTY_PRINT),PHP_EOL;
