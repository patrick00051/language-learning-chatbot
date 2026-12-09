// Documents page (SR-U1 to SR-U3).
// Each document is a PDF in the "pdfs" folder. To add one, put the file there and add a line to DOCS.
const LANGS = { en: ["English", "var(--en)"], fr: ["French", "var(--fr)"], de: ["German", "var(--de)"], es: ["Spanish", "var(--es)"], ar: ["Arabic", "var(--ar)"] };
const CATS = ["Grammar", "Vocabulary", "Worksheets", "Study Notes"];
const DOCS = [
  { title: "English Grammar Basics", cat: "Grammar", lang: "en", desc: "Grammar rules and examples", file: "english-grammar-basics.pdf" },
  { title: "Daily Vocabulary", cat: "Vocabulary", lang: "en", desc: "New words and meanings", file: "daily-vocabulary.pdf" },
  { title: "Grammar Worksheets", cat: "Worksheets", lang: "en", desc: "Practice exercises", file: "grammar-worksheets.pdf" },
  { title: "Tenses Summary", cat: "Study Notes", lang: "en", desc: "Short notes for revision", file: "tenses-summary.pdf" },
  { title: "French Grammar Basics", cat: "Grammar", lang: "fr", desc: "Articles and key verbs", file: "french-grammar-basics.pdf" },
  { title: "French Greetings and Numbers", cat: "Vocabulary", lang: "fr", desc: "Useful words for beginners", file: "french-greetings-numbers.pdf" },
  { title: "German Articles Basics", cat: "Grammar", lang: "de", desc: "der, die, das explained", file: "german-articles-basics.pdf" },
  { title: "German Practice Exercises", cat: "Worksheets", lang: "de", desc: "Verbs and everyday sentences", file: "german-practice-exercises.pdf" },
  { title: "Spanish Daily Words", cat: "Vocabulary", lang: "es", desc: "Everyday words with examples", file: "spanish-daily-words.pdf" },
  { title: "Spanish Verbs Summary", cat: "Study Notes", lang: "es", desc: "Ser, estar, and regular verbs", file: "spanish-verbs-summary.pdf" },
  { title: "Arabic Greetings", cat: "Vocabulary", lang: "ar", desc: "Greetings with transliteration", file: "arabic-greetings.pdf" },
  { title: "Arabic Alphabet Notes", cat: "Study Notes", lang: "ar", desc: "Reading and writing basics", file: "arabic-alphabet-notes.pdf" }
];

const $ = id => document.getElementById(id);
function el(tag, props = {}, text) {
  const n = document.createElement(tag);
  Object.assign(n, props);
  if (text !== undefined) n.textContent = text;
  return n;
}
function chips(boxId, name, items) {
  items.forEach(([value, text]) => {
    const lab = el("label", { className: "chip" });
    lab.append(el("input", { type: "radio", name, value, checked: value === "all" }), el("span", {}, text));
    lab.querySelector("input").addEventListener("change", render);
    $(boxId).append(lab);
  });
}
const picked = name => document.querySelector('input[name="' + name + '"]:checked').value;

// Start on the language chosen on the Languages page, if any (the student can still change it).
let startLang = "all";
try { const c = JSON.parse(localStorage.getItem("llc.current")); if (c && LANGS[c]) startLang = c; } catch (e) { /* ignore */ }

chips("langs", "lang", [["all", "All languages"], ...Object.entries(LANGS).map(([c, v]) => [c, v[0]])]);
chips("cats", "cat", [["all", "All categories"], ...CATS.map(c => [c, c])]);
document.querySelector('input[name="lang"][value="' + startLang + '"]').checked = true;

function render() {
  const lang = picked("lang"), cat = picked("cat");
  const list = DOCS.filter(d => (lang === "all" || d.lang === lang) && (cat === "all" || d.cat === cat));
  const box = $("docs"); box.replaceChildren();
  $("count").textContent = list.length === 1 ? "Showing 1 document." : "Showing " + list.length + " documents.";
  if (!list.length) {
    const p = el("p", { className: "empty" }, "No documents match these filters yet. ");
    const b = el("button", { className: "btn ghost", type: "button" }, "Show all documents");
    b.addEventListener("click", () => {
      document.querySelector('input[name="lang"][value="all"]').checked = true;
      document.querySelector('input[name="cat"][value="all"]').checked = true;
      render();
    });
    p.append(b); box.append(p);
    return;
  }
  list.forEach(d => {
    const row = el("div", { className: "doc" });
    row.style.setProperty("--c", LANGS[d.lang][1]);
    const info = el("div");
    info.append(el("h3", {}, d.title), el("p", {}, d.desc));
    const meta = el("div", { className: "meta" });
    meta.append(el("span", { className: "tag" }, d.cat), el("span", { className: "tag" }, LANGS[d.lang][0]), "PDF");
    info.append(meta);
    const acts = el("div", { className: "acts" });
    const url = "pdfs/" + d.file;
    const open = el("a", { className: "btn ghost", href: url, target: "_blank", rel: "noopener" }, "Open");
    open.setAttribute("aria-label", "Open " + d.title);
    const dl = el("a", { className: "btn", href: url, download: d.file }, "Download");
    dl.setAttribute("aria-label", "Download " + d.title);
    acts.append(open, dl);
    row.append(info, acts);
    box.append(row);
  });

}
render();
 const user = requireRole(["student", "tutor"]);
  document.getElementById("who").textContent = user.name + " (" + user.role + ")";
  document.getElementById("logout").onclick = (e) => { e.preventDefault(); logout(); };
  document.getElementById("menu").onclick = () => document.getElementById("side").classList.toggle("open");
