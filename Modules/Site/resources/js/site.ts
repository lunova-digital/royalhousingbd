import "./share";

// Shared behaviour for every server-rendered public page: mobile nav,
// click-to-load YouTube embeds, listing galleries, the lightbox, the gallery
// page filter, and the contact form that composes a WhatsApp message.

// Mobile navigation
const toggle = document.querySelector<HTMLButtonElement>("[data-nav-toggle]");
const menu = document.querySelector<HTMLElement>("[data-nav-menu]");
if (toggle && menu) {
    toggle.addEventListener("click", () => {
        menu.hidden = !menu.hidden;
        toggle.setAttribute("aria-expanded", String(!menu.hidden));
    });
}

// YouTube: the thumbnail is a button; the iframe only loads on click (NFR-002).
for (const button of document.querySelectorAll<HTMLButtonElement>(
    "[data-youtube]",
)) {
    button.addEventListener("click", () => {
        const id = button.dataset.youtube;
        if (!id) return;
        const frame = document.createElement("iframe");
        frame.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}?autoplay=1&rel=0&playsinline=1`;
        frame.title = button.getAttribute("aria-label") ?? "";
        frame.allow =
            "accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share";
        frame.allowFullscreen = true;
        frame.className = "aspect-video w-full rounded-2xl";
        button.replaceWith(frame);
    });
}

// Listing gallery: a swipeable scroll-snap strip; thumbnails and arrows move it, a counter follows it.
for (const gallery of document.querySelectorAll<HTMLElement>(
    "[data-gallery]",
)) {
    const slides = gallery.querySelector<HTMLElement>("[data-slides]");
    if (!slides) continue;
    const count = slides.children.length;
    const counter = gallery.querySelector<HTMLElement>(
        "[data-gallery-counter]",
    );
    const thumbs = Array.from(
        gallery.querySelectorAll<HTMLButtonElement>("[data-gallery-thumb]"),
    );
    const index = () =>
        Math.round(slides.scrollLeft / Math.max(1, slides.clientWidth));
    const go = (i: number) =>
        slides.scrollTo({
            left: Math.max(0, Math.min(count - 1, i)) * slides.clientWidth,
            behavior: "smooth",
        });
    const sync = () => {
        const i = index();
        if (counter) counter.textContent = digits(`${i + 1} / ${count}`);
        thumbs.forEach((t, n) => {
            t.classList.toggle("border-action", n === i);
            t.classList.toggle("border-transparent", n !== i);
        });
    };
    slides.addEventListener("scroll", () => requestAnimationFrame(sync), {
        passive: true,
    });
    thumbs.forEach((t, n) => t.addEventListener("click", () => go(n)));
    gallery
        .querySelector("[data-gallery-prev]")
        ?.addEventListener("click", () => go(index() - 1));
    gallery
        .querySelector("[data-gallery-next]")
        ?.addEventListener("click", () => go(index() + 1));
    sync();
}

function digits(text: string): string {
    return document.documentElement.lang === "bn"
        ? text.replace(/\d/g, (d) => "০১২৩৪৫৬৭৮৯"[Number(d)]!)
        : text;
}

// Lightbox: anything with data-lightbox-src opens full size. Items inside one [data-lightbox-group] (or the whole
// page, if ungrouped) can be paged through with the arrows, the keyboard or a swipe; Esc, the backdrop or ✕ close it.
const lightbox = document.querySelector<HTMLElement>("[data-lightbox]");
const lightboxImg = lightbox?.querySelector<HTMLImageElement>(
    "[data-lightbox-img]",
);
if (lightbox && lightboxImg) {
    const counter = lightbox.querySelector<HTMLElement>(
        "[data-lightbox-counter]",
    );
    const caption = lightbox.querySelector<HTMLElement>(
        "[data-lightbox-caption]",
    );
    let items: HTMLElement[] = [];
    let at = 0;
    let startX = 0;
    const visible = (el: HTMLElement) => !el.closest("[hidden]");
    const show = (i: number) => {
        at = (i + items.length) % items.length;
        const el = items[at]!;
        lightboxImg.src = el.dataset.lightboxSrc ?? "";
        if (caption) caption.textContent = el.dataset.lightboxCaption ?? "";
        if (counter)
            counter.textContent =
                items.length > 1 ? digits(`${at + 1} / ${items.length}`) : "";
        for (const nav of lightbox.querySelectorAll<HTMLElement>(
            "[data-lightbox-prev], [data-lightbox-next]",
        ))
            nav.hidden = items.length < 2;
    };
    const close = () => {
        lightbox.hidden = true;
        lightboxImg.src = "";
        document.body.style.overflow = "";
    };
    document.addEventListener("click", (event) => {
        const target = (event.target as HTMLElement).closest<HTMLElement>(
            "[data-lightbox-src]",
        );
        if (!target) return;
        event.preventDefault();
        const scope =
            target.closest<HTMLElement>(
                "[data-lightbox-group], [data-gallery]",
            ) ?? document.body;
        items = Array.from(
            scope.querySelectorAll<HTMLElement>("[data-lightbox-src]"),
        ).filter((el) => visible(el) && el.dataset.lightboxSrc);
        const i = items.indexOf(target);
        if (i < 0) items = [target];
        lightbox.hidden = false;
        document.body.style.overflow = "hidden";
        show(Math.max(0, i));
    });
    lightbox.addEventListener("click", (event) => {
        const el = event.target as HTMLElement;
        if (el === lightbox || el.closest("[data-lightbox-close]")) close();
        else if (el.closest("[data-lightbox-prev]")) show(at - 1);
        else if (el.closest("[data-lightbox-next]")) show(at + 1);
    });
    lightbox.addEventListener(
        "pointerdown",
        (event) => (startX = event.clientX),
    );
    lightbox.addEventListener("pointerup", (event) => {
        const dx = event.clientX - startX;
        if (Math.abs(dx) > 50 && items.length > 1) show(at + (dx < 0 ? 1 : -1));
    });
    document.addEventListener("keydown", (event) => {
        if (lightbox.hidden) return;
        if (event.key === "Escape") close();
        else if (event.key === "ArrowRight") show(at + 1);
        else if (event.key === "ArrowLeft") show(at - 1);
    });
}

// Gallery page filter chips.
const filters = document.querySelectorAll<HTMLButtonElement>(
    "[data-gallery-filter]",
);
if (filters.length) {
    const items = document.querySelectorAll<HTMLElement>("[data-gallery-item]");
    const empty = document.querySelector<HTMLElement>("[data-gallery-empty]");
    for (const button of filters) {
        button.addEventListener("click", () => {
            const key = button.dataset.galleryFilter ?? "all";
            let shown = 0;
            for (const item of items) {
                const visible =
                    key === "all" || item.dataset.galleryItem === key;
                item.hidden = !visible;
                if (visible) shown++;
            }
            if (empty) empty.hidden = shown > 0;
            for (const other of filters)
                other.toggleAttribute("data-active", other === button);
        });
    }
}

// Listing filters: a ticked feature applies at once; the search box still needs Apply.
for (const box of document.querySelectorAll<HTMLInputElement>(
    "[data-filter-form] [data-autosubmit]",
)) {
    box.addEventListener("change", () => box.form?.requestSubmit());
}

// Listing page tabs (description / amenities / map / video).
for (const tabs of document.querySelectorAll<HTMLElement>("[data-tabs]")) {
    const buttons = tabs.querySelectorAll<HTMLButtonElement>("[data-tab]");
    const panels = tabs.querySelectorAll<HTMLElement>("[data-tab-panel]");
    for (const button of buttons) {
        button.addEventListener("click", () => {
            const key = button.dataset.tab;
            for (const other of buttons) {
                const active = other === button;
                other.setAttribute("aria-selected", String(active));
                other.classList.toggle("border-action", active);
                other.classList.toggle("text-fg", active);
                other.classList.toggle("border-transparent", !active);
                other.classList.toggle("text-muted-fg", !active);
            }
            for (const panel of panels)
                panel.hidden = panel.dataset.tabPanel !== key;
        });
    }
}

// Contact form → WhatsApp (SRS: no enquiry storage; all contact is WhatsApp).
// The page passes the field labels (data-whatsapp-labels) in the visitor's language.
const form = document.querySelector<HTMLFormElement>("[data-whatsapp-form]");
if (form) {
    const labels = {
        subject: "Subject",
        name: "Name",
        phone: "Phone",
        email: "Email",
        ...parseLabels(form.dataset.whatsappLabels),
    };
    form.addEventListener("submit", (event) => {
        event.preventDefault();
        const data = new FormData(form);
        const lines = [
            `${labels.subject}: ${data.get("subject")}`,
            `${labels.name}: ${data.get("name")}`,
            data.get("phone") ? `${labels.phone}: ${data.get("phone")}` : "",
            data.get("email") ? `${labels.email}: ${data.get("email")}` : "",
            "",
            String(data.get("message") ?? ""),
        ].filter((line, i) => line !== "" || i === 4);
        const number = (form.dataset.whatsappNumber ?? "").replace(/\D+/g, "");
        const url = number
            ? `https://wa.me/${number}?text=${encodeURIComponent(lines.join("\n"))}`
            : `mailto:?subject=${encodeURIComponent(String(data.get("subject")))}&body=${encodeURIComponent(lines.join("\n"))}`;
        window.open(url, "_blank", "noopener");
    });
}

