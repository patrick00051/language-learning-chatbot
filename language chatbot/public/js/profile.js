'use strict';
const profileForm = document.getElementById('profile-form');
const profileMessage = document.getElementById('profile-message');
const deleteForm = document.getElementById('delete-form');
const profileStatus = document.getElementById('profile-status');

function renderProfile(user) {
    if (user.role === 'tutor') mountTutorNavigation('Profile');
    document.getElementById('tutor-link').hidden = user.role !== 'tutor';
    document.getElementById('profile-heading').textContent = user.name + "'s Profile";
    document.getElementById('profile-avatar').textContent = Array.from(user.name)[0].toUpperCase();
    document.getElementById('profile-name').value = user.name;
    document.getElementById('profile-email').value = user.email;
    document.getElementById('profile-role').value = user.role.charAt(0).toUpperCase() + user.role.slice(1);
    document.getElementById('preferred-language').value = user.preferredLanguage;
    document.getElementById('learning-goal').value = user.learningGoal;
    if (deleteForm) document.getElementById('delete-section').hidden = user.role === 'admin';
    profileForm.hidden = false;
}

function handleProfileError(error, element) {
    if (error.status === 401) {
        window.location.replace('Login.html');
        return;
    }
    showMessage(element, error.message, 'error');
}

async function loadProfile() {
    try {
        const result = await apiRequest('profile');
        renderProfile(result.data.user);
    } catch (error) { handleProfileError(error, profileStatus); }
}

profileForm.addEventListener('submit', async event => {
    event.preventDefault();
    setBusy(profileForm, true);
    try {
        const result = await apiRequest('profile', 'PUT', {
            name: document.getElementById('profile-name').value.trim(),
            preferredLanguage: document.getElementById('preferred-language').value,
            learningGoal: document.getElementById('learning-goal').value
        });
        renderProfile(result.data.user);
        showMessage(profileMessage, result.message, 'success');
    } catch (error) { handleProfileError(error, profileMessage); }
    finally { setBusy(profileForm, false); }
});

document.getElementById('logout-link').addEventListener('click', async event => {
    event.preventDefault();
    try {
        await apiRequest('auth/logout', 'POST');
        localStorage.removeItem('user');
        window.location.href = 'Home.html';
    } catch (error) { showMessage(profileStatus, error.message, 'error'); }
});

deleteForm?.addEventListener('submit', async event => {
    event.preventDefault();
    if (!window.confirm('Permanently delete your account? This cannot be undone.')) return;
    setBusy(deleteForm, true);
    try {
        await apiRequest('profile', 'DELETE', { password: document.getElementById('delete-password').value });
        window.location.replace('Home.html');
    } catch (error) { handleProfileError(error, document.getElementById('delete-message')); }
    finally { setBusy(deleteForm, false); }
});

loadProfile();
