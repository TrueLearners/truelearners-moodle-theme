import fs from 'node:fs';import os from 'node:os';import path from 'node:path';import {execFileSync} from 'node:child_process';import assert from 'node:assert/strict';import {PHP} from '@php-wasm/universal';import {loadNodeRuntime} from '@php-wasm/node';
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:18}}));php.mkdir('/data');
php.writeFile('/encryption.php',fs.readFileSync('tests/fixtures/moodle405-encryption.php'));php.writeFile('/client.php',fs.readFileSync('plugins/repository/tlgithub/classes/local/client.php'));
const code=String.raw`<?php
namespace repository_tlgithub\local {
function gethostbynamel($host){return !empty($GLOBALS['privatehost'])?['127.0.0.1']:['93.184.216.34'];}
function curl_init($url){return(object)['url'=>$url,'opts'=>[],'status'=>200];}
function curl_setopt_array($c,$opts){$c->opts=$opts;$GLOBALS['wirebody']=$opts[CURLOPT_POSTFIELDS]??'';$GLOBALS['requests'][]=['url'=>$c->url,'headers'=>$opts[CURLOPT_HTTPHEADER]??[],'pin'=>$opts[CURLOPT_RESOLVE]??null];return true;}
function curl_exec($c){$o=$c->opts;if(str_contains($c->url,'access_token'))return json_encode(['access_token'=>'refreshed-token','refresh_token'=>'refresh-new','expires_in'=>28800]);if(!empty($o[CURLOPT_RETURNTRANSFER]))return json_encode([['full_name'=>'TrueLearners/private-theme']]);$h=$o[CURLOPT_HEADERFUNCTION];$w=$o[CURLOPT_WRITEFUNCTION];if(str_contains($c->url,'api.github.com')){$c->status=302;$h($c,"Location: https://release-assets.githubusercontent.com/file.zip?secret=signed\r\n");return true;}$c->status=!empty($GLOBALS['faildownload'])?403:200;$bytes=!empty($GLOBALS['partial'])?'partial':file_get_contents('/release.zip');return $w($c,$bytes)===strlen($bytes);}
function curl_getinfo($c,$key){return $c->status;}function curl_close($c){}
}
namespace core\lock {class lock_config{static function get_lock_factory($n){return new self;}function get_lock($n,$t){return new class{function release(){}};}}}
namespace {
ini_set('arg_separator.output','&amp;');define('MOODLE_INTERNAL',true);define('PHPUNIT_TEST',true);$CFG=(object)['dataroot'=>'/data'];$USER=(object)['id'=>5];$prefs=[];$requests=[];
class invalid_parameter_exception extends Exception{}class repository_exception extends Exception{function __construct($m,...$rest){parent::__construct($m);}}
function get_config($p,$k){return 'Iv1.fixture-app';}function get_user_preferences($n,$d=''){return $GLOBALS['prefs'][$GLOBALS['USER']->id][$n]??$d;}function set_user_preference($n,$v){$GLOBALS['prefs'][$GLOBALS['USER']->id][$n]=$v;}function unset_user_preference($n){unset($GLOBALS['prefs'][$GLOBALS['USER']->id][$n]);}function check_dir_exists($p){if(!is_dir($p))mkdir($p,0777,true);}
require '/encryption.php';require '/client.php';use repository_tlgithub\local\client;
function verify($ok,$m){if(!$ok)throw new Exception($m);}
verify(client::valid_repo('TrueLearners/private-theme'),'valid repo');foreach(['../private','https://attacker.invalid/a','x/y/z','/foo'] as $bad)verify(!client::valid_repo($bad),'invalid repo allowed');
client::save(['access_token'=>'private-user-five','refresh_token'=>'refresh-five','expires_in'=>60]);verify(!str_contains($prefs[5]['repository_tlgithub_token'],'private-user-five'),'token plaintext');verify(client::token()==='refreshed-token','refresh');
parse_str($GLOBALS['wirebody'],$wire);verify(isset($wire['client_id'])&&!str_contains($GLOBALS['wirebody'],'&amp;'),'HTML separator corrupted OAuth body');$USER->id=8;verify(!client::connected(),'account isolation');$USER->id=5;verify(client::connected(),'owner lost');
$z=new ZipArchive;$z->open('/release.zip',ZipArchive::CREATE);$z->addFromString('plugin/version.php','fixture');$z->close();$size=filesize('/release.zip');$digest='sha256:'.hash_file('sha256','/release.zip');
client::download('TrueLearners/private-theme',7,'/download.zip',$size,$digest);verify(hash_file('sha256','/download.zip')===substr($digest,7),'download contents');
$last=array_slice($requests,-2);verify(str_contains(implode(' ',$last[0]['headers']),'Bearer refreshed-token'),'API token missing');verify(!str_contains(implode(' ',$last[1]['headers']),'Bearer'),'token forwarded');verify($last[1]['pin']===['release-assets.githubusercontent.com:443:93.184.216.34'],'download not DNS pinned');
foreach(['https://attacker.invalid/a','http://release-assets.githubusercontent.com/a','https://release-assets.githubusercontent.com:8443/a','https://a@release-assets.githubusercontent.com/a'] as $bad){try{client::asset_endpoint($bad);throw new Exception('unsafe redirect');}catch(invalid_parameter_exception $ok){}}
$privatehost=true;try{client::asset_endpoint('https://release-assets.githubusercontent.com/a');throw new Exception('private DNS allowed');}catch(invalid_parameter_exception $ok){}$privatehost=false;
foreach(['partial','faildownload'] as $flag){$GLOBALS[$flag]=true;try{client::download('TrueLearners/private-theme',7,'/failed.zip',$size,$digest);throw new Exception('failed download accepted');}catch(repository_exception $ok){}verify(!file_exists('/failed.zip'),'partial ZIP retained');$GLOBALS[$flag]=false;}
try{client::download('TrueLearners/private-theme',7,'/failed.zip',$size,'sha256:'.str_repeat('0',64));throw new Exception('bad checksum');}catch(repository_exception $ok){}verify(!file_exists('/failed.zip'),'checksum ZIP retained');client::disconnect();verify(!client::connected(),'disconnect');
echo 'PASS GitHub repository: actual Moodle encryption, per-user isolation, refresh rotation, strict repository/redirect validation, public DNS pinning, no token forwarded to signed asset host, complete ZIP and SHA-256 verification, failed/partial download cleanup, disconnect';}
`;
if(process.env.TL_NATIVE_PHP){
 const dir=fs.mkdtempSync(path.join(os.tmpdir(),'tlgithub-native-'));fs.mkdirSync(path.join(dir,'data'));fs.copyFileSync('tests/fixtures/moodle405-encryption.php',path.join(dir,'encryption.php'));fs.copyFileSync('plugins/repository/tlgithub/classes/local/client.php',path.join(dir,'client.php'));fs.writeFileSync(path.join(dir,'test.php'),code.replaceAll("'/","'"+dir+"/"));
 try{console.log(execFileSync(process.env.TL_NATIVE_PHP,[path.join(dir,'test.php')],{encoding:'utf8'}));}finally{fs.rmSync(dir,{recursive:true,force:true});php.exit();}
}else{
 // The local WASM runtime has no Sodium extension. Token storage is substituted here; CI also runs the actual Moodle encryption under native PHP.
 php.writeFile('/encryption.php',"<?php namespace core;class encryption{static function encrypt($s){return 'fixture:'.base64_encode($s);}static function decrypt($s){return base64_decode(substr($s,8));}}");
 const result=await php.run({code:code.replace('actual Moodle encryption','substituted token storage (local WASM)')});assert.equal(result.errors,'');assert.equal(result.exitCode,0,result.text);console.log(result.text);php.exit();
}

