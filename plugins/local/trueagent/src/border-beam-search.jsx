// 21st Border Beam Search uses the border-beam package's line preset.
// https://21st.dev/@larsen66/components/border-beam-search
import React from 'react';
import {createRoot} from 'react-dom/client';
import {BorderBeam} from 'border-beam';

const dialog = document.getElementById('tl-agent');
const mount = dialog?.querySelector('[data-agent-beam-root]');
if (mount) {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const root = createRoot(mount);
    const draw = () => root.render(
        <BorderBeam size="line" colorVariant="gold" theme="light" duration={3.1}
            borderRadius={20} active={dialog.open && !reduced.matches} strength={.8}
            className="tl-agent-beam" aria-hidden="true"><span /></BorderBeam>
    );
    new MutationObserver(draw).observe(dialog,{attributes:true,attributeFilter:['open']});
    reduced.addEventListener('change',draw);
    draw();
}