function parseLabels(
    json: string | undefined,
): Partial<Record<"subject" | "name" | "phone" | "email", string>> {
    try {
        return json
            ? (JSON.parse(json) as Partial<
                  Record<"subject" | "name" | "phone" | "email", string>
              >)
            : {};
    } catch {
        return {};
    }
}

// ---- Public chrome ----

// Generic dialogs: [data-open-dialog="id"] opens it as a modal; backdrop clicks and [data-dialog-close] close it.
for (const opener of document.querySelectorAll<HTMLElement>(
    "[data-open-dialog]",
)) {
    opener.addEventListener("click", () => {
        const target = document.getElementById(opener.dataset.openDialog ?? "");
        if (!(target instanceof HTMLDialogElement)) return;
        for (const open of document.querySelectorAll<HTMLDialogElement>(
            "dialog.sheet[open]",
        ))
            open.close();
        target.showModal();
        target.querySelector<HTMLElement>("[data-autofocus]")?.focus();
    });
}
for (const dialog of document.querySelectorAll<HTMLDialogElement>(
    "dialog:not([data-offer])",
)) {
    dialog.addEventListener("click", (event) => {
        const el = event.target as HTMLElement;
        if (el === dialog || el.closest("[data-dialog-close]")) dialog.close();
    });
}

