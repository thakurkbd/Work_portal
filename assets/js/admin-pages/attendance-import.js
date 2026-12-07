
(function() {
    const dropZone  = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const fileInfo  = document.getElementById('fileInfo');
    const submitBtn = document.getElementById('submitBtn');
    const form      = document.getElementById('importForm');

    function updateFile(file) {
        if (!file) return;
        const mb = (file.size / 1024 / 1024).toFixed(2);
        fileInfo.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + file.name + ' (' + mb + ' MB)';
        dropZone.classList.add('has-file');
        submitBtn.disabled = false;
    }

    fileInput.addEventListener('change', e => {
        if (e.target.files.length) updateFile(e.target.files[0]);
    });

    ['dragenter', 'dragover'].forEach(evt => {
        dropZone.addEventListener(evt, e => {
            e.preventDefault();
            dropZone.classList.add('drag');
        });
    });
    ['dragleave', 'drop'].forEach(evt => {
        dropZone.addEventListener(evt, e => {
            e.preventDefault();
            dropZone.classList.remove('drag');
        });
    });
    dropZone.addEventListener('drop', e => {
        e.preventDefault();
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            updateFile(e.dataTransfer.files[0]);
        }
    });

    window.resetForm = function() {
        form.reset();
        dropZone.classList.remove('has-file');
        submitBtn.disabled = true;
        fileInfo.innerHTML = '';
    };

    form.addEventListener('submit', () => {
        submitBtn.innerHTML = '<i class="bi bi-arrow-repeat" style="animation:spin 0.8s linear infinite;"></i> Importing...';
        submitBtn.disabled = true;
    });

    const st = document.createElement('style');
    st.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
    document.head.appendChild(st);
})();
