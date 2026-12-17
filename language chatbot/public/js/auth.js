
// ===== SETTINGS =====
const ROOT = document.body.dataset.root || "";
const LOGIN_PAGE = "Shome/login.html";
const DEV_MODE = false;

// ===== USER =====
function getUser() {
    try {
        return JSON.parse(localStorage.getItem("user"));
    } catch {
        return null;
    }
}

function logout() {
    localStorage.removeItem("user");

    fetch("../public/?route=auth%2Flogout", {
        method: "POST",
        credentials: "same-origin"
    }).finally(() => {
        location.href = ROOT + LOGIN_PAGE;
    });
}

function requireRole(allowedRoles) {
    let user = getUser();
    const allowed = user && allowedRoles.includes(user.role);

    if (allowed) return user;

    if (DEV_MODE) {
        return null;
    }

    location.href = ROOT + LOGIN_PAGE;
    return null;
}

// ===== REAL LOGIN =====
const authLoginForm = document.getElementById("login-form");

if (authLoginForm) {

    authLoginForm.addEventListener("submit", async function (e) {

        e.preventDefault();

        const email = document.getElementById("login-email").value.trim();
        const password = document.getElementById("login-password").value;

        const message = document.getElementById("login-message");
        const button = authLoginForm.querySelector('button[type="submit"]');

        message.textContent = "Logging in...";
        button.disabled = true;

        try {

            const response = await fetch("../public/?route=auth%2Flogin", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-Linguaflow-Request": "1"
                },
                credentials: "same-origin",
                body: JSON.stringify({
                    email: email,
                    password: password
                })
            });

            const result = await response.json();

            if (!response.ok || result.success !== true) {
                throw new Error(result.message || "Login failed.");
            }

            const user = result.data.user;

            // Save authenticated user information.
            localStorage.setItem("user", JSON.stringify(user));

            message.textContent = "Login successful!";

            // Redirect according to role.
            if (user.role === "admin") {
    window.location.href = "../admin/Admindashboard.html";
} 
else if (user.role === "student") {
    window.location.href = "../student/StudentDashboard.html";
} 
else if (user.role === "tutor") {
    window.location.href = "../tutor/TutorDashboard.html";
}
        } catch (error) {

            message.textContent = error.message;

        } finally {

            button.disabled = false;

        }
    });
}
