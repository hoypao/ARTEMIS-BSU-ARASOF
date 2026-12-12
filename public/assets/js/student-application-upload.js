(() => {
    'use strict';

    const form = document.querySelector('form[data-upload-complete-url]');
    if (!form) return;

    const dialog = form.closest('dialog');
    const screens = form.querySelectorAll('[data-application-screen]');
    const submit = form.querySelector('#applySubmitBtn');
    const submitText = submit.querySelector('span');
    const back = form.querySelector('#applyBackBtn');
    const close = form.querySelector('.apply-modal-close');
    const panel = form.querySelector('[data-application-upload]');
    const meter = panel.querySelector('[data-upload-meter]');
    const progress = meter.querySelector('progress');
    const status = meter.querySelector('[data-upload-status]');
    const percentage = meter.querySelector('[data-upload-percent]');
    const error = panel.querySelector('[data-upload-error]');
    const login = panel.querySelector('[data-upload-login]');
    const sessionExpired = 'Your session expired. Sign in in a new tab, then return here and retry.';
    let locked = false;
    let refreshSession = false;

    function lockForm(lock) {
        locked = lock;
        for (const screen of screens) screen.inert = lock;
        close.disabled = back.disabled = lock;
        submit.disabled = lock || submit.hidden;
    }

    function showProgress(message, value) {
        panel.hidden = false;
        panel.removeAttribute('data-failed');
        meter.hidden = false;
        error.hidden = login.hidden = true;
        if (status.textContent !== message) status.textContent = message;
        if (value === undefined) progress.removeAttribute('value');
        else progress.value = value;
        percentage.textContent = value === undefined ? '' : value + '%';
    }

    function showError(message) {
        lockForm(false);
        submitText.textContent = 'Retry submission';
        panel.hidden = false;
        panel.setAttribute('data-failed', '');
        meter.hidden = true;
        error.hidden = false;
        login.hidden = !refreshSession;
        error.textContent = message + ' Your details and attachments are still here.';
    }

    async function refreshCsrfToken() {
        const response = await fetch(form.dataset.uploadCompleteUrl, { headers: { Accept: 'text/html' } });
        if (!response.ok || response.redirected) return false;
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const token = page.querySelector('form[data-upload-complete-url] [name="csrf_token"]')?.value;
        if (!token) return false;
        form.elements.csrf_token.value = token;
        refreshSession = false;
        return true;
    }

    dialog.addEventListener('cancel', event => {
        if (locked) event.preventDefault();
    });

    form.addEventListener('reset', () => {
        panel.hidden = true;
        error.textContent = '';
        submitText.textContent = 'Submit application';
    });

    form.addEventListener('artemis:drive-upload', event => {
        event.preventDefault();
        const { phase, message } = event.detail;
        if (phase === 'error') {
            showError(message);
        } else {
            lockForm(phase !== 'ready');
            submitText.textContent = 'Submitting…';
            showProgress(message);
        }
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (locked) return;
        lockForm(true);
        submitText.textContent = 'Submitting…';

        if (refreshSession) {
            showProgress('Checking your session…');
            try {
                if (!await refreshCsrfToken()) {
                    showError(sessionExpired);
                    return;
                }
            } catch {
                showError('Could not check your session. Check your connection and retry.');
                return;
            }
        }

        const request = new XMLHttpRequest();
        request.upload.addEventListener('progress', event => {
            if (event.lengthComputable && event.total > 0) showProgress('Uploading evidence…', Math.floor(event.loaded * 100 / event.total));
        });
        request.upload.addEventListener('load', () => showProgress('Checking your submission…', 100));
        request.addEventListener('load', () => {
            const response = request.response;
            if (request.status === 201 && response?.submitted === true) {
                showProgress('Application submitted. Opening My Applications…', 100);
                window.location.assign(form.dataset.uploadCompleteUrl);
                return;
            }

            const returnedToLogin = request.responseURL && new URL(request.responseURL).pathname === new URL(login.href).pathname;
            if (request.status === 419 || request.status === 401 || returnedToLogin) {
                refreshSession = true;
                showError(sessionExpired);
            } else if (request.status === 413) {
                showError('The total upload is too large. Choose smaller files and retry.');
            } else if ([400, 409, 422].includes(request.status) && typeof response?.message === 'string') {
                showError(response.message);
            } else {
                showError('We couldn’t confirm your submission. Please try again.');
            }
        });
        request.addEventListener('error', () => showError('The connection was interrupted. Check your connection and retry.'));
        request.addEventListener('timeout', () => showError('The upload took too long. Please try again.'));
        request.addEventListener('abort', () => showError('The upload stopped. Please try again.'));

        try {
            request.open('POST', form.action);
            request.setRequestHeader('Accept', 'application/json');
            request.responseType = 'json';
            request.timeout = 600000;
            showProgress('Uploading evidence…', 0);
            request.send(new FormData(form));
        } catch {
            showError('The upload could not start. Please try again.');
        }
    });
})();
