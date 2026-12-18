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
