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

const standalone = window.matchMedia('(display-mode: standalone)').matches
    || window.navigator.standalone === true;

if (standalone) {
    document.documentElement.classList.add('is-standalone');
}

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Registration can fail on insecure LAN IPs; the site still works in the browser.
        });
    });
}

const installBanner = document.getElementById('pwa-install');
const installCopy = document.getElementById('pwa-install-copy');
const installConfirm = document.getElementById('pwa-install-confirm');
const installDismiss = document.getElementById('pwa-install-dismiss');
const dismissedKey = 'pwa-install-dismissed';
const isIos = /iphone|ipad|ipod/i.test(window.navigator.userAgent);
let deferredPrompt = null;

function showInstallBanner() {
    if (! installBanner || standalone || window.localStorage.getItem(dismissedKey) === '1') {
        return;
    }

    installBanner.hidden = false;
    installBanner.classList.remove('d-none');
}

if (installBanner) {
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event;
        showInstallBanner();
    });

    if (isIos) {
        installCopy.textContent = 'On iPhone, tap Share, then Add to Home Screen.';
        installConfirm.classList.add('d-none');
        showInstallBanner();
    }

    installConfirm?.addEventListener('click', async () => {
        if (! deferredPrompt) {
            return;
        }

        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        installBanner.hidden = true;
        installBanner.classList.add('d-none');
    });

    installDismiss?.addEventListener('click', () => {
        window.localStorage.setItem(dismissedKey, '1');
        installBanner.hidden = true;
        installBanner.classList.add('d-none');
    });
}

const themeToggle = document.getElementById('theme-toggle');
const themeIcon = themeToggle?.querySelector('i');

function themeIsDark() {
    return document.documentElement.classList.contains('theme-dark');
}

function syncThemeToggle() {
    if (! themeToggle || ! themeIcon) {
        return;
    }

    const dark = themeIsDark();

    themeIcon.classList.toggle('fa-moon', ! dark);
    themeIcon.classList.toggle('fa-sun', dark);
    themeToggle.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    themeToggle.setAttribute('title', dark ? 'Light mode' : 'Dark mode');
}

syncThemeToggle();

themeToggle?.addEventListener('click', () => {
    const dark = ! themeIsDark();

    document.documentElement.classList.toggle('theme-dark', dark);

    try {
        window.localStorage.setItem('dem-theme', dark ? 'dark' : 'light');
    } catch (error) {
        // Private mode can block localStorage.
    }

    syncThemeToggle();
    window.dispatchEvent(new Event('dem-theme-change'));
});

document.querySelectorAll('.app-toast').forEach((toast) => {
    bootstrap.Toast.getOrCreateInstance(toast).show();
});
