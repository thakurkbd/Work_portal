
        (function() {
            const list = document.getElementById('navList');
            if (!list) return;
            let dragEl = null;

            list.querySelectorAll('.sh-nav-item').forEach(item => {
                item.addEventListener('dragstart', e => {
                    dragEl = item;
                    item.classList.add('dragging');
                    e.dataTransfer.effectAllowed = 'move';
                });
                item.addEventListener('dragend', () => {
                    item.classList.remove('dragging');
                    list.querySelectorAll('.sh-nav-item').forEach(i => i.classList.remove('drag-over'));
                    saveOrder();
                });
                item.addEventListener('dragover', e => {
                    e.preventDefault();
                    const target = e.target.closest('.sh-nav-item');
                    if (!target || target === dragEl) return;
                    target.classList.add('drag-over');
                    const rect = target.getBoundingClientRect();
                    const after = (e.clientY - rect.top) > rect.height / 2;
                    list.insertBefore(dragEl, after ? target.nextSibling : target);
                });
                item.addEventListener('dragleave', e => {
                    const target = e.target.closest('.sh-nav-item');
                    if (target) target.classList.remove('drag-over');
                });
            });

            function saveOrder() {
                const order = Array.from(list.querySelectorAll('.sh-nav-item')).map(el => el.dataset.id);
                const form = document.getElementById('reorderForm');
                const data = new FormData(form);
                order.forEach(id => data.append('order[]', id));

                fetch('', { method: 'POST', body: data })
                    .then(r => r.json())
                    .then(res => {
                        if (res.ok) shToast('<i class="bi bi-check-circle-fill"></i> Order saved');
                    })
                    .catch(() => {});
            }
        })();

        // Search filter
        document.getElementById('navSearch')?.addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            document.querySelectorAll('.sh-nav-item').forEach(el => {
                const match = !q || (el.dataset.search || '').includes(q);
                el.style.display = match ? '' : 'none';
            });
        });
        