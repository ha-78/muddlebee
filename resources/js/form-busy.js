/**
 * Shows that a posted form is on its way. When a POST form submits and the next page hasn't arrived after
 * a short moment, x-ui.busy-overlay covers the page with a spinner until it does. While a form is busy,
 * a second submit of it is stopped, so a double tap doesn't post twice.
 *
 * The listener runs on document in the bubbling phase, after inline onsubmit handlers and Alpine
 * x-on:submit, so a cancelled confirm() or a form that saves with fetch (defaultPrevented) is left alone.
 * Forms that aren't POST, that open elsewhere (target), or that carry data-no-busy are left alone too.
 * Invalid forms never fire submit, so HTML validation works as before.
 *
 * Coming back with the back button can show the page from the browser's cache as it was left, so on such
 * a pageshow the overlay goes away. A safety timer hides it after a while, so a stalled request can never
 * lock the page for good.
 */
const SHOW_DELAY = 150;
const GIVE_UP_AFTER = 20000;

export function initFormBusy() {
    const overlay = document.querySelector('[data-busy-overlay]');

    if (! overlay) {
        return;
    }

    const status = document.querySelector('[data-busy-status]');
    let showTimer = null;
    let giveUpTimer = null;

    const reset = () => {
        window.clearTimeout(showTimer);
        window.clearTimeout(giveUpTimer);
        overlay.hidden = true;

        if (status) {
            status.textContent = '';
        }

        document.querySelectorAll('form[data-busy]').forEach((form) => form.removeAttribute('data-busy'));
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (! (form instanceof HTMLFormElement) || ! counts(event, form)) {
            return;
        }

        if (form.hasAttribute('data-busy')) {
            event.preventDefault();

            return;
        }

        form.setAttribute('data-busy', '');
        window.clearTimeout(showTimer);

        showTimer = window.setTimeout(() => {
            overlay.hidden = false;

            if (status) {
                status.textContent = status.dataset.text ?? '';
            }

            giveUpTimer = window.setTimeout(reset, GIVE_UP_AFTER);
        }, SHOW_DELAY);
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            reset();
        }
    });
}

function counts(event, form) {
    if (event.defaultPrevented || form.hasAttribute('data-no-busy')) {
        return false;
    }

    // The button that sent the form can override its method and target.
    const submitter = event.submitter;
    const method = (submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'get').toLowerCase();
    const target = (submitter?.getAttribute('formtarget') || form.getAttribute('target') || '_self').toLowerCase();

    return method === 'post' && target === '_self';
}
