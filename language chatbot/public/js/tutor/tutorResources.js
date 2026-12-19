let resources = [];
const MAX_FILE = 10 * 1024 * 1024;
// Which stored file kinds each type accepts (Video takes no file).
const FILE_RULES = {
  PDF: { kinds: ["pdf"], accept: ".pdf,application/pdf", hint: "PDF only, up to 10 MB.", missing: "Please attach a PDF file." },
  Exercise: { kinds: ["pdf", "image"], accept: ".pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg", hint: "PDF, PNG or JPG, up to 10 MB.", missing: "Please attach a PDF, PNG or JPG file." },
};
function fileLink(r) {
  if (!FILE_RULES[r.type]) return "";
  if (!r.file) return `<p class="resource-file-missing">No file attached yet.</p>`;
  const label = r.file.kind === "image" ? "View exercise" : r.type === "PDF" ? "Open PDF" : "Open exercise";
  return `<a class="resource-file-link" href="../index.php?route=tutor/file&amp;id=${encodeURIComponent(r.id)}" target="_blank" rel="noopener" title="${esc(r.file.name)}">${r.file.kind === "image" ? "🖼️" : "📄"} ${label}</a>`;
}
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
        `<div class="resource-item"><div class="resource-item-top"><span class="resource-type">${esc(r.type)}</span><span class="resource-language">${esc(r.language)}</span></div><h3>${esc(r.title)}</h3><p>${esc(r.description)}</p>${fileLink(r)}<div class="resource-item-bottom"><span class="resource-level">${esc(r.level)}</span><div class="resource-actions"><button class="resource-edit-btn" data-id="${r.id}">Edit</button><button class="resource-delete-btn" data-id="${r.id}">Delete</button></div></div></div>`,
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
  const typeSelect = form.elements.namedItem("type");
  const fileField = root.querySelector("#file-field");
  const fileInput = form.elements.namedItem("file");
  const fileHint = root.querySelector("#file-hint");
  // A new file is required unless the resource already has one that suits the chosen type.
  const fileRequired = () => {
    const rule = FILE_RULES[typeSelect.value];
    return Boolean(rule) && !(resource?.file && rule.kinds.includes(resource.file.kind));
  };
  const syncFile = () => {
    const rule = FILE_RULES[typeSelect.value];
    fileField.hidden = !rule;
    fileInput.disabled = !rule;
    fileInput.setCustomValidity("");
    if (!rule) return;
    fileInput.accept = rule.accept;
    fileInput.required = fileRequired();
    fileHint.textContent =
      resource?.file && !fileInput.required
        ? `Current file: ${resource.file.name}. Choose a new file only to replace it. ${rule.hint}`
        : rule.hint;
  };
  typeSelect.addEventListener("change", syncFile);
  fileInput.addEventListener("change", () => fileInput.setCustomValidity(""));
  syncFile();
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
    const rule = FILE_RULES[typeSelect.value];
    const chosen = rule ? fileInput.files[0] : undefined;
    if (rule && !chosen && fileRequired()) {
      fileInput.setCustomValidity(rule.missing);
      fileInput.reportValidity();
      return;
    }
    if (chosen && chosen.size > MAX_FILE) {
      fileInput.setCustomValidity("The file must be 10 MB or smaller.");
      fileInput.reportValidity();
      return;
    }
    const formData = new FormData(form);
    formData.delete("file");
    const data = Object.fromEntries(formData);
    if (resource) data.id = Number(resource.id);
    runTutor(async () => {
      if (chosen) {
        const upload = new FormData();
        for (const [key, value] of Object.entries(data)) upload.append(key, String(value));
        upload.append("file", chosen);
        resources = await tutorUpload(resource ? "update" : "add", upload);
      } else {
        resources = await tutorApi(resource ? "update" : "add", data);
      }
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
