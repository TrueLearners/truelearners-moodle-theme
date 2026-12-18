import fs from 'node:fs';
import assert from 'node:assert/strict';
import {Client} from '@modelcontextprotocol/sdk/client/index.js';
import {StreamableHTTPClientTransport} from '@modelcontextprotocol/sdk/client/streamableHttp.js';
import {PHP,PHPRequestHandler} from '@php-wasm/universal';
import {loadNodeRuntime} from '@php-wasm/node';
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:1}}));
for(const d of ['/www','/www/webservice','/www/webservice/trueagent','/www/webservice/trueagent/classes','/www/webservice/trueagent/classes/local']) php.mkdir(d);
for(const p of ['server.php','metadata.php','classes/local/oauth.php','classes/local/clerk_identity.php','classes/local/mcp_server.php','classes/local/plugin_install.php']) php.writeFile('/www/webservice/trueagent/'+p,fs.readFileSync('plugins/webservice/trueagent/'+p));
php.writeFile('/www/config.php',fs.readFileSync((process.env.TL_SOURCE_ROOT || process.cwd())+'/tests/mcp-native-fixture.php'));
php.writeFile('/www/webservice/lib.php','<?php');
const web=new PHPRequestHandler({php,documentRoot:'/www',absoluteUrl:'https://moodle.invalid',cookieStore:false});
const send=(method,params={},headers={},http='POST',notify=false,body=null)=>web.request({url:'/webservice/trueagent/server.php',method:http,
 headers:{'Content-Type':'application/json',Authorization:'Bearer FixtureValidToken99',...headers},
 body:new TextEncoder().encode(body??JSON.stringify({jsonrpc:'2.0',...(notify?{}:{id:5}),method,params}))});
