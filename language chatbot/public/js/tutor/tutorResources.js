let resources = [];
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
        `<div class="resource-item"><div class="resource-item-top"><span class="resource-type">${esc(r.type)}</span><span class="resource-language">${esc(r.language)}</span></div><h3>${esc(r.title)}</h3><p>${esc(r.description)}</p><div class="resource-item-bottom"><span class="resource-level">${esc(r.level)}</span><div class="resource-actions"><button class="resource-edit-btn" data-id="${r.id}">Edit</button><button class="resource-delete-btn" data-id="${r.id}">Delete</button></div></div></div>`,
    )
    .join("");
  document.querySelector("#resource-empty").hidden = shown.length > 0;
}

let returnFocus;
function closeModal() {
  root.replaceChildren();
  returnFocus?.focus();
}
function openModal(resource = null) {
  returnFocus = document.activeElement;
  const template = document.querySelector("#resource-editor");
  root.replaceChildren(template.content.cloneNode(true));
  const form = root.querySelector("form");
  const submit = form.querySelector("[type=submit]");
  const title = form.elements.namedItem("title");
  if (resource) {
    root
      .querySelector(".resource-modal")
      .setAttribute("aria-label", "Edit resource");
    root.querySelector("h2").textContent = "Edit Resource";
    submit.textContent = "Save Changes";
    for (const key of ["title", "language", "type", "level", "description"]) {
      form.elements.namedItem(key).value = resource[key];
    }
  }
  title.focus();
  title.addEventListener("input", () => title.setCustomValidity(""));
  root
    .querySelector(".resource-modal-overlay")
    .addEventListener("click", (e) => {
      if (e.target === e.currentTarget) closeModal();
    });
  form
    .querySelector(".resource-cancel-btn")
    .addEventListener("click", closeModal);
  form.addEventListener("submit", (e) => {
    e.preventDefault();
    if (submit.disabled) return;
    if (!title.value.trim()) {
      title.setCustomValidity("Enter a resource title.");
      title.reportValidity();
      return;
    }
    const data = Object.fromEntries(new FormData(form));
    if (resource) data.id = Number(resource.id);
    runTutor(async () => {
      resources = await tutorApi(resource ? "update" : "add", data);
      if (root.contains(form)) {
        closeModal();
        search.value = "";
        language.value = "All";
      }
      render();
    }, submit);
  });
}
document
  .querySelector("#open-resource")
  .addEventListener("click", () => openModal());
grid.addEventListener("click", (e) => {
  const button = e.target.closest("button[data-id]");
  if (!button) return;
  const id = Number(button.dataset.id);
  const resource = resources.find((item) => Number(item.id) === id);
  if (!resource) return;
  if (button.matches(".resource-edit-btn")) {
    openModal(resource);
  } else if (
    button.matches(".resource-delete-btn") &&
    confirm("Delete this resource?")
  ) {
    runTutor(async () => {
      resources = await tutorApi("delete", { id });
      render();
    }, button);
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
