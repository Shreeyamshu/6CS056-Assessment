import { endSession } from './session.js';

const carousel = document.querySelector('.spotlight');
if (carousel) {
    const slides = carousel.querySelectorAll('.feature');
    const dots = carousel.querySelectorAll('.dot');
    let current = 0;

    function showSlide(index) {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, position) => {
            slide.hidden = position !== current;
            dots[position].setAttribute('aria-current', String(position === current));
        });
    }

    carousel.querySelector('.controls').hidden = false;
    carousel.querySelectorAll('[data-step]').forEach(button => {
        button.addEventListener('click', () => showSlide(current + Number(button.dataset.step)));
    });
    dots.forEach((button, index) => button.addEventListener('click', () => showSlide(index)));
}

const trailer = document.getElementById('trailer');
if (trailer?.showModal) {
    const player = trailer.querySelector('.player');
    document.querySelectorAll('[data-video]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.ctrlKey || event.metaKey || event.shiftKey) return;
            event.preventDefault();
            const iframe = document.createElement('iframe');
            iframe.src = 'https://www.youtube-nocookie.com/embed/' + link.dataset.video + '?autoplay=1';
            iframe.title = link.dataset.title + ' trailer';
            iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            trailer.querySelector('h2').textContent = iframe.title;
            trailer.querySelector('.external').href = link.href;
            player.replaceChildren(iframe);
            trailer.showModal();
        });
    });
    trailer.addEventListener('close', () => player.replaceChildren());
}

function reconcileTitles() {
    const links = new Set();
    const matches = new Set();
    for (const group of document.querySelectorAll('[data-live], [data-picks]')) {
        const cards = group.querySelectorAll('.movie');
        if (!cards.length) {
            group.hidden = false;
            continue;
        }

        let films = 0;
        let series = 0;
        for (const card of cards) {
            const { match, source, format } = card.dataset;
            const crossListed = source === 'AniList' && match && matches.has(match);
            card.hidden = links.has(card.href) || Boolean(crossListed);
            if (card.hidden) continue;

            links.add(card.href);
            if (source === 'TMDB' || source === 'Cinemeta') matches.add(match);
            if (format === 'movie') films++;
            else series++;
        }

        const count = group.querySelector('[data-count]');
        if (count) {
            count.textContent = [
                films && (films + (films === 1 ? ' film' : ' films')),
                series && (series + ' series'),
            ].filter(Boolean).join(' · ');
        }
        group.hidden = !films && !series && !group.querySelector('.live-pages');
    }
}

async function loadCatalogue(panel, page = 1, signal) {
    const url = new URL(panel.dataset.live);
    url.searchParams.set('page', page);
    panel.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal,
        });
        if (!response.ok) throw new Error('Catalogue unavailable');
        const markup = await response.text();
        if (signal?.aborted || !panel.isConnected) return;
        panel.innerHTML = markup;
    } catch (error) {
        if (signal?.aborted) return;
        const retry = document.createElement('button');
        retry.dataset.page = page;
        retry.dataset.retry = '';
        retry.textContent = 'Try again';
        panel.replaceChildren('Unable to load live titles. ', retry);
    } finally {
        panel.removeAttribute('aria-busy');
        if (panel.isConnected) reconcileTitles();
    }
}

function loadCatalogues(root, signal) {
    const panels = root.querySelectorAll('[data-live]');
    return Promise.all(Array.from(panels, panel => loadCatalogue(panel, 1, signal)));
}

function announceResults(results) {
    const status = document.getElementById('filter-status');
    const count = results.querySelectorAll('.movie:not([hidden])').length;
    const incomplete = results.querySelector('[data-live] [data-retry]');
    const summary = count === 1 ? '1 title shown.' : count + ' titles shown.';
    status.textContent = incomplete ? summary + ' Some live results are unavailable.' : summary;
}

let catalogueRequest = new AbortController();
loadCatalogues(document, catalogueRequest.signal);

