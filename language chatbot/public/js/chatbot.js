
// ===== USER + SIDEBAR BUTTONS =====

const user = requireRole(["student"]);

document.getElementById("who").textContent =
    user.name + " (" + user.role + ")";

document.getElementById("logout").onclick = (e) => {
    e.preventDefault();
    logout();
};

document.getElementById("menu").onclick = () => {
    document.getElementById("side").classList.toggle("open");
};


// ===== LANGUAGE + LEVEL =====

const NAMES = {
    en: "English",
    fr: "French",
    de: "German",
    es: "Spanish",
    ar: "Arabic"
};

function load(key, fallback) {
    try {
        const value = localStorage.getItem(key);
        return value ? JSON.parse(value) : fallback;
    } catch (e) {
        return fallback;
    }
}

const levels = load("llc.levels", {});

let code = load("llc.current", "en");

if (!NAMES[code]) {
    code = "en";
}

const study = {
    lang: NAMES[code],
    level: levels[code] || "Beginner"
};


// ===== ELEMENTS =====

const $ = (selector) => document.querySelector(selector);

$("#info").textContent = study.lang + " · " + study.level;


// ===== CHAT VARIABLES =====

let conversationId = null;
let sending = false;


// ===== DISPLAY MESSAGES =====

function addMsg(text, who) {
    const d = document.createElement("div");

    d.className = "b " + who;
    d.dir = "auto";
    d.textContent = text;

    $("#msgs").append(d);
    $("#msgs").scrollTop = $("#msgs").scrollHeight;

    return d;
}


// ===== CLEAR SIDE PANELS =====

function clearLearningPanels() {
    $("#fixes").innerHTML =
        '<div class="empty">No corrections yet.</div>';

    $("#words").innerHTML =
        '<div class="empty">No vocabulary suggestions yet.</div>';
}


// ===== DISPLAY CORRECTIONS =====

function displayCorrections(corrections) {
    if (!corrections || corrections.length === 0) return;

    const panel = $("#fixes");

    const empty = panel.querySelector(".empty");
    if (empty) empty.remove();

    corrections.forEach((item) => {
        const container = document.createElement("div");

        const original = document.createElement("p");
        original.textContent = "Original: " + item.original;

        const corrected = document.createElement("p");
        corrected.textContent = "Corrected: " + item.corrected;

        const explanation = document.createElement("p");
        explanation.textContent = "Explanation: " + item.explanation;

        container.append(original, corrected, explanation);
        panel.append(container);
    });
}


// ===== DISPLAY NEW VOCABULARY =====

function displayVocabulary(vocabulary) {
    if (!vocabulary || vocabulary.length === 0) return;

    const panel = $("#words");

    const empty = panel.querySelector(".empty");
    if (empty) empty.remove();

    vocabulary.forEach((item) => {
        const container = document.createElement("div");

        const word = document.createElement("p");
        word.textContent = "Word: " + item.word;

        const meaning = document.createElement("p");
        meaning.textContent = "Meaning: " + item.meaning;

        const example = document.createElement("p");
        example.textContent = "Example: " + item.example;

        container.append(word, meaning, example);
        panel.append(container);
    });
}



// ===== CREATE CONVERSATION =====

async function createConversation() {
    const result = await api("chatbot/conversations", {
        method: "POST",
        body: {}
    });

    conversationId = result.conversation_id;

    return conversationId;
}


// ===== LOAD CONVERSATION MESSAGES =====

async function loadMessages() {
    const result = await api(
        "chatbot/messages?id=" + conversationId
    );

    $("#msgs").innerHTML = "";

    const messages = result.messages || result;

    messages.forEach((message) => {
        addMsg(
            message.content,
            message.role === "assistant" ? "bot" : "user"
        );
    });
}


// ===== NEW CHAT =====

async function newChat() {
    if (sending) return;

    $("#msgs").innerHTML = "";
    clearLearningPanels();

    conversationId = null;

    addMsg("Creating a new conversation...", "bot typing");

    try {
        await createConversation();

        $("#msgs").innerHTML = "";

        addMsg(
            "Hello! I'm your " + study.lang +
            " language-learning tutor. Let's practice together!",
            "bot"
        );

    } catch (error) {
        $("#msgs").innerHTML = "";
        addMsg(error.message, "bot");
    }
}


// ===== SEND MESSAGE TO AI =====


async function sendMessage() {
    if (sending) return;

    const text = $("#inp").value.trim();

    if (!text) return;

    if (!conversationId) {
        addMsg("Please wait while the conversation is created.", "bot");
        return;
    }

    $("#inp").value = "";

    addMsg(text, "user");

    const typing = addMsg("AI is typing...", "bot typing");

    sending = true;
    $("#go").disabled = true;

    try {
        const result = await api(
            "chatbot/messages?id=" + conversationId,
            {
                method: "POST",
                body: {
                    content: text,
                    language: code,
                    level: study.level
                }
            }
        );

        if (result.assistant_reply) {
            addMsg(result.assistant_reply.content, "bot");

            displayCorrections(result.corrections);
            displayVocabulary(result.vocabulary);

        } else {
            addMsg("The AI did not return a response.", "bot");
        }

    } catch (error) {
        addMsg(
            error.message || "Could not get an AI response.",
            "bot"
        );

    } finally {
        typing.remove();
        sending = false;
        $("#go").disabled = false;
        $("#inp").focus();
    }
}



// ===== BUTTON EVENTS =====

$("#go").onclick = sendMessage;

$("#inp").onkeydown = (e) => {
    if (e.key === "Enter") {
        e.preventDefault();
        sendMessage();
    }
};

$("#new").onclick = newChat;


// ===== INITIALIZE CHATBOT =====

clearLearningPanels();
newChat();
