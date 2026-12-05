// Must match the PHP file that has GET / POST / PUT / DELETE (the REST version)
 const API_URL = "api.php";

const form         = document.getElementById("task-form");
const titleInput   = document.getElementById("title");
const statusSelect = document.getElementById("status");
const submitBtn    = document.getElementById("submit-btn");
const cancelBtn    = document.getElementById("cancel-btn");
const messageEl    = document.getElementById("message");
const listEl       = document.getElementById("task-list");

let tasks = [];
let editingId = null;

/* ---------- API helper ---------- */
async function request(method, body = null, id = null) {
  const url = id !== null ? `${API_URL}?id=${encodeURIComponent(id)}` : API_URL;
  const options = { method, headers: { "Content-Type": "application/json" } };
  if (body) options.body = JSON.stringify(body);

  const response = await fetch(url, options);
  const text = await response.text();          // read as text first, so an empty/PHP-error reply doesn't crash

  let data = null;
  if (text.trim() !== "") {
    try {
      data = JSON.parse(text);
    } catch {
      throw new Error("Server error: " + text.trim().slice(0, 200));
    }
  } else if (response.status !== 204) {
    throw new Error(`Empty response from ${API_URL} (check the PHP file and db.php)`);
  }

  if (!response.ok) {
    const msg = data && (data.errors ? data.errors.join(" ") : data.error);
    throw new Error(msg || "Something went wrong");
  }
  return data;
}

/* ---------- UI helpers ---------- */
function showMessage(text) {
  messageEl.textContent = text;
  messageEl.hidden = !text;
}

function resetForm() {
  editingId = null;
  form.reset();
  submitBtn.textContent = "Create";
  cancelBtn.hidden = true;
  showMessage("");
}

function renderTasks() {
  listEl.innerHTML = "";

  if (tasks.length === 0) {
    const empty = document.createElement("li");
    empty.className = "empty";
    empty.textContent = "No tasks yet.";
    listEl.appendChild(empty);
    return;
  }

  tasks.forEach((task) => {
    const li = document.createElement("li");
    li.className = "task-item";

    const info = document.createElement("div");
    info.className = "task-info";
    info.textContent = `${task.title} — `;

    const status = document.createElement("span");
    status.className = "task-status";
    status.textContent = task.status;
    info.appendChild(status);

    const actions = document.createElement("div");
    actions.className = "task-actions";

    const editBtn = document.createElement("button");
    editBtn.type = "button";
    editBtn.className = "btn btn-edit";
    editBtn.textContent = "Edit";
    editBtn.addEventListener("click", () => startEdit(task));

    const deleteBtn = document.createElement("button");
    deleteBtn.type = "button";
    deleteBtn.className = "btn btn-delete";
    deleteBtn.textContent = "Delete";
    deleteBtn.addEventListener("click", () => deleteTask(task.id));

    actions.append(editBtn, deleteBtn);
    li.append(info, actions);
    listEl.appendChild(li);
  });
}

/* ---------- CRUD actions ---------- */
async function loadTasks() {
  try {
    tasks = await request("GET");
    renderTasks();
  } catch (error) {
    showMessage(error.message);
  }
}

function startEdit(task) {
  editingId = task.id;
  titleInput.value = task.title;
  statusSelect.value = task.status;
  submitBtn.textContent = "Update";
  cancelBtn.hidden = false;
  showMessage("");
  titleInput.focus();
}

async function deleteTask(id) {
  if (!confirm("Delete this task?")) return;
  try {
    await request("DELETE", null, id);
    if (String(editingId) === String(id)) resetForm();   // ids can be number or string
    await loadTasks();
  } catch (error) {
    showMessage(error.message);
  }
}

form.addEventListener("submit", async (event) => {
  event.preventDefault();

  const payload = {
    title: titleInput.value.trim(),
    status: statusSelect.value,
  };

  if (!payload.title) {
    showMessage("Please enter a title.");
    titleInput.focus();
    return;
  }

  submitBtn.disabled = true;                 // stops double clicks creating duplicates
  try {
    if (editingId === null) {
      await request("POST", payload);
    } else {
      await request("PUT", payload, editingId);
    }
    resetForm();
    await loadTasks();
  } catch (error) {
    showMessage(error.message);
  } finally {
    submitBtn.disabled = false;
  }
});

cancelBtn.addEventListener("click", resetForm);

loadTasks();