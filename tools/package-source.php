<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
if(PHP_SAPI!=='cli')throw new RuntimeException('CLI only');
$dir=ROOT.'/output/handoff';if(!is_dir($dir))mkdir($dir,0750,true);
$path=$dir.'/VocaLab-source.zip';$zip=new ZipArchive();if($zip->open($path,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('Cannot create handoff');
$files=[];
foreach(['app','assets','bin','bootstrap','config','database','deploy','docs','resources','routes','tests','tools'] as $folder){
 $base=ROOT.'/'.$folder;if(!is_dir($base))continue;
 foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base,FilesystemIterator::SKIP_DOTS)) as $file){if(!$file->isFile()||$file->isLink())continue;$name=str_replace('\\','/',substr($file->getPathname(),strlen(ROOT)+1));if(preg_match('/(?:\.db-(?:wal|shm)|\.log|\.bak)$/',$name))continue;$files[$name]=$file->getPathname();}
}
foreach(['index.php','.htaccess','.env.example','.gitignore','composer.json','composer.lock','package.json','package-lock.json','tsconfig.json','vite.config.ts','README.md','sw.js','manifest.webmanifest','robots.txt','sitemap.xml','offline.html'] as $name)if(is_file(ROOT.'/'.$name))$files[$name]=ROOT.'/'.$name;
ksort($files);$manifest=[];
foreach($files as $name=>$file){if($name==='.env'||preg_match('#^(?:storage|vendor|node_modules|output)/#',$name))throw new RuntimeException('Forbidden package file');$zip->addFile($file,$name);$manifest[$name]=['bytes'=>filesize($file),'sha256'=>hash_file('sha256',$file)];}
$zip->addFromString('SOURCE-MANIFEST.json',json_encode(['created_at'=>gmdate('c'),'files'=>$manifest],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
$zip->addFromString('HANDOFF.txt',"VocaLab source handoff. Read README.md and docs/REMAINING_WORK.md.\nIncludes built assets, lockfiles, original pinned dictionary and its licenses.\nExcludes secrets, installed dependencies, private storage, logs and SQL backups.\nData license is separate from software ownership. No complete software license grant is inferred.\n");
if(!$zip->close())throw new RuntimeException('Cannot finish archive');
$verify=new ZipArchive();if($verify->open($path,ZipArchive::CHECKCONS)!==true)throw new RuntimeException('Archive verification failed');
foreach(['index.php','assets/build/.vite/manifest.json','docs/DATA_AUDIT.md','docs/TEST_REPORT.md','docs/REMAINING_WORK.md','docs/dictionary_en_vi.db'] as $required)if($verify->locateName($required)===false)throw new RuntimeException('Missing handoff file: '.$required);
for($i=0;$i<$verify->numFiles;$i++)if(preg_match('#^(?:\.env$|storage/|vendor/|node_modules/|output/)#',$verify->getNameIndex($i)))throw new RuntimeException('Private package content');
$verify->close();$result=['file'=>$path,'files'=>count($files)+2,'bytes'=>filesize($path),'sha256'=>hash_file('sha256',$path),'archive_checked'=>true,'private_storage_excluded'=>true];
file_put_contents($dir.'/manifest.json',json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES),PHP_EOL;
