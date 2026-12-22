<?php
declare(strict_types=1);
// Only used by CLI tests; never routed over HTTP.
if(PHP_SAPI!=='cli'||env('APP_ENV')==='production')throw new RuntimeException('Local test environment required');
$testAdminConnection=new PDO('mysql:host='.env('DB_HOST').';port='.env('DB_PORT'),env('DB_USERNAME'),env('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$isolatedDatabase='vocalab_contract_test_'.bin2hex(random_bytes(6));
if(!preg_match('/^vocalab_contract_test_[a-f0-9]{12}$/',$isolatedDatabase)||$isolatedDatabase===env('DB_DATABASE'))throw new RuntimeException('Unsafe test database');
$testAdminConnection->exec('CREATE DATABASE `'.$isolatedDatabase.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$_ENV['DB_DATABASE']=$isolatedDatabase;
register_shutdown_function(static function()use($testAdminConnection,$isolatedDatabase){$testAdminConnection->exec('DROP DATABASE `'.$isolatedDatabase.'`');});
$isolatedMailDirectory=ROOT.'/storage/private/isolated-'.substr($isolatedDatabase,-12);
if(is_dir($isolatedMailDirectory)||!mkdir($isolatedMailDirectory,0700))throw new RuntimeException('Cannot create isolated mail fixture directory');
$_ENV['MAIL_DRY_RUN_DIRECTORY']=$isolatedMailDirectory;
register_shutdown_function(static function()use($isolatedMailDirectory){foreach(glob($isolatedMailDirectory.'/mail-*.eml') as $file)if(is_file($file))unlink($file);if(is_dir($isolatedMailDirectory))rmdir($isolatedMailDirectory);});
foreach(glob(ROOT.'/database/migrations/*.sql') as $migration)App\Repositories\DB::connection()->exec(file_get_contents($migration));
