<?php
function assets(string $entry): void {
 $manifestPath=ROOT.'/assets/build/.vite/manifest.json';
 $manifest=is_file($manifestPath)?json_decode(file_get_contents($manifestPath),true):[];
 $item=$manifest['resources/js/'.($entry==='app'?'main':$entry).'.ts']??null;
 if(!$item)return;
 $styles=[];$visited=[];
 $collect=function(array $node)use(&$collect,&$styles,&$visited,$manifest){foreach($node['css']??[] as $css)$styles[$css]=true;foreach($node['imports']??[] as $key)if(!isset($visited[$key])){$visited[$key]=true;if(isset($manifest[$key]))$collect($manifest[$key]);}};$collect($item);
 foreach(array_keys($styles) as $file)echo '<link rel="stylesheet" href="/assets/build/'.e($file).'">';
 echo '<script type="module" src="/assets/build/'.e($item['file']).'"></script>';
}
