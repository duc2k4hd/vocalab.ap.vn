<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap/app.php';
$svg=file_get_contents(ROOT.'/assets/loaders/loading.svg');$dom=new DOMDocument();$dom->loadXML($svg,LIBXML_NONET);$xp=new DOMXPath($dom);
foreach($xp->query('//*') as $node){if(in_array(strtolower($node->localName),['script','foreignobject','iframe','image','use'],true))throw new RuntimeException('Unsafe SVG element');foreach($node->attributes as $a)if(str_starts_with(strtolower($a->name),'on')||in_array(strtolower($a->localName),['href','src'],true))throw new RuntimeException('Unsafe SVG reference');}
echo 'Original SVG safe; sha256 '.hash('sha256',$svg).PHP_EOL;
$im=imagecreatetruecolor(1200,630);$bg=imagecolorallocate($im,251,251,248);$ink=imagecolorallocate($im,23,39,58);$accent=imagecolorallocate($im,37,85,199);imagefill($im,0,0,$bg);imagefilledrectangle($im,80,100,145,108,$accent);$font='C:/Windows/Fonts/arial.ttf';imagettftext($im,68,0,80,240,$ink,$font,'vocalab.');imagettftext($im,38,0,80,340,$ink,$font,'Learn a little. Remember more.');imagettftext($im,22,0,80,440,$accent,$font,'vocalab.ap.vn');imagepng($im,ROOT.'/assets/images/social.png');imagedestroy($im);
foreach([192,512] as $size){$im=imagecreatetruecolor($size,$size);$blue=imagecolorallocate($im,37,85,199);$white=imagecolorallocate($im,255,255,255);imagefill($im,0,0,$blue);imagettftext($im,(int)($size*.43),0,(int)($size*.17),(int)($size*.66),$white,$font,'vl');imagepng($im,ROOT.'/assets/images/icon-'.$size.'.png');imagedestroy($im);}
