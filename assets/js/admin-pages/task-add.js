
function addSubtask() {
    const div = document.createElement('div');
    div.className = 'subtask-row mb-2';
    div.innerHTML = `
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-check2"></i></span>
            <input type="text" name="subtasks[]" class="form-control" placeholder="Enter subtask...">
            <button type="button" class="btn btn-outline-danger" onclick="removeSubtask(this)">
                <i class="bi bi-x"></i>
            </button>
        </div>
    `;
    document.getElementById('subtaskList').appendChild(div);
}

function removeSubtask(btn) {
    const rows = document.querySelectorAll('.subtask-row');
    if (rows.length > 1) {
        btn.closest('.subtask-row').remove();
    } else {
        btn.closest('.subtask-row').querySelector('input').value = '';
    }
}
