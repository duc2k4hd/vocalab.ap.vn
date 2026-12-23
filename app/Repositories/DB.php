<?php
declare(strict_types=1);
namespace App\Repositories;
use PDO;
final class DB {
    private static ?PDO $connection = null;
    public static function connection(): PDO {
        if (!self::$connection) {
            $socket = trim((string)(env('DB_SOCKET') ?: env('MYSQL_UNIX_PORT') ?: (getenv('MYSQL_UNIX_PORT') ?: '')));
            $dbName = env('DB_DATABASE','vocalab');
            $dsn = $socket !== ''
                ? 'mysql:unix_socket='.$socket.';dbname='.$dbName.';charset=utf8mb4'
                : 'mysql:host='.env('DB_HOST','127.0.0.1').';port='.env('DB_PORT','3306').';dbname='.$dbName.';charset=utf8mb4';
            self::$connection = new PDO($dsn,env('DB_USERNAME','root'),env('DB_PASSWORD',''),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
            self::$connection->exec("SET time_zone='+00:00'");
        }
        return self::$connection;
    }
    public static function run(string $sql,array $params=[]): \PDOStatement { $s=self::connection()->prepare($sql); $s->execute($params); return $s; }
    public static function one(string $sql,array $params=[]): ?array { return self::run($sql,$params)->fetch() ?: null; }
    public static function all(string $sql,array $params=[]): array { return self::run($sql,$params)->fetchAll(); }
    public static function transaction(callable $f): mixed { $d=self::connection(); $d->beginTransaction(); try { $r=$f();$d->commit();return $r; } catch(\Throwable $e) {if($d->inTransaction())$d->rollBack();throw $e;} }
}
