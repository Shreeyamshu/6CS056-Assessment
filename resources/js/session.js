import { clearPersonalData } from './preferences.js';

const { member, base, sessionUrl, loginUrl } = document.body.dataset;
let channel;
let ended = false;
let checking;

function clearTab(message, verifiedEnd = true) {
    if (ended) return;
    ended = true;
    if (verifiedEnd) clearPersonalData();
    window.dispatchEvent(new Event('session-ended'));
    document.title = verifiedEnd ? 'Session ended · CineMatch' : 'Connection lost · CineMatch';

    const panel = document.createElement('main');
    panel.className = 'session-ended';
    const heading = document.createElement('h1');
    heading.textContent = verifiedEnd ? 'Session ended' : 'Connection lost';
    heading.tabIndex = -1;
    const note = document.createElement('p');
    note.textContent = message;
    const link = document.createElement('a');
    link.href = verifiedEnd ? loginUrl : location.href;
    link.textContent = verifiedEnd ? 'Continue to CineMatch' : 'Try again';
    panel.append(heading, note, link);
    document.body.replaceChildren(panel);
    document.body.style.visibility = '';
    heading.focus();
}

export function endSession() {
    if (!member || ended) return;
    channel?.postMessage('ended');
    clearTab('This tab no longer has an active session. Sign in again to access your account.');
}

async function checkSession() {
    if (ended || checking || document.hidden) return;
    document.body.style.visibility = 'hidden';
    checking = new AbortController();
    const timeout = setTimeout(() => checking.abort(), 8000);
    try {
        const response = await fetch(sessionUrl, {
            headers: { Accept: 'application/json' },
            cache: 'no-store',
            signal: checking.signal,
        });
        if ([401, 403, 419].includes(response.status)) {
            endSession();
            return;
        }
        if (!response.ok) throw new Error('Session check unavailable');
        const current = await response.json();
        if (String(current.member) !== member) endSession();
    } catch {
        clearTab('We could not verify your session. Check your connection and try again.', false);
    } finally {
        clearTimeout(timeout);
        checking = null;
        if (!document.hidden) document.body.style.visibility = '';
    }
}

if (member) {
    if ('BroadcastChannel' in window) {
        channel = new BroadcastChannel('cinematch:session:' + base + ':' + member);
        channel.onmessage = event => {
            if (event.data === 'ended') clearTab('Your session ended in another tab.');
        };
    }

    document.querySelector('[data-logout]')?.addEventListener('submit', () => {
        clearPersonalData();
        channel?.postMessage('ended');
    });
    window.addEventListener('pagehide', () => {
        if (!ended) document.body.style.visibility = 'hidden';
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) checkSession();
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && !ended) document.body.style.visibility = 'hidden';
        else checkSession();
    });
    window.addEventListener('focus', checkSession);
}
