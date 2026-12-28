import fs from 'node:fs';
import assert from 'node:assert/strict';
import {PHP} from '@php-wasm/universal';
import {loadNodeRuntime} from '@php-wasm/node';
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:28}}));
php.mkdir('/jwt');
for(const f of fs.readdirSync('tests/fixtures/php-jwt').filter(f=>f.endsWith('.php')))php.writeFile('/jwt/'+f,fs.readFileSync('tests/fixtures/php-jwt/'+f));
php.writeFile('/launch.php',fs.readFileSync('plugins/mod/truelearnerszoom/classes/local/launch.php'));
try {
 const r=await php.run({code:String.raw`<?php
namespace mod_truelearnerszoom\local {class meeting{static function jwt(){}static function appurl(){return 'https://meetings.example.test';}}}
namespace {define('MOODLE_INTERNAL',true);class invalid_parameter_exception extends Exception{};$CFG=(object)['wwwroot'=>'https://moodle.example.test'];$secret=str_repeat('a',64);function get_config(...$args){return $GLOBALS['secret'];}
foreach(['JWTExceptionWithPayloadInterface','BeforeValidException','ExpiredException','SignatureInvalidException','Key','JWT'] as $f)require '/jwt/'.$f.'.php';require '/launch.php';
$base=['iss'=>$CFG->wwwroot,'aud'=>'https://meetings.example.test','iat'=>time()-1,'exp'=>time()+100,'sub'=>'5','activity'=>9,'nonce'=>str_repeat('b',64)];
function token($c,$key=null,$alg='HS256'){return \Firebase\JWT\JWT::encode($c,$key??$GLOBALS['secret'],$alg);}
function reject($t){try{\mod_truelearnerszoom\local\launch::verify($t);}catch(\Throwable $expected){return;}throw new Exception('Invalid launch accepted');}
if(\mod_truelearnerszoom\local\launch::verify(token($base))->activity!==9)throw new Exception('Valid launch rejected');
foreach([['aud'=>'https://other.example.test'],['iss'=>'https://attacker.example.test'],['exp'=>time()-5],['iat'=>time()+30],['exp'=>time()+900],['nonce'=>'invalid'],['sub'=>'0'],['activity'=>-1],['aud'=>['https://meetings.example.test']]] as $change)reject(token(array_replace($base,$change)));
reject(token($base,str_repeat('c',64)));reject(token($base,null,'HS384'));reject('not-a-token');$bad=$base;unset($bad['nonce']);reject(token($bad));echo 'PASS signed launch: verified signature, exact issuer/audience, expiry, lifetime, claim types, nonce format and algorithm rejection';}
`});assert.equal(r.errors,'');assert.equal(r.exitCode,0,r.text);console.log(r.text);
}finally{php.exit();}
