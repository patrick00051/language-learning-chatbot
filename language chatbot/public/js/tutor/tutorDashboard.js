const escapeHTML = (s) =>
  String(s).replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
runTutor(async () => {
  const info = await tutorApi("dashboard");
  const recentQuestions = info.recent;
  const counts = [
    info.students,
    recentQuestions.length,
    info.resources,
    info.discussions,
  ];
  document
    .querySelectorAll(".tutor-stat strong")
    .forEach((node, i) => (node.textContent = counts[i]));
  document.querySelector(".tutor-chip").textContent =
    recentQuestions.length + " recent";
  document.querySelector("#recent-questions").innerHTML =
    recentQuestions
      .map(
        (q) =>
          `<div class="tutor-question"><div class="tutor-avatar">${escapeHTML(q.name[0])}</div><div class="tutor-question-body"><strong>${escapeHTML(q.name)}</strong><p>${escapeHTML(q.question)}</p><small>${escapeHTML(q.language)} · ${escapeHTML(q.time)}</small></div></div>`,
      )
      .join("") || "No questions yet.";
});
