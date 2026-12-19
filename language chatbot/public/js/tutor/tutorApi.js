const esc = (s) =>
  String(s).replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
async function tutorApi(action, input) {
  const method = action === "update" ? "PUT" : input ? "POST" : "GET";
  const result = await apiRequest("tutor/" + action, method, input);
  return result.data;
}

// Multipart write used when a file is attached (JSON requests cannot carry files).
async function tutorUpload(action, formData) {
  let response;
  try {
    response = await fetch("../index.php?route=tutor/" + action, {
      method: "POST",
      credentials: "same-origin",
      headers: { Accept: "application/json", "X-LinguaFlow-Request": "1" },
      body: formData,
    });
  } catch {
    throw new Error("Cannot connect to the PHP server.");
  }
  let result;
  try {
    result = await response.json();
  } catch {
    const error = new Error(response.status === 413 ? "The file must be 10 MB or smaller." : "Upload failed.");
    error.status = response.status;
    throw error;
  }
  if (!response.ok || !result.success) {
    const error = new Error(result.message || "Upload failed.");
    error.status = response.status;
    throw error;
  }
  return result.data;
}

async function runTutor(task, button) {
  if (button) button.disabled = true;
  try {
    await task();
  } catch (err) {
    if (err.status === 401) return location.replace("../frontend/Login.html");
    if (err.status === 403) return location.replace("../frontend/Profile.html");
    alert(err.message || "Could not reach the tutor server.");
  } finally {
    if (button) button.disabled = false;
  }
}
window.addEventListener("pageshow", (e) => {
  if (e.persisted) location.reload();
});
