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
          `<div class="tutor-question"><div class="tutor-avatar">${esc(q.name[0])}</div><div class="tutor-question-body"><strong>${esc(q.name)}</strong><p>${esc(q.question)}</p><small>${esc(q.language)} · ${esc(q.time)}</small></div></div>`,
      )
      .join("") || "No questions yet.";
});
