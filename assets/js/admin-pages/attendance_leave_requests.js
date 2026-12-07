
function askNote(form, action) {
    const note = prompt((action === 'approve' ? 'Approval' : 'Rejection') + ' note:', '');
    if (note === null) return false;
    form.querySelector('.noteInput').value = note;
    return true;
}
