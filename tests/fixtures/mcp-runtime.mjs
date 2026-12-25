import fs from 'node:fs';
import assert from 'node:assert/strict';
import {PHP, PHPRequestHandler} from '@php-wasm/universal';
import {loadNodeRuntime} from '@php-wasm/node';
const root=process.env.TL_SOURCE_ROOT || process.cwd();
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:1}}));
for(const d of ['/www','/www/lib','/www/webservice','/www/webservice/trueagent']) php.mkdir(d);
php.writeFile('/www/webservice/lib.php','<?php');
php.writeFile('/www/lib/filelib.php','<?php');
php.writeFile('/www/lib/adminlib.php','<?php');
php.writeFile('/www/native-param.php',fs.readFileSync(root+'/tests/fixtures/moodle405-param.php'));
php.writeFile('/www/config.php',String.raw`<?php
namespace core {class deprecation{static function emit_deprecation_if_present($p){}}}
namespace core\lock {class lock_config {static function get_lock_factory($n){return new self;} function get_lock($n,$t){return new class{function release(){}};}}}
namespace core\session {class manager{static function set_user($u){$GLOBALS['USER']=$u;}}}
namespace core_external {class util{static function generate_token($a,$b,$userid,$c,$d,$e,$f){$token=bin2hex(random_bytes(32));file_put_contents('/last-token.json',json_encode(['userid'=>$userid,'token'=>$token]));return $token;}}}
namespace {
require '/www/native-param.php';
define('MOODLE_INTERNAL',true);define('PARAM_INT',9);define('PARAM_RAW_TRIMMED',1);define('PARAM_URL',2);define('PARAM_ALPHANUM',3);define('PARAM_ALPHAEXT',4);define('PARAM_BOOL',5);define('PARAM_ALPHA',6);define('PARAM_ALPHANUMEXT',7);define('PARAM_TEXT',8);define('MUST_EXIST',1);define('EXTERNAL_TOKEN_PERMANENT',1);
$CFG=(object)['dirroot'=>'/www','dataroot'=>'/data','libdir'=>'/www/lib','wwwroot'=>'https://moodle.invalid','webserviceprotocols'=>'rest,soap'];
$SESSION=file_exists('/session.json')?json_decode(file_get_contents('/session.json')):(object)[];
if(isset($SESSION->tlclerkrequests)) $SESSION->tlclerkrequests=(array)$SESSION->tlclerkrequests;
register_shutdown_function(function(){file_put_contents('/session.json',json_encode($GLOBALS['SESSION']));});
$USER=(object)['id'=>(int)($_SERVER['HTTP_X_USER']??0),'firstname'=>'Fixture','lastname'=>'User','username'=>'fixture'];
class context_system{static function instance(){return new self;}}
class moodle_exception extends \Exception{} class invalid_parameter_exception extends \Exception{}
class moodle_url {
 private string $path;private array $params;function __construct(string|self $path,array $params=[]){$u=parse_url((string)$path);$q=[];parse_str($u['query']??'',$q);$this->path=preg_replace('/[?#].*$/','',(string)$path);$this->params=array_merge($q,$params);}
 function out($escape=true){$url=(str_starts_with((string)$this->path,'/')?'https://moodle.invalid':'').(string)$this->path.($this->params?'?'.http_build_query($this->params):'');return $escape?htmlspecialchars($url):$url;}
 function __toString(){return $this->out(false);}
}
function s($x){return htmlspecialchars((string)$x);}
function optional_param($k,$d,$type){$v=$_POST[$k]??$_GET[$k]??$d;return match($type){PARAM_ALPHAEXT=>\core\param::ALPHAEXT->clean($v),PARAM_ALPHANUMEXT=>\core\param::ALPHANUMEXT->clean($v),PARAM_ALPHA=>\core\param::ALPHA->clean($v),PARAM_ALPHANUM=>\core\param::ALPHANUM->clean($v),default=>$v};}
function required_param($k,$type){if(!isset($_POST[$k])&&!isset($_GET[$k]))throw new invalid_parameter_exception($k);return optional_param($k,null,$type);}
function get_config($p,$k=null){$r=file_exists('/store.json')?json_decode(file_get_contents('/store.json'),true):['enabled'=>'1'];return $k===null?(object)$r:($r[$k]??false);}
function set_config($k,$v,$p=null){$r=(array)get_config($p);$r[$k]=$v;file_put_contents('/store.json',json_encode($r));}
function unset_config($k,$p){$r=(array)get_config($p);unset($r[$k]);file_put_contents('/store.json',json_encode($r));}
function is_https(){return true;}function getremoteaddr(){return '127.0.0.1';}function address_in_subnet($a,$b){return $a===$b;}
function make_writable_directory($path){if(!is_dir($path))mkdir($path,0777,true);return $path;}
function is_enabled_auth($auth){return $auth==="manual";}
function require_logout(){unset($GLOBALS["SESSION"]->tlclerksignin);}
function isloggedin(){return !empty($GLOBALS['USER']->id);}
function complete_user_login($u){$GLOBALS['USER']=$u;file_put_contents('/logged-in.json',json_encode($u));}
function userdate($t){return gmdate('Y-m-d H:i:s',$t);}
function isguestuser(){return empty($GLOBALS['USER']->id);}
function has_capability($cap,$ctx,$u=null){$state=file_exists('/account.json')?json_decode(file_get_contents('/account.json')):(object)[];return empty($state->denied)&&($u??$GLOBALS['USER'])->id>0;}
function require_capability($cap,$ctx){if($cap==='webservice/trueagent:use'&&has_capability($cap,$ctx))return;if($GLOBALS['USER']->id!==1)throw new moodle_exception('Admin only');}
function require_login(...$x){if(isguestuser()){header('Location: https://moodle.invalid/login/index.php?return='.urlencode($GLOBALS['PAGE']->url->out(false)),true,303);exit;}}
function require_sesskey(){if(optional_param('sesskey','',1)!=='fixture-session')throw new moodle_exception('Bad session');}
function sesskey(){return 'fixture-session';}function fullname($u){return $u->firstname.' '.$u->lastname;}
function redirect($url,...$rest){header('Location: '.$url->out(false),true,303);exit;}
$PAGE=new class{public $url;public $requires;function __construct(){$this->requires=new class{function js($url){}};}function set_pagelayout($v){}function set_context($v){}function set_url($v){$this->url=$v instanceof moodle_url?$v:new moodle_url($v);}function set_heading($v){}function set_title($v){}};
class html_table{public $head=[],$data=[];}
class html_writer{static function link($url,$text){return '<a href="'.s((string)$url).'">'.s($text).'</a>';}static function table($t){return '<table><thead><tr><th>'.implode('</th><th>',$t->head).'</th></tr></thead><tbody>'.implode('',array_map(fn($r)=>'<tr><td>'.implode('</td><td>',$r).'</td></tr>',$t->data)).'</tbody></table>';}}
$OUTPUT=new class{function header(){return '<!doctype html><html><body>'; }function footer(){return '</body></html>';}};
$DB=new class{
 function get_record($table,$conditions,...$rest){
  $state=file_exists('/account.json')?json_decode(file_get_contents('/account.json')):(object)[];
  if($table==='trueagent_clerk_links'){foreach($this->links() as $r){$ok=true;foreach($conditions as $k=>$v)if(($r->$k??null)!=$v)$ok=false;if($ok)return $r;}return false;}
  if($table==='user'){if(!empty($state->suspended))throw new moodle_exception('Suspended');return (object)['id'=>$conditions['id'],'deleted'=>0,'suspended'=>0,'confirmed'=>isset($state->unconfirmed)?0:1,'auth'=>isset($state->nologin)?'nologin':'manual'];}
  if($table==='external_services_users')return !empty($state->removed)?false:(object)['id'=>9,'validuntil'=>empty($state->expired)?0:time()-1,'iprestriction'=>empty($state->ip)?'':'192.0.2.1'];
  return (object)['id'=>9];
 }
 function get_field($table,$field,$conditions){return get_config('webservice_trueagent',$conditions['name']);}
 function record_exists($table,$conditions){return false;}
 function links(){return file_exists('/links.json')?json_decode(file_get_contents('/links.json')):[];}
 function update_record($table,$record){$rows=$this->links();foreach($rows as &$r)if($r->id==$record->id)$r=$record;file_put_contents('/links.json',json_encode($rows));}
 function insert_record($table,$r){if($table==='trueagent_clerk_links'){$rows=$this->links();$r->id=count($rows)+1;$rows[]=$r;file_put_contents('/links.json',json_encode($rows));return $r->id;}file_put_contents('/member.json',json_encode($r));return 1;}
 function start_delegated_transaction(){return new class{function allow_commit(){}};}
};
class curl{function get($url,$data,$options){if(!empty($options['CURLOPT_FOLLOWLOCATION']))throw new \Exception('redirect fetch');return json_encode(['client_id'=>$url,'redirect_uris'=>['https://chatgpt.com/connector_platform_oauth_redirect'],'token_endpoint_auth_methods_supported'=>['none','private_key_jwt']]);}function get_info(){return ['http_code'=>200];}}
spl_autoload_register(function($class){if(str_starts_with($class,'Firebase\\JWT\\'))require '/www/jwt/'.substr($class,13).'.php';});
require_once '/www/oauth.php';require_once '/www/clerk-identity.php';
}
`);
php.mkdir('/www/jwt');
for(const f of fs.readdirSync(root+'/tests/fixtures/php-jwt').filter(f=>f.endsWith('.php')))php.writeFile('/www/jwt/'+f,fs.readFileSync(root+'/tests/fixtures/php-jwt/'+f));
php.writeFile('/www/clerk-identity.php',fs.readFileSync(root+'/plugins/webservice/trueagent/classes/local/clerk_identity.php'));
php.writeFile('/www/oauth.php',fs.readFileSync(root+'/plugins/webservice/trueagent/classes/local/oauth.php'));
php.mkdir('/www/webservice/trueagent/clerk');
for(const f of ['consent.php','clerk.php','account.php','clerk/verify.php','clerk/link.php','clerk/unlink.php'])php.writeFile('/www/webservice/trueagent/'+f,fs.readFileSync(root+'/plugins/webservice/trueagent/'+f));
for(const file of ['authorize.php','metadata.php','token.php','register.php','clients.php'])php.writeFile('/www/webservice/trueagent/'+file,fs.readFileSync(root+'/plugins/webservice/trueagent/'+file));
const handler=new PHPRequestHandler({php,documentRoot:'/www',absoluteUrl:'https://moodle.invalid',cookieStore:false});
const request=(file,{query='',user=0,body,method='GET'}={})=>handler.request({url:'/webservice/trueagent/'+file+query,method,headers:{'X-User':String(user),...(body?{'Content-Type':typeof body==='string'?'application/x-www-form-urlencoded':'application/json'}:{})},...(body?{body:new TextEncoder().encode(typeof body==='string'?body:JSON.stringify(body))}:{})});
const json=r=>{assert.equal(r.errors,'');return JSON.parse(r.text);};
const location=r=>{assert.equal(r.httpStatusCode,303,r.text);return new URL(r.headers.location[0]);};

export {php,handler,request,json,location};
