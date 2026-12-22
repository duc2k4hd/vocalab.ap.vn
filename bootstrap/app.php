<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
require ROOT.'/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(ROOT)->safeLoad();
date_default_timezone_set('UTC');
function env(string $key, mixed $default = null): mixed { return $_ENV[$key] ?? $default; }
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function json_encode_safe(mixed $data): string { return json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR); }
