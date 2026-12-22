<?php
declare(strict_types=1);
$d = new PDO('sqlite:file:'.str_replace('\\','/',realpath(__DIR__.'/../docs/dictionary_en_vi.db')).'?mode=ro');
$d->exec('PRAGMA query_only=ON');
foreach ($d->query("SELECT name,sql FROM sqlite_master WHERE type='table'") as $r) {
    echo $r['sql'],"\nCOUNT: ",$d->query('SELECT COUNT(*) FROM "'.$r['name'].'"')->fetchColumn(),"\n";
    echo json_encode($d->query('SELECT * FROM "'.$r['name'].'" LIMIT 2')->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT),"\n";
}
echo 'Integrity: ',$d->query('PRAGMA integrity_check')->fetchColumn(),"\n";
try {$m=new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4','root','');echo 'MySQL: ',$m->query('SELECT VERSION()')->fetchColumn(),"\n";} catch(Throwable $e) {echo 'DB unavailable: ',$e->getMessage(),"\n";}
