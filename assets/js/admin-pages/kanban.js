
document.addEventListener('DOMContentLoaded', function() {
    let draggedCard = null;

    document.querySelectorAll('.kanban-card').forEach(card => {
        card.addEventListener('dragstart', function(e) {
            draggedCard = this;
            this.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
        });
        card.addEventListener('dragend', function() {
            this.classList.remove('dragging');
        });
    });

    document.querySelectorAll('.kanban-col').forEach(col => {
        col.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('drag-over');
        });
        col.addEventListener('dragleave', function() {
            this.classList.remove('drag-over');
        });
        col.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('drag-over');
            if (!draggedCard) return;

            const newStatusId = this.dataset.statusId;
            const taskId = draggedCard.dataset.taskId;

            // Move card
            this.querySelector('.kanban-cards').appendChild(draggedCard);

            // Update DB via AJAX
            fetch('/work-portal/admin/ajax/update-task-status.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'task_id=' + taskId + '&status_id=' + newStatusId
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    window.showToast('✅ Status updated!', 'success');
                    setTimeout(() => location.reload(), 800);
                } else {
                    window.showToast('❌ Failed to update', 'danger');
                }
            })
            .catch(() => window.showToast('❌ Network error', 'danger'));
        });
    });
});
