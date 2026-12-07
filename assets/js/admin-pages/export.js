
function doExport() {
    const range = document.getElementById('range').value;
    const dept = document.getElementById('dept').value;
    window.location.href = `export.php?format=csv&range=${range}&dept=${dept}`;
}
