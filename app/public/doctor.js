'use strict';

const form = document.querySelector('form');
const sql = form.elements.sql;
const lines = document.querySelector('#lines');
const results = document.querySelector('#results');
const loading = document.querySelector('#loading');
const errorBox = document.querySelector('#error');
function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = false;
    errorBox.focus({ preventScroll: true });
    errorBox.scrollIntoView({ block: 'nearest' });
}

const submit = form.querySelector('[type=submit]');

function updateLines() {
    lines.textContent = sql.value.split('\n').map((_, i) => i + 1).join('\n');
    lines.scrollTop = sql.scrollTop;
}
sql.addEventListener('input', updateLines);
sql.addEventListener('scroll', () => { lines.scrollTop = sql.scrollTop; });
updateLines();
new ResizeObserver(() => { lines.style.height = sql.offsetHeight + "px"; }).observe(sql);

document.addEventListener('click', async event => {
    const button = event.target.closest('button');
    if (!button) return;
    if (button.dataset.query) {
        sql.value = button.dataset.query;
        updateLines();
        sql.focus();
    }
    if (button.dataset.copy) {
        const target = document.getElementById(button.dataset.copy);
        button.disabled = true;
        try {
            await navigator.clipboard.writeText(target.value ?? target.textContent);
            button.textContent = 'Copied!';
        } catch {
            button.textContent = 'Select and copy manually';
        }
        setTimeout(() => {
            button.textContent = 'Copy SQL';
            button.disabled = false;
        }, 1800);
    }
});

form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submit.disabled) return;
    const body = new FormData(form);
    submit.disabled = true;
    results.hidden = errorBox.hidden = true;
    loading.hidden = false;
    loading.scrollIntoView({ block: 'nearest' });
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 300000);
    try {
        const response = await fetch(form.action, {
            method: 'POST', body, headers: { Accept: 'application/json' },
            signal: controller.signal, redirect: 'error'
        });
        const data = await response.json().catch(() => null);
        if (!response.ok || typeof data?.html !== 'string') {
            const messages = {
                419: 'Session expired. Copy your SQL before refreshing.',
                429: 'Request limit reached. Try again in a minute.',
                422: data?.message,
                503: data?.message
            };
            showError(messages[response.status] || 'Analysis failed. Please try again.');
            return;
        }
        // Same-origin Blade fragment. Only ReportMarkdown emits formatted HTML.
        results.innerHTML = data.html;
        results.hidden = false;
        loading.hidden = true;
        results.focus({ preventScroll: true });
        results.scrollIntoView({ block: 'start' });
    } catch (error) {
        showError(error.name === 'AbortError'
            ? 'Analysis timed out. Try again without Gemini.'
            : 'Unable to reach the server. Check your connection and retry.');
    } finally {
        clearTimeout(timer);
        loading.hidden = true;
        submit.disabled = false;
    }
});
