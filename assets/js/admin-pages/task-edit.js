
let newSubtaskIndex = 0;

function addNewSubtask() {
    const wrap = document.getElementById('newSubtasksWrap');
    const div = document.createElement('div');
    div.className = 'subtask-item';
    div.innerHTML = `
        <input type="checkbox" disabled style="opacity: 0.4;">
        <input type="text" 
               name="new_subtasks[${newSubtaskIndex}]" 
               placeholder="Enter new subtask..."
               autofocus>
        <button type="button" class="remove-btn" onclick="this.parentElement.remove()">
            <i class="bi bi-x-lg"></i>
        </button>
    `;
    wrap.appendChild(div);
    div.querySelector('input[type=text]').focus();
    newSubtaskIndex++;
}

function toggleDoneStyle(checkbox) {
    const input = checkbox.nextElementSibling;
    if (checkbox.checked) {
        input.classList.add('done');
    } else {
        input.classList.remove('done');
    }
}

function markDelete(subtaskId) {
    // Add a hidden input to indicate deletion
    const form = document.querySelector('form');
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = 'deleted_subtasks[]';
    hidden.value = subtaskId;
    form.appendChild(hidden);
}

// Auto-calculate due date hint
document.querySelector('input[name="task_date"]')?.addEventListener('change', function() {
    const dueDate = document.querySelector('input[name="due_date"]');
    if (dueDate && !dueDate.value) {
        const taskDate = new Date(this.value);
        taskDate.setDate(taskDate.getDate() + 3);
        dueDate.value = taskDate.toISOString().split('T')[0];
    }
});
