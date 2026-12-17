const user = requireRole(["student", "tutor"]);

// sidebar + top bar buttons (these ids must exist in the HTML)
document.getElementById("who").textContent = user.name + " (" + user.role + ")";
document.getElementById("logout").onclick = (e) => { e.preventDefault(); logout(); };
document.getElementById("menu").onclick = () => document.getElementById("side").classList.toggle("open");

// ===== Discussion (talks to /api/forum/...) =====
const $ = (s) => document.querySelector(s);
const REASONS = ["Spam", "Harassment", "Off-topic", "Other"];

let rooms = [];
let roomId = null;      // the open room
let lastId = 0;         // id of the newest message on screen (used to fetch only new ones)
let poller = null;

function renderRooms() {
  $("#rooms").innerHTML = rooms
    .map((r) => `<button class="${r.id === roomId ? "on" : ""}" data-r="${r.id}"># ${escapeHtml(r.name)}</button>`)
    .join("") || "<p>No rooms yet.</p>";
  $("#rooms").querySelectorAll("button").forEach((b) => {
    b.onclick = () => openRoom(Number(b.dataset.r));
  });
  const room = rooms.find((r) => r.id === roomId);
  $("#rt").textContent = room ? "# " + room.name : "";
}

function messageHtml(m) {
  const report = m.mine ? "" : `<button class="rep" data-rep="${m.id}">Report</button>`;
  return `<div class="m ${escapeHtml(m.role)}" data-id="${m.id}"><b>${escapeHtml(m.author)}</b>` +
    `<span class="badge ${escapeHtml(m.role)}">${escapeHtml(m.role)}</span>` +
    `<small>${shortTime(m.created_at)}</small>${report}<div>${escapeHtml(m.text)}</div></div>`;
}

function addMessages(list) {
  const box = $("#msgs");
  const nearBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 80;
  for (const m of list) {
    if (m.id <= lastId) continue;
    box.insertAdjacentHTML("beforeend", messageHtml(m));
    lastId = m.id;
  }
  if (nearBottom) box.scrollTop = box.scrollHeight;
}

async function openRoom(id) {
  roomId = id;
  lastId = 0;
  $("#msgs").innerHTML = "";
  renderRooms();
  try {
    const data = await api("/forum/rooms/" + id + "/messages");
    addMessages(data.messages);
    $("#msgs").scrollTop = $("#msgs").scrollHeight;
  } catch (e) { showError(e); }
}

// every 5 seconds ask only for messages newer than the last one we have
async function poll() {
  if (!roomId) return;
  const openId = roomId;
  try {
    const data = await api("/forum/rooms/" + openId + "/messages" + queryString({ after_id: lastId }));
    if (openId === roomId) addMessages(data.messages);   // ignore if the user switched rooms meanwhile
  } catch (e) { /* ignore; try again next time */ }
}

async function sendMessage() {
  const text = $("#inp").value.trim();
  if (!text || !roomId) return;
  $("#go").disabled = true;
  try {
    const message = await api("/forum/rooms/" + roomId + "/messages", { method: "POST", body: { text } });
    $("#inp").value = "";
    addMessages([message]);
    $("#msgs").scrollTop = $("#msgs").scrollHeight;
  } catch (e) { showError(e); }
  $("#go").disabled = false;
}

$("#msgs").onclick = async (event) => {
  const id = event.target.dataset.rep;
  if (!id) return;
  const reason = prompt("Why are you reporting this message?\n" + REASONS.join(", "), "Spam");
  if (!reason) return;
  const chosen = REASONS.find((r) => r.toLowerCase() === reason.trim().toLowerCase());
  if (!chosen) { alert("Please type one of: " + REASONS.join(", ")); return; }
  try {
    await api("/forum/messages/" + id + "/report", { method: "POST", body: { reason: chosen } });
    alert("Thanks, the admins will review this message.");
  } catch (e) { showError(e); }
};

async function loadMembers() {
  try {
    const members = await api("/forum/members");
    $("#mem").innerHTML = members
      .map((u) => `<div class="mem">${escapeHtml(u.name)}<span class="badge ${escapeHtml(u.role)}">${escapeHtml(u.role)}</span></div>`)
      .join("");
  } catch (e) { $("#mem").textContent = "Could not load members."; }
}

$("#go").onclick = sendMessage;
$("#inp").onkeydown = (e) => { if (e.key === "Enter") sendMessage(); };

// ===== START =====
(async function start() {
  try {
    rooms = await api("/forum/rooms");
  } catch (e) { showError(e); return; }
  renderRooms();
  loadMembers();
  if (rooms.length) await openRoom(rooms[0].id);
  poller = setInterval(poll, 5000);
})();