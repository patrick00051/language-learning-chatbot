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

// ===== COLORS (same as the stylesheet) =====
const GREEN = "#0f766e";
const ORANGE = "#d97706";
const GRAY = "#475569";

// ===== LOAD AND DRAW =====
async function loadDashboard() {
  let data;
  try {
    data = await api("/admin/dashboard");
  } catch (e) {
    showError(e);
    return;
  }

  // Stat cards
  const s = data.stats;
  const stats = [
    ["Total users", s.total_users],
    ["Active students", s.active_students],
    ["Tutors", s.tutors],
    ["Chatbot conversations", s.conversations_week]
  ];
  let cardsHtml = "";
  for (const [label, value] of stats) {
    cardsHtml += `<div class="card stat"><b>${value}</b><span>${label}</span></div>`;
  }
  document.getElementById("stats").innerHTML = cardsHtml;

  // Recent activity
  document.getElementById("act").innerHTML = data.activity.length
    ? data.activity.map((text) => `<li>${escapeHtml(text)}</li>`).join("")
    : "<li>No activity yet.</li>";

  // Chart 1: conversations over the last 7 days (line)
  new Chart(document.getElementById("c1"), {
    type: "line",
    data: {
      labels: data.chart.labels,
      datasets: [{
        label: "Conversations",
        data: data.chart.chats,
        borderColor: GREEN,
        backgroundColor: "rgba(15,118,110,.15)",
        fill: true,
        tension: 0.3
      }]
    },
    options: { maintainAspectRatio: false, plugins: { legend: { display: false } } }
  });

  // Chart 2: users by role (doughnut)
  new Chart(document.getElementById("c2"), {
    type: "doughnut",
    data: {
      labels: ["Students", "Tutors", "Admins"],
      datasets: [{
        data: [data.roles.student, data.roles.tutor, data.roles.admin],
        backgroundColor: [GREEN, ORANGE, GRAY]
      }]
    },
    options: { maintainAspectRatio: false }
  });
}

loadDashboard();
