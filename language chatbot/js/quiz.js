// Quiz page (SR-Q1 to SR-Q5). 10 questions per language and level.
// Question format: [question, [four options], index of the correct option]
// To add questions: add a level array with 10 entries under the language in BANK.
const BANK = {
  en: {
    Beginner: [
      ["She ___ a student.", ["is", "are", "am", "be"], 0],
      ["I ___ coffee every morning.", ["drinks", "drink", "drinking", "drunk"], 1],
      ["What is the plural of 'child'?", ["childs", "children", "childes", "childrens"], 1],
      ["What is the opposite of 'hot'?", ["cold", "warm", "big", "slow"], 0],
      ["We ___ from Egypt.", ["is", "am", "are", "be"], 2],
      ["I have ___ apple.", ["a", "an", "two", "many"], 1],
      ["What is the past form of 'go'?", ["goed", "went", "gone", "going"], 1],
      ["How ___ are you?", ["old", "many", "much", "age"], 0],
      ["There ___ three books on the table.", ["is", "are", "am", "be"], 1],
      ["Someone says 'Thank you'. What do you reply?", ["You're welcome", "Good night", "See you", "Sorry"], 0]
    ],
    Intermediate: [
      ["If I ___ more time, I would travel.", ["have", "had", "will have", "having"], 1],
      ["She has lived here ___ 2020.", ["for", "since", "from", "during"], 1],
      ["The book ___ by millions of people.", ["reads", "is read", "has reading", "reading"], 1],
      ["He asked me where ___.", ["I lived", "did I live", "do I live", "lived I"], 0],
      ["I look forward to ___ you.", ["see", "seeing", "saw", "seen"], 1],
      ["Which word means 'enormous'?", ["tiny", "huge", "quiet", "narrow"], 1],
      ["You ___ smoke here. It is forbidden.", ["mustn't", "don't have to", "needn't", "may"], 0],
      ["By the time we arrived, the film ___.", ["already started", "had already started", "has already started", "was already start"], 1],
      ["She is good ___ playing the piano.", ["in", "at", "on", "for"], 1],
      ["Neither of them ___ ready.", ["were", "are", "is", "be"], 2]
    ]
  },
  fr: { Beginner: [
    ["Je ___ étudiant.", ["suis", "es", "est", "êtes"], 0],
    ["How do you say 'thank you' in French?", ["Merci", "Bonjour", "Au revoir", "S'il vous plaît"], 0],
    ["Le contraire de « grand » est...", ["petit", "long", "beau", "jeune"], 0],
    ["J'___ une sœur.", ["ai", "suis", "as", "a"], 0],
    ["Nous ___ au cinéma.", ["vont", "allons", "allez", "va"], 1],
    ["___ pomme est rouge.", ["Le", "La", "Les", "Un"], 1],
    ["Elle ___ français.", ["parle", "parles", "parlons", "parlent"], 0],
    ["Combien font 2 + 3 ?", ["quatre", "cinq", "six", "trois"], 1],
    ["Quel jour vient après lundi ?", ["mardi", "dimanche", "mercredi", "samedi"], 0],
    ["Tu ___ quel âge ?", ["as", "es", "a", "ai"], 0]
  ] },
  de: { Beginner: [
    ["Ich ___ Student.", ["bin", "bist", "ist", "sind"], 0],
    ["How do you say 'good morning' in German?", ["Guten Morgen", "Gute Nacht", "Auf Wiedersehen", "Danke"], 0],
    ["Das ist ___ Buch.", ["ein", "eine", "einen", "einem"], 0],
    ["Wir ___ Kaffee.", ["trinke", "trinkst", "trinken", "trinkt"], 2],
    ["Das Gegenteil von „groß“ ist...", ["klein", "lang", "alt", "schnell"], 0],
    ["Wie ___ du?", ["heißt", "heiße", "heißen", "heiß"], 0],
    ["Ich ___ aus Ägypten.", ["komme", "kommst", "kommt", "kommen"], 0],
    ["Wie viel ist 3 + 4?", ["sechs", "sieben", "acht", "fünf"], 1],
    ["Welcher Tag kommt nach Montag?", ["Dienstag", "Sonntag", "Mittwoch", "Freitag"], 0],
    ["___ Apfel ist rot.", ["Der", "Die", "Das", "Den"], 0]
  ] },
  es: { Beginner: [
    ["Yo ___ estudiante.", ["soy", "eres", "es", "somos"], 0],
    ["How do you say 'thank you' in Spanish?", ["Gracias", "Hola", "Adiós", "Por favor"], 0],
    ["Ella ___ en Madrid.", ["vive", "vivo", "vives", "viven"], 0],
    ["Lo contrario de «grande» es...", ["pequeño", "largo", "bonito", "joven"], 0],
    ["Nosotros ___ al cine.", ["voy", "vas", "vamos", "van"], 2],
    ["___ casa es blanca.", ["El", "La", "Los", "Un"], 1],
    ["Tengo dos ___.", ["libro", "libros", "libres", "libroes"], 1],
    ["¿Cuánto es 2 + 5?", ["seis", "siete", "ocho", "cinco"], 1],
    ["¿Qué día viene después del lunes?", ["martes", "domingo", "miércoles", "sábado"], 0],
    ["¿Cómo ___ llamas?", ["te", "tu", "ti", "se"], 0]
  ] },
  ar: { Beginner: [
    ["ما معنى «شكراً»؟", ["Thank you", "Goodbye", "Sorry", "Please"], 0],
    ["ما هو عكس «كبير»؟", ["صغير", "طويل", "جميل", "سريع"], 0],
    ["ما جمع كلمة «كتاب»؟", ["كتب", "كتابات", "كتابون", "كتابين"], 0],
    ["ما معنى «مرحباً»؟", ["Hello", "Goodbye", "Thanks", "Sorry"], 0],
    ["أيّ يوم يأتي بعد الأحد؟", ["الاثنين", "السبت", "الجمعة", "الأربعاء"], 0],
    ["كم يساوي 2 + 3؟", ["أربعة", "خمسة", "ستة", "ثلاثة"], 1],
    ["متى نقول «صباح الخير»؟", ["في الصباح", "في المساء", "في الليل", "عند النوم"], 0],
    ["ماذا تعني كلمة «أحمر»؟", ["Red", "Blue", "Green", "Black"], 0],
    ["ماذا تعني كلمة «ماء»؟", ["Water", "Milk", "Bread", "Tea"], 0],
    ["ماذا تعني كلمة «بيت»؟", ["House", "Car", "Book", "School"], 0]
  ] }
};
const NAMES = { en: "English", fr: "French", de: "German", es: "Spanish", ar: "Arabic" };
const LEVELS = ["Beginner", "Intermediate", "Advanced"];

