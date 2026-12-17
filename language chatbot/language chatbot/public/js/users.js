// ===== PAGE SETUP =====
const currentUser = requireRole(["admin"]);

const who = document.getElementById("who");
if (who && currentUser) who.textContent = currentUser.name;

const logoutButton = document.getElementById("logout");
if (logoutButton) {
  logoutButton.addEventListener("click", function (event) {
    event.preventDefault();
    logout();
  });
}

const menuButton = document.getElementById("menu");
if (menuButton) {
  menuButton.addEventListener("click", function () {
    document.getElementById("side").classList.toggle("open");
  });
}

// ===== HELPERS =====
const $ = (selector) => document.querySelector(selector);
const ROLES = ["student", "tutor", "admin"];

let users = [];            // the users currently shown (from the server)
let editingId = null;      // the user being edited, or null when adding a new one

function findUser(id) {
  return users.find((u) => u.id == id);
}

// ===== LOAD FROM THE SERVER =====
async function loadUsers() {
  try {
    const data = await api("/admin/users" + queryString({
      search: $("#q").value.trim(),
      role: $("#fr").value,
      status: $("#fs").value,
      limit: 100
    }));
    users = data.users;
    render();
  } catch (e) { showError(e); }
}

// ===== TABLE =====
function roleDropdown(user) {
  let options = "";
  for (const role of ROLES) {
    options += `<option ${role === user.role ? "selected" : ""}>${role}</option>`;
  }
  return `<select data-role="${user.id}">${options}</select>`;
}

function userRow(user) {
  const toggleLabel = user.status === "active" ? "Deactivate" : "Activate";
  return `
    <tr>
      <td>${escapeHtml(user.name)}</td>
      <td>${escapeHtml(user.email)}</td>
      <td>${roleDropdown(user)}</td>
      <td><span class="st ${escapeHtml(user.status)}">${escapeHtml(user.status)}</span></td>
      <td>
        <button data-edit="${user.id}">Edit</button>
        <button data-tog="${user.id}">${toggleLabel}</button>
        <button class="dng" data-del="${user.id}">Delete</button>
      </td>
    </tr>`;
}

function render() {
  if (users.length === 0) {
    $("#tb").innerHTML = `<tr><td colspan="5" class="empty">No users match your search. Clear the filters to see everyone.</td></tr>`;
    return;
  }
  $("#tb").innerHTML = users.map(userRow).join("");
}

// ===== ADD / EDIT POPUP =====
function openForm(user) {
  editingId = user ? user.id : null;
  $("#dt").textContent = user ? "Edit user" : "Add user";
  $("#n").value = user ? user.name : "";
  $("#e").value = user ? user.email : "";
  $("#r").value = user ? user.role : "student";
  $("#en").textContent = "";
  $("#ee").textContent = "";
  $("#dlg").showModal();
}

function checkName(name) {
  return name.length >= 2 ? "" : "Enter a name with at least 2 characters.";
}

function checkEmail(email) {
  return /^\S+@\S+\.\S+$/.test(email) ? "" : "Enter a valid email address.";
}

$("#f").onsubmit = async (event) => {
  event.preventDefault();

  const name = $("#n").value.trim();
  const email = $("#e").value.trim().toLowerCase();
  const role = $("#r").value;

  const nameError = checkName(name);
  const emailError = checkEmail(email);
  $("#en").textContent = nameError;
  $("#ee").textContent = emailError;
  if (nameError || emailError) return;

  try {
    if (editingId) {
      await api("/admin/users/" + editingId, { method: "PUT", body: { name, email, role } });
    } else {
      const created = await api("/admin/users", { method: "POST", body: { name, email, role } });
      alert("User created.\nTemporary password: " + created.temporary_password +
            "\nGive it to the user. It is shown only once.");
    }
    $("#dlg").close();
    loadUsers();
  } catch (e) {
    // the server's messages (e.g. "This email is already used.") go under the fields
    if (e.errors && e.errors.name)  $("#en").textContent = e.errors.name;
    if (e.errors && e.errors.email) $("#ee").textContent = e.errors.email;
    if (!e.errors || (!e.errors.name && !e.errors.email)) showError(e);
  }
};

// ===== TABLE BUTTONS =====
$("#tb").onclick = async (event) => {
  const data = event.target.dataset;
  try {
    if (data.edit) openForm(findUser(data.edit));

    if (data.tog) {
      const user = findUser(data.tog);
      await api("/admin/users/" + user.id + "/status", {
        method: "PUT",
        body: { status: user.status === "active" ? "inactive" : "active" }
      });
      loadUsers();
    }

    if (data.del && confirm("Delete this user? This cannot be undone.")) {
      await api("/admin/users/" + data.del, { method: "DELETE" });
      loadUsers();
    }
  } catch (e) { showError(e); }
};

// Changing a role dropdown in the table
$("#tb").onchange = async (event) => {
  const id = event.target.dataset.role;
  if (!id) return;
  try {
    await api("/admin/users/" + id + "/role", { method: "PUT", body: { role: event.target.value } });
  } catch (e) { showError(e); }
  loadUsers();   // reload so the dropdown shows what the server really saved
};

// ===== OTHER BUTTONS =====
$("#add").onclick = () => openForm(null);
$("#cancel").onclick = () => $("#dlg").close();
$("#q").oninput = debounce(loadUsers);
$("#fr").onchange = loadUsers;
$("#fs").onchange = loadUsers;

// ===== START =====
loadUsers();