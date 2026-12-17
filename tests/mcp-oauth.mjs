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
define('MOODLE_INTERNAL',true);define('PARAM_RAW_TRIMMED',1);define('PARAM_URL',2);define('PARAM_ALPHANUM',3);define('PARAM_ALPHAEXT',4);define('PARAM_BOOL',5);define('PARAM_ALPHA',6);define('PARAM_ALPHANUMEXT',7);define('PARAM_TEXT',8);define('MUST_EXIST',1);define('EXTERNAL_TOKEN_PERMANENT',1);
$CFG=(object)['dirroot'=>'/www','dataroot'=>'/data','libdir'=>'/www/lib','wwwroot'=>'https://moodle.invalid','webserviceprotocols'=>'rest,soap'];
$USER=(object)['id'=>(int)($_SERVER['HTTP_X_USER']??0),'firstname'=>'Fixture','lastname'=>'User'];
class context_system{static function instance(){return new self;}}
class moodle_exception extends \Exception{} class invalid_parameter_exception extends \Exception{}
class moodle_url {
 function __construct(private string|self $path,private array $params=[]){}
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
function isguestuser(){return empty($GLOBALS['USER']->id);}
function has_capability($cap,$ctx,$u=null){$state=file_exists('/account.json')?json_decode(file_get_contents('/account.json')):(object)[];return empty($state->denied)&&($u??$GLOBALS['USER'])->id>0;}
function require_capability($cap,$ctx){if($GLOBALS['USER']->id!==1)throw new moodle_exception('Admin only');}
function require_login(...$x){if(isguestuser()){header('Location: https://moodle.invalid/login/index.php?return='.urlencode($GLOBALS['PAGE']->url->out(false)),true,303);exit;}}
function require_sesskey(){if(optional_param('sesskey','',1)!=='fixture-session')throw new moodle_exception('Bad session');}
function sesskey(){return 'fixture-session';}function fullname($u){return $u->firstname.' '.$u->lastname;}
function redirect($url,...$rest){header('Location: '.$url->out(false),true,303);exit;}
$PAGE=new class{public $url;function set_context($v){}function set_url($v){$this->url=$v instanceof moodle_url?$v:new moodle_url($v);}function set_heading($v){}function set_title($v){}};
class html_table{public $head=[],$data=[];}
class html_writer{static function link($url,$text){return '<a href="'.s((string)$url).'">'.s($text).'</a>';}static function table($t){return '<table><thead><tr><th>'.implode('</th><th>',$t->head).'</th></tr></thead><tbody>'.implode('',array_map(fn($r)=>'<tr><td>'.implode('</td><td>',$r).'</td></tr>',$t->data)).'</tbody></table>';}}
$OUTPUT=new class{function header(){return '<!doctype html><html><body>'; }function footer(){return '</body></html>';}};
$DB=new class{
 function get_record($table,$conditions,...$rest){
  $state=file_exists('/account.json')?json_decode(file_get_contents('/account.json')):(object)[];
  if($table==='user'){if(!empty($state->suspended))throw new moodle_exception('Suspended');return (object)['id'=>$conditions['id'],'deleted'=>0,'suspended'=>0,'confirmed'=>isset($state->unconfirmed)?0:1,'auth'=>isset($state->nologin)?'nologin':'manual'];}
  if($table==='external_services_users')return !empty($state->removed)?false:(object)['id'=>9,'validuntil'=>empty($state->expired)?0:time()-1,'iprestriction'=>empty($state->ip)?'':'192.0.2.1'];
  return (object)['id'=>9];
 }
 function get_field($table,$field,$conditions){return get_config('webservice_trueagent',$conditions['name']);}
 function record_exists($table,$conditions){return false;}
 function insert_record($table,$r){file_put_contents('/member.json',json_encode($r));return 1;}
 function start_delegated_transaction(){return new class{function allow_commit(){}};}
};
class curl{function get($url,$data,$options){if(!empty($options['CURLOPT_FOLLOWLOCATION']))throw new \Exception('redirect fetch');return json_encode(['client_id'=>$url,'redirect_uris'=>['https://chatgpt.com/connector_platform_oauth_redirect'],'token_endpoint_auth_methods_supported'=>['none','private_key_jwt']]);}function get_info(){return ['http_code'=>200];}}
require_once '/www/oauth.php';
}
`);
php.writeFile('/www/oauth.php',fs.readFileSync(root+'/plugins/webservice/trueagent/classes/local/oauth.php'));
for(const file of ['authorize.php','metadata.php','token.php','register.php','clients.php'])php.writeFile('/www/webservice/trueagent/'+file,fs.readFileSync(root+'/plugins/webservice/trueagent/'+file));
const handler=new PHPRequestHandler({php,documentRoot:'/www',absoluteUrl:'https://moodle.invalid',cookieStore:false});
const request=(file,{query='',user=0,body,method='GET'}={})=>handler.request({url:'/webservice/trueagent/'+file+query,method,headers:{'X-User':String(user),...(body?{'Content-Type':typeof body==='string'?'application/x-www-form-urlencoded':'application/json'}:{})},...(body?{body:new TextEncoder().encode(typeof body==='string'?body:JSON.stringify(body))}:{})});
const json=r=>{assert.equal(r.errors,'');return JSON.parse(r.text);};
const location=r=>{assert.equal(r.httpStatusCode,303,r.text);return new URL(r.headers.location[0]);};
try {
 const native=await php.run({code:"<?php require '/www/config.php';echo \\core\\param::ALPHAEXT->clean('S256');"});assert.equal(native.text,'S');
 const meta=json(await request('metadata.php'));
 assert(meta.grant_types_supported.includes('refresh_token'));
 assert.equal(meta.authorization_response_iss_parameter_supported,true);assert.equal(meta.client_id_metadata_document_supported,true);
 assert.equal(meta.token_endpoint_auth_methods_supported[0],'none');
 assert.equal(json(await request('metadata.php',{query:'?resource=1'})).authorization_servers[0],meta.issuer);
 const input={client_name:'Fixture MCP',redirect_uris:['https://client.invalid/callback'],grant_types:['authorization_code','refresh_token']};
 const reg=await request('register.php',{method:'POST',body:input});assert.equal(reg.httpStatusCode,201);const client=json(reg);
 assert(client.client_id.startsWith('tl_'));assert(!client.client_secret);
 const bad=await request('register.php',{method:'POST',body:{...input,redirect_uris:['http://client.invalid']}});assert.equal(bad.httpStatusCode,400);
 const challenge='A'.repeat(43);const resource='https://moodle.invalid/webservice/trueagent/server.php';
 const params=new URLSearchParams({client_id:'https://chatgpt.com/oauth/client.json',redirect_uri:'https://chatgpt.com/connector_platform_oauth_redirect',code_challenge:challenge,code_challenge_method:'S256',resource,state:'return-this-exactly',response_type:'code',scope:'moodle'});
 let r=await request('authorize.php',{query:'?'+params});let login=location(r);assert.equal(login.pathname,'/login/index.php');assert(login.searchParams.get('return').includes('client_id='));
 r=await request('authorize.php',{query:'?'+params,user:2});assert(r.text.includes('Continue to Moodle'));assert(r.text.includes('Fixture User'));assert(r.text.includes('Cancel'));assert(!r.text.includes('name="client_secret"'));
 fs.writeFileSync('/tmp/tl-oauth-consent.html',r.text);
 const verifier='v'.repeat(64);const crypto=await import('node:crypto');params.set('code_challenge',crypto.createHash('sha256').update(verifier).digest('base64url'));
 async function consent(user=2,deny=false){return location(await request('authorize.php',{query:'?'+params,user,method:'POST',body:new URLSearchParams({sesskey:'fixture-session',...(deny?{deny:'1'}:{approve:'1'})}).toString()}));}
 const cancelled=await consent(2,true);assert.equal(cancelled.searchParams.get('error'),'access_denied');assert.equal(cancelled.searchParams.get('iss'),meta.issuer);
 const badMethod=new URLSearchParams(params);badMethod.set('code_challenge_method','S2!56');const rejectedMethod=location(await request('authorize.php',{query:'?'+badMethod,user:2}));assert.equal(rejectedMethod.searchParams.get('error'),'invalid_request');assert.equal(rejectedMethod.searchParams.get('iss'),meta.issuer);
 const approved=await consent();assert.equal(approved.searchParams.get('iss'),meta.issuer);assert.equal(approved.searchParams.get('state'),'return-this-exactly');
 const code=approved.searchParams.get('code');const tokenbody=new URLSearchParams({code,code_verifier:verifier,client_id:params.get('client_id'),redirect_uri:params.get('redirect_uri'),resource,grant_type:'authorization_code'});
 const missingCode=await request('token.php',{method:'POST',body:'grant_type=authorization_code'});assert.equal(missingCode.httpStatusCode,400);assert.equal(json(missingCode).error,'invalid_grant');
 const token=json(await request('token.php',{method:'POST',body:tokenbody.toString()}));assert(token.access_token);
 assert.equal(JSON.parse(php.readFileAsText('/last-token.json')).userid,2);
 assert.equal(JSON.parse(php.readFileAsText('/member.json')).userid,2);
 assert.equal((await request('token.php',{method:'POST',body:tokenbody.toString()})).httpStatusCode,400);
 const second=await consent(3);assert.notEqual(second.searchParams.get('code'),code);
 tokenbody.set('code',second.searchParams.get('code'));tokenbody.set('code_verifier','w'.repeat(64));assert.equal((await request('token.php',{method:'POST',body:tokenbody.toString()})).httpStatusCode,400);

 // Rotate automatically without cookies or a browser session. Bind the same account, client and audience.
 const refreshBody=new URLSearchParams({grant_type:'refresh_token',refresh_token:token.refresh_token,client_id:params.get('client_id'),resource});
 assert(token.refresh_token);assert(token.refresh_token_expires_in>29*86400);
 const wrong=new URLSearchParams(refreshBody);wrong.set('client_id','another-app');assert.equal((await request('token.php',{method:'POST',body:wrong.toString()})).httpStatusCode,400);
 wrong.set('client_id',params.get('client_id'));wrong.set('resource','https://other.invalid');assert.equal((await request('token.php',{method:'POST',body:wrong.toString()})).httpStatusCode,400);
 const forged=new URLSearchParams(refreshBody);forged.set('refresh_token',token.refresh_token.slice(0,-1)+(token.refresh_token.endsWith('0')?'1':'0'));assert.equal((await request('token.php',{method:'POST',body:forged.toString()})).httpStatusCode,400);
 assert(!php.readFileAsText('/store.json').includes(token.refresh_token));
 const refreshed=json(await request('token.php',{method:'POST',body:refreshBody.toString()}));assert(refreshed.refresh_token);assert.notEqual(refreshed.refresh_token,token.refresh_token);assert.equal(JSON.parse(php.readFileAsText('/last-token.json')).userid,2);
 refreshBody.set('refresh_token',refreshed.refresh_token);
 for(const state of [{suspended:true},{denied:true},{removed:true},{expired:true},{unconfirmed:true},{nologin:true},{ip:true}]){
  php.writeFile('/account.json',JSON.stringify(state));assert.equal((await request('token.php',{method:'POST',body:refreshBody.toString()})).httpStatusCode,400);
 }
 php.writeFile('/account.json','{}');
 const stillvalid=json(await request('token.php',{method:'POST',body:refreshBody.toString()}));assert(stillvalid.access_token);refreshBody.set('refresh_token',stillvalid.refresh_token);
 const saved=JSON.parse(php.readFileAsText('/store.json'));const familykey='family_'+stillvalid.refresh_token.split('.')[0];const family=JSON.parse(saved[familykey]);const deadline=family.expires;
 const normal=json(await request('token.php',{method:'POST',body:refreshBody.toString()}));assert.equal(JSON.parse(JSON.parse(php.readFileAsText('/store.json'))[familykey]).expires,deadline);
 // Reusing an old authentic token invalidates the entire connection, including its newer access token.
 refreshBody.set('refresh_token',token.refresh_token);assert.equal((await request('token.php',{method:'POST',body:refreshBody.toString()})).httpStatusCode,400);
 refreshBody.set('refresh_token',normal.refresh_token);assert.equal((await request('token.php',{method:'POST',body:refreshBody.toString()})).httpStatusCode,400);
 const revokedFamily=await php.run({code:`<?php require '/www/config.php';echo \\webservice_trueagent\\local\\oauth::access_allowed('${normal.access_token}')?'YES':'NO';`});assert.equal(revokedFamily.text,'NO');
 const expiredstore=JSON.parse(php.readFileAsText('/store.json'));const expirefamily=JSON.parse(expiredstore[familykey]);expirefamily.revoked=false;expirefamily.expires=1;expiredstore[familykey]=JSON.stringify(expirefamily);php.writeFile('/store.json',JSON.stringify(expiredstore));
 assert.equal((await request('token.php',{method:'POST',body:refreshBody.toString()})).httpStatusCode,400);
 const store=JSON.parse(php.readFileAsText('/store.json'));const key=Object.keys(store).find(k=>k.startsWith('client_')&&JSON.parse(store[k]).client_id===params.get('client_id'));
 const record=JSON.parse(store[key]);record.enabled=0;store[key]=JSON.stringify(record);php.writeFile('/store.json',JSON.stringify(store));
 const check=await php.run({code:`<?php require '/www/config.php';echo \\webservice_trueagent\\local\\oauth::access_allowed('${token.access_token}')?'ALLOWED':'REVOKED';`});assert.equal(check.text,'REVOKED');
 const admin=await request('clients.php',{user:1});assert(admin.text.includes('ChatGPT'));assert(admin.text.includes('Revoked'));assert(admin.text.includes('Enable OAuth discovery route'));
 const editResponse=await request('clients.php',{user:1,method:'POST',body:new URLSearchParams({action:'save',clientkey:key,clientname:'School ChatGPT',redirects:params.get('redirect_uri'),sesskey:'fixture-session'}).toString()});location(editResponse);
 assert.equal(JSON.parse(JSON.parse(php.readFileAsText('/store.json'))[key]).source,'manual');
 const studentAdmin=await request('clients.php',{user:3});assert(studentAdmin.httpStatusCode>=400);
 php.writeFile('/www/.htaccess','# Existing hosting rules\n');
 const repair=await request('clients.php',{user:1,method:'POST',body:new URLSearchParams({action:'repair',sesskey:'fixture-session'}).toString()});assert.equal(repair.httpStatusCode,200,repair.text);assert(repair.text.includes('MCP transport'));assert(php.readFileAsText('/www/.htaccess').includes('# Existing hosting rules'));assert.equal(JSON.parse(php.readFileAsText('/store.json')).webserviceprotocols,'rest,soap,trueagent');
 const route=await php.run({code: "<?php require '/www/config.php';echo \\webservice_trueagent\\local\\oauth::routes();"});assert(route.text.includes('^\\.well-known/oauth-authorization-server/webservice/trueagent$ /webservice/trueagent/metadata.php'));
 const dcrparams=new URLSearchParams(params);dcrparams.set('client_id',client.client_id);dcrparams.set('redirect_uri',input.redirect_uris[0]);
 const dynamic=await request('authorize.php',{query:'?'+dcrparams,user:3});assert(dynamic.text.includes('Fixture MCP'));
 dcrparams.set('redirect_uri','https://attacker.invalid/callback');const mismatch=await request('authorize.php',{query:'?'+dcrparams,user:3});assert(!mismatch.headers.location);
 console.log('PASS: actual Moodle parameter cleaning reproduces old S256 corruption; corrected S256 login/consent/callback/code exchange and malformed-grant JSON; discovery metadata, automatic ChatGPT CIMD, DCR, HTTPS validation, login return URL, consent/denial issuer, PKCE, one-use codes, per-user tokens, client revocation, admin edit/revoke display, non-admin management denial, discovery repair with preserved host rules, refresh rotation, 30-day absolute expiry, account/capability/service rechecks, wrong-client/audience rejection, refresh replay family revocation, exact callback rejection.');
}finally{await handler[Symbol.asyncDispose]();}
