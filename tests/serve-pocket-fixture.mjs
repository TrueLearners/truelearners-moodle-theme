import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
const root=process.cwd();
const fixture={courseid:2,userid:42,name:'Fictional French',saved:Math.floor(Date.now()/1000),expires:Math.floor(Date.now()/1000)+604800,sections:[{name:'First words',items:[{name:'Bonjour',type:'page',online:'',text:'Bonjour means hello. This is fictional test material.',files:[]}]}]};
http.createServer((req,res)=>{
 const url=new URL(req.url,'http://localhost');
 if(url.pathname==='/local/tlpwa/export.php'&&req.method==='POST') {res.setHeader('Content-Type','application/json');res.end(JSON.stringify(fixture));return;}
 if(url.pathname==='/local/tlpwa/sw.php'){res.setHeader('Content-Type','text/javascript');res.setHeader('Service-Worker-Allowed','/');res.end("const BASE='',ENABLED=true;\n"+fs.readFileSync('plugins/local/tlpwa/assets/sw.js'));return;}
 let file=url.pathname.startsWith('/local/tlpwa/')?'plugins'+url.pathname:url.pathname;
 file=path.resolve(root,'.'+(file.startsWith('/')?file:'/'+file));
 if(!file.startsWith(root+'/')){res.writeHead(403);res.end();return;}
 try{let body=fs.readFileSync(file);if(file.endsWith('offline.php'))body=Buffer.from(body.toString().replace(/<\?(?:php|=)[\s\S]*?\?>/g,'').replace(/<base[^>]*>/,'<base href="/local/tlpwa/">'));
 const ext=path.extname(file);res.setHeader('Content-Type',({'.html':'text/html','.php':'text/html','.js':'text/javascript','.css':'text/css','.png':'image/png','.webp':'image/webp','.woff':'font/woff'})[ext]||'application/octet-stream');res.end(body);
 }catch{res.writeHead(404);res.end('Fixture not found');}
}).listen(8876,'127.0.0.1',()=>console.log('Pocket fixture http://127.0.0.1:8876/verification/pocket-login/pocket.html'));
