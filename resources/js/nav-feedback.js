/**
 * Instant feedback on the bottom tabs (x-section-nav variant "tabs", only shown on small screens).
 *
 * When the server is slow, a tap on a tab used to feel like nothing happened. Now the tapped tab takes
 * the active look at once, and if the next page hasn't arrived after a short moment, <main> dims and
 * blurs (main.nav-leaving in app.css) and stops taking taps. The new page then replaces everything.
 *
 * The active and inactive chip classes come from data attributes on the nav, so they always match what
 * the server renders. Coming back with the back button can show the page from the browser's cache
 * exactly as it was left, so on such a pageshow everything goes back to how the server rendered it.
 */
const LEAVING_DELAY = 150;

export function initNavFeedback() {
    const nav = document.querySelector('[data-section-tabs]');

    if (! nav) {
        return;
    }

    const main = document.querySelector('main');
    const active = classList(nav.dataset.activeClass);
    const inactive = classList(nav.dataset.inactiveClass);
    const tabs = Array.from(nav.querySelectorAll('[data-section-tab]'));
    const original = tabs.map(snapshot);
    let timer = null;

    nav.addEventListener('click', (event) => {
        const tab = event.target.closest('[data-section-tab]');

        if (! tab || isModified(event) || tab.getAttribute('aria-current') === 'page') {
            return;
        }

        tabs.forEach((other) => setActive(other, other === tab, active, inactive));

        window.clearTimeout(timer);
        timer = window.setTimeout(() => main?.classList.add('nav-leaving'), LEAVING_DELAY);
    });

    window.addEventListener('pageshow', (event) => {
        if (! event.persisted) {
            return;
        }

        window.clearTimeout(timer);
        main?.classList.remove('nav-leaving');
        original.forEach(restore);
    });
}

function classList(value) {
    return (value ?? '').split(/\s+/).filter(Boolean);
}

// A click that opens the link elsewhere (new tab, new window, download) leaves this page as it is.
function isModified(event) {
    return event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;
}

function setActive(tab, isActive, active, inactive) {
    const chip = tab.querySelector('[data-tab-chip]');
    const label = tab.querySelector('[data-tab-label]');

    chip?.classList.remove(...(isActive ? inactive : active));
    chip?.classList.add(...(isActive ? active : inactive));
    label?.classList.toggle('text-muted', ! isActive);

    if (isActive) {
        tab.setAttribute('aria-current', 'page');

        return;
    }

    tab.removeAttribute('aria-current');

    // The current page's chip has no data-color of its own (it uses the page's); once inactive it shows
    // its own section color, like the other inactive chips.
    if (chip && ! chip.hasAttribute('data-color')) {
        chip.dataset.color = tab.dataset.sectionColor;
    }
}

function snapshot(tab) {
    const chip = tab.querySelector('[data-tab-chip]');
    const label = tab.querySelector('[data-tab-label]');

    return {
        tab,
        current: tab.getAttribute('aria-current'),
        chip,
        chipClass: chip?.className ?? '',
        chipColor: chip?.getAttribute('data-color') ?? null,
        label,
        labelClass: label?.className ?? '',
    };
}

function restore({ tab, current, chip, chipClass, chipColor, label, labelClass }) {
    if (current === null) {
        tab.removeAttribute('aria-current');
    } else {
        tab.setAttribute('aria-current', current);
    }

    if (chip) {
        chip.className = chipClass;

        if (chipColor === null) {
            chip.removeAttribute('data-color');
        } else {
            chip.setAttribute('data-color', chipColor);
        }
    }

    if (label) {
        label.className = labelClass;
    }
}
