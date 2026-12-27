import './preferences.js';
import './discovery.js';
import './photo.js';

document.querySelectorAll('.reveal').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const label = input.labels[0].textContent.toLowerCase();
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-label', (show ? 'Hide ' : 'Show ') + label);
        button.classList.toggle('visible-password', show);
    });
});
