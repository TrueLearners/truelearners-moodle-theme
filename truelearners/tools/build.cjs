// Optional development rebuild. Run node tools/build.cjs from the theme directory.
const fs = require('node:fs');
const crypto = require('node:crypto');
const root = require('node:path').resolve(__dirname,'..')+'/';
const read = file => fs.readFileSync(root+file,'utf8');
const write = (file, data) => fs.writeFileSync(root+file,data);
const vendor = name => read('vendor/react/'+name+'.production.min.js');
const runtime = [
  "define('theme_truelearners/runtime-lazy', [], function() {",
  "  const React = {}, ReactDOM = {};",
  "  (function(exports,module,define){",vendor('react'),"  })(React,{exports:React});",
  "  (function(exports,module,define,require){",vendor('react-dom'),
  "  })(ReactDOM,{exports:ReactDOM},undefined, function(id){if (id==='react') return React; throw Error(id);});",
  "  return {React,ReactDOM};","});",""
].join('\n');
write('amd/src/runtime-lazy.js',runtime);
for(const n of ['public','runtime','editor']) {
  const src=read('amd/src/'+n+'-lazy.js');
  if(!src.includes("define('theme_truelearners/"+n+"-lazy'")) throw Error(n);
  new Function('define', src);
  // Keep source readable, also ship Moodle's expected production filenames.
  write('amd/build/'+n+'-lazy.min.js',src);
  console.log(n,crypto.createHash('sha256').update(src).digest('hex'));
}
// Bundle the independent MIT UI library for use with Moodle's single jQuery instance.
const bundle = read('assets/bootstrap/bootstrap.bundle.min.js').split('//# sourceMappingURL')[0];
const ui = "define('theme_truelearners/ui-lazy',['jquery'],function($){\n" +
    "if(!$.fn.dropdown){(function(exports,module,require,define){\n" + bundle +
    "\n})({}, {}, function(name){if(name==='jquery')return $; throw Error(name);}, undefined);}\n" +
    "return {init:function(){if($.fn.tooltip){$('body').tooltip({selector:'[data-toggle=\"tooltip\"]',container:'body',trigger:'hover focus'});}}};\n});\n";
new Function('define',ui);
write('amd/src/ui-lazy.js',ui);
write('amd/build/ui-lazy.min.js',ui);