// ConsultSheet chooser: a bottom sheet on phones, a small non-modal card over the floating button on desktop.
const chooser = document.querySelector<HTMLDialogElement>("[data-chooser]");
if (chooser) {
    const desktop = window.matchMedia("(min-width: 1024px)");
    const toggles = document.querySelectorAll<HTMLElement>(
        "[data-chooser-toggle]",
    );
    const sync = () => {
        for (const t of toggles)
            t.setAttribute("aria-expanded", String(chooser.open));
    };
    for (const toggle of toggles) {
        toggle.addEventListener("click", (event) => {
            event.stopPropagation();
            if (chooser.open) chooser.close();
            else if (desktop.matches) chooser.show();
            else chooser.showModal();
            sync();
        });
    }
    chooser.addEventListener("close", sync);
    // Picking an option (or clicking away on desktop) closes it; the consult button then opens the booking dialog.
    chooser.addEventListener("click", (event) => {
        if ((event.target as HTMLElement).closest("a, [data-consult-open]"))
            chooser.close();
    });
    document.addEventListener("click", (event) => {
        if (
            chooser.open &&
            desktop.matches &&
            !chooser.contains(event.target as Node)
        )
            chooser.close();
    });
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && chooser.open) chooser.close();
    });
}

// Announcement ticker: one line at a time, cross-faded; dismissible for the session.
const ticker = document.querySelector<HTMLElement>("[data-ticker]");
if (ticker) {
    try {
        if (sessionStorage.getItem("ticker-dismissed"))
            (ticker.closest("[data-ticker-wrap]") ?? ticker).remove();
    } catch {
        /* storage blocked: keep it */
    }
    const items = Array.from(
        ticker.querySelectorAll<HTMLElement>("[data-ticker-item]"),
    );
    const dots = Array.from(
        ticker.querySelectorAll<HTMLElement>("[data-ticker-dot]"),
    );
    const DWELL = 6000;
    let current = 0;
    let paused = false;
    let timer = 0;

    // Messages glide up (or down when going back) every few seconds; hovering or focusing the bar holds the current one.
    const restart = () => {
        window.clearTimeout(timer);
        if (items.length < 2) return;
        timer = window.setTimeout(function tick() {
            if (paused) timer = window.setTimeout(tick, 1000);
            else show(current + 1);
        }, DWELL);
    };
    const show = (index: number, back = false) => {
        const next = (index + items.length) % items.length;
        if (next === current) return restart();
        const from = items[current];
        const to = items[next];
        for (const item of items)
            if (item !== from) item.removeAttribute("data-leaving");
        if (back) {
            from.setAttribute("data-back", "");
            to.setAttribute("data-back", "");
        }
        void to.offsetWidth;
        from.removeAttribute("data-on");
        from.setAttribute("data-leaving", "");
        to.setAttribute("data-on", "");
        dots.forEach((dot, i) =>
            i === next
                ? dot.setAttribute("aria-current", "true")
                : dot.removeAttribute("aria-current"),
        );
        current = next;
        window.setTimeout(() => {
            for (const item of items) {
                if (item === items[current]) continue;
                item.removeAttribute("data-leaving");
                item.removeAttribute("data-back");
            }
            items[current].removeAttribute("data-back");
        }, 650);
        restart();
    };

    if (items.length > 1) {
        ticker
            .querySelector("[data-ticker-next]")
            ?.addEventListener("click", () => show(current + 1));
        ticker
            .querySelector("[data-ticker-prev]")
            ?.addEventListener("click", () => show(current - 1, true));
        dots.forEach((dot, i) =>
            dot.addEventListener("click", () => show(i, i < current)),
        );
        // Hovering or focusing the bar pauses the countdown, so nobody loses a message mid-read.
        const hold = (on: boolean) => {
            paused = on;
        };
        ticker.addEventListener("pointerenter", () => hold(true));
        ticker.addEventListener("pointerleave", () => hold(false));
        ticker.addEventListener("focusin", () => hold(true));
        ticker.addEventListener("focusout", () => hold(false));
        // Swipe on phones
        let startX = 0;
        ticker.addEventListener(
            "touchstart",
            (e) => (startX = e.touches[0].clientX),
            { passive: true },
        );
        ticker.addEventListener("touchend", (e) => {
            const dx = e.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 40) show(current + (dx < 0 ? 1 : -1), dx > 0);
        });
        restart();
    }
    ticker
        .querySelector("[data-ticker-dismiss]")
        ?.addEventListener("click", () => {
            (ticker.closest("[data-ticker-wrap]") ?? ticker).remove();
            try {
                sessionStorage.setItem("ticker-dismissed", "1");
            } catch {
                /* ignore */
            }
        });
}

