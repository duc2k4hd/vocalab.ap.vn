<?php
declare(strict_types=1);
namespace App\Services;
use App\Repositories\DB;
final class AIBudget {
    public static function quote(array $c,int $input):array {
        $price=$c['pricing'][$c['model']]??null;
        if(!is_array($price)||!isset($price['input_per_million'],$price['output_per_million']))return ['cost_reserved'=>0.0,'price_snapshot'=>null];
        foreach(['input_per_million','output_per_million'] as $key)if(!is_numeric($price[$key])||!is_finite((float)$price[$key])||$price[$key]<0||$price[$key]>10000)throw new HttpError(422,'Giá model cần là số USD từ 0 đến 10000 cho một triệu tokens.');
        $output=min(1500,max(100,(int)($c['max_tokens']??700)));
        $cost=ceil($input*(float)$price['input_per_million']+$output*(float)$price['output_per_million'])/1000000;
        return ['cost_reserved'=>$cost,'price_snapshot'=>['model'=>$c['model'],'currency'=>'USD','input_per_million'=>(float)$price['input_per_million'],'output_per_million'=>(float)$price['output_per_million'],'input_tokens_reserved'=>$input,'output_tokens_reserved'=>$output,'source'=>'operator-entered price; estimate, not provider invoice']];
    }
    /** Called while AI::reserve holds the global quota row lock. */
    public static function reserve(array $c):array {
        $quote=self::quote($c,max(1024,(int)($c['input_token_reserve']??50000)));$budget=max(0,(float)($c['monthly_budget_usd']??0));
        if($budget>0){if(!$quote['price_snapshot'])throw new HttpError(503,'Đã bật ngân sách tiền nhưng model này chưa có bảng giá. Quản trị viên cần điền giá trước khi dùng AI.');
            if((int)DB::run("SELECT COUNT(*) FROM ai_requests WHERE price_snapshot IS NULL AND created_at>=DATE_FORMAT(UTC_TIMESTAMP(),'%Y-%m-01')")->fetchColumn()>0)throw new HttpError(503,'Còn request tháng này chưa có bảng giá để đối soát. Quản trị viên cần bổ sung giá và tính lại dự toán trước khi dùng ngân sách tiền.');
            $committed=(float)DB::run("SELECT COALESCE(SUM(COALESCE(estimated_cost,cost_reserved)),0) FROM ai_requests WHERE created_at>=DATE_FORMAT(UTC_TIMESTAMP(),'%Y-%m-01')")->fetchColumn();
            if($committed+$quote['cost_reserved']>$budget+0.0000001)throw new HttpError(429,'Dự toán AI vượt ngân sách tháng. Học và ôn cơ bản vẫn hoạt động.');
        }
        return $quote;
    }
    public static function complete(string $id,?array $usage,int $latency):void {
        $input=$usage['prompt_tokens']??null;$output=$usage['completion_tokens']??null;
        $actual=is_int($input)&&is_int($output)&&$input>=0&&$output>=0&&$input<=10000000&&$output<=10000000;
        $row=DB::one('SELECT price_snapshot FROM ai_requests WHERE id=?',[$id]);$snapshot=$row&&$row['price_snapshot']?json_decode($row['price_snapshot'],true):null;$cost=null;
        if($actual&&$snapshot)$cost=ceil($input*$snapshot['input_per_million']+$output*$snapshot['output_per_million'])/1000000;
        DB::run("UPDATE ai_requests SET status='completed',prompt_tokens=?,completion_tokens=?,usage_actual=?,estimated_cost=?,latency_ms=? WHERE id=?",[$actual?$input:null,$actual?$output:null,(int)$actual,$cost,max(0,$latency),$id]);
    }
    public static function summary():array {
        return DB::one("SELECT COUNT(*) requests,SUM(usage_actual) requests_with_actual_tokens,SUM(price_snapshot IS NULL) requests_without_price,SUM(estimated_cost) estimated_usd_from_actual_tokens,SUM(CASE WHEN estimated_cost IS NULL THEN cost_reserved ELSE 0 END) unresolved_reserved_usd,SUM(COALESCE(estimated_cost,cost_reserved)) budget_used_usd FROM ai_requests WHERE created_at>=DATE_FORMAT(UTC_TIMESTAMP(),'%Y-%m-01')");
    }
    public static function reprice(int $actor,bool $apply):array {
        return DB::transaction(function()use($actor,$apply){DB::run("INSERT IGNORE INTO rate_limits(bucket,hits,expires_at) VALUES('ai-global',0,DATE_ADD(UTC_TIMESTAMP(),INTERVAL 1 MONTH))");DB::one("SELECT bucket FROM rate_limits WHERE bucket='ai-global' FOR UPDATE");$base=AI::config();$rows=DB::all("SELECT id,model,prompt_tokens,completion_tokens,usage_actual FROM ai_requests WHERE price_snapshot IS NULL AND created_at>=DATE_FORMAT(UTC_TIMESTAMP(),'%Y-%m-01') FOR UPDATE");$count=0;$missing=[];$total=0;
            foreach($rows as $row){$c=$base;$c['model']=$row['model'];$c['max_tokens']=1500;$quote=self::quote($c,1000000);if(!$quote['price_snapshot']){$missing[$row['model']]=true;continue;}$snapshot=$quote['price_snapshot'];$snapshot['source']='operator retrospective price; unknown prior input reserves one million tokens';$cost=null;if($row['prompt_tokens']!==null&&$row['completion_tokens']!==null)$cost=ceil((int)$row['prompt_tokens']*$snapshot['input_per_million']+(int)$row['completion_tokens']*$snapshot['output_per_million'])/1000000;$total+=$cost??$quote['cost_reserved'];$count++;
                if($apply)DB::run('UPDATE ai_requests SET price_snapshot=?,cost_reserved=?,estimated_cost=?,usage_actual=? WHERE id=? AND price_snapshot IS NULL',[json_encode_safe($snapshot),$quote['cost_reserved'],$cost,(int)($cost!==null),$row['id']]);
            }
            if($apply)Operations::audit($actor,'ai.reprice','current-month',['requests'=>$count,'unpriced_models'=>array_keys($missing),'estimate_usd'=>$total]);return ['applied'=>$apply,'requests'=>$count,'remaining_unpriced_models'=>array_keys($missing),'estimate_usd'=>$total,'policy'=>'Unknown historical usage retains a conservative reservation; this is not a provider invoice.'];
        });
    }
}
