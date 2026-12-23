<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require dirname(__DIR__) . '/bootstrap/app.php';

use App\Services\Operations;

$mode = $argv[1] ?? 'all';

try {
    $result = match ($mode) {
        'schedule:run' => ['schedule' => Operations::schedule()],
        'queue:work' => ['queue' => Operations::work(true)],
        'all' => [
            'schedule' => Operations::schedule(),
            'queue' => Operations::work(true),
        ],
        default => throw new InvalidArgumentException('Allowed modes: all, schedule:run, queue:work'),
    };
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
