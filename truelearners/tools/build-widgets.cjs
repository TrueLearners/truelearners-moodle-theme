// SPDX-License-Identifier: GPL-3.0-or-later
const esbuild = require('esbuild');
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '..');

const {outputFiles} = esbuild.buildSync({
    absWorkingDir: root,
    entryPoints: ['components/home-widgets.tsx'],
    bundle: true,
    external: ['react'],
    format: 'cjs',
    legalComments: 'inline',
    write: false,
    target: 'es2020',
});
const source = "define('theme_truelearners/home-widgets', ['theme_truelearners/runtime-lazy'], function(runtime) {\n" +
    "const module = {exports: {}};\nfunction require(name) { if (name === 'react') return runtime.React; throw Error(name); }\n" +
    outputFiles[0].text + "\nreturn {init: function() { module.exports.mount(runtime.ReactDOM); }};\n});\n";
new Function('define', source);
fs.writeFileSync(path.join(root, 'amd/build/home-widgets.min.js'), source);
