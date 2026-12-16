let discussions = [];
const esc = (s) =>
  String(s).replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
const list = document.querySelector("#forum-list"),
  search = document.querySelector("#forum-search"),
  filter = document.querySelector("#forum-filter"),
  root = document.querySelector("#forum-modal-root");
let selectedId = null;
function render() {
  const answered = discussions.filter((d) => d.replies.length > 0).length;
  document.querySelector("#total-discussions").textContent = discussions.length;
  document.querySelector("#answered-discussions").textContent = answered;
  document.querySelector("#unanswered-discussions").textContent =
    discussions.length - answered;
  const shown = discussions.filter(
    (d) =>
      (d.title + " " + d.student)
        .toLowerCase()
        .includes(search.value.toLowerCase()) &&
      (filter.value === "All" ||
        (filter.value === "Answered" && d.replies.length > 0) ||
        (filter.value === "Unanswered" && d.replies.length === 0)),
  );
  list.innerHTML = shown
    .map(
      (d) =>
        `<div class="forum-item"><div class="forum-avatar">${esc(d.student[0])}</div><div class="forum-item-content"><div class="forum-item-top"><span class="forum-student">${esc(d.student)}</span><span class="forum-date">${esc(d.date)}</span></div><h3>${esc(d.title)}</h3><p>${esc(d.message)}</p><div class="forum-item-bottom"><div class="forum-tags"><span class="forum-language">${esc(d.language)}</span><span class="forum-status ${d.replies.length ? "answered" : "unanswered"}">${d.replies.length ? "Answered" : "Unanswered"}</span></div><button class="forum-view-btn" data-id="${d.id}">View Discussion</button></div></div></div>`,
    )
    .join("");
  document.querySelector("#forum-empty").hidden = shown.length > 0;
}
function closeModal() {
  root.innerHTML = "";
  selectedId = null;
}
function openModal(id) {
  selectedId = id;
  const d = discussions.find((x) => Number(x.id) === id);
  if (!d) return;
  root.innerHTML = `<div class="forum-modal-overlay"><div class="forum-modal" role="dialog" aria-modal="true" aria-label="Discussion details"><div class="forum-modal-header"><div><span class="forum-language">${esc(d.language)}</span><h2>${esc(d.title)}</h2><p>Asked by ${esc(d.student)} · ${esc(d.date)}</p></div><button class="forum-close-btn" aria-label="Close discussion">×</button></div><div class="forum-question"><strong>${esc(d.student)}</strong><p>${esc(d.message)}</p></div><h3 class="forum-replies-title">Replies (${d.replies.length})</h3>${d.replies.length ? d.replies.map((r) => `<div class="forum-reply-item"><strong>${esc(r.author)}</strong><p>${esc(r.text)}</p></div>`).join("") : '<p class="forum-no-replies">No replies yet. Be the first to answer!</p>'}<form class="forum-reply-form"><label for="forum-reply">Write a Reply</label><textarea id="forum-reply" rows="4" placeholder="Type your answer here..." required></textarea><button type="submit" class="forum-submit-btn">Post Reply</button></form></div></div>`;
  root.querySelector(".forum-modal-overlay").addEventListener("click", (e) => {
    if (e.target === e.currentTarget) closeModal();
  });
  root.querySelector(".forum-close-btn").addEventListener("click", closeModal);
  root.querySelector("form").addEventListener("submit", (e) => {
    e.preventDefault();
    const value = root.querySelector("textarea").value.trim();
    if (!value) return;
    const form = e.currentTarget;
    runTutor(async () => {
      discussions = await tutorApi("reply", { id, text: value });
      render();
      if (root.contains(form)) openModal(id);
    }, form.querySelector("button"));
  });
}
list.addEventListener("click", (e) => {
  const b = e.target.closest("[data-id]");
  if (b) openModal(Number(b.dataset.id));
});
search.addEventListener("input", render);
filter.addEventListener("change", render);
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") closeModal();
});
runTutor(async () => {
  discussions = await tutorApi("forum");
  render();
});