document.addEventListener('click', async event => {
    const button = event.target.closest('[data-page]');
    const panel = button?.closest('[data-live]');
    if (!panel || panel.hasAttribute('aria-busy')) return;
    await loadCatalogue(panel, button.dataset.page, catalogueRequest.signal);
    if (panel.isConnected) {
        const results = panel.closest('#results');
        if (results && !results.hasAttribute('aria-busy')) announceResults(results);
        panel.scrollIntoView({ block: 'start' });
        panel.querySelector('a, button')?.focus({ preventScroll: true });
    }
});

const filters = document.getElementById('filters');
if (filters) {
    const results = document.getElementById('results');
    const status = document.getElementById('filter-status');
    let currentRequest;
    let timer;

    async function refreshResults() {
        const request = new AbortController();
        currentRequest = request;
        const url = new URL(filters.action);
        for (const [name, value] of new FormData(filters)) {
            if (value.trim()) url.searchParams.set(name, value.trim());
        }
        results.setAttribute('aria-busy', 'true');
        status.textContent = 'Finding titles…';
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            if (response.status === 422) {
                status.textContent = 'These filters are no longer available. Select Reset to start again.';
                return;
            }
            if (!response.ok) throw new Error('Unable to search');
            const html = await response.text();
            if (request.signal.aborted) return;
            catalogueRequest.abort();
            results.innerHTML = html;
            catalogueRequest = new AbortController();
            const loaded = loadCatalogues(results, catalogueRequest.signal);
            history.replaceState(null, '', url);
            filters.dispatchEvent(new Event('results-updated'));
            await loaded;
            if (request.signal.aborted) return;

            announceResults(results);
        } catch (error) {
            if (!request.signal.aborted) status.textContent = 'Could not update the results. Select Search to retry.';
        } finally {
            if (!request.signal.aborted) results.removeAttribute('aria-busy');
        }
    }

    function schedule(delay) {
        clearTimeout(timer);
        currentRequest?.abort();
        timer = setTimeout(refreshResults, delay);
    }

    filters.addEventListener('submit', event => {
        event.preventDefault();
        schedule(0);
    });
    filters.addEventListener('input', event => schedule(event.target.type === 'search' ? 450 : 0));
}

document.addEventListener('error', event => {
    if (event.target instanceof HTMLImageElement && event.target.closest('.cinema')) {
        event.target.hidden = true;
    }
}, true);

document.querySelectorAll('.cinema img').forEach(image => {
    if (image.complete && !image.naturalWidth) image.hidden = true;
});

const watchStatus = document.querySelector('.watch-status');
if (watchStatus) {
    document.querySelectorAll('.watch-form').forEach(form => {
        const button = form.querySelector('button');
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (button.disabled) return;
            button.disabled = true;
            watchStatus.textContent = 'Updating your watchlist…';
            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json' },
                    body: new FormData(form),
                });
                if ([401, 403, 419].includes(response.status)) {
                    endSession();
                    return;
                }
                if (!response.ok) throw new Error('Watchlist unavailable');
                const result = await response.json();
                watchStatus.textContent = result.message;
                const card = form.closest('.saved-title');
                if (card && !result.saved) {
                    const grid = card.parentElement;
                    const next = card.nextElementSibling || card.previousElementSibling;
                    card.remove();
                    const count = grid.childElementCount;
                    document.querySelector('[data-list-count]').textContent = count + (count === 1 ? ' title' : ' titles');
                    const empty = document.querySelector('[data-list-empty]');
                    empty.hidden = count > 0;
                    (next?.querySelector('.movie') || empty.querySelector('a')).focus();
                } else {
                    button.setAttribute('aria-pressed', String(result.saved));
                    button.querySelector('span').textContent = result.saved ? 'Saved' : 'Watchlist';
                    form.elements.namedItem('_method').value = result.saved ? 'DELETE' : 'PUT';
                }
            } catch {
                watchStatus.textContent = 'Could not update your watchlist. Please try again.';
            } finally {
                button.disabled = false;
            }
        });
    });
}

document.querySelectorAll('.spotlight-slot').forEach(slot => {
    const select = slot.querySelector('select');
    const poster = slot.querySelector('img');
    function previewSelection() {
        poster.hidden = false;
        poster.src = 'https://images.metahub.space/poster/medium/' + select.value + '/img';
    }
    select.addEventListener('change', previewSelection);
    previewSelection();
});
