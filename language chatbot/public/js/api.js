// ===== API HELPER (load after auth.js, before the page script) =====
const API_BASE = "http://localhost/language-learning-chatbot/language%20chatbot/public/";

// api("/admin/users")                                  -> GET
// api("/admin/users", { method: "POST", body: {...} }) -> POST with JSON
// Returns the "data" part of the answer. On a problem it throws an Error whose
//   .message is readable and .errors holds per-field messages (e.g. { email: "..." }).
async function api(path, options = {}) {
  const request = { method: options.method || "GET", headers: {}, credentials: "same-origin" };
  if (options.body !== undefined) {
    request.headers["Content-Type"] = "application/json";
    request.body = JSON.stringify(options.body);
  }

  let response;
  try {
    const route = path.replace(/^\/+/, "");
response = await fetch(API_BASE + "?route=" + encodeURIComponent(route), request);
  } catch (e) {
    throw new Error("Cannot reach the server. Is Apache running?");
  }

  let answer = null;
  try { answer = await response.json(); } catch (e) { /* not JSON */ }

  if (!response.ok || !answer || answer.success !== true) {
    const error = new Error((answer && answer.message) || "Request failed (" + response.status + ").");
    error.status = response.status;
    error.errors = (answer && answer.errors) || {};
    throw error;
  }
  return answer.data;
}

// "?a=1&b=2" from an object, skipping empty values
function queryString(params) {
  const q = new URLSearchParams();
  for (const key in params) {
    if (params[key] !== "" && params[key] !== null && params[key] !== undefined) q.set(key, params[key]);
  }
  const text = q.toString();
  return text ? "?" + text : "";
}

// Make text safe to put inside HTML
function escapeHtml(text) {
  return String(text === null || text === undefined ? "" : text)
    .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
}

// Wait 300 ms after the last keystroke before running fn (for search boxes)
function debounce(fn, ms = 300) {
  let timer;
  return (...args) => { clearTimeout(timer); timer = setTimeout(() => fn(...args), ms); };
}

// "2026-12-13 14:05:00" -> "14:05"
function shortTime(mysqlDate) {
  const d = new Date(String(mysqlDate).replace(" ", "T"));
  return isNaN(d) ? "" : d.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
}

// Show an error from api() to the person using the page
function showError(error) {
  alert(error.message || "Something went wrong.");
}