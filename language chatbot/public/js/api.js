
// ===== API HELPER =====

const API_BASE = "http://localhost/language-learning-chatbot/language%20chatbot/public/";

async function api(path, options = {}) {
    const request = {
        method: options.method || "GET",
        headers: {
            "X-Linguaflow-Request": "1"
        },
        credentials: "same-origin"
    };

    if (options.body !== undefined) {
        request.headers["Content-Type"] = "application/json";
        request.body = JSON.stringify(options.body);
    }

    let response;

    try {
        const route = path.replace(/^\/+/, "");
        const requestPath = route.split("?");
        const endpoint = requestPath[0];
        const query = requestPath[1] ? "&" + requestPath[1] : "";

        response = await fetch(
            API_BASE + "?route=" + encodeURIComponent(endpoint) + query,
            request
        );

    } catch (e) {
        throw new Error("Cannot reach the server. Is Apache running?");
    }

    let answer = null;

    try {
        answer = await response.json();
    } catch (e) {
        // Response was not JSON.
    }

    if (!response.ok || !answer || answer.success !== true) {
        const error = new Error(
            (answer && answer.message) ||
            "Request failed (" + response.status + ")."
        );

        error.status = response.status;
        error.errors = (answer && answer.errors) || {};

        throw error;
    }

    return answer.data;
}


// ===== QUERY STRING =====

function queryString(params) {
    const q = new URLSearchParams();

    for (const key in params) {
        if (
            params[key] !== "" &&
            params[key] !== null &&
            params[key] !== undefined
        ) {
            q.set(key, params[key]);
        }
    }

    const text = q.toString();

    return text ? "?" + text : "";
}


// ===== HTML SECURITY =====

function escapeHtml(text) {
    return String(text === null || text === undefined ? "" : text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
}


// ===== DEBOUNCE =====

function debounce(fn, ms = 300) {
    let timer;

    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), ms);
    };
}


// ===== TIME FORMAT =====

function shortTime(mysqlDate) {
    const d = new Date(String(mysqlDate).replace(" ", "T"));

    return isNaN(d)
        ? ""
        : d.toLocaleTimeString([], {
            hour: "2-digit",
            minute: "2-digit"
        });
}


// ===== ERROR HANDLING =====

function showError(error) {
    alert(error.message || "Something went wrong.");
}
