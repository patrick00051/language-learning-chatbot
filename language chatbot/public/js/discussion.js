
const user = requireRole(["student", "tutor"]);

// ===== SIDEBAR + TOP BAR =====

document.getElementById("who").textContent =
    user.name + " (" + user.role + ")";

document.getElementById("logout").onclick = (e) => {
    e.preventDefault();
    logout();
};

document.getElementById("menu").onclick = () =>
    document.getElementById("side").classList.toggle("open");

// ===== DISCUSSION =====

const $ = (s) => document.querySelector(s);

const REASONS = ["Spam", "Harassment", "Off-topic", "Other"];

let rooms = [];
let roomId = null;
let lastId = 0;
let poller = null;

// ===== RENDER ROOMS =====

function renderRooms() {
    $("#rooms").innerHTML = rooms
        .map((r) =>
            `<button class="${Number(r.id) === roomId ? "on" : ""}" data-r="${r.id}">
                # ${escapeHtml(r.name)}
            </button>`
        )
        .join("") || "<p>No rooms yet.</p>";

    $("#rooms").querySelectorAll("button").forEach((b) => {
        b.onclick = () => openRoom(Number(b.dataset.r));
    });

    const room = rooms.find((r) => Number(r.id) === roomId);

    $("#rt").textContent = room ? "# " + room.name : "";
}

// ===== MESSAGE HTML =====

function messageHtml(m) {
    const report = m.mine
        ? ""
        : `<button class="rep" data-rep="${m.id}">Report</button>`;

    return `<div class="m ${escapeHtml(m.role)}" data-id="${m.id}">
        <b>${escapeHtml(m.author)}</b>
        <span class="badge ${escapeHtml(m.role)}">${escapeHtml(m.role)}</span>
        <small>${shortTime(m.created_at)}</small>
        ${report}
        <div>${escapeHtml(m.text)}</div>
    </div>`;
}

// ===== ADD MESSAGES =====

function addMessages(list) {
    const box = $("#msgs");

    const nearBottom =
        box.scrollHeight - box.scrollTop - box.clientHeight < 80;

    for (const m of list) {
        if (Number(m.id) <= lastId) continue;

        box.insertAdjacentHTML("beforeend", messageHtml(m));

        lastId = Number(m.id);
    }

    if (nearBottom) {
        box.scrollTop = box.scrollHeight;
    }
}

// ===== OPEN ROOM =====

async function openRoom(id) {
    roomId = id;
    lastId = 0;

    $("#msgs").innerHTML = "";

    renderRooms();

    try {
        const result = await api(
            "/forum/rooms/messages?id=" + id
        );

        addMessages(result.messages);

        $("#msgs").scrollTop = $("#msgs").scrollHeight;

    } catch (e) {
        showError(e);
    }
}

// ===== AUTOMATIC MESSAGE UPDATES =====

async function poll() {
    if (!roomId) return;

    const openId = roomId;

    try {
        const result = await api(
            "/forum/rooms/messages?id=" +
            openId +
            queryString({ after_id: lastId })
        );

        if (openId === roomId) {
            addMessages(result.messages);
        }

    } catch (e) {
        // Try again during the next polling cycle.
    }
}

// ===== SEND MESSAGE =====

async function sendMessage() {
    const text = $("#inp").value.trim();

    if (!text || !roomId) return;

    $("#go").disabled = true;

    try {
        const result = await api(
            "/forum/rooms/messages?id=" + roomId,
            {
                method: "POST",
                body: { text }
            }
        );

        $("#inp").value = "";

        addMessages([result.message]);

        $("#msgs").scrollTop = $("#msgs").scrollHeight;

    } catch (e) {
        showError(e);
    }

    $("#go").disabled = false;
}

// ===== REPORT MESSAGE =====

$("#msgs").onclick = async (event) => {
    const id = event.target.dataset.rep;

    if (!id) return;

    const reason = prompt(
        "Why are you reporting this message?\n" +
        REASONS.join(", "),
        "Spam"
    );

    if (!reason) return;

    const chosen = REASONS.find(
        (r) => r.toLowerCase() === reason.trim().toLowerCase()
    );

    if (!chosen) {
        alert("Please type one of: " + REASONS.join(", "));
        return;
    }

    try {
        await api(
            "/forum/messages/report?id=" + id,
            {
                method: "POST",
                body: { reason: chosen }
            }
        );

        alert("Thanks, the admins will review this message.");

    } catch (e) {
        showError(e);
    }
};

// ===== LOAD MEMBERS =====

async function loadMembers() {
    try {
        const result = await api("/forum/members");

        const members = result.members;

        $("#mem").innerHTML = members
            .map((u) =>
                `<div class="mem">
                    ${escapeHtml(u.name)}
                    <span class="badge ${escapeHtml(u.role)}">
                        ${escapeHtml(u.role)}
                    </span>
                </div>`
            )
            .join("");

    } catch (e) {
        $("#mem").textContent = "Could not load members.";
    }
}

// ===== EVENT LISTENERS =====

$("#go").onclick = sendMessage;

$("#inp").onkeydown = (e) => {
    if (e.key === "Enter") {
        sendMessage();
    }
};

// ===== START =====

(async function start() {
    try {
        const result = await api("/forum/rooms");

        rooms = result.rooms;

    } catch (e) {
        showError(e);
        return;
    }

    renderRooms();

    loadMembers();

    if (rooms.length) {
        await openRoom(rooms[0].id);
    }

    poller = setInterval(poll, 5000);

})();
