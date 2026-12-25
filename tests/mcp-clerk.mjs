import fs from 'node:fs';
import assert from 'node:assert/strict';
import {generateKeyPairSync,sign,createHash} from 'node:crypto';
import {php,handler,request,json,location} from './fixtures/mcp-runtime.mjs';
const issuer='https://identity.invalid';
const {publicKey,privateKey}=generateKeyPairSync('rsa',{modulusLength:2048});
const jwk={...publicKey.export({format:'jwk'}),kid:'fixture-rsa',alg:'RS256',use:'sig'};
const config=()=>JSON.parse(php.readFileAsText('/store.json'));
const session=()=>JSON.parse(php.readFileAsText('/session.json'));
const state={enabled:1,clerk_enabled:1,clerk_key:'pk_test_fixture',clerk_issuer:issuer};
state['clerk_jwks_'+createHash('sha256').update(issuer).digest('hex')]=JSON.stringify({keys:[jwk],checked:Math.floor(Date.now()/1000),expires:Math.floor(Date.now()/1000)+300});
php.writeFile('/store.json',JSON.stringify(state));
function jwt(changes={},header={}){const now=Math.floor(Date.now()/1000);const h=Buffer.from(JSON.stringify({alg:'RS256',kid:jwk.kid,...header})).toString('base64url');const c=Buffer.from(JSON.stringify({iss:issuer,sub:'user_clerk1',sid:'sess_fixture',iat:now,nbf:now-1,exp:now+60,azp:'https://moodle.invalid',...changes})).toString('base64url');return h+'.'+c+'.'+sign('RSA-SHA256',Buffer.from(h+'.'+c),privateKey).toString('base64url');}
async function verify(token,{user=0,nonce,sesskey='fixture-session'}={}){
 if(!nonce){const page=await request('clerk.php',{user});assert.equal(page.httpStatusCode,200,page.text);nonce=session().tlclerkchallenge.nonce;}
 return request('clerk/verify.php',{method:'POST',user,body:new URLSearchParams({token,nonce,sesskey}).toString()});
}
try{
 const good=jwt();
 // Unlinked Clerk users reach Moodle linking from the in-flow consent page.
 let consent=await request('consent.php',{query:'?client_id=fixture&state=preserve-me'});
 assert.equal(consent.httpStatusCode,200,consent.text);
 assert(consent.text.includes('data-consent="1"'));
 let inlineChallenge=session().tlclerkchallenge;
 assert.equal(typeof inlineChallenge.consent,'string');
 let first=await verify(good,{nonce:inlineChallenge.nonce});
 assert.equal(first.httpStatusCode,200,first.text);
 assert(json(first).url.endsWith('/clerk/link.php'));
 assert.equal(typeof session().tlclerkproof.consent,'string');

 for(const bad of [jwt({iss:'https://attacker.invalid'}),jwt({azp:'https://attacker.invalid'}),jwt({exp:1}),jwt({iat:Math.floor(Date.now()/1000)+120}),jwt({nbf:Math.floor(Date.now()/1000)+120}),jwt({sid:''}),jwt({sts:'pending'}),jwt({exp:Math.floor(Date.now()/1000)+3600}),jwt({}, {alg:'none'}),good.slice(0,-5)+'wrong']){const response=await verify(bad);assert.equal(response.httpStatusCode,400,'Rejected claims '+Buffer.from(bad.split('.')[1],'base64url').toString()+': '+response.text);}
 assert.equal((await verify(good,{nonce:'f'.repeat(64)})).httpStatusCode,400);
 assert.equal((await verify(good,{sesskey:'bad'})).httpStatusCode,400);
 let r=await verify(good);assert.equal(r.httpStatusCode,200,r.text);assert(json(r).url.endsWith('/clerk/link.php'));const nonce=session().tlclerkproof.nonce;
 assert(!php.readFileAsText('/session.json').includes(good));assert(!session().tlclerkchallenge);
 // Browser must authenticate the Moodle side; no email matching, role claims or account creation.
 assert.equal(location(await request('clerk/link.php')).pathname,'/login/index.php');
 r=await request('clerk/link.php',{user:2});assert(r.text.includes('Link these accounts'));assert(r.text.includes('user_clerk1'));fs.writeFileSync('/tmp/tl-clerk-link.html',r.text);
 assert((await request('clerk/link.php',{user:3})).httpStatusCode>=400);
 assert((await request('clerk/link.php',{user:2,method:'POST',body:'sesskey=fixture-session&nonce=wrong'})).httpStatusCode>=400);
 r=await request('clerk/link.php',{user:2,method:'POST',body:new URLSearchParams({sesskey:'fixture-session',nonce}).toString()});assert.equal(location(r).pathname,'/webservice/trueagent/account.php');
 assert.equal(JSON.parse(php.readFileAsText('/links.json'))[0].userid,2);assert(!session().tlclerkproof);
 assert((await request('clerk/link.php',{user:2,method:'POST',body:new URLSearchParams({sesskey:'fixture-session',nonce}).toString()})).httpStatusCode>=400);
 assert.equal((await verify(good,{user:3})).httpStatusCode,400); // Cannot switch a logged-in Moodle account.
 r=await verify(good);assert.equal(r.httpStatusCode,200,r.text);assert.equal(JSON.parse(php.readFileAsText('/logged-in.json')).id,2);
 const client='https://chatgpt.com/oauth/client.json', resource='https://moodle.invalid/webservice/trueagent/server.php',verifier='v'.repeat(64);
 const params=new URLSearchParams({client_id:client,redirect_uri:'https://chatgpt.com/connector_platform_oauth_redirect',code_challenge:createHash('sha256').update(verifier).digest('base64url'),code_challenge_method:'S256',resource,response_type:'code',scope:'moodle'});
 r=await request('authorize.php',{query:'?'+params});assert(r.text.includes('Continue with Clerk'));assert(r.text.includes('Continue with Moodle'));const requests=session().tlclerkrequests;const id=Object.keys(requests).at(-1);
 params.set('login','moodle');assert.equal(location(await request('authorize.php',{query:'?'+params})).pathname,'/login/index.php');params.delete('login');
 r=await request('clerk.php',{query:'?request='+id});const challenge=session().tlclerkchallenge.nonce;
 r=await verify(good,{nonce:challenge});assert.equal(r.httpStatusCode,200,r.text);assert(new URL(json(r).url).searchParams.get('via_clerk')===id);
 params.set('via_clerk',id);
 r=await request('authorize.php',{query:'?'+params,user:2,method:'POST',body:'sesskey=fixture-session&approve=1'});const code=location(r).searchParams.get('code');
 const body=new URLSearchParams({code,code_verifier:verifier,client_id:client,redirect_uri:params.get('redirect_uri'),resource,grant_type:'authorization_code'});
 const token=json(await request('token.php',{method:'POST',body:body.toString()}));assert(token.access_token);const familyid=token.refresh_token.split('.')[0];const family=JSON.parse(config()['family_'+familyid]);assert(family.clerklink);assert(family.created);
 r=await request('account.php',{user:2});assert(r.text.includes('Clerk-linked Moodle'));assert(r.text.includes('Active'));assert(!r.text.includes(token.refresh_token));fs.writeFileSync('/tmp/tl-clerk-account.html',r.text);
 r=await request('account.php',{user:3});assert(!r.text.includes('Clerk-linked Moodle'));assert(!r.text.includes('user_clerk1'));
 assert((await request('account.php',{user:3,method:'POST',body:'sesskey=fixture-session&family='+familyid})).httpStatusCode>=400);
 const check=async()=>{const x=await php.run({code:`<?php require '/www/config.php';echo \\webservice_trueagent\\local\\oauth::access_allowed('${token.access_token}')?'YES':'NO';`});assert.equal(x.errors,'');return x.text;};
 assert.equal(await check(),'YES');
 assert((await request('clerk/unlink.php',{user:2})).httpStatusCode>=400);
 r=await request('clerk/unlink.php',{user:2,method:'POST',body:'sesskey=fixture-session&confirm=1'});location(r);assert.equal(await check(),'NO');
 const refresh=new URLSearchParams({grant_type:'refresh_token',refresh_token:token.refresh_token,client_id:client,resource});assert.equal((await request('token.php',{method:'POST',body:refresh.toString()})).httpStatusCode,400);
 // Explicit re-link of the same identities rotates the generation; revoked grants never revive.
 await verify(good,{user:2});const relink=session().tlclerkproof.nonce;
 location(await request('clerk/link.php',{user:2,method:'POST',body:new URLSearchParams({sesskey:'fixture-session',nonce:relink}).toString()}));assert.equal(await check(),'NO');
 // One-to-one uniqueness: an existing Moodle account cannot be silently replaced by another Clerk identity.
 await verify(jwt({sub:'user_another'}),{user:2});const replacement=session().tlclerkproof.nonce;
 assert((await request('clerk/link.php',{user:2,method:'POST',body:new URLSearchParams({sesskey:'fixture-session',nonce:replacement}).toString()})).httpStatusCode>=400);
 assert.equal(JSON.parse(php.readFileAsText('/links.json'))[0].clerkid,'user_clerk1');
 // A first-time agent connection links the two accounts before Clerk consent.
 let inlinePage=await request('consent.php',{query:'?client_id=fixture&state=inline-state'});
 assert.equal(inlinePage.httpStatusCode,200,inlinePage.text);
 const inlineNonce=session().tlclerkchallenge.nonce;
 const inlineVerify=await verify(jwt({sub:'user_inline'}),{nonce:inlineNonce});
 assert.equal(inlineVerify.httpStatusCode,200,inlineVerify.text);
 assert(session().tlclerkproof.consent.includes('inline-state'));
 await request('clerk/link.php',{user:4});
 const inlineProof=session().tlclerkproof.nonce;
 const inlineReturn=location(await request('clerk/link.php',{user:4,method:'POST',body:new URLSearchParams({sesskey:'fixture-session',nonce:inlineProof}).toString()}));
 assert.equal(inlineReturn.pathname,'/webservice/trueagent/consent.php');
 assert.equal(inlineReturn.searchParams.get('state'),'inline-state');
 assert.equal(JSON.parse(php.readFileAsText('/member.json')).userid,4);
 // The returning Clerk account can consent without changing a different active Moodle browser account.
 await request('consent.php',{query:'?client_id=fixture&state=returning',user:3});
 const returning=await verify(jwt({sub:'user_inline'}),{nonce:session().tlclerkchallenge.nonce,user:3});
 assert.equal(json(returning).linked,true);
 console.log('PASS: actual PHP JWT RS256 verification; tampered signature, issuer, azp, exp, iat, nbf, inactive sessions and excessive lifetime rejection; CSRF and single-use nonce; both-identity explicit linking; no email/role matching; cross-account/replay denial; linked sign-in; native Moodle fallback; Clerk-bound OAuth issuance; own-only connection view; unlink immediately blocks access/refresh and re-link cannot revive them; unique account mapping.');
}finally{await handler[Symbol.asyncDispose]();}
