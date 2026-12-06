/**
 * Forms with data-confirm ask first in the shared <dialog>, then submit with confirmed=1.
 * Every form disables its button while the request runs, so an action cannot be sent twice.
 */
export function initConfirmations() {
    const dialog = document.getElementById('confirm-dialog');
    let pendingForm = null;

    dialog?.querySelector('[data-confirm-cancel]').addEventListener('click', () => {
        pendingForm = null;
        dialog.close();
    });

    dialog?.querySelector('[data-confirm-accept]').addEventListener('click', () => {
        const form = pendingForm;
        pendingForm = null;
        dialog.close();
        form.querySelector('input[name="confirmed"]').value = '1';
        form.requestSubmit();
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        const confirmed = form.querySelector('input[name="confirmed"]');

        if (form.dataset.confirm && confirmed?.value !== '1') {
            event.preventDefault();
            pendingForm = form;
            dialog.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
            dialog.showModal();
            return;
        }

        const button = form.querySelector('button[type="submit"]');
        if (button) {
            button.disabled = true;
            button.textContent = button.dataset.busyLabel || 'Working…';
        }
    });
}
