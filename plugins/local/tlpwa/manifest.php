<?php
require_once(__DIR__.'/../../config.php');
if(!get_config('local_tlpwa','enabled')){http_response_code(404);exit;}
header('Content-Type: application/manifest+json');header('Cache-Control: public, max-age=300');
$base=rtrim(parse_url($CFG->wwwroot,PHP_URL_PATH)??'','/');
echo json_encode(['id'=>$base.'/local/tlpwa/','name'=>'TrueLearners Pocket','short_name'=>'TrueLearners','description'=>'Free tutoring. Learning that travels with you.','start_url'=>$base.'/my/','scope'=>$base.'/','display'=>'standalone','background_color'=>'#fffdf5','theme_color'=>'#123c35','icons'=>[['src'=>$base.'/local/tlpwa/assets/icon-192.png','sizes'=>'192x192','type'=>'image/png','purpose'=>'any'],['src'=>$base.'/local/tlpwa/assets/icon-512.png','sizes'=>'512x512','type'=>'image/png','purpose'=>'any']],'shortcuts'=>[['name'=>'Offline lessons','url'=>$base.'/local/tlpwa/offline.php'],['name'=>'My courses','url'=>$base.'/my/courses.php']]],JSON_UNESCAPED_SLASHES);
