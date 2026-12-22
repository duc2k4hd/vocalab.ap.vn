<?php
declare(strict_types=1);
namespace App\Services;
use Symfony\Component\Process\Process;
use App\Repositories\DB;
final class Backup {
    private static function binary(string $name): string {return env(strtoupper($name).'_BIN',$name);}
    private static function args(string $name): array {return [self::binary($name),'--host='.env('DB_HOST'),'--port='.env('DB_PORT'),'--user='.env('DB_USERNAME'),'--default-character-set=utf8mb4'];}
    public static function create(): array {
        $dir=ROOT.'/storage/backups';if(!is_dir($dir))mkdir($dir,0700,true);$path=$dir.'/vocalab-'.gmdate('Ymd-His').'.sql';$file=fopen($path,'xb');if(!$file)throw new \RuntimeException('Cannot create backup file');
        try{$args=array_merge(self::args('mysqldump'),['--single-transaction','--skip-comments','--skip-add-locks','--no-tablespaces',env('DB_DATABASE')]);$process=new Process($args,ROOT,['MYSQL_PWD'=>env('DB_PASSWORD','')],null,300);$process->run(function($type,$chunk)use($file,&$process){if($type===Process::OUT){fwrite($file,$chunk);$process->clearOutput();}});if(!$process->isSuccessful())throw new \RuntimeException('Database dump failed. Check mysqldump path and DB permissions.');}finally{fclose($file);}
        chmod($path,0600);return ['file'=>$path,'bytes'=>filesize($path),'sha256'=>hash_file('sha256',$path)];
    }
    public static function restoreTest(string $path): array {
        $root=realpath(ROOT.'/storage/backups');$real=realpath($path);if(!$root||!$real||!str_starts_with(str_replace('\\','/',$real),str_replace('\\','/',$root).'/'))throw new \RuntimeException('Only locally generated private backups may be tested');
        $name='vocalab_restore_test_'.gmdate('YmdHis');if($name===env('DB_DATABASE')||!preg_match('/^vocalab_restore_test_\d{14}$/',$name))throw new \RuntimeException('Unsafe restore database name');
        DB::connection()->exec('CREATE DATABASE `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        try{$args=array_merge(self::args('mysql'),[$name]);$input=fopen($real,'rb');$process=new Process($args,ROOT,['MYSQL_PWD'=>env('DB_PASSWORD','')],$input,300);$process->run();fclose($input);if(!$process->isSuccessful())throw new \RuntimeException('Restore failed in isolated database');
            $counts=[];foreach(['words','definitions','word_senses','pronunciations','users','review_events','lessons'] as $table){$restored=(int)DB::run('SELECT COUNT(*) FROM `'.$name.'`.`'.$table.'`')->fetchColumn();$source=(int)DB::run('SELECT COUNT(*) FROM `'.$table.'`')->fetchColumn();$counts[$table]=['restored'=>$restored,'current'=>$source];if($restored!==$source)throw new \RuntimeException('Count mismatch after restore: '.$table);}return ['database'=>$name,'tables'=>$counts,'restored'=>true,'isolated_database_removed'=>true];
        }finally{DB::connection()->exec('DROP DATABASE `'.$name.'`');}
    }
}