// The offer pop-up: opens on every visit to the home page unless the visitor ticked "don't show this again" (kept per offer).
// When it closes it flies up into the top bar, which opens to receive it.
const offer = document.querySelector<HTMLDialogElement>("[data-offer]");
const offerWrap = document.querySelector<HTMLElement>("[data-ticker-wrap]");
if (offer && offerWrap) {
    const key = offer.dataset.offerKey ?? "";
    const motionOk = !window.matchMedia("(prefers-reduced-motion: reduce)")
        .matches;
    const never = offer.querySelector<HTMLInputElement>("[data-offer-never]");
    const reveal = () => offerWrap.removeAttribute("data-await");
    const remember = () => {
        if (!never?.checked) return;
        try {
            localStorage.setItem("rh-offer-off", key);
        } catch {
            /* storage blocked: it will show again */
        }
    };
    let optedOut = false;
    try {
        optedOut = localStorage.getItem("rh-offer-off") === key;
    } catch {
        /* ignore */
    }
    if (optedOut || typeof offer.showModal !== "function") reveal();
    else {
        window.setTimeout(() => {
            if (document.querySelector("dialog[open]")) return reveal();
            offer.showModal();
            offer
                .querySelector<HTMLElement>(
                    ".offer-actions a, .offer-actions button",
                )
                ?.focus({ preventScroll: true });
        }, 900);
    }

    let leaving = false;
    const dismiss = () => {
        remember();
        if (!offer.open || leaving) return;
        leaving = true;
        if (!motionOk) {
            offer.close();
            return reveal();
        }
        const r = offer.getBoundingClientRect();
        const dx = window.innerWidth / 2 - (r.left + r.width / 2);
        const dy = 26 - (r.top + r.height / 2);
        offer.classList.add("is-closing");
        offer
            .animate(
                [
                    { transform: "none", opacity: 1 },
                    {
                        transform: `translate(${dx}px, ${dy}px) scale(0.12)`,
                        opacity: 0,
                    },
                ],
                {
                    duration: 560,
                    easing: "cubic-bezier(0.55, 0, 0.8, 0.4)",
                    fill: "forwards",
                },
            )
            .finished.then(
                () => {
                    offer.close();
                    for (const a of offer.getAnimations()) a.cancel();
                    offer.classList.remove("is-closing");
                    leaving = false;
                },
                () => offer.close(),
            );
        window.setTimeout(reveal, 300);
    };
    for (const el of offer.querySelectorAll<HTMLElement>(
        "[data-offer-close]",
    )) {
        // A link to the offer just remembers it; the page is leaving anyway.
        el.addEventListener("click", () =>
            el.hasAttribute("href") ? remember() : dismiss(),
        );
    }
    offer.addEventListener("cancel", (event) => {
        event.preventDefault();
        dismiss();
    });
    offer.addEventListener("click", (event) => {
        if (event.target === offer) dismiss();
    });
    offer.addEventListener("close", () => {
        remember();
        reveal();
    });
}

// Available now: type tabs. Desktop shows at most two rows of three and never an orphan card.
const listingTabs = document.querySelector<HTMLElement>("[data-tabs-listings]");
if (listingTabs) {
    const chips = Array.from(
        listingTabs.querySelectorAll<HTMLButtonElement>("[data-tab-chip]"),
    );
    const cards = Array.from(
        listingTabs.querySelectorAll<HTMLElement>("[data-tab-card]"),
    );
    const apply = (key: string) => {
        for (const chip of chips)
            chip.setAttribute(
                "aria-selected",
                String(chip.dataset.tabChip === key),
            );
        const match = cards.filter(
            (c) => key === "all" || c.dataset.tabCard === key,
        );
        for (const c of cards) {
            c.hidden = !match.includes(c);
            c.removeAttribute("data-orphan");
        }
        match.forEach((c, i) => {
            if (i >= 6) c.hidden = true;
        });
        const shown = Math.min(match.length, 6);
        if (shown > 3 && shown % 3)
            match
                .slice(shown - (shown % 3), shown)
                .forEach((c) => c.setAttribute("data-orphan", ""));
        else if (shown <= 3)
            match
                .slice(0, shown)
                .forEach((c) => c.removeAttribute("data-orphan"));
    };
    for (const chip of chips)
        chip.addEventListener("click", () =>
            apply(chip.dataset.tabChip ?? "all"),
        );
    apply("all");
}

