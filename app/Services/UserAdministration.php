<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class UserAdministration {
    public static function update(int $actor,int $id,array $p):array {
        Auth::authorize('users');if($actor===$id)throw new HttpError(422,'Không tự thay vai trò, quyền hoặc khóa chính mình trong màn hình này.');
        return DB::transaction(function()use($actor,$id,$p){$target=DB::one('SELECT * FROM users WHERE id=? FOR UPDATE',[$id]);if(!$target)throw new HttpError(404,'Không tìm thấy người dùng.');$permissions=json_decode($target['permissions']??'{}',true)??[];
            if(!empty($permissions['secrets'])||isset($p['permissions']))Auth::authorize('secrets');
            $role=$p['role']??$target['role'];if(!in_array($role,['learner','support','editor','admin'],true))throw new HttpError(422,'Vai trò không hợp lệ.');if($role==='admin'&&!$target['email_verified'])throw new HttpError(422,'Chỉ cấp admin cho danh tính đã xác minh.');
            $before=['role'=>$target['role'],'blocked'=>(bool)$target['blocked_reason'],'secrets'=>(bool)($permissions['secrets']??false)];
            if(isset($p['permissions'])){if(!is_array($p['permissions'])||!is_bool($p['permissions']['secrets']??null)||array_diff(array_keys($p['permissions']),['secrets']))throw new HttpError(422,'Cấu hình quyền riêng không hợp lệ.');if($p['permissions']['secrets']&&$role!=='admin')throw new HttpError(422,'Quyền API key chỉ cấp cho admin.');$permissions['secrets']=$p['permissions']['secrets'];}
            if($role!=='admin')$permissions['secrets']=false;$reason=trim(mb_substr((string)($p['blocked_reason']??''),0,500));
            DB::run('UPDATE users SET role=?,blocked_reason=?,permissions=? WHERE id=?',[$role,$reason?:null,json_encode_safe($permissions),$id]);Operations::audit($actor,'users.update',(string)$id,['before'=>$before,'after'=>['role'=>$role,'blocked'=>(bool)$reason,'secrets'=>(bool)($permissions['secrets']??false)]]);return ['saved'=>true];
        });
    }
}
