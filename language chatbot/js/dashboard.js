// Sample data. In Phase 1 there is no backend, so the page reads from these arrays.
const LANGS = {
  en: { name: "English", native: "English", color: "var(--en)" },
  fr: { name: "French", native: "Français", color: "var(--fr)" },
  de: { name: "German", native: "Deutsch", color: "var(--de)" },
  es: { name: "Spanish", native: "Español", color: "var(--es)" },
  ar: { name: "Arabic", native: "العربية", color: "var(--ar)", rtl: true }
};
const SAMPLE_RESULTS = [
  { lang: "en", level: "Intermediate", date: "2026-10-17", score: 8 },
  { lang: "fr", level: "Beginner", date: "2026-10-16", score: 6 },
  { lang: "en", level: "Intermediate", date: "2026-10-14", score: 7 },
  { lang: "ar", level: "Beginner", date: "2026-10-12", score: 9 },
  { lang: "en", level: "Beginner", date: "2026-10-09", score: 9 },
  { lang: "fr", level: "Beginner", date: "2026-10-05", score: 5 }
];
// Use results saved by the Quiz page if there are any; otherwise show the sample data.
let saved = [];
try { saved = JSON.parse(localStorage.getItem("llc.results") || "[]"); } catch (e) { saved = []; }
const RESULTS = saved.length ? saved : SAMPLE_RESULTS;
const SAMPLE_CONVERSATIONS = [
  { id: 1, lang: "en", date: "2026-10-17", title: "Practising the past simple", messages: [
    { from: "bot", text: "Let's practise the past simple. What did you do yesterday?" },
    { from: "me", text: "I go to the library and read a book." },
    { from: "bot", text: "Nearly! Use the past form of 'go': \"I went to the library and read a book.\"" }] },
  { id: 2, lang: "en", date: "2026-10-10", title: "Ordering food in a restaurant", messages: [
    { from: "bot", text: "Imagine you are in a restaurant. How do you ask for the menu?" },
    { from: "me", text: "Could I see the menu, please?" },
    { from: "bot", text: "Perfect. That is polite and natural." }] },
  { id: 3, lang: "fr", date: "2026-10-16", title: "Se présenter", messages: [
    { from: "bot", text: "Bonjour ! Comment vous appelez-vous ?" },
    { from: "me", text: "Je m'appelle Sara." },
    { from: "bot", text: "Enchanté, Sara ! Vous habitez où ?" }] },
  { id: 4, lang: "ar", date: "2026-10-12", title: "التحيات", messages: [
    { from: "bot", text: "مرحباً! كيف حالك اليوم؟" },
    { from: "me", text: "أنا بخير، شكراً." },
    { from: "bot", text: "ممتاز! لنتعلم تحيات جديدة." }] }
];
// Use conversations saved by the Chatbot page if there are any; otherwise show the sample data.
let savedConvos = [];
try { savedConvos = JSON.parse(localStorage.getItem("llc.conversations") || "[]"); } catch (e) { savedConvos = []; }
const CONVERSATIONS = savedConvos.length ? savedConvos : SAMPLE_CONVERSATIONS;

const $ = id => document.getElementById(id);
function el(tag, props = {}, text) {
  const n = document.createElement(tag);
  Object.assign(n, props);
  if (text !== undefined) n.textContent = text;
  return n;
}
const fmt = iso => new Date(iso + "T00:00:00").toLocaleDateString("en-GB", { day: "numeric", month: "short", year: "numeric" });