// Videos: the thumbnail opens a modal player; the iframe only loads on click and is removed on close.
const videoDialog = document.querySelector<HTMLDialogElement>(
    "[data-video-dialog]",
);
if (videoDialog) {
    const slot = videoDialog.querySelector<HTMLElement>("[data-video-slot]")!;
    for (const button of document.querySelectorAll<HTMLElement>(
        "[data-video]",
    )) {
        button.addEventListener("click", () => {
            const frame = document.createElement("iframe");
            frame.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(button.dataset.video ?? "")}?autoplay=1&rel=0&playsinline=1`;
            frame.title = button.getAttribute("aria-label") ?? "";
            frame.allow =
                "autoplay; encrypted-media; picture-in-picture; web-share";
            frame.allowFullscreen = true;
            frame.className = "size-full";
            slot.replaceChildren(frame);
            videoDialog.showModal();
        });
    }
    videoDialog.addEventListener("close", () => slot.replaceChildren());
}

// Motion: reveals, staggers, count-ups, parallax and springs live in motion.ts, loaded after first paint and never for
// visitors who prefer reduced motion. If it is slow or fails, everything is shown after 3.5s (the CSS hides reveals only
// while html.js is set and motion has not taken over).
const showAll = () => {
    for (const el of document.querySelectorAll<HTMLElement>(
        ".reveal, [data-stagger]",
    ))
        el.classList.add("in");
};
if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) showAll();
else {
    const start = () => import("./motion").catch(showAll);
    const idle = (
        window as {
            requestIdleCallback?: (
                f: () => void,
                o: { timeout: number },
            ) => void;
        }
    ).requestIdleCallback;
    if (idle) idle(() => void start(), { timeout: 1200 });
    else setTimeout(() => void start(), 200);
    window.setTimeout(() => {
        for (const el of document.querySelectorAll<HTMLElement>(
            ".reveal:not(.in), [data-stagger]:not(.in)",
        ))
            el.classList.add("in");
    }, 3500);
}

// Page transitions: the page slides in (CSS) and fades out for ~180ms when an internal link is followed.
document.addEventListener("click", (event) => {
    if (
        event.defaultPrevented ||
        event.button !== 0 ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey
    )
        return;
    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    const a = (event.target as HTMLElement).closest<HTMLAnchorElement>(
        "a[href]",
    );
    if (
        !a ||
        a.target ||
        a.hasAttribute("download") ||
        a.hasAttribute("data-no-transition") ||
        a.origin !== location.origin
    )
        return;
    if (a.pathname === location.pathname && a.search === location.search)
        return;
    if (
        a.pathname.startsWith("/admin") ||
        a.pathname.startsWith("/auth/") ||
        a.pathname.startsWith("/og/")
    )
        return;
    event.preventDefault();
    document.documentElement.classList.add("is-leaving");
    window.setTimeout(() => (location.href = a.href), 180);
});
window.addEventListener("pageshow", (e) => {
    if (e.persisted) document.documentElement.classList.remove("is-leaving");
});

// A small, polite toast ("Saved", "Link copied"): window.rhToast(text)
declare global {
    interface Window {
        rhToast?: (text: string) => void;
    }
}
window.rhToast = (text: string) => {
    const region = document.querySelector<HTMLElement>("[data-toast-region]");
    if (!region || !text) return;
    const el = document.createElement("div");
    el.className = "toast-pill";
    el.textContent = text;
    region.replaceChildren(el);
    window.setTimeout(() => el.classList.add("is-leaving"), 2200);
    window.setTimeout(() => el.remove(), 2600);
};
export {};

// The floating chat button's idle nudge: every ~8s a "Talk to an advisor" bubble slides out for 3s, at most 3 times a session.
const fab = document.querySelector<HTMLElement>("[data-fab]");
if (fab && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
    const KEY = "rh-fab-nudges";
    let shown = 0;
    try {
        shown = Number(sessionStorage.getItem(KEY) ?? 0);
    } catch {
        /* private mode: nudge freely, but only 3 times per page view */
    }
    const tick = () => {
        if (shown >= 3) return;
        const busy =
            fab.getAttribute("aria-expanded") === "true" ||
            document.querySelector("dialog[open]");
        if (!busy) {
            shown++;
            try {
                sessionStorage.setItem(KEY, String(shown));
            } catch {
                /* ignore */
            }
            fab.classList.add("is-nudging");
            window.setTimeout(() => fab.classList.remove("is-nudging"), 3000);
        }
        window.setTimeout(tick, 8000);
    };
    window.setTimeout(tick, 8000);
}

// Light / dark switch: the head script sets html[data-mode] before first paint; this flips it and remembers the choice.
function syncModeButtons() {
    const dark = document.documentElement.getAttribute("data-mode") === "dark";
    for (const b of document.querySelectorAll<HTMLElement>(
        "[data-mode-toggle]",
    )) {
        const label = (dark ? b.dataset.labelLight : b.dataset.labelDark) ?? "";
        b.setAttribute("aria-label", label);
        b.setAttribute("aria-pressed", dark ? "true" : "false");
        const t = b.querySelector("[data-mode-text]");
        if (t) t.textContent = label;
    }
}
syncModeButtons();
document.addEventListener("click", (e) => {
    if (!(e.target as Element).closest("[data-mode-toggle]")) return;
    const next =
        document.documentElement.getAttribute("data-mode") === "dark"
            ? "light"
            : "dark";
    document.documentElement.setAttribute("data-mode", next);
    try {
        localStorage.setItem("rh-mode", next);
    } catch {
        /* private mode: the choice just lasts for this page */
    }
    syncModeButtons();
});

// Search suggestions: listings and areas that match while typing, on every search bar.
for (const form of document.querySelectorAll<HTMLFormElement>(
    "[data-search-suggest]",
)) {
    const input = form.querySelector<HTMLInputElement>("input[name=q]");
    const panel = form.querySelector<HTMLElement>("[data-suggest-panel]");
    if (!input || !panel) continue;
    const labels = JSON.parse(form.dataset.suggestLabels ?? "{}") as Record<
        "listings" | "areas" | "all" | "none",
        string
    >;
    let timer = 0;
    let aborter: AbortController | null = null;
    let active = -1;

    const options = () => [
        ...panel.querySelectorAll<HTMLElement>("[role=option]"),
    ];
    const close = () => {
        panel.hidden = true;
        input.setAttribute("aria-expanded", "false");
        input.removeAttribute("aria-activedescendant");
        active = -1;
    };
    const highlight = (index: number) => {
        const items = options();
        items.forEach((item, i) =>
            item.setAttribute("aria-selected", String(i === index)),
        );
        active = index;
        const current = items[index];
        if (current) {
            input.setAttribute("aria-activedescendant", current.id);
            current.scrollIntoView({ block: "nearest" });
        } else input.removeAttribute("aria-activedescendant");
    };
    const heading = (text: string) => {
        const h = document.createElement("div");
        h.className = "suggest-head";
        h.textContent = text;
        return h;
    };
    const row = (
        href: string,
        title: string,
        meta: string,
        image?: string | null,
        extra = "",
    ) => {
        const a = document.createElement("a");
        a.href = href;
        a.setAttribute("role", "option");
        a.id = `suggest-${form.id || "f"}-${panel.querySelectorAll("[role=option]").length}`;
        a.setAttribute("aria-selected", "false");
        a.className = `suggest-item ${extra}`.trim();
        if (image) {
            const img = document.createElement("img");
            img.src = image;
            img.alt = "";
            img.loading = "lazy";
            a.append(img);
        }
        const text = document.createElement("span");
        text.className = "min-w-0";
        const t = document.createElement("span");
        t.className = "suggest-title";
        t.textContent = title;
        text.append(t);
        if (meta) {
            const m = document.createElement("span");
            m.className = "suggest-meta";
            m.textContent = meta;
            text.append(m);
        }
        a.append(text);
        return a;
    };

    type Suggestions = {
        listings: {
            title: string;
            meta: string;
            url: string;
            image: string | null;
        }[];
        areas: { name: string; count: number; url: string }[];
    };
    const render = (data: Suggestions, q: string) => {
        panel.replaceChildren();
        if (data.listings.length) {
            panel.append(heading(labels.listings));
            for (const l of data.listings)
                panel.append(row(l.url, l.title, l.meta, l.image));
        }
        if (data.areas.length) {
            panel.append(heading(labels.areas));
            for (const a of data.areas)
                panel.append(row(a.url, a.name, String(a.count)));
        }
        if (!data.listings.length && !data.areas.length) {
            const none = document.createElement("div");
            none.className = "suggest-none";
            none.textContent = labels.none;
            panel.append(none);
        } else {
            const params = new URLSearchParams(
                new FormData(form) as unknown as Record<string, string>,
            );
            panel.append(
                row(
                    `${form.action}?${params}`,
                    labels.all.replace(":q", q),
                    "",
                    null,
                    "suggest-all",
                ),
            );
        }
        panel.hidden = false;
        input.setAttribute("aria-expanded", "true");
        active = -1;
    };

    const load = () => {
        const q = input.value.trim();
        aborter?.abort();
        if (q.length < 2) return close();
        aborter = new AbortController();
        const params = new URLSearchParams({ q });
        for (const name of ["type", "budget"]) {
            const value = (
                form.elements.namedItem(name) as HTMLSelectElement | null
            )?.value;
            if (value) params.set(name, value);
        }
        fetch(`/projects/suggest?${params}`, {
            signal: aborter.signal,
            headers: { Accept: "application/json" },
        })
            .then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
            .then((data: Suggestions) => render(data, q))
            .catch(() => {});
    };

    input.addEventListener("input", () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(load, 180);
    });
    input.addEventListener("focus", () => {
        if (input.value.trim().length >= 2 && panel.hidden) load();
    });
    for (const select of form.querySelectorAll("select, input[type=radio]"))
        select.addEventListener(
            "change",
            () => input.value.trim().length >= 2 && load(),
        );
    input.addEventListener("keydown", (e) => {
        const items = options();
        if (e.key === "Escape" && !panel.hidden) {
            e.stopPropagation();
            close();
        } else if (
            (e.key === "ArrowDown" || e.key === "ArrowUp") &&
            items.length
        ) {
            e.preventDefault();
            if (panel.hidden) panel.hidden = false;
            highlight(
                e.key === "ArrowDown"
                    ? (active + 1) % items.length
                    : (active - 1 + items.length) % items.length,
            );
        } else if (e.key === "Enter" && active >= 0 && items[active]) {
            e.preventDefault();
            items[active].click();
        }
    });
    document.addEventListener("pointerdown", (e) => {
        if (!form.contains(e.target as Node)) close();
    });
    form.addEventListener("submit", close);
    form.closest("dialog")?.addEventListener("close", close);
    // Back from the results (bfcache): never return to an open modal.
    window.addEventListener(
        "pageshow",
        (e) => e.persisted && form.closest("dialog")?.close(),
    );
}

// Notifications: a guest's red number is what was published after they last opened the bell (kept in their browser).
// Opening the panel marks everything read; the notices that were new stay highlighted until it is closed.
const bell = document.querySelector<HTMLButtonElement>("[data-notif-open]");
const panel = document.querySelector<HTMLDialogElement>("[data-notif-dialog]");
if (bell && panel) {
    const badge = bell.querySelector<HTMLElement>("[data-notif-badge]");
    const rows = Array.from(
        panel.querySelectorAll<HTMLElement>("[data-notif-t]"),
    );
    const KEY = "rh-notif-seen";
    const seen = () => {
        try {
            return Number(localStorage.getItem(KEY)) || 0;
        } catch {
            return 0;
        }
    };
    const unread = () =>
        rows.filter((row) => Number(row.dataset.notifT) > seen()).length;
    const paint = () => {
        const n = unread();
        if (badge) {
            badge.textContent = n > 9 ? "9+" : String(n);
            badge.hidden = n === 0;
        }
        if (n) bell.setAttribute("data-unread", "");
        else bell.removeAttribute("data-unread");
        bell.setAttribute(
            "aria-label",
            n
                ? (bell.dataset.labelUnread ?? "").replace(":n", String(n))
                : (bell.dataset.label ?? ""),
        );
    };
    const place = () => {
        // Desktop: a card right under the bell. Phones: the CSS bottom sheet.
        if (window.innerWidth < 640) {
            panel.style.top = panel.style.left = "";
            return;
        }
        const r = bell.getBoundingClientRect();
        const width = Math.min(384, window.innerWidth - 16);
        panel.style.top = `${Math.round(r.bottom + 8)}px`;
        panel.style.left = `${Math.max(8, Math.min(window.innerWidth - width - 8, Math.round(r.right - width)))}px`;
    };
    bell.addEventListener("click", () => {
        if (panel.open) return panel.close();
        for (const row of rows)
            row.classList.toggle("is-new", Number(row.dataset.notifT) > seen());
        const newest = Math.max(
            0,
            ...rows.map((row) => Number(row.dataset.notifT)),
        );
        try {
            localStorage.setItem(KEY, String(Math.max(newest, seen())));
        } catch {
            /* storage blocked: the number comes back next page */
        }
        paint();
        place();
        panel.showModal();
        panel.querySelector<HTMLElement>(".notif-list")?.scrollTo({ top: 0 });
    });
    panel.addEventListener("close", () => {
        for (const row of rows) row.classList.remove("is-new");
    });
    window.addEventListener("resize", () => panel.open && place());
    window.addEventListener("storage", (event) => event.key === KEY && paint());
    paint();
}

// Homepage finder: the button says how many properties the chips and keyword match, live.
for (const form of document.querySelectorAll<HTMLFormElement>(
    "[data-finder]",
)) {
    const label = form.querySelector<HTMLElement>("[data-finder-label]");
    const hint = form.querySelector<HTMLElement>("[data-finder-hint]");
    const labels = JSON.parse(form.dataset.finderLabels ?? "{}") as Record<
        "show" | "single" | "all" | "none" | "hint",
        string
    >;
    if (!label || !hint) continue;
    const fmt = new Intl.NumberFormat(document.documentElement.lang || "en");
    let aborter: AbortController | null = null;
    let timer = 0;

    const refresh = () => {
        aborter?.abort();
        aborter = new AbortController();
        const params = new URLSearchParams();
        for (const [k, v] of new FormData(form))
            if (typeof v === "string" && v) params.set(k, v);
        form.dataset.busy = "";
        fetch(`/projects/count?${params}`, {
            signal: aborter.signal,
            headers: { Accept: "application/json" },
        })
            .then((r) => (r.ok ? r.json() : Promise.reject(r.status)))
            .then(({ count }: { count: number }) => {
                delete form.dataset.busy;
                const n = fmt.format(count);
                label.textContent =
                    count === 0
                        ? labels.all
                        : (count === 1 ? labels.single : labels.show).replace(
                              ":count",
                              n,
                          );
                hint.textContent =
                    count === 0 ? `${labels.none}. ${labels.hint}` : "";
                form.toggleAttribute("data-empty", count === 0);
            })
            .catch(() => {});
    };
    const later = () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(refresh, 200);
    };
    // The two pickers: a trigger that shows the choice, a menu of radios; one open at a time.
    const pickers = [...form.querySelectorAll<HTMLElement>("[data-pick]")];
    const shut = (except?: HTMLElement) => {
        for (const pick of pickers) {
            if (pick === except) continue;
            pick.querySelector<HTMLElement>("[data-pick-menu]")!.hidden = true;
            pick.querySelector("[data-pick-trigger]")?.setAttribute(
                "aria-expanded",
                "false",
            );
        }
    };
    for (const pick of pickers) {
        const trigger = pick.querySelector<HTMLButtonElement>(
            "[data-pick-trigger]",
        )!;
        const menu = pick.querySelector<HTMLElement>("[data-pick-menu]")!;
        const value = pick.querySelector<HTMLElement>("[data-pick-value]")!;
        trigger.addEventListener("click", () => {
            const open = menu.hidden;
            shut(open ? pick : undefined);
            menu.hidden = !open;
            trigger.setAttribute("aria-expanded", String(open));
            if (open) {
                // Open upward when there is no room below (the finder sits at the foot of the hero; phones have a tab bar). The page never scrolls.
                const reserve = matchMedia("(max-width: 1023px)").matches
                    ? 96
                    : 16;
                const below =
                    innerHeight -
                    trigger.getBoundingClientRect().bottom -
                    reserve;
                menu.toggleAttribute(
                    "data-up",
                    below < menu.offsetHeight + 8 &&
                        trigger.getBoundingClientRect().top > below,
                );
                (
                    menu.querySelector<HTMLInputElement>("input:checked") ??
                    menu.querySelector("input")
                )?.focus({ preventScroll: true });
            }
        });
        menu.addEventListener("change", (e) => {
            const input = e.target as HTMLInputElement;
            value.textContent =
                input.closest("label")?.querySelector("span")?.textContent ??
                "";
            window.setTimeout(() => {
                shut();
                trigger.focus();
            }, 120);
        });
        pick.addEventListener("keydown", (e) => {
            if (e.key === "Escape" && !menu.hidden) {
                e.stopPropagation();
                shut();
                trigger.focus();
            }
        });
    }
    document.addEventListener("pointerdown", (e) => {
        if (!(e.target as Element).closest("[data-pick]")) shut();
    });
    form.addEventListener("change", later);
    form.querySelector("input[name=q]")?.addEventListener("input", later);
    refresh();
}

document.querySelectorAll("[data-tabs-listings]").forEach((section) => {
    const slider = section.querySelector("[data-tab-grid]");
    const prev = section.querySelector("[data-slider-prev]");
    const next = section.querySelector("[data-slider-next]");

    if (!slider || !prev || !next) return;

    const getScrollAmount = () => {
        const card = slider.querySelector("[data-tab-card]");
        if (!card) return slider.clientWidth;

        return card.getBoundingClientRect().width + 16;
    };

    prev.addEventListener("click", () => {
        slider.scrollBy({
            left: -getScrollAmount(),
            behavior: "smooth",
        });
    });

    next.addEventListener("click", () => {
        slider.scrollBy({
            left: getScrollAmount(),
            behavior: "smooth",
        });
    });
});

