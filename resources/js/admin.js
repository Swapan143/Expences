import $ from 'jquery';
import * as bootstrap from 'bootstrap';

window.$ = window.jQuery = $;
window.bootstrap = bootstrap;

document.getElementById('toggle-password')?.addEventListener('click', () => {
    const input = document.getElementById('password');
    const button = document.getElementById('toggle-password');
    const icon = button.querySelector('i');
    const visible = input.type === 'text';

    input.type = visible ? 'password' : 'text';
    icon.classList.toggle('fa-eye', visible);
    icon.classList.toggle('fa-eye-slash', ! visible);
    button.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
});
