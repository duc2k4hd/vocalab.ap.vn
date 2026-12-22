<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class Avatar {
    public static function upload(array $u): array {
        Operations::limit('avatar:'.$u['id'],10,3600);$f=$_FILES['avatar']??null;if(!$f||$f['error']!==UPLOAD_ERR_OK||$f['size']>2097152)throw new HttpError(422,'Ảnh tối đa 2MB.');$info=getimagesize($f['tmp_name']);
        if(!$info||!in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)||$info[0]>2048||$info[1]>2048)throw new HttpError(422,'Dùng ảnh JPG/PNG/WebP không quá 2048px.');
        $image=imagecreatefromstring(file_get_contents($f['tmp_name']));if(!$image)throw new HttpError(422,'Không đọc được ảnh.');$size=min($info[0],$info[1]);$target=imagecreatetruecolor(320,320);imagecopyresampled($target,$image,0,0,(int)(($info[0]-$size)/2),(int)(($info[1]-$size)/2),320,320,$size,$size);
        $name='avatar-'.Learning::uuid().'.webp';$ok=imagewebp($target,ROOT.'/storage/private/'.$name,85);imagedestroy($target);imagedestroy($image);if(!$ok)throw new HttpError(500,'Không lưu được ảnh.');
        $profile=$u['profile'];$old=$profile['avatar_local']??null;$profile['avatar_local']=$name;$profile['avatar_version']=time();DB::run('UPDATE users SET profile=? WHERE id=?',[json_encode_safe($profile),$u['id']]);if($old&&preg_match('/^avatar-[a-f0-9-]+\.webp$/',$old)&&is_file(ROOT.'/storage/private/'.$old))unlink(ROOT.'/storage/private/'.$old);return ['saved'=>true];
    }
    public static function serve(array $u): never {
        $name=$u['profile']['avatar_local']??'';if(!preg_match('/^avatar-[a-f0-9-]+\.webp$/',$name)||!is_file(ROOT.'/storage/private/'.$name))throw new HttpError(404,'Chưa có ảnh hồ sơ.');header('Content-Type: image/webp');header('Cache-Control: private, no-store');readfile(ROOT.'/storage/private/'.$name);exit;
    }
}
