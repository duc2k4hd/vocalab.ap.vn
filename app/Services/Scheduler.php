<?php
declare(strict_types=1);
namespace App\Services;
final class Scheduler {
    public const VERSION='sm2-1';
    public static function next(array $card,int $rating): array {
        if($rating<1||$rating>4)throw new HttpError(422,'Chọn mức nhớ từ 1 đến 4.');
        $q=[1=>1,2=>3,3=>4,4=>5][$rating];$ease=(float)$card['ease'];$reps=(int)$card['repetitions'];$lapses=(int)$card['lapses'];
        if($q<3){$reps=0;$interval=1;$lapses++;}else{$interval=$reps===0?1:($reps===1?6:(int)round((int)$card['interval_days']*$ease));$reps++;}
        $ease=max(1.3,$ease+0.1-(5-$q)*(0.08+(5-$q)*0.02));
        return ['repetitions'=>$reps,'ease'=>round($ease,3),'interval_days'=>max(1,min(3650,$interval)),'lapses'=>$lapses,'state_version'=>(int)$card['state_version']+1];
    }
    public static function day(string $timezone,?\DateTimeImmutable $now=null): string { return ($now??new \DateTimeImmutable('now',new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone($timezone))->format('Y-m-d'); }
    public static function grade(string $answer,array $accepted,array $options=[]): array {
        $norm=static function(string $s)use($options):string{$s=str_replace(['’','‘'],"'",DictionaryImport::normalize($s));if($options['ignore_punctuation']??true)$s=trim(preg_replace('/[\p{P}\p{Z}\s]+/u',' ',$s));return ($options['case_sensitive']??false)?$s:mb_strtolower($s);};
        $a=$norm($answer);foreach($accepted as $expected)if($a===$norm((string)$expected))return ['correct'=>true,'near'=>false];
        $near=false;foreach($accepted as $expected){$x=$norm((string)$expected);if(strlen($x)>=5&&strlen($x)<60&&levenshtein($a,$x)===1)$near=true;}
        return ['correct'=>false,'near'=>$near];
    }
}