const $ = id => document.getElementById(id);
function el(tag, props = {}, text) {
  const n = document.createElement(tag);
  Object.assign(n, props);
  if (text !== undefined) n.textContent = text;
  return n;
}
function load(key, fallback) {
  try { const v = localStorage.getItem(key); return v ? JSON.parse(v) : fallback; } catch (e) { return fallback; }
}
function save(key, value) {
  try { localStorage.setItem(key, JSON.stringify(value)); } catch (e) { /* storage blocked */ }
}

let lang, level, questions = [];

// Show every language as a choice. The student must pick one before starting.
const savedLevels = load("llc.levels", {});
const NATIVE = { en: "English", fr: "Français", de: "Deutsch", es: "Español", ar: "العربية" };
function chips(boxId, name, items, checkedValue) {
  const box = $(boxId);
  items.forEach(([value, text]) => {
    const lab = el("label", { className: "chip" });
    lab.append(el("input", { type: "radio", name, value, checked: value === checkedValue }), el("span", { dir: "auto" }, text));
    box.append(lab);
  });
}
chips("langs", "lang", Object.keys(NAMES).map(c => [c, c === "en" ? "English" : NAMES[c] + " (" + NATIVE[c] + ")"]), null);
chips("levels", "level", LEVELS.map(l => [l, l]), "Beginner");
const picked = name => { const c = document.querySelector('input[name="' + name + '"]:checked'); return c ? c.value : null; };
// When a language is chosen, suggest the level saved for it on the Languages page.
document.querySelectorAll('input[name="lang"]').forEach(r => r.addEventListener("change", () => {
  const lv = savedLevels[r.value];
  if (lv) document.querySelector('input[name="level"][value="' + lv + '"]').checked = true;
  $("notice").hidden = true;
}));

