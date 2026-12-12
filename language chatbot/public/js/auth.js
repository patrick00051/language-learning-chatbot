'use strict';
const signupForm = document.getElementById('signup-form');
if (signupForm) {
    signupForm.addEventListener('submit', async event => {
        event.preventDefault();
        const message = document.getElementById('signup-message');
        const body = {
            name: document.getElementById('signup-name').value.trim(),
            email: document.getElementById('signup-email').value.trim(),
            password: document.getElementById('signup-password').value,
            confirmPassword: document.getElementById('confirm-password').value,
            role: document.getElementById('signup-role').value
        };
        if (body.password !== body.confirmPassword) {
            showMessage(message, 'Passwords do not match.', 'error');
            return;
        }
        setBusy(signupForm, true);
        try {
            const result = await apiRequest('auth/signup', 'POST', body);
            showMessage(message, result.message, 'success');
            window.location.href = 'Profile.html';
        } catch (error) {
            showMessage(message, error.message, 'error');
            setBusy(signupForm, false);
        }
    });
}
const loginForm = document.getElementById('login-form');
if (loginForm) {
    loginForm.addEventListener('submit', async event => {
        event.preventDefault();
        const message = document.getElementById('login-message');
        setBusy(loginForm, true);
        try {
            const result = await apiRequest('auth/login', 'POST', {
                email: document.getElementById('login-email').value.trim(),
                password: document.getElementById('login-password').value
            });
            showMessage(message, result.message, 'success');
            window.location.href = 'Profile.html';
        } catch (error) {
            showMessage(message, error.message, 'error');
            setBusy(loginForm, false);
        }
    });
}
