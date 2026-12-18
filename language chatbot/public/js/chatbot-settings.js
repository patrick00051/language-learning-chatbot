'use strict';

// ===== PAGE SETUP =====
const currentUser = requireRole(["admin"]);

const $ = (selector) => document.querySelector(selector);

if ($("#who") && currentUser) {
    $("#who").textContent = currentUser.name;
}

$("#logout").onclick = (event) => {
    event.preventDefault();
    logout();
};

$("#menu").onclick = () => {
    $("#side").classList.toggle("open");
};

// ===== HELPERS =====
const clone = (obj) => JSON.parse(JSON.stringify(obj));

function escapeHtml(text) {
    return text
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
}

function say(text, good) {
    $("#note").textContent = text;
    $("#note").className = good ? "ok" : "err";
}

function hasName(list, name) {
    return list.some((item) =>
        (item.name || item).toLowerCase() === name.toLowerCase()
    );
}

let savedSettings = null;
let draft = null;

// ===== BEHAVIOR + LEARNING OPTIONS =====
function showBehavior() {
    $("#bn").value = draft.name;
    $("#bt").value = draft.tone;
    $("#bl").value = draft.replyLength;
    $("#bg").value = draft.greeting;
    $("#goal").value = draft.dailyGoal;

    for (const box of document.querySelectorAll("[data-opt]")) {
        box.checked = draft.options[box.dataset.opt];
    }
}

// ===== LANGUAGES =====
function showLanguages() {
    let html = "";

    draft.languages.forEach((lang, i) => {
        html += `
            <div class="item">
                <label class="chk">
                    <input type="checkbox" data-lang="${i}"
                        ${lang.on ? "checked" : ""}>
                    ${escapeHtml(lang.name)}
                </label>
                <button class="mini dng" data-rmlang="${i}">Remove</button>
            </div>`;
    });

    $("#langs").innerHTML = html || `<p class="empty">No languages yet.</p>`;
}

function addLanguage() {
    const name = $("#nl").value.trim();

    if (name.length < 2) {
        $("#el").textContent = "Enter a language name.";
    } else if (hasName(draft.languages, name)) {
        $("#el").textContent = "This language is already in the list.";
    } else {
        draft.languages.push({ name, on: true });
        $("#nl").value = "";
        $("#el").textContent = "";
        showLanguages();
    }
}

// ===== DIFFICULTY LEVELS =====
function showLevels() {
    let html = "";

    draft.levels.forEach((level, i) => {
        html += `
            <label class="chk">
                <input type="checkbox" data-level="${i}"
                    ${level.on ? "checked" : ""}>
                ${escapeHtml(level.name)}
            </label>`;
    });

    $("#levels").innerHTML = html;

    const enabled = draft.levels
        .filter((level) => level.on)
        .map((level) => level.name);

    if (!enabled.includes(draft.defaultLevel)) {
        draft.defaultLevel = enabled[0] || "";
    }

    $("#dl").innerHTML = enabled.map((name) => `
        <option ${name === draft.defaultLevel ? "selected" : ""}>
            ${escapeHtml(name)}
        </option>
    `).join("");
}

// ===== TOPICS =====
function showTopics() {
    let html = "";

    draft.topics.forEach((topic, i) => {
        html += `
            <span class="chip">
                ${escapeHtml(topic)}
                <button data-rmtopic="${i}"
                    aria-label="Remove ${escapeHtml(topic)}">&times;</button>
            </span>`;
    });

    $("#topics").innerHTML = html || `<p class="empty">No topics yet.</p>`;
}

function addTopic() {
    const name = $("#nt").value.trim();

    if (name.length < 2) {
        $("#et").textContent = "Enter a topic name.";
    } else if (hasName(draft.topics, name)) {
        $("#et").textContent = "This topic is already in the list.";
    } else {
        draft.topics.push(name);
        $("#nt").value = "";
        $("#et").textContent = "";
        showTopics();
    }
}

function showAll() {
    showBehavior();
    showLanguages();
    showLevels();
    showTopics();
}

