// SPDX-License-Identifier: GPL-3.0-or-later
define('theme_truelearners/editor-lazy', ['theme_truelearners/runtime-lazy'], function(runtime) {
    'use strict';
    const {React, ReactDOM} = runtime;
    const h = React.createElement;
    const blank = () => ({heading: '', text: '', link: '', label: ''});
    function Editor({input, initial, url}) {
        const [rows, set] = React.useState(initial);
        const [i, select] = React.useState(0);
        const page = rows[i];
        React.useLayoutEffect(() => {
            input.hidden = true;
            input.style.display = 'none';
            return () => {input.hidden = false; input.style.display = '';};
        }, []);
        const save = next => {
            input.value = JSON.stringify(next);
            input.dispatchEvent(new Event('change', {bubbles: true}));
            set(next);
        };
        const update = changes => save(rows.map((r,j) => i === j ? {...r, ...changes} : r));
        const change = (index, props) => update({blocks: page.blocks.map((b,j) => j === index ? {...b, ...props} : b)});
        const move = (from,to) => {
            if (from === to || to < 0 || to >= page.blocks.length) {return;}
            const blocks = page.blocks.slice();
            blocks.splice(to, 0, blocks.splice(from, 1)[0]);
            update({blocks});
        };
        const button = (label, onClick, disabled = false) => h('button', {type:'button', className:'btn btn-secondary mr-1 my-1',
            onClick, disabled}, label);
        const field = (label, value, fn, multi = false) => h('label', {className:'d-block mt-2'}, label,
            h(multi ? 'textarea' : 'input', {type:multi ? undefined : 'text',className:'form-control w-100', value, rows:multi ? 4 : undefined,
                onChange:e => fn(e.target.value)}));
        return h('div', {className:'card card-body mb-2', style:{maxWidth:'52rem'}},
            h('div', null, rows.length > 0 && h('select', {className:'form-control mb-2', 'aria-label':'Select page',
                value:i, onChange:e=>select(Number(e.target.value))}, rows.map((r,j)=>h('option',{key:j,value:j},r.title || 'Untitled'))),
                button('Add page', () => {
                    select(rows.length);
                    save([...rows,{title:'',slug:'',access:'draft',listed:false,blocks:[blank()]}]);
                }, rows.length >= 20)),
            page && h(React.Fragment,null,
                field('Page title',page.title,title=>update({title})),
                field('URL slug',page.slug,slug=>update({slug})),
                h('code',{style:{overflowWrap:'anywhere'}},url.replace(/example$/, encodeURIComponent(page.slug))),
                h('label',{className:'d-block mt-2'}, 'Visibility',
                    h('select',{className:'form-control',value:page.access,onChange:e=>update({access:e.target.value})},
                        h('option',{value:'draft'},'Draft'),h('option',{value:'members'},'Signed in'),h('option',{value:'public'},'Public'))),
                h('label',null,h('input',{type:'checkbox',checked:page.listed,onChange:e=>update({listed:e.target.checked})}),
                    ' List on homepage when public'),
                page.blocks.map((b,j)=>h('fieldset',{key:j,className:'border rounded p-3 my-2',
                    onDragOver:e=>e.preventDefault(),onDrop:e=>{
                        e.preventDefault();
                        const from=e.dataTransfer.getData('application/x-tl-section');
                        if (/^\d+$/.test(from) && Number(from)<page.blocks.length) {move(Number(from), j);}
                    }},
                    h('strong',{draggable:true,style:{cursor:'grab'},onDragStart:e=>e.dataTransfer.setData('application/x-tl-section',String(j))},
                        '⠿ Section '+(j+1)+' '),
                    button('Up',()=>move(j,j-1), j===0),button('Down',()=>move(j,j+1),j===page.blocks.length-1),
                    button('Remove',()=>{if(window.confirm('Remove this section?')) {update({blocks:page.blocks.filter((_,k)=>k!==j)});}}),
                    field('Heading',b.heading,heading=>change(j,{heading})),field('Text',b.text,text=>change(j,{text}),true),
                    field('Button label',b.label,label=>change(j,{label})),field('Link',b.link,link=>change(j,{link})))),
                button('Add section',()=>update({blocks:[...page.blocks,blank()]}),page.blocks.length>=20),
                h('details',{className:'my-3'},h('summary',null,'Preview content'),h('h2',null,page.title),
                    page.blocks.map((b,j)=>h('div',{key:j},h('h3',null,b.heading),h('p',{style:{whiteSpace:'pre-line'}},b.text),
                        b.link && h('strong',null,b.label+' ↗')))),
                button('Remove page',()=>{if(window.confirm('Remove this page when settings are saved?')){
                    select(0);save(rows.filter((_,j)=>i!==j));
                }})),
            h('small', null, 'Use Moodle’s Save changes button to publish your settings.'));
    }
    function init(id,url) {
        const input = document.getElementById(id);
        if (!input || input.disabled || input.readOnly || input.dataset.tl) {return;}
        let initial;
        try {initial = JSON.parse(input.value || '[]');} catch {return;}
        if (!Array.isArray(initial)) {return;}
        const root = document.createElement('div');
        input.before(root);
        input.dataset.tl = 'mounted';
        ReactDOM.createRoot(root).render(h(Editor,{input, initial, url}));
    }
    return {init};
});
