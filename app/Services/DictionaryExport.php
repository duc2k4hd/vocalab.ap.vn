<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
use PDO;
final class DictionaryExport {
    public static function create(string $source,int $jobId=0): array {
        $token=$jobId>0?'job-'.$jobId:Learning::uuid();$name='dictionary-'.$token.'.zip';$path=ROOT.'/storage/exports/'.$name;
        $zip=new \ZipArchive();if($zip->open($path,\ZipArchive::CREATE|\ZipArchive::OVERWRITE)!==true)throw new \RuntimeException('Cannot create data export');$temps=[];
        try{
            foreach(['words','definitions','word_senses','pronunciations'] as $table){$temp=ROOT.'/storage/exports/'.$token.'-'.$table.'.jsonl';$file=fopen($temp,'wb');$temps[]=$temp;$db=DB::connection();$db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,false);
                try{$s=DB::run('SELECT * FROM '.$table.' WHERE source_id=? ORDER BY id',[$source]);while($row=$s->fetch()){unset($row['raw']);fwrite($file,json_encode_safe($row)."\n");}$s->closeCursor();}finally{$db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY,true);fclose($file);}
                $zip->addFile($temp,$table.'.jsonl');
            }
            foreach(['DICTIONARY-LICENSE.txt','DICTIONARY-ATTRIBUTION.md'] as $license)$zip->addFile(ROOT.'/docs/licenses/'.$license,$license);
            $meta=DB::one('SELECT commit_sha,checksum,downloaded_at FROM dictionary_sources WHERE id=?',[$source]);$zip->addFromString('manifest.json',json_encode_safe(['source'=>$meta,'exported_at'=>gmdate('c'),'license'=>'CC BY-SA 4.0','changes'=>'Unicode/whitespace normalization; raw source retained in application. This export contains public dictionary data only; no learner data or editorial identity.','attribution'=>'Skypedia, MinhQND, Wiktionary and upstreams; see included ATTRIBUTION.']));
            if(!$zip->close())throw new \RuntimeException('Cannot finish data export');
        }finally{foreach($temps as $temp)if(is_file($temp))unlink($temp);}
        return ['file'=>$name,'bytes'=>filesize($path),'sha256'=>hash_file('sha256',$path),'source_id'=>$source,'license'=>'CC BY-SA 4.0'];
    }
    public static function download(string $name): never {
        if(!preg_match('/^dictionary-(?:job-\d+|[a-f0-9-]{36})\.zip$/',$name))throw new HttpError(404,'Không tìm thấy gói dữ liệu.');$path=ROOT.'/storage/exports/'.$name;if(!is_file($path))throw new HttpError(404,'Gói dữ liệu chưa sẵn sàng.');header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="'.$name.'"');header('Content-Length: '.filesize($path));header('Cache-Control: private, no-store');readfile($path);exit;
    }
}