function showNotice(text) { $("notice").textContent = text; $("notice").hidden = false; }

$("start").addEventListener("click", () => {
  lang = picked("lang"); level = picked("level");
  if (!lang) { $("quiz").hidden = true; showNotice("Choose a language to start the quiz."); document.querySelector('input[name="lang"]').focus(); return; }
  $("notice").hidden = true; $("result").hidden = true;
  const bank = BANK[lang] && BANK[lang][level];
  if (!bank) {
    $("quiz").hidden = true;
    showNotice("Quiz questions for " + NAMES[lang] + " (" + level + ") are not available yet. Please choose another level or language.");
    return;
  }
  questions = bank;
  $("qtitle").textContent = NAMES[lang] + " quiz, " + level + " level: 10 questions";
  const box = $("qs"); box.replaceChildren(); $("msg").textContent = "";
  questions.forEach((q, i) => {
    const f = el("fieldset", { className: "q" });
    f.append(el("legend", { dir: "auto" }, (i + 1) + ". " + q[0]));
    q[1].forEach((o, j) => {
      const lab = el("label", { className: "opt" });
      lab.append(el("input", { type: "radio", name: "q" + i, value: j }), el("span", { dir: "auto" }, o));
      f.append(lab);
    });
    box.append(f);
  });
  $("quiz").hidden = false;
  $("quiz").scrollIntoView({ behavior: "smooth" });
});

$("quiz").addEventListener("submit", e => {
  e.preventDefault();
  const answers = questions.map((q, i) => { const c = document.querySelector('input[name="q' + i + '"]:checked'); return c ? +c.value : null; });
  const missing = answers.map((a, i) => a === null ? i + 1 : null).filter(Boolean);
  document.querySelectorAll(".q").forEach((f, i) => f.classList.toggle("missing", answers[i] === null));
  if (missing.length) {
    $("msg").textContent = "Answer every question before submitting. Missing: " + missing.join(", ") + ".";
    document.querySelectorAll(".q")[missing[0] - 1].scrollIntoView({ behavior: "smooth", block: "center" });
    return;
  }
  const score = answers.filter((a, i) => a === questions[i][2]).length;

  // SR-Q5: save the result so the dashboard can show it.
  const results = load("llc.results", []);
  results.push({ lang, level, date: new Date().toISOString().slice(0, 10), score });
  save("llc.results", results);

  $("rtitle").textContent = NAMES[lang] + ", " + level + " level";
  $("rscore").textContent = score + " / 10";
  $("rnote").textContent = score >= 8 ? "Excellent work." : score >= 5 ? "Good effort. Review the answers below." : "Keep practising. Review the answers below and try again.";
  const rev = $("review"); rev.replaceChildren();
  questions.forEach((q, i) => {
    const ok = answers[i] === q[2];
    const d = el("div", { className: "rev " + (ok ? "ok" : "no") });
    d.append(el("p", { dir: "auto" }, (i + 1) + ". " + q[0]));
    const t = el("p"); t.append(el("span", { className: "tag" }, ok ? "Correct. " : "Incorrect. "));
    t.append(el("span", { dir: "auto" }, "Your answer: " + q[1][answers[i]]));
    d.append(t);
    if (!ok) { const c = el("p"); c.append(el("span", { dir: "auto" }, "Correct answer: " + q[1][q[2]])); d.append(c); }
    rev.append(d);
  });
  $("quiz").hidden = true; $("result").hidden = false;
  $("result").scrollIntoView({ behavior: "smooth" });
});

$("again").addEventListener("click", () => { $("result").hidden = true; window.scrollTo({ top: 0, behavior: "smooth" }); });
const user = requireRole(["student", "tutor"]);
  document.getElementById("who").textContent = user.name + " (" + user.role + ")";
  document.getElementById("logout").onclick = (e) => { e.preventDefault(); logout(); };
  document.getElementById("menu").onclick = () => document.getElementById("side").classList.toggle("open");

