
const currentUser = requireRole(["admin"]);

const who = document.getElementById("who");

if (who && currentUser) {
    who.textContent = currentUser.name;
}

// ===================== LOGOUT =====================

const logoutButton = document.getElementById("logout");

if (logoutButton) {
    logoutButton.addEventListener("click", function (e) {
        e.preventDefault();
        logout();
    });
}

// ===================== SIDEBAR =====================

const menuButton = document.getElementById("menu");

if (menuButton) {
    menuButton.addEventListener("click", function () {
        document.getElementById("side").classList.toggle("open");
    });
}

// ===================== ELEMENTS =====================

const $ = (selector) => document.querySelector(selector);

const ROLES = ["student", "tutor", "admin"];

let users = [];
let editingId = null;

function findUser(id) {
    return users.find(user => user.id == id);
}

// ===================== LOAD USERS =====================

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

    } catch (error) {
        showError(error);
    }
}

// ===================== CREATE ELEMENT =====================

function createElement(tag, text = "") {
    const element = document.createElement(tag);
    element.textContent = text;
    return element;
}

// ===================== ROLE DROPDOWN =====================

function roleDropdown(user) {
    const select = createElement("select");

    select.dataset.role = user.id;

    ROLES.forEach(function (role) {
        const option = createElement("option", role);

        option.value = role;
        option.selected = user.role === role;

        select.appendChild(option);
    });

    return select;
}

// ===================== USER ROW =====================

function userRow(user) {
    const row = document.createElement("tr");

    // Name
    const nameCell = createElement("td", user.name);
    row.appendChild(nameCell);

    // Email
    const emailCell = createElement("td", user.email);
    row.appendChild(emailCell);

    // Role
    const roleCell = document.createElement("td");
    roleCell.appendChild(roleDropdown(user));
    row.appendChild(roleCell);

    // Status
    const statusCell = document.createElement("td");

    const statusSpan = createElement("span", user.status);

    statusSpan.className =
        user.status === "active" ? "active" : "inactive";

    statusCell.appendChild(statusSpan);
    row.appendChild(statusCell);

    // Actions
    const actionsCell = document.createElement("td");

    const editButton = createElement("button", "Edit");
    editButton.type = "button";
    editButton.dataset.edit = user.id;

    const toggleButton = createElement(
        "button",
        user.status === "active" ? "Deactivate" : "Activate"
    );

    toggleButton.type = "button";
    toggleButton.dataset.tog = user.id;

    const deleteButton = createElement("button", "Delete");
    deleteButton.type = "button";
    deleteButton.dataset.del = user.id;

    actionsCell.appendChild(editButton);
    actionsCell.appendChild(toggleButton);
    actionsCell.appendChild(deleteButton);

    row.appendChild(actionsCell);

    return row;
}

// ===================== RENDER USERS =====================

function render() {
    const tableBody = $("#tb");

    tableBody.replaceChildren();

    if (users.length === 0) {
        const row = document.createElement("tr");
        const cell = createElement("td", "No users found.");

        cell.colSpan = 5;

        row.appendChild(cell);
        tableBody.appendChild(row);

        return;
    }

    users.forEach(function (user) {
        tableBody.appendChild(userRow(user));
    });
}

// ===================== OPEN FORM =====================

function openForm(user) {
    editingId = user ? user.id : null;

    $("#dt").textContent = user ? "Edit User" : "Add User";

    $("#n").value = user ? user.name : "";
    $("#e").value = user ? user.email : "";
    $("#r").value = user ? user.role : "student";

    $("#en").textContent = "";
    $("#ee").textContent = "";

    $("#dlg").showModal();
}

// ===================== VALIDATION =====================

function checkName(name) {
    if (name.length < 2) {
        return "Name must contain at least 2 characters.";
    }

    return "";
}

function checkEmail(email) {
    const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!pattern.test(email)) {
        return "Please enter a valid email address.";
    }

    return "";
}

// ===================== ADD / UPDATE USER =====================

$("#f").addEventListener("submit", async function (e) {
    e.preventDefault();

    const name = $("#n").value.trim();
    const email = $("#e").value.trim();
    const role = $("#r").value;

    const nameError = checkName(name);
    const emailError = checkEmail(email);

    $("#en").textContent = nameError;
    $("#ee").textContent = emailError;

    if (nameError || emailError) {
        return;
    }

    try {
        if (editingId) {

            const existingUser = findUser(editingId);

            await api("/admin/users/update?id=" + editingId, {
                method: "PUT",
                body: {
                    name: name,
                    email: email,
                    role: role,
                    preferredLanguage: existingUser?.preferredLanguage || "",
                    learningGoal: existingUser?.learningGoal || ""
                }
            });

            alert("User updated successfully.");

        } else {

            const created = await api("/admin/users", {
                method: "POST",
                body: {
                    name: name,
                    email: email,
                    role: role
                }
            });

            alert(
                "User created successfully.\n\n" +
                "Temporary password: " +
                created.temporary_password
            );
        }

        $("#dlg").close();

        await loadUsers();

    } catch (error) {
        showError(error);
    }
});

// ===================== TABLE BUTTONS =====================

$("#tb").addEventListener("click", async function (e) {

    const button = e.target.closest("button");

    if (!button) return;

    // EDIT USER
    const editId = button.dataset.edit;

    if (editId) {
        const user = findUser(editId);

        if (user) {
            openForm(user);
        }

        return;
    }

    // ACTIVATE / DEACTIVATE USER
    const toggleId = button.dataset.tog;

    if (toggleId) {
        const user = findUser(toggleId);

        if (!user) return;

        const newStatus =
            user.status === "active" ? "inactive" : "active";

        try {
            await api("/admin/users/status?id=" + user.id, {
                method: "PATCH",
                body: {
                    status: newStatus
                }
            });

            await loadUsers();

        } catch (error) {
            showError(error);
        }

        return;
    }

    // DELETE USER
    const deleteId = button.dataset.del;

    if (deleteId) {
        const confirmed = confirm(
            "Are you sure you want to delete this user?"
        );

        if (!confirmed) return;

        try {
            await api("/admin/users/delete?id=" + deleteId, {
                method: "DELETE"
            });

            alert("User deleted successfully.");

            await loadUsers();

        } catch (error) {
            showError(error);
        }
    }
});

// ===================== CHANGE USER ROLE =====================

$("#tb").addEventListener("change", async function (e) {

    const id = e.target.dataset.role;

    if (!id) return;

    try {
        await api("/admin/users/role?id=" + id, {
            method: "PATCH",
            body: {
                role: e.target.value
            }
        });

        alert("User role updated successfully.");

        await loadUsers();

    } catch (error) {
        showError(error);
    }
});

// ===================== ADD BUTTON =====================

$("#add").addEventListener("click", function () {
    openForm(null);
});

// ===================== CANCEL BUTTON =====================

$("#cancel").addEventListener("click", function () {
    $("#dlg").close();
});

// ===================== SEARCH =====================

$("#q").addEventListener("input", debounce(loadUsers));

// ===================== FILTERS =====================

$("#fr").addEventListener("change", loadUsers);
$("#fs").addEventListener("change", loadUsers);

// ===================== INITIAL LOAD =====================

loadUsers();
