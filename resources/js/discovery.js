const menu = document.querySelector('.menu');
if (menu) {
    const nav = document.getElementById('main-nav');
    const toggle = (open) => {
        menu.setAttribute('aria-expanded', String(open));
        nav.classList.toggle('open', open);
    };
    menu.addEventListener('click', () => toggle(!nav.classList.contains('open')));
    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target) && !nav.contains(event.target)) toggle(false);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && nav.classList.contains('open')) {
            toggle(false);
            menu.focus();
        }
    });
}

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
        status.textContent = 'Finding films…';
        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: request.signal,
            });
            if (!response.ok) throw new Error('Unable to search');
            const html = await response.text();
            if (request.signal.aborted) return;
            results.innerHTML = html;
            history.replaceState(null, '', url);
            status.textContent = '';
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
    filters.addEventListener('input', event => schedule(event.target.type === 'search' ? 250 : 0));
}

document.querySelectorAll('.cinema img').forEach(image => {
    const fallback = () => { image.hidden = true; };
    image.addEventListener('error', fallback);
    if (image.complete && !image.naturalWidth) fallback();
});
