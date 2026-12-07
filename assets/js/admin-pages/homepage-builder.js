
        (function(){
            const list = document.getElementById('blocksList');
            let dragEl = null;

            function updateOrder() {
                document.querySelectorAll('#blocksList .hb-block').forEach((el, i) => {
                    el.querySelector('.hb-block-order').textContent = i + 1;
                    el.querySelector('.order-input').value = i + 1;
                });
            }

            list.addEventListener('dragstart', e => {
                const el = e.target.closest('.hb-block'); if (!el) return;
                dragEl = el; el.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
            });
            list.addEventListener('dragend', e => {
                const el = e.target.closest('.hb-block'); if (el) el.classList.remove('dragging');
                list.querySelectorAll('.hb-block').forEach(i => i.classList.remove('drag-over'));
                dragEl = null; updateOrder();
            });
            list.addEventListener('dragover', e => {
                e.preventDefault();
                const t = e.target.closest('.hb-block');
                if (!t || t === dragEl) return;
                const rect = t.getBoundingClientRect();
                const after = (e.clientY - rect.top) > rect.height / 2;
                list.insertBefore(dragEl, after ? t.nextSibling : t);
            });
        })();
        