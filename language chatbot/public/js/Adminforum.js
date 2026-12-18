// ===== PAGE SETUP =====
const currentUser = requireRole(["admin"]);

// Show who is logged in
const who = document.getElementById("who");

if (who && currentUser) {
  who.textContent = currentUser.name;
}

// Log out
const logoutButton = document.getElementById("logout");

if (logoutButton) {
  logoutButton.addEventListener("click", function (event) {
    event.preventDefault();
    logout();
  });
}

// Open and close the sidebar
const menuButton = document.getElementById("menu");

if (menuButton) {
  menuButton.addEventListener("click", function () {
    document.getElementById("side").classList.toggle("open");
  });
};

// Short helper: $("#id") finds an element
const $ = (selector) => document.querySelector(selector);

// The group being renamed, or null when adding a new one
let editingGroup = null;

// Make text safe to put inside HTML
function escapeHtml(text) {
  return text
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

// Phase 2: replace ROOMS and REPORTS with fetch("/api/forum/...")
// (the server should give every message an id, so we don't have to match by text)

function findReport(id) {
  return REPORTS.find((r) => r.id == id);
}

function allMessages() {
  return Object.values(ROOMS).reduce((total, list) => total + list.length, 0);
}

// ===== REMOVING THINGS =====

// Delete one message, and close any open reports about it
function removeMessage(room, user, text) {
  if (ROOMS[room]) {
    ROOMS[room] = ROOMS[room].filter((m) => !(m.user === user && m.text === text));
  }
  for (const r of REPORTS) {
    if (r.status === "open" && r.room === room && r.user === user && r.text === text) {
      r.status = "removed";
    }
  }
}

// ===== STAT CARDS =====
async function showStats() {
  try {
    const result = await apiRequest("admin/forum");
    const stats = result.data.stats;

    const cards = [
      ["Open reports", stats.open_reports],
      ["Resolved reports", stats.resolved_reports],
      ["Total messages", stats.total_messages],
      ["Discussion groups", stats.groups]
    ];

    let html = "";

    for (const [label, value] of cards) {
      html += `
        <div class="card stat">
          <b>${value}</b>
          <span>${label}</span>
        </div>`;
    }

    $("#stats").innerHTML = html;

  } catch (error) {
    $("#stats").innerHTML =
      `<div class="empty">${escapeHtml(error.message)}</div>`;
  }
}


// ===== REPORTED MESSAGES =====

function reportRow(r) {
  const banned = r.author_status === "inactive";

  const actions = r.status === "open"
    ? `<button class="dng" data-rm="${r.id}">Remove message</button>
       <button data-ban="${r.id}" ${banned ? "disabled" : ""}>
         ${banned ? "User deactivated" : "Deactivate user"}
       </button>
       <button data-dis="${r.id}">Dismiss</button>`
    : "None";

  return `
    <tr>
      <td class="wrap">${escapeHtml(r.message_text || "")}</td>
      <td>${escapeHtml(r.author_name || "")}</td>
      <td># ${escapeHtml(r.room_name || "")}</td>
      <td>${escapeHtml(r.reason || "")}</td>
      <td>${escapeHtml(r.reporter_name || "")}</td>
      <td><span class="st ${r.status}">${escapeHtml(r.status)}</span></td>
      <td>${actions}</td>
    </tr>`;
}

async function showReports() {
  try {
    const status = $("#rs").value;

    const route = "admin/forum/reports" +
      (status ? "?status=" + encodeURIComponent(status) : "");

    const result = await apiRequest(route);
    const reports = result.data.reports;

    if (reports.length === 0) {
      $("#rb").innerHTML = `
        <tr>
          <td colspan="7" class="empty">
            No reports here. Nothing needs your attention.
          </td>
        </tr>`;
      return;
    }

    let rows = "";

    for (const report of reports) {
      rows += reportRow(report);
    }

    $("#rb").innerHTML = rows;

  } catch (error) {
    $("#rb").innerHTML = `
      <tr>
        <td colspan="7" class="empty">
          ${escapeHtml(error.message)}
        </td>
      </tr>`;
  }
}

$("#rb").onclick = async (event) => {
  const button = event.target.closest("button");
  if (!button) return;

  const data = button.dataset;

  try {
    if (data.rm && confirm("Remove this message from the forum?")) {
      await apiRequest(
        "admin/forum/reports?id=" + data.rm,
        "PUT",
        { status: "removed" }
      );
    }
    else if (data.ban && confirm("Deactivate this user's account?")) {
      await apiRequest(
        "admin/forum/deactivate-user?id=" + data.ban,
        "PUT"
      );
    }
    else if (data.dis) {
      await apiRequest(
        "admin/forum/reports?id=" + data.dis,
        "PUT",
        { status: "dismissed" }
      );
    }
    else {
      return;
    }

    await showReports();
    await showStats();

  } catch (error) {
    alert(error.message);
  }
};

$("#rs").onchange = showReports;



// ===== ALL MESSAGES =====

let currentPage = 1;
let totalMessages = 0;

// Keep the group filter synchronized with the database
function showRoomFilter() {
  const chosen = $("#mr").value;

  let options = `<option value="">All groups</option>`;

  for (const room of rooms) {
    options += `
      <option value="${room.id}">
        ${escapeHtml(room.name)}
      </option>`;
  }

  $("#mr").innerHTML = options;

  $("#mr").value = rooms.some(room => String(room.id) === chosen)
    ? chosen
    : "";
}

// Load messages from the backend
async function showMessages() {
  try {
    const search = $("#mq").value.trim();
    const roomId = $("#mr").value;

    const params = new URLSearchParams();

    if (search) params.set("search", search);
    if (roomId) params.set("roomId", roomId);

    params.set("page", currentPage);

    const result = await apiRequest(
      "admin/forum/messages?" + params.toString()
    );

    const messages = result.data.messages;
    totalMessages = result.data.total;

    if (messages.length === 0) {
      $("#mb").innerHTML = `
        <tr>
          <td colspan="5" class="empty">
            No messages match your search.
          </td>
        </tr>`;
      return;
    }

    let rows = "";

    for (const message of messages) {
      rows += `
        <tr>
          <td class="wrap">
            ${escapeHtml(message.text || "")}
          </td>

          <td>
            ${escapeHtml(message.author || "")}
            <span class="badge ${escapeHtml(message.role || "")}">
              ${escapeHtml(message.role || "")}
            </span>
          </td>

          <td># ${escapeHtml(message.room_name || "")}</td>

          <td>${escapeHtml(message.created_at || "")}</td>

          <td>
            <button class="dng" data-delmsg="${message.id}">
              Delete
            </button>
          </td>
        </tr>`;
    }

    $("#mb").innerHTML = rows;
    // Update pagination information
const totalPages = Math.max(1, Math.ceil(totalMessages / 20));

$("#pageInfo").textContent =
  `Page ${currentPage} of ${totalPages}`;

$("#prevPage").disabled = currentPage <= 1;
$("#nextPage").disabled = currentPage >= totalPages;

  } catch (error) {
    $("#mb").innerHTML = `
      <tr>
        <td colspan="5" class="empty">
          ${escapeHtml(error.message)}
        </td>
      </tr>`;
  }
}

// Delete a message using its database ID
$("#mb").onclick = async (event) => {
  const button = event.target.closest("button");
  if (!button || !button.dataset.delmsg) return;

  const messageId = button.dataset.delmsg;

  if (!confirm("Delete this message? This cannot be undone.")) {
    return;
  }

  try {
    await apiRequest(
      "admin/forum/messages?id=" + messageId,
      "DELETE"
    );

    await showMessages();
    await showStats();

  } catch (error) {
    alert(error.message);
  }
};

// Reset to page 1 when searching or changing groups
$("#mq").oninput = () => {
  currentPage = 1;
  showMessages();
};

$("#mr").onchange = () => {
  currentPage = 1;
  showMessages();
};
// Previous page
$("#prevPage").onclick = () => {
  if (currentPage > 1) {
    currentPage--;
    showMessages();
  }
};

// Next page
$("#nextPage").onclick = () => {
  const totalPages = Math.ceil(totalMessages / 20);

  if (currentPage < totalPages) {
    currentPage++;
    showMessages();
  }
};


// ===== DISCUSSION GROUPS =====

let rooms = [];

// Display groups from the database
function showGroups() {
  let rows = "";

  for (const room of rooms) {
    rows += `
      <tr>
        <td># ${escapeHtml(room.name)}</td>
        <td>${room.messages}</td>
        <td>
          <button data-ren="${room.id}">Rename</button>
          <button class="dng" data-delg="${room.id}">Delete</button>
        </td>
      </tr>`;
  }

  $("#gb").innerHTML = rows ||
    `<tr><td colspan="3" class="empty">No groups yet. Add one to start discussions.</td></tr>`;
}

// Open the popup to add or rename a group
function openGroupForm(room = null) {
  editingGroup = room;

  $("#gt").textContent = room ? "Rename group" : "Add group";
  $("#gn").value = room ? room.name : "";
  $("#eg").textContent = "";

  $("#gdlg").showModal();
}

// Check the group name
function checkGroupName(name) {
  if (name.length < 2 || name.length > 30) {
    return "Enter a name between 2 and 30 characters.";
  }

  const taken = rooms.some(room =>
    room.name.toLowerCase() === name.toLowerCase() &&
    (!editingGroup || room.id !== editingGroup.id)
  );

  return taken ? "A group with this name already exists." : "";
}

// Add or rename a group
$("#gf").onsubmit = async (event) => {
  event.preventDefault();

  const name = $("#gn").value.trim();
  const error = checkGroupName(name);

  $("#eg").textContent = error;
  if (error) return;

  try {
    if (editingGroup) {
      await apiRequest(
        "admin/forum/room?id=" + editingGroup.id,
        "PUT",
        { name }
      );
    } else {
      await apiRequest(
        "admin/forum/rooms",
        "POST",
        { name }
      );
    }

    $("#gdlg").close();
    await render();

  } catch (error) {
    $("#eg").textContent = error.message;
  }
};

// Handle rename and delete buttons
$("#gb").onclick = async (event) => {
  const button = event.target.closest("button");
  if (!button) return;

  const data = button.dataset;

  if (data.ren) {
    const room = rooms.find(room => String(room.id) === data.ren);

    if (room) openGroupForm(room);
    return;
  }

  if (data.delg) {
    const room = rooms.find(room => String(room.id) === data.delg);

    if (!room) return;

    if (!confirm(
      `Delete "${room.name}" and all its messages? This cannot be undone.`
    )) {
      return;
    }

    try {
      await apiRequest(
        "admin/forum/room?id=" + room.id,
        "DELETE"
      );

      await render();

    } catch (error) {
      alert(error.message);
    }
  }
};

$("#addg").onclick = () => openGroupForm();
$("#gcancel").onclick = () => $("#gdlg").close();

// ===== START =====

// Load the groups first, then display the page
async function render() {
  try {
    const result = await apiRequest("admin/forum");

    rooms = result.data.rooms;
    showRoomFilter();

    await showStats();
    await showReports();
    await showMessages();

    showGroups();

  } catch (error) {
    alert(error.message);
  }
}

render();

