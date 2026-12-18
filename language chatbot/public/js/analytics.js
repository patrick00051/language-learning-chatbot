// ===== PAGE SETUP =====
const currentUser = requireRole(["admin"]);

const who = document.getElementById("who");

if (who && currentUser) {
    who.textContent = currentUser.name;
}

// Log out
const logoutButton = document.getElementById("logout");

if (logoutButton) {
    logoutButton.addEventListener("click", function (event) {
        event.preventDefault();
        localStorage.removeItem("linguaflow_current_user");
        logout();
    });
}

// Sidebar menu
const menuButton = document.getElementById("menu");

if (menuButton) {
    menuButton.addEventListener("click", function () {
        document.getElementById("side").classList.toggle("open");
    });
}

// ===== COLORS =====
const GREEN = "#0f766e";
const ORANGE = "#d97706";
const GRAY = "#475569";
const BLUE = "#2563eb";
const PURPLE = "#9333ea";

// ===== CHARTS =====
let engagementChart;
let activityChart;
let quizChart;
let languageChart;

// ===== LOAD ANALYTICS =====
async function loadAnalytics(range = "week") {
    try {
        const result = await apiRequest(`admin/analytics?range=${range}`);

        const data = result.data;
        const overview = data.overview;
        const quiz = data.quiz;

        // ===== STAT CARDS =====
        const stats = [
            ["Active students", overview.students],
            ["Active tutors", overview.tutors],
            ["Quizzes taken", quiz.taken.reduce((total, n) => total + n, 0)],
            [
                "Average quiz score",
                quiz.taken.length > 0
                    ? Math.round(
                        quiz.scores.reduce((total, score, i) =>
                            total + score * quiz.taken[i], 0
                        ) / quiz.taken.reduce((total, n) => total + n, 0)
                    ) + "%"
                    : "N/A"
            ]
        ];

        document.getElementById("stats").innerHTML = stats.map(([label, value]) => `
            <div class="card stat">
                <b>${value}</b>
                <span>${label}</span>
            </div>
        `).join("");

        // ===== ENGAGEMENT CHART =====
        if (engagementChart) {
            engagementChart.destroy();
        }

        engagementChart = new Chart(document.getElementById("c1"), {
            type: "line",
            data: {
                labels: data.engagement.labels,
                datasets: [
                    {
                        label: "Students",
                        data: data.engagement.students,
                        borderColor: GREEN,
                        backgroundColor: "rgba(15,118,110,.15)",
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: "Tutors",
                        data: data.engagement.tutors,
                        borderColor: ORANGE,
                        tension: 0.3
                    }
                ]
            },
            options: { maintainAspectRatio: false }
        });

        // ===== QUIZ CHART =====
        if (quizChart) {
            quizChart.destroy();
        }

        quizChart = new Chart(document.getElementById("c2"), {
            type: "bar",
            data: {
                labels: quiz.labels.length ? quiz.labels : ["No quiz data"],
                datasets: [{
                    label: "Average score (%)",
                    data: quiz.scores,
                    backgroundColor: GREEN
                }]
            },
            options: {
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { min: 0, max: 100 } }
            }
        });

        // ===== LANGUAGES CHART =====
        if (languageChart) {
            languageChart.destroy();
        }

        languageChart = new Chart(document.getElementById("c3"), {
            type: "doughnut",
            data: {
                labels: data.languages.labels,
                datasets: [{
                    data: data.languages.learners,
                    backgroundColor: [GREEN, ORANGE, GRAY, BLUE, PURPLE]
                }]
            },
            options: { maintainAspectRatio: false }
        });

        // ===== LEARNING ACTIVITY CHART =====
        const activityLabels = ["Chatbot", "Quizzes", "Forum", "Lessons"];

        const activityValues = [
            data.activity.reduce((total, item) => total + item.chatbot, 0),
            data.activity.reduce((total, item) => total + item.quizzes, 0),
            data.activity.reduce((total, item) => total + item.forum, 0),
            data.activity.reduce((total, item) => total + item.lessons, 0)
        ];

        if (activityChart) {
            activityChart.destroy();
        }

        activityChart = new Chart(document.getElementById("c4"), {
            type: "bar",
            data: {
                labels: activityLabels,
                datasets: [{
                    label: "Activities",
                    data: activityValues,
                    backgroundColor: [GREEN, ORANGE, GRAY, BLUE]
                }]
            },
            options: {
                indexAxis: "y",
                maintainAspectRatio: false,
                plugins: { legend: { display: false } }
            }
        });

    } catch (error) {
        console.error("Analytics loading error:", error);
        document.getElementById("stats").innerHTML =
            `<div class="card">Could not load analytics: ${error.message}</div>`;
    }
}

// ===== TIME RANGE =====
document.getElementById("range").addEventListener("change", function () {
    loadAnalytics(this.value);
});

// Initial load
loadAnalytics("week");
