// Languages page (SR-L1 to SR-L4) connected to the PHP/MySQL backend.

// ===================== CONFIGURATION =====================

const API_BASE = "../../api";

// Languages and levels are loaded from Admin Chatbot Settings.
let LANGS = [];
let LEVELS = [];

const LANG_COLORS = {
  en: "var(--en)",
  fr: "var(--fr)",
  de: "var(--de)",
  es: "var(--es)",
  ar: "var(--ar)"
};

const $ = id => document.getElementById(id);


// ===================== API HELPER =====================

async function api(path, options = {}) {
  const route = path.replace(/^\/+/, "");
  const method = (options.method || "GET").toUpperCase();

  const response = await fetch(`${API_BASE}/${route}`, {
    ...options,
    method,
    credentials: "same-origin",

    headers: {
      "Accept": "application/json",

      ...(options.body ? {
        "Content-Type": "application/json"
      } : {}),

      ...(!["GET", "HEAD"].includes(method) ? {
        "X-LinguaFlow-Request": "1"
      } : {}),

      ...(options.headers || {})
    }
  });

  const type = response.headers.get("content-type") || "";
  const data = type.includes("application/json")
    ? await response.json()
    : null;

  if (!response.ok) {
    throw new Error(
      data?.error ||
      data?.message ||
      `Request failed (${response.status})`
    );
  }

  return data;
}


// ===================== DOM HELPERS =====================

function el(tag, props = {}, text) {
  const n = document.createElement(tag);
  Object.assign(n, props);

  if (text !== undefined) {
    n.textContent = text;
  }

  return n;
}

function showStatus(text, isError = false) {
  const status = $("status");
  status.textContent = text;
  status.classList.toggle("error", isError);
}


// ===================== STUDENT PREFERENCES =====================

let current = null;
let levels = {};

// Keep a copy in the browser so chatbot.js
// (which reads llc.current / llc.levels) shows the same language.

function mirror() {
  try {
    localStorage.setItem("llc.current", JSON.stringify(current));
    localStorage.setItem("llc.levels", JSON.stringify(levels));
  } catch (e) {
    // Storage blocked: ignore.
  }
}


// ===================== RENDER LANGUAGES =====================

function render() {
  const box = $("langs");
  box.replaceChildren();

  LANGS.forEach(l => {
    const level = levels[l.code] || "Beginner";

    const row = el("div", {
      className: "row" + (current === l.code ? " current" : "")
    });

    row.style.setProperty("--c", l.color);

    const name = el("div", { className: "name" }, l.native);

    if (l.rtl) {
      name.lang = "ar";
      name.dir = "rtl";
      name.style.textAlign = "left";
    }

    name.append(el("small", {}, l.name));

    if (current === l.code) {
      name.append(
        el("span", { className: "badge" }, "Current language")
      );
    }

    // Language difficulty levels.
    const set = el("fieldset");

    set.append(
      el("legend", {}, "Level for " + l.name)
    );

    LEVELS.forEach(lv => {
      const lab = el("label", { className: "lv" });

      const radio = el("input", {
        type: "radio",
        name: "level-" + l.code,
        value: lv,
        checked: lv === level
      });

      radio.addEventListener("change", async () => {
        try {
          await api(`/student/languages/${encodeURIComponent(l.code)}`, {
            method: "PUT",
            body: JSON.stringify({ level: lv })
          });

          levels[l.code] = lv;

          mirror();

          showStatus(`Saved: ${l.name}, ${lv}.`);

          render();

        } catch (error) {
          showStatus(error.message, true);
          render();
        }
      });

      lab.append(radio, el("span", {}, lv));
      set.append(lab);
    });

    // Select current language.
    const btn = el(
      "button",
      {
        className: current === l.code ? "btn ghost" : "btn",
        type: "button"
      },
      current === l.code
        ? "Studying " + l.name
        : "Study " + l.name
    );

    btn.addEventListener("click", async () => {
      btn.disabled = true;

      try {
        // Persist the selected level first.
        await api(`/student/languages/${encodeURIComponent(l.code)}`, {
          method: "PUT",
          body: JSON.stringify({
            level: levels[l.code] || LEVELS[0]
          })
        });

        // Then save the current language.
        await api("/student/current-language", {
          method: "PUT",
          body: JSON.stringify({ code: l.code })
        });

        current = l.code;
        levels[l.code] = levels[l.code] || LEVELS[0];

        mirror();

        showStatus(
          `Saved: ${l.name}, ${levels[l.code]}. Opening the chatbot…`
        );

        render();

        window.location.href = "chatbot.html";

      } catch (error) {
        showStatus(error.message, true);
        btn.disabled = false;
      }
    });

    row.append(name, set, btn);
    box.append(row);
  });
}


// ===================== LOAD ADMIN SETTINGS =====================

function loadAvailableLanguages(available) {
  if (!Array.isArray(available) || available.length === 0) {
    throw new Error("No languages are available.");
  }

  // Build language list from backend response.
  LANGS = available.map(language => ({
    code: language.code,
    name: language.name,
    native: language.native,
    color: LANG_COLORS[language.code] || "var(--en)",
    rtl: Boolean(language.rtl)
  }));

  // Get only admin-enabled levels.
  LEVELS = [
    ...new Set(
      available.flatMap(language =>
        Array.isArray(language.levels) ? language.levels : []
      )
    )
  ];

  if (LEVELS.length === 0) {
    throw new Error("No learning levels are available.");
  }
}


// ===================== INITIALIZATION =====================

async function init() {
  const user = requireRole(["student", "tutor"]);

  $("who").textContent = `${user.name} (${user.role})`;

  $("logout").onclick = e => {
    e.preventDefault();
    logout();
  };

  $("menu").onclick = () => {
    $("side").classList.toggle("open");
  };

  try {
    // Load admin-enabled languages and student preferences.
    const [available, mine] = await Promise.all([
      api("/languages"),
      api("/student/languages")
    ]);

    // Apply admin settings.
    loadAvailableLanguages(available);

    // Load student's saved preferences.
    current = mine.current || null;
    levels = mine.levels || {};

    // Remove preferences for languages no longer enabled.
    const availableCodes = LANGS.map(language => language.code);

    Object.keys(levels).forEach(code => {
      if (!availableCodes.includes(code)) {
        delete levels[code];
      }
    });

    // If current language was disabled, don't keep it as current.
    if (current && !availableCodes.includes(current)) {
      current = null;
    }

    // If a saved level was disabled, use the first enabled level.
    Object.keys(levels).forEach(code => {
      if (!LEVELS.includes(levels[code])) {
        levels[code] = LEVELS[0];
      }
    });

    mirror();
    render();

    if (current) {
      const language = LANGS.find(item => item.code === current);

      showStatus(
        language
          ? `Saved: ${language.name}, ${levels[current] || LEVELS[0]}.`
          : "Your language preferences are loaded."
      );
    } else {
      showStatus("Choose a language to get started.");
    }

  } catch (error) {
    console.error("Languages page error:", error);

    showStatus(
      `${error.message} Check that Apache, MySQL, and the backend are running.`,
      true
    );
  }
}


// ===================== START =====================

init();
