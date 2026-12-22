<?php
declare(strict_types=1);
namespace App\Services;
final class AISettings {
    public static function save(array $p,int $actor):array {
        $c=AI::config();$oldUrl=$c['base_url']??'';$oldModel=$c['model']??'';
        $c['base_url']=trim((string)($p['base_url']??''));AI::validateUrl($c['base_url']);$c['model']=trim((string)($p['model']??''));
        if(!$c['model']||mb_strlen($c['model'])>100||in_array($c['model'],['__proto__','constructor','prototype'],true))throw new HttpError(422,'Cần model ID hợp lệ từ 1 đến 100 ký tự.');
        foreach(['daily_limit'=>[1,200,20],'monthly_limit'=>[1,100000,1000],'timeout'=>[5,60,30],'max_tokens'=>[100,1500,700],'concurrency'=>[1,10,2]] as $key=>[$min,$max,$default]){$value=$p[$key]??$c[$key]??$default;if(filter_var($value,FILTER_VALIDATE_INT)===false||$value<$min||$value>$max)throw new HttpError(422,'Giá trị '.$key.' phải từ '.$min.' đến '.$max.'.');$c[$key]=(int)$value;}
        $c['models']=[];$models=$p['models']??[];if(!is_array($models))throw new HttpError(422,'Cấu hình model theo tác vụ không hợp lệ.');
        foreach(['classification','generation','tutor','writing','pronunciation'] as $purpose){if(isset($models[$purpose])&&!is_string($models[$purpose]))throw new HttpError(422,'Model ID phải là văn bản.');$model=trim((string)($models[$purpose]??''));if(mb_strlen($model)>100||in_array($model,['__proto__','constructor','prototype'],true))throw new HttpError(422,'Model ID không hợp lệ.');if($model!=='')$c['models'][$purpose]=$model;}
        $fallback=trim((string)($p['fallback_model']??''));if(mb_strlen($fallback)>100||in_array($fallback,['__proto__','constructor','prototype'],true))throw new HttpError(422,'Model dự phòng không hợp lệ.');$c['fallback_model']=$fallback;
        $budget=$p['monthly_budget_usd']??0;if(!is_numeric($budget)||!is_finite((float)$budget)||$budget<0||$budget>100000)throw new HttpError(422,'Ngân sách USD/tháng phải từ 0 đến 100000.');$c['monthly_budget_usd']=round((float)$budget,6);
        $pricing=$p['pricing']??[];if(!is_array($pricing)||count($pricing)>50)throw new HttpError(422,'Tối đa 50 bảng giá model.');$c['pricing']=[];
        foreach($pricing as $model=>$price){if(!is_string($model)||!trim($model)||mb_strlen($model)>100||in_array($model,['__proto__','constructor','prototype'],true)||!is_array($price)||!isset($price['input_per_million'],$price['output_per_million']))throw new HttpError(422,'Bảng giá cần model ID hợp lệ, giá input và giá output cho một triệu tokens.');$quote=AIBudget::quote(['model'=>$model,'pricing'=>[$model=>$price],'max_tokens'=>$c['max_tokens']],1024);$c['pricing'][$model]=array_intersect_key($quote['price_snapshot'],array_flip(['input_per_million','output_per_million']));}
        if($oldUrl!==$c['base_url']||$oldModel!==$c['model']){$c['model_capabilities']=[];$c['capabilities']=['chat'=>'untested','streaming'=>'untested','structured_output'=>'untested','embeddings'=>'untested','stt'=>'untested','tts'=>'untested','audio_input'=>'untested','pronunciation'=>'unsupported'];}
        if(!empty($p['api_key'])){if(!is_string($p['api_key'])||strlen($p['api_key'])>4096)throw new HttpError(422,'API key không hợp lệ.');$c['key_encrypted']=Operations::encrypt($p['api_key']);$c['model_capabilities']=[];}
        Operations::saveSetting('ai',$c,$actor);return ['saved'=>true];
    }
}
