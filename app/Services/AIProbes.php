<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class AIProbes {
    public static function run(int $actor,array $p):array {
        $cap=$p['capability']??'';$model=trim((string)($p['model']??''));
        if(!in_array($cap,['chat','streaming','structured_output','embeddings'],true)||!$model||mb_strlen($model)>100||in_array($model,['__proto__','constructor','prototype'],true))throw new HttpError(422,'Chọn capability và model ID hợp lệ. Audio cần bài thử audio riêng, không suy ra từ chat.');
        $config=AI::config();$c=$config;$c['model']=$model;$c['max_tokens']=100;$c['input_token_reserve']=2048;$marker='vocalab-probe-'.substr(Learning::uuid(),0,8);$id=null;$start=microtime(true);
        $result=['status'=>'failed','model'=>$model,'capability'=>$cap,'checked_at'=>gmdate('c'),'base_url'=>$config['base_url']??''];
        try{
            AI::ensureConfigured($c);
            if($cap==='streaming'){$r=AIStream::consume($actor,'Reply with exactly '.$marker,static function(string $delta):void{},null,['model'=>$model,'marker'=>$marker]);$id=$r['request_id'];}
            else{
                $id=AI::reserve($actor,'capability_'.$cap,$c);
                if($cap==='embeddings'){
                    $r=AI::request('embeddings',['model'=>$model,'input'=>$marker]);$vector=$r['data'][0]['embedding']??null;if(!is_array($vector)||!array_is_list($vector)||count($vector)<1||count($vector)>16384)throw new HttpError(502,'Provider chưa trả vector hợp lệ.');foreach($vector as $number)if(!is_numeric($number)||!is_finite((float)$number))throw new HttpError(502,'Vector chứa giá trị không hợp lệ.');if(isset($r['usage']['prompt_tokens']))$r['usage']['completion_tokens']=0;
                }else{
                    $prompt=$cap==='structured_output'?'Return only a JSON object with ok=true and marker="'.$marker.'".':'Reply with exactly '.$marker;
                    $body=['model'=>$model,'max_tokens'=>100,'messages'=>[['role'=>'user','content'=>$prompt]],'stream'=>false];if($cap==='structured_output')$body['response_format']=['type'=>'json_object'];
                    $r=AI::request('chat/completions',$body);$text=$r['choices'][0]['message']['content']??null;if(!is_string($text))throw new HttpError(502,'Provider chưa trả văn bản hợp lệ.');
                    if($cap==='structured_output'){$json=ContentJobs::json($text);if(($json['ok']??false)!==true||($json['marker']??'')!==$marker)throw new HttpError(502,'JSON chưa đúng schema của bài thử.');}
                    elseif(trim($text)!==$marker)throw new HttpError(502,'Provider chưa đáp ứng bài thử văn bản.');
                }
                AIBudget::complete($id,is_array($r['usage']??null)?$r['usage']:null,(int)((microtime(true)-$start)*1000));
            }
            $result['status']='verified';$result['message']='Đã nhận phản hồi đúng bài thử từ endpoint/model này. Không suy ra các capability khác.';
        }catch(\Throwable $e){if($id)DB::run("UPDATE ai_requests SET status='failed' WHERE id=?",[$id]);$result['message']=$e instanceof HttpError?$e->getMessage():'Phép thử chưa hoàn tất; không xác nhận capability.';}
        $result['latency_ms']=(int)((microtime(true)-$start)*1000);
        return DB::transaction(function()use($actor,$config,$model,$cap,$result){DB::one("SELECT name FROM settings WHERE name='ai' FOR UPDATE");$current=AI::config();if(($current['base_url']??'')!==($config['base_url']??'')||($current['key_encrypted']??null)!==($config['key_encrypted']??null))return array_merge($result,['status'=>'stale','message'=>'Cấu hình đã thay đổi trong lúc thử. Kết quả chưa được gắn vào cấu hình mới.']);$current['model_capabilities'][$model][$cap]=$result;Operations::saveSetting('ai',$current,$actor);return $result;});
    }
}
