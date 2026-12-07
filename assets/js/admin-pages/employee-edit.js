
document.getElementById('avatarInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 2*1024*1024) { alert('File too large. Max 2MB'); this.value=''; return; }
    const reader = new FileReader();
    reader.onload = ev => {
        document.getElementById('avatarPreview').innerHTML = 
            `<img src="${ev.target.result}" style="width:100%;height:100%;object-fit:cover;">`;
    };
    reader.readAsDataURL(file);
});
