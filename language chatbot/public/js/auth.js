'use strict';

// ===== SETTINGS =====
const LOGIN_PAGE = "../frontend/Login.html";
const DEV_MODE = false;

// Development users (kept from Amir's version)
const DEV_USERS = {
    student: { id: 1, name: "Sara Ahmed", role: "student" },
    tutor: { id: 2, name: "Omar Hassan", role: "tutor" },
    admin: { id: 3, name: "Admin User", role: "admin" }
};

// ===== MESSAGES =====
function showMessage(element, message, type) {
    if (!element) return;

    element.textContent = message;
    element.className = "form-message " + type;
}

// ===== FORM LOADING =====
function setFormBusy(form, busy) {
    if (!form) return;

    form.querySelectorAll('button[type="submit"]').forEach(function (button) {
        button.disabled = busy;
    });
}

// ===== API REQUEST =====
// Supports both the shared apiRequest() helper and direct fetch().
async function authRequest(route, method = "GET", body) {

    // Use the shared helper if it is loaded.
    if (typeof apiRequest === "function") {
        return await apiRequest(route, method, body);
    }

    // Otherwise, use fetch directly.
    const options = {
        method: method,
        credentials: "same-origin",
        headers: {
            "Accept": "application/json",
            "X-Linguaflow-Request": "1"
        }
    };

    if (body !== undefined) {
        options.headers["Content-Type"] = "application/json";
        options.body = JSON.stringify(body);
    }

    let response;

    try {
        response = await fetch(
            "../index.php?route=" + encodeURIComponent(route),
            options
        );
    } catch (error) {
        throw new Error("Cannot connect to the PHP server.");
    }

    let result;

    try {
        result = await response.json();
    } catch (error) {
        throw new Error("The server did not return a valid response.");
    }

    if (!response.ok || !result || result.success !== true) {
        const requestError = new Error(
            (result && result.message) || "Request failed."
        );

        requestError.status = response.status;
        throw requestError;
    }

    return result;
}

// ===== USER =====
function getUser() {
    try {
        return JSON.parse(localStorage.getItem("user"));
    } catch (error) {
        return null;
    }
}

// ===== LOGOUT =====
async function logout() {
    try {
        if (!DEV_MODE) {
            await authRequest("auth/logout", "POST");
        }
    } catch (error) {
        console.error("Logout request failed:", error);
    } finally {
        localStorage.removeItem("user");
        localStorage.removeItem("linguaflow_current_user");

        if (DEV_MODE) {
            location.reload();
        } else {
            location.href = LOGIN_PAGE;
        }
    }
}

// ===== ROLE CHECKING =====
function requireRole(allowedRoles) {
    let user = getUser();

    const allowed = user && allowedRoles.includes(user.role);

    if (allowed) return user;

    if (DEV_MODE) {
        user = DEV_USERS[allowedRoles[0]];

        if (user) {
            localStorage.setItem("user", JSON.stringify(user));
            return user;
        }
    }

    location.href = LOGIN_PAGE;
    return null;
}

// ===== DASHBOARD REDIRECTS =====
function getDashboardPage(role) {
    const pages = {
        admin: "../admin/Admindashboard.html",
        student: "../student/dashboard.html",
        tutor: "../frontend/TutorDashboard.html"
    };

    return pages[role] || LOGIN_PAGE;
}

// ===== SIGN UP =====
const signupForm = document.getElementById("signup-form");

if (signupForm) {
    signupForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        event.stopImmediatePropagation();

        const name = document.getElementById("signup-name").value.trim();
        const email = document.getElementById("signup-email").value.trim().toLowerCase();
        const password = document.getElementById("signup-password").value;
        const confirmPassword = document.getElementById("confirm-password").value;
        const role = document.getElementById("signup-role").value;
        const message = document.getElementById("signup-message");

        if (!name || !email || !password || !confirmPassword) {
            showMessage(message, "Please complete all required fields.", "error");
            return;
        }

        if (password.length < 6) {
            showMessage(message, "Password must contain at least 6 characters.", "error");
            return;
        }

        if (password !== confirmPassword) {
            showMessage(message, "Passwords do not match.", "error");
            return;
        }

        try {
            setFormBusy(signupForm, true);

            const result = await authRequest("auth/signup", "POST", {
                name: name,
                email: email,
                password: password,
                confirmPassword: confirmPassword,
                role: role
            });

            if (result.data?.user) localStorage.setItem("user", JSON.stringify(result.data.user));
            showMessage(
                message,
                result.message || "Account created successfully!",
                "success"
            );

            setTimeout(function () {
                window.location.href = role === "tutor"
                    ? "../frontend/TutorDashboard.html"
                    : "../student/dashboard.html";
            }, 1200);

        } catch (error) {
            showMessage(message, error.message, "error");
        } finally {
            setFormBusy(signupForm, false);
        }
    }, true);
}

// ===== LOGIN =====
const loginForm = document.getElementById("login-form");

if (loginForm) {
    loginForm.addEventListener("submit", async function (event) {
        event.preventDefault();
        event.stopImmediatePropagation();

        const email = document.getElementById("login-email").value.trim().toLowerCase();
        const password = document.getElementById("login-password").value;
        const message = document.getElementById("login-message");

        try {
            setFormBusy(loginForm, true);

            const result = await authRequest("auth/login", "POST", {
                email: email,
                password: password
            });

            const user = result.data && result.data.user;

            if (!user || !user.role) {
                throw new Error("The server returned incomplete user information.");
            }

            // Save the authenticated user.
            localStorage.setItem("user", JSON.stringify(user));

            showMessage(
                message,
                result.message || "Login successful!",
                "success"
            );

            // Redirect according to the user's role.
            setTimeout(function () {
                window.location.href = getDashboardPage(user.role);
            }, 500);

        } catch (error) {
            showMessage(message, error.message, "error");
        } finally {
            setFormBusy(loginForm, false);
        }
    }, true);
}
