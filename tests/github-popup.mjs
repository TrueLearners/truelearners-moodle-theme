import fs from 'node:fs';import vm from 'node:vm';import assert from 'node:assert/strict';
const source=fs.readFileSync('plugins/repository/tlgithub/connect.js','utf8');
async function run({hidden=false,opener=true,fail=false}={}){
 const events={},docEvents={},timers=[],requests=[],refresh=[],status={textContent:''};
 const form={dataset:{interval:5},hidden:false,action:{toString:()=> '[object HTMLInputElement]'},getAttribute:()=>null,addEventListener:(n,f)=>events[n]=f,replaceWith(){}};
 const parent={closed:false,location:{origin:'https://moodle.example'},M:{core_filepicker:{active_filepicker:{active_repo:{id:7},list:a=>refresh.push(a)}}},focus(){}};
 const doc={readyState:'loading',hidden,getElementById:id=>id==='github-poll'?form:id==='github-status'?status:null,querySelector:()=>({value:'7'}),addEventListener:(n,f)=>docEvents[n]=f,createElement:()=>({})};
 const sandbox={document:doc,location:{origin:'https://moodle.example',pathname:'/repository/tlgithub/connect.php',href:'https://moodle.example/repository/tlgithub/connect.php'},console,AbortController,URLSearchParams,FormData:class{*[Symbol.iterator](){yield ['repo_id','7'];yield ['action','poll'];}},setTimeout:(f,ms)=>{timers.push({f,ms});return timers.length;},clearTimeout(){},addEventListener:(n,f)=>events[n]=f,fetch:async(url,options)=>{requests.push({url,body:String(options.body)});if(fail)throw Error('network');return{ok:true,redirected:false,json:async()=>({status:'connected',message:'Connected'})};},window:{opener:opener?parent:null,close(){sandbox.closed=true;}}};
 vm.runInNewContext(source,sandbox);assert.equal(timers.length,0,'must wait for DOM');docEvents.DOMContentLoaded();assert.equal(timers[0].ms,5000);await timers[0].f();return{sandbox,requests,refresh,status,form,timers};
}
const background=await run({hidden:true});assert.equal(background.requests[0].url,'https://moodle.example/repository/tlgithub/connect.php','hidden action input must not replace endpoint');assert.equal(background.requests.length,1,'hidden popup must still poll approval');assert.equal(background.refresh[0].repo_id,7);assert.equal(background.sandbox.closed,true);assert.match(background.requests[0].body,/ajax=1/);
const standalone=await run({opener:false});assert.match(standalone.status.textContent,/connected successfully/);assert.equal(standalone.form.hidden,true);assert.equal(standalone.sandbox.closed,undefined);
const retry=await run({fail:true});assert.match(retry.status.textContent,/Retrying/);assert.ok(retry.timers.some(t=>t.ms===10000));assert.equal(retry.form.hidden,false);
console.log('PASS device popup: DOM readiness, background polling, explicit repository refresh, standalone recovery, retry');
