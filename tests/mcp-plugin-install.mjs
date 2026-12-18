import fs from 'node:fs';
import assert from 'node:assert/strict';
import crypto from 'node:crypto';
import {PHP} from '@php-wasm/universal';
import {loadNodeRuntime} from '@php-wasm/node';
const root=process.env.TL_SOURCE_ROOT||process.cwd();
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:1}}));
for(const d of ['/www','/www/lib','/www/local','/www/admin','/www/admin/tool','/www/admin/tool/installaddon','/www/admin/tool/installaddon/classes','/data'])php.mkdir(d);
for(const f of ['filelib','adminlib','upgradelib','environmentlib'])php.writeFile('/www/lib/'+f+'.php','<?php');
php.writeFile('/www/admin/tool/installaddon/classes/installer.php',fs.readFileSync(root+'/tests/fixtures/moodle405-installer.php'));
php.writeFile('/validator.php',fs.readFileSync(root+'/tests/fixtures/moodle405-validator.php'));
php.writeFile('/plugin-install.php',fs.readFileSync(root+'/plugins/webservice/trueagent/classes/local/plugin_install.php'));
php.writeFile('/attachment.php',fs.readFileSync(root+'/plugins/webservice/trueagent/classes/local/attachment_upload.php'));
php.writeFile('/task.php',fs.readFileSync(root+'/plugins/webservice/trueagent/classes/task/install_plugin.php'));
php.writeFile('/fixture.php',String.raw`<?php
namespace webservice_trueagent\local {
function gethostbynamel($host){return str_starts_with($host,'private.')?['127.0.0.1']:['93.184.216.34'];}
function curl_init($url){return (object)['url'=>$url,'options'=>[],'status'=>200];}
function curl_setopt_array($c,$opts){$c->options=$opts;file_put_contents('/curl-options.json',json_encode(['resolve'=>$opts[CURLOPT_RESOLVE],'verify'=>$opts[CURLOPT_SSL_VERIFYPEER],'follow'=>$opts[CURLOPT_FOLLOWLOCATION]]));return true;}
function curl_exec($c){
 $o=$c->options;$header=$o[CURLOPT_HEADERFUNCTION];$write=$o[CURLOPT_WRITEFUNCTION];
 if(str_contains($c->url,'expired')){$c->status=403;$header($c,"HTTP/1.1 403 Forbidden\r\n");return false;}
 if(str_contains($c->url,'redirect')){$c->status=302;$header($c,"HTTP/1.1 302 Found\r\n");return false;}
 $header($c,"HTTP/1.1 200 OK\r\n");
 if(str_contains($c->url,'oversized'))return $header($c,"Content-Length: 999999999\r\n")!==0;
 $bytes=file_get_contents('/attachment-body');return $write($c,$bytes)===strlen($bytes);
}
function curl_getinfo($c,$option){return $c->status;}function curl_close($c){}
}
namespace core\lock {class lock_config{static function get_lock_factory($s){return new self;}function get_lock($name,$t){return new class{function release(){}};}}}
namespace core\session {class manager{static function set_user($user){$GLOBALS['USER']=$user;}}}
namespace core\task {
class adhoc_task{private $data,$user;function set_custom_data($d){$this->data=$d;}function get_custom_data(){return $this->data;}function set_userid($id){$this->user=$id;}function get_userid(){return $this->user;}}
class manager{static function queue_adhoc_task($task,$check){file_put_contents('/queued.json',json_encode(['id'=>$task->get_custom_data()->uploadid,'userid'=>$task->get_userid()]));}}
}
namespace {
define('MOODLE_INTERNAL',true);define('CLI_SCRIPT',true);define('PARAM_PLUGIN',1);define('MUST_EXIST',1);define('ENV_SELECT_RELEASE',1);
$CFG=(object)['dirroot'=>'/www','libdir'=>'/www/lib','dataroot'=>'/data','version'=>2024100700,'branch'=>405,'release'=>'4.5'];
$USER=(object)['id'=>1];
class moodle_exception extends Exception{}class invalid_parameter_exception extends Exception{}class coding_exception extends Exception{}
class context_system{static function instance(){return new self;}}
class moodle_url{function __construct(private $url){}function out($e=true){return 'https://moodle.invalid'.$this->url;}}
function is_siteadmin($u=null){return (string)($u??$GLOBALS['USER'])->id==='1' && !file_exists('/demoted');}
function require_capability($c,$x){if(!is_siteadmin())throw new Exception('Admin required');}
function make_writable_directory($path){if(!is_dir($path))mkdir($path,0777,true);return $path;}
function make_request_directory(){return make_writable_directory('/temp/'.bin2hex(random_bytes(8)));}
function get_string($x,...$rest){return $x;}function get_string_manager(){return new class{function string_exists(...$a){return false;}};}function clean_param($x,$t){return preg_replace('/[^a-z0-9_]/','',$x);}
function get_config($p,$k){return false;}function moodle_needs_upgrading(){return false;}
function check_moodle_environment(...$a){return [true,[]];}function normalize_version($x){return $x;}
function upgrade_noncore($verbose){file_put_contents('/database-installed','2026121901');}
function admin_apply_default_settings(...$x){}function upgrade_themes(){}function upgrade_finished(){}function mtrace($x){}
class core_shutdown_manager{static function register_function($callback){}}
class core_component{static function normalize_component($c){return explode('_',$c,2);}static function get_plugin_types(){return ['local'=>'/www/local'];}static function reset(){}}
class core_plugin_manager{
 static function instance(){return new self;}static function reset_caches(){}
 function get_plugintype_root($t){return '/www/'.$t;}
 function get_plugin_info($c){return null;}
 function get_plugin_zip_root_dir($zip){$z=new ZipArchive;if($z->open($zip)!==true)return false;$name=explode('/',$z->getNameIndex(0))[0];$z->close();return $name;}
 function unzip_plugin_file($zip,$target,$name){$z=new ZipArchive;if($z->open($zip)!==true)return false;$out=[];for($i=0;$i<$z->numFiles;$i++)$out[$z->getNameIndex($i)]=true;$z->extractTo($target);$z->close();return $out;}
 function install_plugins($plugins,$confirmed,$silent){if(!$confirmed)throw new Exception('Expected confirmed');file_put_contents('/native-deployed','1');return true;}
 function all_plugins_ok($version,&$failed,$branch){return !file_exists('/bad-dependency');}
}
class NativeZipPacker{
 function list_files($path){$z=new ZipArchive;if($z->open($path)!==true)return false;$out=[];for($i=0;$i<$z->numFiles;$i++){$s=$z->statIndex($i);$out[]=(object)['pathname'=>$s['name'],'size'=>$s['size'],'is_directory'=>str_ends_with($s['name'],'/')];}$z->close();return $out;}
 function extract_to_pathname($zip,$target,$files){$z=new ZipArchive;if($z->open($zip)!==true)return false;$out=[];foreach($files as $name){$z->extractTo($target,[$name]);$out[$name]=true;}$z->close();return $out;}
}
function get_file_packer($type){return new NativeZipPacker;}
$DB=new class{function get_field($t,$f,$where){return file_exists('/database-installed')?file_get_contents('/database-installed'):false;}function get_record($t,$where,...$rest){return (object)['id'=>$where['id']];}};
require '/validator.php';require '/plugin-install.php';require '/task.php';require '/attachment.php';
}
`);
async function run(code){const r=await php.run({code:"<?php require '/fixture.php';"+code});assert.equal(r.exitCode,0,r.errors);assert.equal(r.errors,'');return r.text;}
async function call(name,args,user=1){const encoded=JSON.stringify(args).replaceAll('\\','\\\\').replaceAll("'","\\'");const out=await run(`$USER->id=${user};try{echo json_encode(\\webservice_trueagent\\local\\plugin_install::call('${name}',json_decode('${encoded}',true)));}catch(Throwable $e){echo json_encode(['error'=>$e->getMessage()]);}`);return JSON.parse(out);}
const makeZip=async(unsafe=false)=>{const str=await run(`$zip=new ZipArchive;$zip->open('/fixture.zip',ZipArchive::CREATE|ZipArchive::OVERWRITE);$zip->addEmptyDir('sample/lang/en');$zip->addFromString('sample/README.md','Fixture Moodle plugin');$zip->addFromString('sample/version.php',"<?php\\n\\$plugin->component = 'local_sample';\\n\\$plugin->version = 2026121901;\\n\\$plugin->requires = 2024100700;\\n");$zip->addFromString('sample/lang/en/local_sample.php',"<?php \\$string['pluginname']='Sample';");${unsafe?"$zip->addFromString('sample/../outside.php','bad');":''}$zip->close();echo base64_encode(file_get_contents('/fixture.zip'));`);return Buffer.from(str,'base64');};
async function stage(zip){const start=await call('trueagent_plugin_upload_start',{filename:'sample.zip',bytes:zip.length,sha256:crypto.createHash('sha256').update(zip).digest('hex')});assert(start.upload_id,JSON.stringify(start));const args={upload_id:start.upload_id,offset:0,base64:zip.toString('base64')};const sent=await call('trueagent_plugin_upload_chunk',args);assert.equal(sent.received_bytes,zip.length);assert.equal((await call('trueagent_plugin_upload_chunk',args)).received_bytes,zip.length);return start.upload_id;}
try{
 const zip=await makeZip();
 php.writeFile('/attachment-body',zip);
 const file={download_url:'https://files.oaiusercontent.com/fixture.zip?temporary=1',file_id:'file-fixture',file_name:'sample.zip',mime_type:'application/zip'};
 assert((await call('trueagent_plugin_upload_attachment',{file},2)).error);
 for(const url of ['http://files.oaiusercontent.com/fixture.zip','https://attacker.invalid/fixture.zip','https://private.oaiusercontent.com/fixture.zip','https://files.oaiusercontent.com:8443/fixture.zip','https://files.oaiusercontent.com/redirect','https://files.oaiusercontent.com/expired','https://files.oaiusercontent.com/oversized']){
  const before=await run("echo count(glob('/data/webservice_trueagent/uploads/*.json')?:[]);");
  const rejected=await call('trueagent_plugin_upload_attachment',{file:{...file,download_url:url}});assert(rejected.error,url+': '+JSON.stringify(rejected));assert.equal(await run("echo count(glob('/data/webservice_trueagent/uploads/*.json')?:[]);"),before);
 }
 const attached=await call('trueagent_plugin_upload_attachment',{file});assert.equal(attached.status,'validated',JSON.stringify(attached));assert.equal(attached.sha256,crypto.createHash('sha256').update(zip).digest('hex'));assert(attached.confirmation);assert(!php.fileExists('/queued.json'));
 const options=JSON.parse(php.readFileAsText('/curl-options.json'));assert.equal(options.verify,true);assert.equal(options.follow,false);assert.deepEqual(options.resolve,['files.oaiusercontent.com:443:93.184.216.34']);
 assert(!php.readFileAsText('/data/webservice_trueagent/uploads/'+attached.upload_id+'.json').includes('temporary=1'));

 assert((await call('trueagent_plugin_upload_start',{filename:'sample.zip',bytes:zip.length,sha256:'a'.repeat(64)},2)).error);
 const id=await stage(zip);
 assert((await call('trueagent_plugin_status',{upload_id:id},2)).error);
 const validation=await call('trueagent_plugin_validate',{upload_id:id});assert.equal(validation.status,'validated',JSON.stringify(validation));assert.equal(validation.validation.component,'local_sample');assert(validation.confirmation.includes(validation.sha256));
 assert((await call('trueagent_plugin_install_confirm',{upload_id:id,confirmation:'yes'})).error);
 const confirm=await call('trueagent_plugin_install_confirm',{upload_id:id,confirmation:validation.confirmation});assert.equal(confirm.status,'queued');assert.equal(JSON.parse(php.readFileAsText('/queued.json')).userid,1);
 assert.equal((await call('trueagent_plugin_install_confirm',{upload_id:id,confirmation:validation.confirmation})).status,'queued');
 const recordPath='/data/webservice_trueagent/uploads/'+id+'.json';
 const staged=JSON.parse(php.readFileAsText(recordPath));
 staged.userid=String(staged.userid);
 php.writeFile(recordPath,JSON.stringify(staged));
 const task=await run(`$task=new \\webservice_trueagent\\task\\install_plugin;$task->set_custom_data((object)['uploadid'=>'${id}']);$task->set_userid(1);$task->execute();echo json_encode(\\webservice_trueagent\\local\\plugin_install::public_status(\\webservice_trueagent\\local\\plugin_install::read('${id}')));`);
 assert.equal(JSON.parse(task).status,'installed',task);assert(php.fileExists('/native-deployed'));assert(php.fileExists('/database-installed'));
 const tampered=await stage(zip);const pre=await call('trueagent_plugin_validate',{upload_id:tampered});php.writeFile('/data/webservice_trueagent/uploads/'+tampered+'.zip','tampered');assert((await call('trueagent_plugin_install_confirm',{upload_id:tampered,confirmation:pre.confirmation})).error);
 await run(`$r=\\webservice_trueagent\\local\\plugin_install::read('${attached.upload_id}');$r->expires=1;\\webservice_trueagent\\local\\plugin_install::save($r);`);
 const unsafe=await stage(await makeZip(true));assert((await call('trueagent_plugin_validate',{upload_id:unsafe})).error);
 const demotedId=await stage(zip);const approved=await call('trueagent_plugin_validate',{upload_id:demotedId});await call('trueagent_plugin_install_confirm',{upload_id:demotedId,confirmation:approved.confirmation});php.writeFile('/demoted','1');
 const denied=await run(`$task=new \\webservice_trueagent\\task\\install_plugin;$task->set_custom_data((object)['uploadid'=>'${demotedId}']);$task->set_userid(1);$task->execute();echo \\webservice_trueagent\\local\\plugin_install::read('${demotedId}')->state;`);assert.equal(denied,'failed');
 await run("unlink('/demoted');");
 const blockedId=await stage(zip);const blocking=await call('trueagent_plugin_validate',{upload_id:blockedId});await call('trueagent_plugin_install_confirm',{upload_id:blockedId,confirmation:blocking.confirmation});php.writeFile('/bad-dependency','1');
 const blocked=await run(`$task=new \\webservice_trueagent\\task\\install_plugin;$task->set_custom_data((object)['uploadid'=>'${blockedId}']);$task->set_userid(1);$task->execute();echo \\webservice_trueagent\\local\\plugin_install::read('${blockedId}')->state;`);assert.equal(blocked,'upgrade_blocked');
 console.log('PASS: ChatGPT attachment import without client base64/hash, public pinned HTTPS and host allowlist checks, expired/redirect/oversize rejection and cleanup, real ZIP chunks/checksum and retries, owner/admin restrictions, actual Moodle 4.5 ZIP component detection and native validator, unsafe-path rejection, exact confirmation, queued job, mocked native deployment/database upgrade completion, actor demotion recheck.');
}finally{php.exit();}
