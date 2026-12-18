'use strict';
const yearElement = document.getElementById('current-year');
if (yearElement) yearElement.textContent = new Date().getFullYear();

function showMessage(element, message, type) {
    if (!element) return;
    element.textContent = message;
    element.className = 'form-message ' + type;
}

// Relative URL works in both a public document root and a project subfolder.
async function apiRequest(route, method = 'GET', body) {
    const options = {
        method,
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
    };

    if (method !== 'GET') {
        options.headers['X-LinguaFlow-Request'] = '1';
    }

    if (body !== undefined) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    // Separate the route from its query parameters.
    const [routePath, queryString] = route.split('?');

    const url = '../index.php?route=' + encodeURIComponent(routePath)
        + (queryString ? '&' + queryString : '');

    let response;

    try {
        response = await fetch(url, options);
    } catch {
        throw new Error('Cannot connect to the PHP server.');
    }

    let result;

    try {
        result = await response.json();
    } catch {
        throw new Error('Server did not return JSON. Open this page through the PHP server.');
    }

    if (!response.ok || !result.success) {
        const error = new Error(result.message || 'Request failed.');
        error.status = response.status;
        throw error;
    }

    return result;
}

function setBusy(form, busy) {
    form.querySelectorAll('button[type="submit"]').forEach(button => { button.disabled = busy; });
}

// Remove the old demo's localStorage copies (which contained plain passwords).
try {
    localStorage.removeItem('linguaflow_users');
    localStorage.removeItem('linguaflow_current_user');
} catch { /* Storage may be disabled; the server session still works. */ }

// ===== LOGOUT =====
document.addEventListener('click', async function (event) {
    const logoutLink = event.target.closest('#logout');

    if (!logoutLink) return;

    event.preventDefault();

    try {
        await apiRequest('auth/logout', 'POST');

        localStorage.removeItem('user');
        window.location.href = '../frontend/login.html';

    } catch (error) {
        console.error('Logout failed:', error);
        alert('Unable to log out. Please try again.');
    }
});

