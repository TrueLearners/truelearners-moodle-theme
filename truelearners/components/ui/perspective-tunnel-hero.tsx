// SPDX-License-Identifier: GPL-3.0-or-later
import React, { useEffect, useRef } from "react";

// The supplied Perspective Tunnel places each image on the golden-angle spiral.
const cards = Array.from({length: 7}, (_, i) => {
    const angle = i * 137.5 * Math.PI / 180;
    const radius = .36 + (i % 3) * .085;
    return {
        index: i, image: i % 3,
        x: Math.cos(angle) * radius * 100,
        y: Math.sin(angle) * (radius - .045) * 100,
        spin: (i % 2 ? 1 : -1) * (4 + i % 4 * 2),
    };
});
const clamp = (x: number) => Math.min(1, Math.max(0, x));

export default function PerspectiveTunnelHero({images}: {images: string[]}) {
    const stage = useRef<HTMLDivElement>(null);
    useEffect(() => {
        const element = stage.current;
        const runway = element?.parentElement;
        if (!element || !runway) return;
        const layers = [...element.querySelectorAll<HTMLElement>(".tl-ether-photo")];
        let frame = 0;
        const draw = () => {
            frame = 0;
            const range = Math.max(1, runway.offsetHeight - element.offsetHeight);
            const travel = clamp(-runway.getBoundingClientRect().top / range);
            element.style.setProperty("--travel", String(travel));
            layers.forEach((layer, i) => {
                const card = cards[i];
                const start = i * .086;
                const local = clamp((travel - start) / .54);
                const z = -740 + local * 1220 - i * 42;
                layer.style.transform = `translate3d(calc(-50% + ${card.x}vw),calc(-50% + ${card.y}vh),${z}px) rotate(${card.spin}deg)`;
                layer.style.opacity = String(clamp((1 - local) * 3) * clamp(.74 + local));
            });
        };
        const schedule = () => { if (!frame) frame = requestAnimationFrame(draw); };
        window.addEventListener("scroll", schedule, {passive: true});
        window.addEventListener("resize", schedule);
        const resize = new ResizeObserver(schedule);
        resize.observe(runway);
        draw();
        return () => {
            window.removeEventListener("scroll", schedule);
            window.removeEventListener("resize", schedule);
            resize.disconnect();
            cancelAnimationFrame(frame);
        };
    }, []);
    return <div ref={stage} className="tl-ether">
        <div className="tl-ether-depth" aria-hidden="true">
            {cards.map(card => <div className="tl-ether-photo" key={card.index}>
                <img src={images[card.image]} alt="" draggable={false} />
            </div>)}
        </div>
        <div className="tl-ether-title">
            <p>Free Tutoring for All</p>
            <strong>Curiosity<br />goes further.</strong>
            <span aria-hidden="true">Scroll to enter ↓</span>
        </div>
    </div>;
}