const json=async (...a)=>(await send(...a)).json;
try {
 assert.equal((await json('initialize',{protocolVersion:'2025-06-18'})).result.protocolVersion,'2025-06-18');
 assert.equal((await send('notifications/initialized',{},{},'POST',true)).httpStatusCode,202);
 assert.equal((await send('ping',{},{},'GET')).httpStatusCode,405);
 assert.equal((await send('ping',{},{'X-Fixture-Disabled':'1'})).httpStatusCode,404);
 assert.equal((await send('tools/list',{},{Authorization:'Bearer FixtureOtherService'})).httpStatusCode,401);
 assert.equal((await send('tools/list',{},{Authorization:''})).httpStatusCode,401);
 for(const member of ['no','expired','ip']) assert.equal((await send('tools/list',{},{'X-Fixture-Member':member})).httpStatusCode,401);
 assert.equal((await send('tools/list',{},{'X-Fixture-Capability':'absent'})).httpStatusCode,401);
 assert.equal((await send('tools/list',{},{Origin:'https://other.invalid'})).httpStatusCode,403);
 assert.equal((await send('tools/list',{},{'MCP-Protocol-Version':'unknown'})).httpStatusCode,400);
 assert.equal((await json('ping',{},{},'POST',false,'{')).error.code,-32700);
 assert.equal((await json('tools/call',{name:'trueagent_plugin_upload_start',arguments:{}})).result.isError,true);
 const administrator=await json('tools/list',{},{'X-Fixture-Admin':'1'});assert(administrator.result.tools.some(t=>t.name==='trueagent_plugin_install_confirm'));
 const attachmentTool=administrator.result.tools.find(t=>t.name==='trueagent_plugin_upload_attachment');assert.deepEqual(attachmentTool._meta['openai/fileParams'],['file']);assert.deepEqual(Object.keys(attachmentTool.inputSchema.properties.file.properties).sort(),['download_url','file_id','file_name','mime_type']);assert.deepEqual(attachmentTool.inputSchema.properties.file.required,['download_url','file_id']);
 const upgrading=await json('tools/list',{},{'X-Fixture-Admin':'1','X-Fixture-Upgrade':'1'});assert.deepEqual(upgrading.result.tools.map(t=>t.name),['trueagent_plugin_status']);
 assert.equal((await json('tools/call',{name:'core_course_create_courses',arguments:{}},{'X-Fixture-Upgrade':'1'})).error.code,-32000);
 const {tools}= (await json('tools/list')).result;
 assert.equal(tools.length,1);
 assert.equal(tools[0].inputSchema.properties.courses.items.properties.categoryid.type,'integer');
 const good=await json('tools/call',{name:'core_course_create_courses',arguments:{courses:[{fullname:'Sample',categoryid:3}]}});
 assert.equal(JSON.parse(good.result.content[0].text)[0].fullname,'Sample');
 assert.equal((await json('tools/call',{name:'core_user_delete_users'})).error.code,-32602);
 assert.equal((await json('tools/call',{name:'core_course_create_courses',arguments:{courses:[{categoryid:'bad'}]}})).result.isError,true);
 let queue=Promise.resolve();
 const client=new Client({name:'fixture-client',version:'1.0.0'});
 const transport=new StreamableHTTPClientTransport(new URL('https://moodle.invalid/webservice/trueagent/server.php'),{
  requestInit:{headers:{Authorization:'Bearer FixtureValidToken99'}},
  fetch:(url,init={})=>{ const responsePromise=queue.then(async()=>{
   const response=await web.request({url:String(url),method:init.method||'GET',headers:Object.fromEntries(new Headers(init.headers)),
    ...(init.body ? {body:new TextEncoder().encode(init.body)} : {})});
   if(response.httpStatusCode>=400) console.log("sdk error",init.method,init.body,response.httpStatusCode,response.text,response.errors);
   const headers=new Headers();
   for(const [name, values] of Object.entries(response.headers)) for (const v of Array.isArray(values)?values:[values]) headers.append(name,v);
   return new Response([202,204,304].includes(response.httpStatusCode)?null:response.bytes,{status:response.httpStatusCode,headers});
  });queue=responsePromise.catch(()=>{});return responsePromise;}
 });
 await client.connect(transport);
 assert.equal((await client.listTools()).tools[0].name,'core_course_create_courses');
 const called=await client.callTool({name:'core_course_create_courses',arguments:{courses:[{categoryid:4,fullname:'MCP SDK'}]}});
 assert.equal(JSON.parse(called.content[0].text)[0].fullname,'MCP SDK');
 await client.close();
 php.mkdir('/www/jwt');
 for(const f of fs.readdirSync('tests/fixtures/php-jwt').filter(f=>f.endsWith('.php')))php.writeFile('/www/jwt/'+f,fs.readFileSync('tests/fixtures/php-jwt/'+f));
 const {generateKeyPairSync,sign}=await import('node:crypto');
 const {publicKey,privateKey}=generateKeyPairSync('rsa',{modulusLength:2048});
 const now=Math.floor(Date.now()/1000);
 php.writeFile('/keys',JSON.stringify({keys:[{...publicKey.export({format:'jwk'}),kid:'key',alg:'RS256'}],expires:now+300}));
 const resource='https://moodle.invalid/webservice/trueagent/server.php';
 const issuer='https://issuer.invalid';
 const meta=await web.request({url:'/webservice/trueagent/metadata.php?resource=1'});
 assert.equal(meta.json.resource,resource);assert.deepEqual(meta.json.authorization_servers,[issuer]);
 function bearer(changes={},typ='at+jwt'){
  const msg=[{alg:'RS256',kid:'key',typ},{iss:issuer,sub:'user_verified',exp:now+100,aud:[resource],...changes}].map(x=>Buffer.from(JSON.stringify(x)).toString('base64url')).join('.');
  return 'Bearer '+msg+'.'+sign('RSA-SHA256',Buffer.from(msg),privateKey).toString('base64url');
 }
 const Authorization=bearer();
 for(const auth of ['', 'Bearer FixtureValidToken99',bearer({exp:1}),bearer({iss:'https://other.invalid'}),bearer({aud:resource+'/other'}),bearer({aud:null}),bearer({sid:'session'},'JWT'),bearer({sub:'user_unknown',role:'admin'}),Authorization.slice(0,-9)+'bad']){
  const res=await send('ping',{},{Authorization:auth});assert.equal(res.httpStatusCode,401,res.text);assert.match(JSON.stringify(res.headers),/well-known.*oauth-protected-resource.*server.php/);
 }
 for(const headers of [{'X-Fixture-Member':'no'},{'X-Fixture-Member':'expired'},{'X-Fixture-Member':'ip'},{'X-Fixture-Capability':'absent'}])assert.equal((await send('ping',{},{Authorization,...headers})).httpStatusCode,401);
 for(let i=0;i<3;i++){
  const result=await send('tools/call',{name:'core_course_create_courses',arguments:{courses:[{categoryid:4,fullname:'Linked'}]}},{Authorization});
  assert.equal(JSON.parse(result.json.result.content[0].text)[0].fullname,'Linked',result.text);
 }
 console.log('PASS Clerk JWT, discovery, role and membership denial, repeated linked tool calls');
 console.log('Official MCP SDK connected, listed and invoked a tool.');
 console.log('PHP HTTP fixture passed: initialize, notification, listing, nested schema, execution, auth, restrictions, HTTP validation.');
}finally{await web[Symbol.asyncDispose]();}
