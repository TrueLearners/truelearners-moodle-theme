// Runs the actual upstream Moodle ZIP detector/validator against every deliverable.
import fs from 'node:fs';import {execFileSync} from 'node:child_process';
const fixture=fs.readFileSync('tests/mcp-plugin-install.mjs','utf8');const marker="try{\n const zip=await makeZip();";
let setup=fixture.slice(0,fixture.indexOf(marker));
if(!setup||!fixture.includes(marker))throw Error('Installer fixture boundary changed');
setup=setup.replace("'/www/local','/www/admin'","'/www/local','/www/theme','/www/mod','/www/webservice','/www/repository','/www/admin'")
 .replace("return ['local'=>'/www/local'];","return ['local'=>'/www/local','theme'=>'/www/theme','mod'=>'/www/mod','webservice'=>'/www/webservice','repository'=>'/www/repository'];")
 .replace("define('MOODLE_INTERNAL',true);","define('MATURITY_ALPHA',50);define('MATURITY_BETA',100);define('MATURITY_RC',150);define('MATURITY_STABLE',200);define('MOODLE_INTERNAL',true);");
setup+=String.raw`
php.writeFile('/plugin-install.php',php.readFileAsText('/plugin-install.php').replace('Native Moodle validation rejected the package. Use the Moodle installer for detailed diagnostics.','Native validator details: ' + "'.json_encode($messages).json_encode($info).'"));
try{
 const manifest=JSON.parse(fs.readFileSync(process.env.TL_PACKAGE_OUTPUT+'/sparks-manifest.json'));
 for(const item of manifest){
  const zip=fs.readFileSync(process.env.TL_PACKAGE_OUTPUT+'/'+item.file);
  const start=await call('trueagent_plugin_upload_start',{filename:item.file,bytes:zip.length,sha256:crypto.createHash('sha256').update(zip).digest('hex')});
  assert(start.upload_id,JSON.stringify(start));
  for(let offset=0;offset<zip.length;offset+=196608){const part=zip.subarray(offset,offset+196608);const sent=await call('trueagent_plugin_upload_chunk',{upload_id:start.upload_id,offset,base64:part.toString('base64')});assert.equal(sent.received_bytes,offset+part.length,JSON.stringify(sent));}
  const result=await call('trueagent_plugin_validate',{upload_id:start.upload_id});
  assert.equal(result.status,'validated',item.file+': '+JSON.stringify(result));assert.equal(result.validation.component,item.component);assert.equal(String(result.validation.version),item.version);
  console.log('PASS native Moodle ZIP validation '+item.component+' '+item.version);
  await run("unlink('/data/webservice_trueagent/uploads/"+start.upload_id+".json');unlink('/data/webservice_trueagent/uploads/"+start.upload_id+".zip');");
 }
}finally{php.exit();}
`;
const path=new URL('./package-native-run.mjs',import.meta.url);fs.writeFileSync(path,setup);
try{execFileSync(process.execPath,[path.pathname],{stdio:'inherit',env:process.env});}finally{fs.unlinkSync(path);}