// Progress per language (SR-D1)
function renderLanguages() {
  const box = $("languages");
  const studied = Object.keys(LANGS).filter(k => RESULTS.some(r => r.lang === k));
  if (!studied.length) {
    box.append(el("p", { className: "empty" }, "You have not started a language yet. Choose one on the Languages page."));
    return;
  }
  studied.forEach(k => {
    const rs = RESULTS.filter(r => r.lang === k);
    const avg = rs.reduce((s, r) => s + r.score, 0) / rs.length;
    const row = el("div", { className: "lang" });
    row.style.setProperty("--c", LANGS[k].color);
    const name = el("div", { className: "name" }, LANGS[k].native);
    name.append(el("small", {}, LANGS[k].name));
    const bar = el("div", { className: "bar", role: "progressbar" });
    bar.setAttribute("aria-valuenow", Math.round(avg * 10));
    bar.setAttribute("aria-valuemin", 0);
    bar.setAttribute("aria-valuemax", 100);
    bar.setAttribute("aria-label", LANGS[k].name + " average score");
    const fill = el("i"); fill.style.width = avg * 10 + "%"; bar.append(fill);
    const stat = el("div", { className: "stat" });
    stat.append(el("b", {}, avg.toFixed(1) + " / 10"), el("span", {}, rs.length + (rs.length === 1 ? " quiz completed" : " quizzes completed")));
    row.append(name, bar, stat);
    box.append(row);
  });
}

// Last 5 quiz results (SR-D2)
function renderResults() {
  const box = $("results");
  const last = [...RESULTS].sort((a, b) => b.date.localeCompare(a.date)).slice(0, 5);
  if (!last.length) {
    box.append(el("p", { className: "empty" }, "No quiz results yet. Take your first quiz to see your score here."));
    return;
  }
  const t = el("table");
  const head = el("tr");
  ["Language", "Level", "Date", "Score"].forEach(h => head.append(el("th", { scope: "col" }, h)));
  t.append(head);
  last.forEach(r => {
    const tr = el("tr");
    const c1 = el("td"); const dot = el("span", { className: "dot" }); dot.style.setProperty("--c", LANGS[r.lang].color);
    c1.append(dot, LANGS[r.lang].name);
    tr.append(c1, el("td", {}, r.level), el("td", {}, fmt(r.date)), el("td", {}, r.score + " / 10"));
    t.append(tr);
  });
  box.append(t);
}

// Conversation history (SR-D3, SR-D4, SR-D5)
function renderHistory() {
  const list = $("list");
  list.replaceChildren();
  if (!CONVERSATIONS.length) {
    list.append(el("p", { className: "empty" }, "No conversations yet. Start chatting with the chatbot to see them here."));
    return;
  }
  Object.keys(LANGS).filter(k => CONVERSATIONS.some(c => c.lang === k)).forEach(k => {
    const g = el("div", { className: "group" });
    g.style.setProperty("--c", LANGS[k].color);
    g.append(el("h3", {}, LANGS[k].name));
    CONVERSATIONS.filter(c => c.lang === k).sort((a, b) => b.date.localeCompare(a.date)).forEach(c => {
      const b = el("button", { className: "conv", type: "button" });
      const t = el("span", { className: "t" }, c.title);
      if (LANGS[k].rtl) { t.dir = "rtl"; t.lang = "ar"; }
      b.append(t, el("span", { className: "d" }, fmt(c.date)));
      b.addEventListener("click", () => openConversation(c));
      g.append(b);
    });
    list.append(g);
  });
}

function openConversation(c) {
  const rtl = LANGS[c.lang].rtl;
  $("vtitle").textContent = LANGS[c.lang].name + ": " + c.title + " (" + fmt(c.date) + ")";
  const box = $("vmsgs"); box.replaceChildren();
  c.messages.forEach(m => {
    const d = el("div", { className: "msg" + (m.from === "me" ? " me" : "") });
    d.append(el("small", {}, m.from === "me" ? "You" : "Chatbot"), el("span", {}, m.text));
    if (rtl) { d.lastChild.dir = "rtl"; d.lastChild.lang = "ar"; d.lastChild.style.display = "block"; }
    box.append(d);
  });
  $("list").hidden = true;
  $("viewer").hidden = false;
  $("back").focus();
}

$("histBtn").addEventListener("click", () => {
  const h = $("history");
  const open = h.hidden;
  h.hidden = !open;
  $("histBtn").setAttribute("aria-expanded", String(open));
  $("histBtn").textContent = open ? "Hide conversation history" : "Conversation history";
  if (open) { $("list").hidden = false; $("viewer").hidden = true; }
});
$("back").addEventListener("click", () => { $("viewer").hidden = true; $("list").hidden = false; });

renderLanguages();
renderResults();
renderHistory();
