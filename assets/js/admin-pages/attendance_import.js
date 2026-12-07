
const dropZone = document.getElementById('dropZone');
const fileInput = document.getElementById('fileInput');
const fileInfo = document.getElementById('fileInfo');

['dragenter','dragover'].forEach(ev => dropZone.addEventListener(ev, e => { e.preventDefault(); dropZone.classList.add('drag'); }));
['dragleave','drop'].forEach(ev => dropZone.addEventListener(ev, e => { e.preventDefault(); dropZone.classList.remove('drag'); }));
dropZone.addEventListener('drop', e => {
    const files = e.dataTransfer.files;
    if (files.length) { fileInput.files = files; showFile(files[0]); }
});
fileInput.addEventListener('change', () => { if (fileInput.files[0]) showFile(fileInput.files[0]); });

function showFile(f) {
    document.getElementById('fileName').textContent = f.name;
    document.getElementById('fileSize').textContent = (f.size / 1024).toFixed(1) + ' KB';
    fileInfo.classList.add('show');
}
function clearFile(e) {
    e.stopPropagation();
    fileInput.value = '';
    fileInfo.classList.remove('show');
}
function downloadTemplate(e) {
    e.preventDefault();
    const csv = "employee_code,date,status\nDIC-320,2026-01-15,present\nDIC-542,2026-01-15,absent\n";
    const blob = new Blob([csv], {type:'text/csv'});
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url; a.download = 'attendance_template.csv';
    a.click(); URL.revokeObjectURL(url);
}
