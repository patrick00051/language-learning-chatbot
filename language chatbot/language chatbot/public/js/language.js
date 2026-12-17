// ===== user + sidebar buttons =====
const user = requireRole(["student", "tutor"]);
document.getElementById("who").textContent = user.name + " (" + user.role + ")";
document.getElementById("logout").onclick = (e) => { e.preventDefault(); logout(); };
document.getElementById("menu").onclick = () => document.getElementById("side").classList.toggle("open");

// Language and level selection (SR-L1 to SR-L4).
// Phase 1 has no backend, so the "student profile" is saved in the browser's localStorage.
// Other pages (quiz, documents, dashboard) can read these two keys:
//   llc.current -> language code of the language being studied, e.g. "fr"
//   llc.levels  -> { en: "Beginner", fr: "Intermediate", ... } one level per language
const LANGS = [
  { code: "en", name: "English", native: "English", color: "var(--en)" },
  { code: "fr", name: "French", native: "Français", color: "var(--fr)" },
  { code: "de", name: "German", native: "Deutsch", color: "var(--de)" },
  { code: "es", name: "Spanish", native: "Español", color: "var(--es)" },
  { code: "ar", name: "Arabic", native: "العربية", color: "var(--ar)", rtl: true }
];
const LEVELS = ["Beginner", "Intermediate", "Advanced"];

function load(key, fallback) {
  try { const v = localStorage.getItem(key); return v ? JSON.parse(v) : fallback; }
  catch (e) { return fallback; }
}
function save(key, value) {
  try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* storage blocked: page still works for this visit */ }
}

let current = load("llc.current", null);
let levels = load("llc.levels", {});

function el(tag, props = {}, text) {
  const n = document.createElement(tag);
  Object.assign(n, props);
  if (text !== undefined) n.textContent = text;
  return n;
}

function render() {
  const box = document.getElementById("langs");
  box.replaceChildren();
  LANGS.forEach(l => {
    const level = levels[l.code] || "Beginner";
    const row = el("div", { className: "row" + (current === l.code ? " current" : "") });
    row.style.setProperty("--c", l.color);

    const name = el("div", { className: "name" }, l.native);
    if (l.rtl) { name.lang = "ar"; name.dir = "rtl"; name.style.textAlign = "left"; }
    name.append(el("small", {}, l.name));
    if (current === l.code) name.append(el("span", { className: "badge" }, "Current language"));

    const set = el("fieldset");
    set.append(el("legend", {}, "Level for " + l.name));
    LEVELS.forEach(lv => {
      const lab = el("label", { className: "lv" });
      const r = el("input", { type: "radio", name: "level-" + l.code, value: lv, checked: lv === level });
      r.addEventListener("change", () => {
        levels[l.code] = lv;
        save("llc.levels", levels);
        if (current === l.code) message(l);
        render();
      });
      lab.append(r, el("span", {}, lv));
      set.append(lab);
    });

    const btn = el("button", { className: current === l.code ? "btn ghost" : "btn", type: "button" },
      current === l.code ? "Studying " + l.name : "Study " + l.name);
    btn.addEventListener("click", () => {
      current = l.code;
      levels[l.code] = levels[l.code] || "Beginner";
      save("llc.current", current);
      save("llc.levels", levels);
      location.href = "chatbot.html";   // go to the chatbot in this language
    });

    row.append(name, set, btn);
    box.append(row);
  });
  if (current && !document.getElementById("status").textContent) {
    message(LANGS.find(l => l.code === current), true);
  }
}

function message(l, quiet) {
  const s = document.getElementById("status");
  s.replaceChildren(
    document.createTextNode("Saved: " + l.name + ", " + (levels[l.code] || "Beginner") + ". "),
    el("a", { href: "chatbot.html" }, "Start chatting"),
    el("a", { href: "quiz.html" }, "Take a quiz"),
    el("a", { href: "documents.html" }, "Browse documents")
  );
}

render();
if (!current) document.getElementById("status").textContent = "Choose a language to get started.";