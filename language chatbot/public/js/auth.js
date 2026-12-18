'use strict';

// ===== SETTINGS =====
const ROOT = document.body.dataset.root || "";
const LOGIN_PAGE = "Shome/login.html";
const DEV_MODE = false;


const DEV_USERS = {
    student: { id: 1, name: "Sara Ahmed", role: "student" },
    tutor:   { id: 2, name: "Omar Hassan", role: "tutor" },
    admin:   { id: 3, name: "Admin User", role: "admin" }
};

// ===== MESSAGES =====
function showMessage(element, message, type) {
    if (!element) return;

    element.textContent = message;
    element.className = "form-message " + type;
}

// ===== USER =====
function getUser() {
    try {
        return JSON.parse(localStorage.getItem("user"));
    } catch {
        return null;
    }
}


async function logout() {
    try {
        if (!DEV_MODE) {
            await apiRequest("auth/logout", "POST");
        }
    } catch (error) {
        console.error("Logout request failed:", error);
    } finally {
        localStorage.removeItem("user");

        if (DEV_MODE) {
            location.reload();
        } else {
            location.href = ROOT + LOGIN_PAGE;
        }
    }
}


function requireRole(allowedRoles) {
    let user = getUser();
    const allowed = user && allowedRoles.includes(user.role);

    if (allowed) return user;

    if (DEV_MODE) {
        user = DEV_USERS[allowedRoles[0]];
        localStorage.setItem("user", JSON.stringify(user));
        return user;
    }

    location.href = ROOT + LOGIN_PAGE;
    return null;
}

// ===== SIGN UP - PHP BACKEND =====
const signupForm = document.getElementById("signup-form");

if (signupForm) {
    signupForm.addEventListener("submit", async function (event) {
        event.preventDefault();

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
            setBusy(signupForm, true);

            const result = await apiRequest("auth/signup", "POST", {
    name: name,
    email: email,
    password: password,
    confirmPassword: confirmPassword,
    role: role
});
            showMessage(
                message,
                result.message || "Account created successfully!",
                "success"
            );

            setTimeout(function () {
                window.location.href = role === "tutor"
                    ? "../tutor/index.html"
                    : "../student/dashboard.html";
            }, 1200);

        } catch (error) {
            showMessage(message, error.message, "error");
        } finally {
            setBusy(signupForm, false);
        }
    });
}

// ===== LOGIN - PHP BACKEND =====
const loginForm = document.getElementById("login-form");

if (loginForm) {
    loginForm.addEventListener("submit", async function (event) {
        event.preventDefault();

        const email = document.getElementById("login-email").value.trim().toLowerCase();
        const password = document.getElementById("login-password").value;
        const message = document.getElementById("login-message");

        try {
            setBusy(loginForm, true);

            const result = await apiRequest("auth/login", "POST", {
                email: email,
                password: password
            });

            showMessage(
                message,
                result.message || "Login successful!",
                "success"
            );

            // Keep the returned user information for frontend display.
            localStorage.setItem("user", JSON.stringify(result.data.user));

        } catch (error) {
            showMessage(message, error.message, "error");
        } finally {
            setBusy(loginForm, false);
        }
    });
}

