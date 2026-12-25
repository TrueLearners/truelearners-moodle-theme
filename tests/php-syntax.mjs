import fs from 'node:fs';import {PHP} from '@php-wasm/universal';import {loadNodeRuntime} from '@php-wasm/node';
const php=new PHP(await loadNodeRuntime('8.3',{emscriptenOptions:{processId:12}}));let count=0;
function files(dir){return fs.readdirSync(dir,{withFileTypes:true}).flatMap(e=>e.isDirectory()?(['node_modules','.git'].includes(e.name)?[]:files(dir+'/'+e.name)):e.name.endsWith('.php')?[dir+'/'+e.name]:[]);}
try{for(const file of [...files('plugins'),...files('truelearners')]){php.writeFile('/source.php',fs.readFileSync(file));const r=await php.run({code:"<?php token_get_all(file_get_contents('/source.php'), TOKEN_PARSE);"});if(r.errors||r.exitCode)throw new Error(file+': '+r.errors);count++;}console.log('PASS PHP 8.3 syntax for '+count+' source files');}finally{php.exit();}
