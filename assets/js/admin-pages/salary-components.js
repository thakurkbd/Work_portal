
function toggleCalc(type) {
    const wrap = document.getElementById('percentageOfWrap');
    const label = document.getElementById('defaultValueLabel');
    if (type === 'percentage') {
        wrap.style.display = 'block';
        label.textContent = 'Percentage (%)';
    } else {
        wrap.style.display = 'none';
        label.textContent = 'Default Amount (₹)';
    }
}
