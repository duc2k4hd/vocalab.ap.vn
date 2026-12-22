<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Services\{Auth,AdministrationService};
final class AdminController {
 public function handle(string $method,string $path,array $payload,array $user): mixed {
  Auth::authorize('view');
  return (new AdministrationService())->handle($method,$path,$payload,$user);
 }
}
