// Reuse the native Moodle ZIP validator fixture and real upload/staging implementation.
import fs from 'node:fs';import {execFileSync} from 'node:child_process';
const source=fs.readFileSync('tests/mcp-plugin-install.mjs','utf8');
const boundary="try{\n const zip=await makeZip();";
if(!source.includes(boundary))throw Error('Installer fixture boundary changed');
let setup=source.slice(0,source.indexOf(boundary));
setup+=String.raw`
php.writeFile('/batch.php',fs.readFileSync(root+'/plugins/webservice/trueagent/classes/local/attachment_batch.php'));
php.writeFile('/fixture.php',php.readFileAsText('/fixture.php')+"namespace { require '/batch.php'; }");
php.writeFile('/fixture.php',php.readFileAsText('/fixture.php').replace("file_get_contents('/attachment-body')","file_get_contents(str_contains($c->url,'invalidzip')?'/attachment-invalid':(str_contains($c->url,'other')?'/attachment-other':'/attachment-body'))"));
try{
 const zip=await makeZip();php.writeFile('/attachment-body',zip);
 const file={download_url:'https://files.oaiusercontent.com/sample.zip',file_id:'file-one',file_name:'sample.zip'};
 const other=await run("$a=new ZipArchive;$a->open('/fixture.zip');$b=new ZipArchive;$b->open('/other.zip',ZipArchive::CREATE|ZipArchive::OVERWRITE);for($i=0;$i<$a->numFiles;$i++){$name=$a->getNameIndex($i);if(str_ends_with($name,'/'))$b->addEmptyDir(str_replace('sample','another',$name));else $b->addFromString(str_replace('sample','another',$name),str_replace('sample','another',$a->getFromIndex($i)));}$b->close();$a->close();echo base64_encode(file_get_contents('/other.zip'));" );
 php.writeFile('/attachment-other',Buffer.from(other,'base64'));
 const second={...file,download_url:'https://files.oaiusercontent.com/other.zip',file_id:'file-two',file_name:'other.zip'};
 assert((await call('trueagent_plugin_upload_attachments',{files:[file]},2)).error);
 assert((await call('trueagent_plugin_upload_attachments',{files:[]})).error);
 assert((await call('trueagent_plugin_upload_attachments',{files:Array(6).fill(file)})).error);
 const count=()=>run("echo count(glob('/data/webservice_trueagent/uploads/*.json')?:[]);");
 php.writeFile('/attachment-invalid','not a ZIP');
 for(const failure of ['expired','redirect','oversized','invalidzip']){
  const before=await count();const bad={...second,download_url:'https://files.oaiusercontent.com/'+failure};
  const r=await call('trueagent_plugin_upload_attachments',{files:[file,bad]});
  assert.equal(r.status,'aborted',JSON.stringify(r));assert.equal(r.failed_file_index,2);assert.equal(r.installation_queued,false);assert.equal(r.cleanup_complete,true);assert.equal(r.packages.length,0);assert.equal(await count(),before);assert(!php.fileExists('/queued.json'));assert(!JSON.stringify(r).includes('https://'));
 }
 const duplicate=await call('trueagent_plugin_upload_attachments',{files:[file,file]});assert.equal(duplicate.status,'aborted');assert.equal(duplicate.reason,'duplicate_component');assert.equal(await count(),'0');
 const valid=await call('trueagent_plugin_upload_attachments',{files:[file,second]});assert.equal(valid.status,'validated',JSON.stringify(valid));assert.equal(valid.packages.length,2);assert.deepEqual(valid.packages.map(p=>p.validation.component),['local_sample','local_another']);assert(valid.packages.every(p=>p.confirmation&&p.sha256));assert(!php.fileExists('/queued.json'));assert.equal(await count(),'2');
 const failedLater=await call('trueagent_plugin_upload_attachments',{files:[file,{...second,download_url:'https://files.oaiusercontent.com/expired'}]});assert.equal(failedLater.status,'aborted');assert.equal(await count(),'2');assert.equal((await call('trueagent_plugin_status',{upload_id:valid.packages[0].upload_id})).status,'validated');
 console.log('PASS multi-ZIP staging: native validation of two components, administrator-only access, count limits, failed/expired/redirected/oversize downloads abort and clean earlier files, duplicate-component rejection, per-package confirmations and no installation queued.');
}finally{php.exit();}
`;
const path=new URL('./mcp-batch-run.mjs',import.meta.url);fs.writeFileSync(path,setup);
try{execFileSync(process.execPath,[path.pathname],{stdio:'inherit'});}finally{fs.unlinkSync(path);}