function clearErrors() {
    for (const id of ["#ebn", "#ebg", "#egoal", "#el", "#elv", "#et"]) {
        $(id).textContent = "";
    }
}

// ===== LIST EVENTS =====
$("#langs").onclick = (event) => {
    const i = event.target.dataset.rmlang;

    if (i !== undefined) {
        draft.languages.splice(i, 1);
        showLanguages();
    }
};

$("#langs").onchange = (event) => {
    const i = event.target.dataset.lang;

    if (i !== undefined) {
        draft.languages[i].on = event.target.checked;
    }
};

$("#levels").onchange = (event) => {
    const i = event.target.dataset.level;

    if (i !== undefined) {
        draft.levels[i].on = event.target.checked;
        showLevels();
    }
};

$("#dl").onchange = () => {
    draft.defaultLevel = $("#dl").value;
};

$("#topics").onclick = (event) => {
    const i = event.target.dataset.rmtopic;

    if (i !== undefined) {
        draft.topics.splice(i, 1);
        showTopics();
    }
};

$("#addl").onclick = addLanguage;
$("#addt").onclick = addTopic;

$("#nl").onkeydown = (event) => {
    if (event.key === "Enter" && draft) addLanguage();
};

$("#nt").onkeydown = (event) => {
    if (event.key === "Enter" && draft) addTopic();
};

// ===== LOAD SETTINGS =====
async function loadSettings() {
    $("#save").disabled = true;
    $("#reset").disabled = true;

    try {
        const result = await apiRequest("admin/chatbot-settings");

        savedSettings = clone(result.data.settings);
        draft = clone(savedSettings);

        showAll();
        say("Settings loaded.", true);

        $("#save").disabled = false;
        $("#reset").disabled = false;
    } catch (error) {
        console.error("Settings loading error:", error);
        say("Could not load settings: " + error.message, false);
    }
}

// ===== SAVE SETTINGS =====
async function save() {
    if (!draft) return;

    draft.name = $("#bn").value.trim();
    draft.tone = $("#bt").value;
    draft.replyLength = $("#bl").value;
    draft.greeting = $("#bg").value.trim();
    draft.dailyGoal = Number($("#goal").value);

    for (const box of document.querySelectorAll("[data-opt]")) {
        draft.options[box.dataset.opt] = box.checked;
    }

    const nameError = draft.name.length >= 2
        ? "" : "Enter a name with at least 2 characters.";
    const greetingError = draft.greeting ? "" : "Write a greeting message.";
    const goalError = Number.isInteger(draft.dailyGoal)
        && draft.dailyGoal >= 1 && draft.dailyGoal <= 200
        ? "" : "Enter a whole number from 1 to 200.";
    const langError = draft.languages.some((lang) => lang.on)
        ? "" : "Turn on at least one language.";
    const levelError = draft.levels.some((level) => level.on)
        ? "" : "Turn on at least one level.";

    $("#ebn").textContent = nameError;
    $("#ebg").textContent = greetingError;
    $("#egoal").textContent = goalError;
    $("#el").textContent = langError;
    $("#elv").textContent = levelError;

    if (nameError || greetingError || goalError || langError || levelError) {
        say("Fix the errors above, then save again.", false);
        return;
    }

    $("#save").disabled = true;
    $("#reset").disabled = true;

    try {
        const result = await apiRequest("admin/chatbot-settings", "PUT", draft);

        savedSettings = clone(result.data.settings);
        draft = clone(savedSettings);

        showAll();
        say("Settings saved.", true);
    } catch (error) {
        console.error("Settings saving error:", error);
        say("Could not save settings: " + error.message, false);
    } finally {
        $("#save").disabled = false;
        $("#reset").disabled = false;
    }
}

$("#save").onclick = save;

// ===== DISCARD CHANGES =====
$("#reset").onclick = () => {
    if (!savedSettings) return;

    draft = clone(savedSettings);
    showAll();
    clearErrors();

    $("#nl").value = "";
    $("#nt").value = "";

    say("Changes discarded.", true);
};

// ===== START =====
loadSettings();
