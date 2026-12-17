// SPDX-License-Identifier: GPL-3.0-or-later
import React from "react";
import type * as DOM from "react-dom/client";
import ComparisonCard from "./ui/card-21";
import PerspectiveTunnelHero from "./ui/perspective-tunnel-hero";

export function mount(dom: typeof DOM) {
    const host = document.querySelector<HTMLElement>("[data-tl-tunnel]");
    if (host?.dataset.reading && host.dataset.greenhouse && host.dataset.stars && document.body.classList.contains("tl-motion")) {
        dom.createRoot(host).render(<PerspectiveTunnelHero images={[host.dataset.reading, host.dataset.greenhouse, host.dataset.stars]} />);
    }
    const comparison = document.querySelector<HTMLElement>("[data-tl-compare]");
    if (comparison) {
        dom.createRoot(comparison).render(<ComparisonCard courses={comparison.dataset.courses || "#tl-start"} />);
    }
}
