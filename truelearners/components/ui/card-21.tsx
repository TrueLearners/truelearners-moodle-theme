// Carousel geometry adapted from Nexus UI Labs Circular Carousel (MIT).
// See assets/nexus-ui-LICENSE.txt.
import React, { useRef, useState } from "react";
import { ArrowLeft, ArrowRight, BookOpen, Compass, MessagesSquare, Pencil } from "lucide-react";

const slides = [
    {title:"Live tutoring", text:"Bring a question to a high school tutor and work through examples together.", Icon:MessagesSquare},
    {title:"Course practice", text:"Revisit lesson materials and continue from your course’s learning trail.", Icon:BookOpen},
    {title:"Review between sessions", text:"Try a problem on your own, then bring the part that stumped you to your next session.", Icon:Pencil},
    {title:"Find your next subject", text:"Explore the course catalog to see what TrueLearners is teaching.", Icon:Compass},
];

const wrap = (offset: number, count: number) => {
    const half = count / 2;
    return (((offset + half) % count + count) % count) - half;
};

export default function ComparisonCard({courses}: {courses: string}) {
    const [active, setActive] = useState(0);
    const pointer = useRef<number | null>(null);
    const move = (step: number) => setActive(i => (i + step + slides.length) % slides.length);
    return <section className="tl-warp" aria-roledescription="carousel" aria-label="Ways to learn"
        onKeyDown={e => {
            if (e.key === "ArrowLeft" || e.key === "ArrowRight") {
                e.preventDefault();
                move(e.key === "ArrowRight" ? 1 : -1);
            }
        }}>
        <div className="tl-warp-stage" onPointerDown={e => {pointer.current = e.clientX;}}
            onPointerCancel={() => {pointer.current = null;}}
            onPointerUp={e => {
                if (pointer.current !== null && Math.abs(e.clientX - pointer.current) > 45) {
                    move(e.clientX < pointer.current ? 1 : -1);
                }
                pointer.current = null;
            }}>
            {slides.map(({title,text,Icon}, i) => {
                const offset = wrap(i - active, slides.length);
                const theta = offset * 27;
                const radians = theta * Math.PI / 180;
                const x = 300 * Math.sin(radians);
                const y = 300 * (1 - Math.cos(radians));
                return <article key={title} className="tl-warp-sheet" data-offset={offset}
                    aria-hidden={offset !== 0} style={{
                        "--arc-x": x, "--arc-y": y + "px", "--tilt": theta + "deg",
                        "--card-scale": 1 - Math.min(2.5, Math.abs(offset)) * .07,
                    } as React.CSSProperties}>
                    <Icon size={34} aria-hidden="true" /><h3>{title}</h3><p>{text}</p>
                </article>;
            })}
        </div>
        <div className="tl-warp-nav">
            <button type="button" onClick={() => move(-1)} aria-label="Previous slide"><ArrowLeft aria-hidden="true" /></button>
            <span aria-live="polite">{active + 1} / {slides.length} · {slides[active].title}</span>
            <button type="button" onClick={() => move(1)} aria-label="Next slide"><ArrowRight aria-hidden="true" /></button>
        </div>
        <a className="tl-warp-link" href={courses}>Browse courses ↗</a>
    </section>;
}
