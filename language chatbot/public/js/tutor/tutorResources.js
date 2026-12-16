let resources = [];
const esc = (s) =>
  String(s).replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
const grid = document.querySelector("#resources-grid"),
  search = document.querySelector("#resource-search"),
  language = document.querySelector("#resource-language"),
  root = document.querySelector("#resource-modal-root");
function render() {
  document.querySelector("#total-resources").textContent = resources.length;
  document.querySelector("#pdf-resources").textContent = resources.filter(
    (r) => r.type === "PDF",
  ).length;
  document.querySelector("#video-resources").textContent = resources.filter(
    (r) => r.type === "Video",
  ).length;
  const shown = resources.filter(
    (r) =>
      r.title.toLowerCase().includes(search.value.toLowerCase()) &&
      (language.value === "All" || r.language === language.value),
  );
  grid.innerHTML = shown
    .map(
      (r) =>
        `<div class="resource-item"><div class="resource-item-top"><span class="resource-type">${esc(r.type)}</span><span class="resource-language">${esc(r.language)}</span></div><h3>${esc(r.title)}</h3><p>${esc(r.description)}</p><div class="resource-item-bottom"><span class="resource-level">${esc(r.level)}</span><button class="resource-delete-btn" data-id="${r.id}">Delete</button></div></div>`,
    )
    .join("");
  document.querySelector("#resource-empty").hidden = shown.length > 0;
}
function closeModal() {
  root.innerHTML = "";
}
function openModal() {
  root.innerHTML = `<div class="resource-modal-overlay"><div class="resource-modal" role="dialog" aria-modal="true" aria-label="Add resource"><h2>Add New Resource</h2><p>Enter the details of your learning material.</p><form id="resource-form"><label for="new-title">Resource Title</label><input id="new-title" name="title" required placeholder="Enter resource title"><label for="new-language">Language</label><select id="new-language" name="language"><option>English</option><option>French</option><option>German</option><option>Spanish</option></select><label for="new-type">Resource Type</label><select id="new-type" name="type"><option>PDF</option><option>Video</option><option>Exercise</option></select><label for="new-level">Level</label><select id="new-level" name="level"><option>Beginner</option><option>Intermediate</option><option>Advanced</option></select><label for="new-description">Description</label><textarea id="new-description" name="description" rows="3" placeholder="Write a short description"></textarea><div class="resource-form-actions"><button type="button" class="resource-cancel-btn">Cancel</button><button type="submit" class="resources-add-btn">Add Resource</button></div></form></div></div>`;
  root
    .querySelector(".resource-modal-overlay")
    .addEventListener("click", (e) => {
      if (e.target === e.currentTarget) closeModal();
    });
  root
    .querySelector(".resource-cancel-btn")
    .addEventListener("click", closeModal);
  root.querySelector("form").addEventListener("submit", (e) => {
    e.preventDefault();
    const f = new FormData(e.currentTarget);
    if (!String(f.get("title")).trim()) return;
    const form = e.currentTarget;
    runTutor(async () => {
      resources = await tutorApi("add", Object.fromEntries(f));
      if (root.contains(form)) closeModal();
      render();
    }, form.querySelector("[type=submit]"));
  });
}
document.querySelector("#open-resource").addEventListener("click", openModal);
grid.addEventListener("click", (e) => {
  const b = e.target.closest("[data-id]");
  if (b) {
    if (confirm("Delete this resource?"))
      runTutor(async () => {
        resources = await tutorApi("delete", { id: Number(b.dataset.id) });
        render();
      }, b);
  }
});
search.addEventListener("input", render);
language.addEventListener("change", render);
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") closeModal();
});
runTutor(async () => {
  resources = await tutorApi("resources");
  render();
});
