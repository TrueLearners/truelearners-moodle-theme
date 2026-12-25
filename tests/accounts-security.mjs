import fs from 'node:fs';import assert from 'node:assert/strict';
import {PHP} from '@php-wasm/universal';import {loadNodeRuntime} from '@php-wasm/node';
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:5}}));
php.writeFile('/accounts.php',fs.readFileSync('plugins/local/tlaccounts/classes/local/accounts.php'));
const r=await php.run({code:String.raw`<?php
namespace core\event {class user_loggedin {public $userid=5;}class user_loggedout{}}
namespace {define('MOODLE_INTERNAL',true);define('MUST_EXIST',1);$store=[];$USER=(object)['id'=>5];$SESSION=(object)[];$_COOKIE['TLSwitch']=str_repeat('a',64);
class invalid_parameter_exception extends \Exception{}
function get_config($p,$key){return $GLOBALS['store'][$key]??false;}
function set_config($k,$v,$p){$GLOBALS['store'][$k]=$v;}
function unset_config($k,$p){unset($GLOBALS['store'][$k]);}
function isloggedin(){return !empty($GLOBALS['USER']->id);}
function isguestuser($u=null){return ($u??$GLOBALS['USER'])->id===0;}
function is_siteadmin($u){return $u->id===1;}
function is_enabled_auth($a){return $a==='manual';}
function get_auth_plugin($a){return(object)['config'=>(object)[]];}
function complete_user_login($u){$GLOBALS['USER']=$u;}
$DB=new class {public $password='native-password-hash';public $suspended=false;function get_record($t,$c,...$a){if($this->suspended)return false;return(object)['id'=>$c['id'],'password'=>$this->password,'auth'=>'manual'];}};
require '/accounts.php';use local_tlaccounts\local\accounts;
accounts::remember(5);$original=accounts::records()[5]['expires'];accounts::remember(5);if(accounts::records()[5]['expires']!==$original)throw new Exception('Lifetime extended');
$USER=(object)['id'=>6];accounts::remember(6);accounts::switchto(5);if($USER->id!==5)throw new Exception('Wrong account');
$DB->password='changed';try{accounts::switchto(6);throw new Exception('Credential change ignored');}catch(invalid_parameter_exception $ok){}$DB->password='native-password-hash';
$DB->suspended=true;try{accounts::switchto(6);throw new Exception('Suspension ignored');}catch(invalid_parameter_exception $ok){}$DB->suspended=false;
try{accounts::switchto(1);throw new Exception('Administrator switch allowed');}catch(invalid_parameter_exception $ok){}
$rows=accounts::records();$rows[6]['expires']=1;set_config(accounts::key(),json_encode($rows),'local_tlaccounts');try{accounts::switchto(6);throw new Exception('Expired proof accepted');}catch(invalid_parameter_exception $ok){}
$_COOKIE['TLSwitch']=str_repeat('b',64);if(accounts::records())throw new Exception('Cross-browser access');$_COOKIE['TLSwitch']=str_repeat('a',64);
accounts::loggedout(new \core\event\user_loggedout());if(accounts::records())throw new Exception('Logout failed to revoke');
echo 'PASS same-browser switching, fixed expiry, credential-change/suspension/admin denial, cross-browser isolation and logout revocation';}
`});assert.equal(r.errors,'');assert.equal(r.exitCode,0,r.text);console.log(r.text);php.exit();
