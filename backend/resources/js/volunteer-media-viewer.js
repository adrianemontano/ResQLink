/**
 * Photo and video viewer for incident attachments on volunteer pages (Edit
 * Incident and the report details page). Clicking a tile in a
 * [data-media-viewer] group opens it in a modal instead of a new tab: photos
 * full size, videos with player controls. Close with the ✕ button, Esc, or a
 * click outside; move between attachments with the ‹ › buttons or arrow keys.
 */
let viewer;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-media-viewer]').forEach((group) => {
        const items = [...group.querySelectorAll('[data-media-viewer-item]')];
        items.forEach((item, index) => item.addEventListener('click', (event) => {
            // Tiles are links to the file; open the viewer instead of following them.
            event.preventDefault();
            openViewer(items, index);
        }));
    });
});

function openViewer(items, index) {
    viewer ??= createViewer();
    viewer.items = items;
    viewer.show(index);
    viewer.element.showModal();
    viewer.closeButton.focus();
}

function createViewer() {
    const element = document.createElement('dialog');
    element.className = 'volunteer-media-viewer';
    element.setAttribute('aria-label', 'Incident attachment');
    // The ✕ sits on the photo or video's top-right corner so it is easy to find.
    element.innerHTML = `
        <div class="volunteer-media-viewer-stage" data-viewer-stage>
            <figure class="volunteer-media-viewer-frame">
                <div class="volunteer-media-viewer-media" data-viewer-media></div>
                <button type="button" class="volunteer-media-viewer-close" aria-label="Close" title="Close (Esc)" data-viewer-close>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
                <figcaption class="volunteer-media-viewer-title" data-viewer-title></figcaption>
                <div class="volunteer-media-viewer-dots" data-viewer-dots></div>
            </figure>
        </div>
        <button type="button" class="volunteer-media-viewer-nav is-prev" aria-label="Previous attachment" title="Previous (←)" data-viewer-prev>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
        </button>
        <button type="button" class="volunteer-media-viewer-nav is-next" aria-label="Next attachment" title="Next (→)" data-viewer-next>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
        </button>`;
    document.body.append(element);

    const stage = element.querySelector('[data-viewer-stage]');
    const media = element.querySelector('[data-viewer-media]');
    const title = element.querySelector('[data-viewer-title]');
    const prev = element.querySelector('[data-viewer-prev]');
    const next = element.querySelector('[data-viewer-next]');
    const dots = element.querySelector('[data-viewer-dots]');
    const state = { element, items: [], index: 0, closeButton: element.querySelector('[data-viewer-close]') };

    state.show = (index) => {
        const count = state.items.length;
        state.index = (index + count) % count;
        const item = state.items[state.index];
        const { src, type, mime, name } = item.dataset;
        media.replaceChildren(type === 'video' ? videoElement(src, mime) : imageElement(src, name));
        title.textContent = count > 1 ? `${state.index + 1} of ${count} · ${name}` : name;
        prev.hidden = next.hidden = count < 2;
        // One dot per attachment, the current one filled; clicking a dot jumps to it.
        dots.hidden = count < 2;
        dots.replaceChildren(...state.items.map((_, dotIndex) => {
            const dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'volunteer-media-viewer-dot';
            dot.setAttribute('aria-label', `Show attachment ${dotIndex + 1} of ${count}`);
            if (dotIndex === state.index) dot.setAttribute('aria-current', 'true');
            dot.addEventListener('click', () => state.show(dotIndex));
            return dot;
        }));
    };

    state.closeButton.addEventListener('click', () => element.close());
    prev.addEventListener('click', () => state.show(state.index - 1));
    next.addEventListener('click', () => state.show(state.index + 1));
    element.addEventListener('keydown', (event) => {
        if (state.items.length < 2 || event.target instanceof HTMLVideoElement) return;
        if (event.key === 'ArrowLeft') state.show(state.index - 1);
        if (event.key === 'ArrowRight') state.show(state.index + 1);
    });
    // Clicking the dark area around the attachment closes the viewer.
    element.addEventListener('click', (event) => {
        if (event.target === element || event.target === stage) element.close();
    });
    // Stop any playing video and return focus to the tile that opened the viewer.
    element.addEventListener('close', () => {
        media.replaceChildren();
        state.items[state.index]?.focus();
    });

    return state;
}

function imageElement(src, name) {
    const image = document.createElement('img');
    image.src = src;
    image.alt = name || 'Incident photo';
    return image;
}

function videoElement(src, mime) {
    const video = document.createElement('video');
    video.controls = true;
    video.autoplay = true;
    video.playsInline = true;
    const source = document.createElement('source');
    source.src = src;
    // Chrome refuses a source typed video/quicktime even when it can play the
    // H.264 inside an iPhone .mov, so that type is left off.
    if (mime && mime !== 'video/quicktime') source.type = mime;
    video.append(source);
    return video;
}
