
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


// ===== LOAD CONVERSATION HISTORY =====

async function loadConversationHistory() {
    const panel = $("#history");

    try {
        const result = await api("chatbot/conversations");

        const conversations = result.conversations || [];

        panel.innerHTML = "";

        if (conversations.length === 0) {
            panel.innerHTML =
                '<p class="empty">No previous conversations.</p>';

            return conversations;
        }

        conversations.forEach((conversation) => {
            const button = document.createElement("button");

            button.type = "button";
            button.className = "btn ghost";
            button.style.width = "100%";
            button.style.textAlign = "left";
            button.style.marginBottom = "8px";

            button.textContent =
                conversation.title || "New Conversation";

            if (Number(conversation.id) === Number(conversationId)) {
                button.classList.add("active");
            }

            button.onclick = () => {
                openConversation(conversation.id);
            };

            panel.append(button);
        });

        return conversations;

    } catch (error) {
        panel.innerHTML =
            '<p class="empty">Could not load conversation history.</p>';

        return null;
    }
}


// ===== CREATE CONVERSATION =====


async function createConversation() {
    const result = await api("chatbot/conversations", {
        method: "POST",
        body: {
            language: study.lang
        }
    });

    conversationId = result.conversation_id;

    return result;
}



// ===== LOAD CONVERSATION MESSAGES =====



async function loadMessages(id) {
    const result = await api(
        "chatbot/messages?id=" + id
    );

    $("#msgs").innerHTML = "";

    clearLearningPanels();

    const messages = result.messages || [];

    messages.forEach((message) => {
        addMsg(
            message.content,
            message.role === "assistant" ? "bot" : "user"
        );

        if (message.role === "assistant") {

            // Display saved corrections.
            if (message.corrections && message.corrections.length > 0) {
                const corrections = message.corrections.map((item) => ({
                    original: item.original_text,
                    corrected: item.corrected_text,
                    explanation: item.explanation
                }));

                displayCorrections(corrections);
            }

            // Display saved vocabulary.
            if (message.vocabulary && message.vocabulary.length > 0) {
                const vocabulary = message.vocabulary.map((item) => ({
                    word: item.word,
                    meaning: item.meaning,
                    example: item.example
                }));

                displayVocabulary(vocabulary);
            }
        }
    });
}




// ===== OPEN OLD CONVERSATION =====

async function openConversation(id) {
    if (sending) return;

    conversationId = Number(id);

    $("#msgs").innerHTML = "";

    clearLearningPanels();

    addMsg("Loading conversation...", "bot typing");

    await loadConversationHistory();

    try {
        await loadMessages(conversationId);

    } catch (error) {
        $("#msgs").innerHTML = "";
        addMsg(
            error.message || "Could not load this conversation.",
            "bot"
        );
    }
}


// ===== NEW CHAT =====

async function newChat() {
    if (sending) return;

    $("#msgs").innerHTML = "";
    clearLearningPanels();
    conversationId = null;

    addMsg("Creating a new conversation...", "bot typing");

    try {
        const result = await createConversation();

        $("#msgs").innerHTML = "";

        addMsg(result.greeting, "bot");

        await loadConversationHistory();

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

            await loadConversationHistory();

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

async function initializeChatbot() {
    clearLearningPanels();

    const conversations = await loadConversationHistory();

    if (conversations === null) {
        addMsg("Could not load your conversations. Please refresh the page.", "bot");
        return;
    }

    if (conversations.length > 0) {
        await openConversation(conversations[0].id);
    } else {
        await newChat();
    }
}

initializeChatbot();
