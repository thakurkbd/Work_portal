
function recalcAll() {
    const basic = parseFloat(document.getElementById('basicSalary').value) || 0;
    
    // Calculate gross
    let gross = 0;
    document.querySelectorAll('table tbody tr').forEach(row => {
        const input = row.querySelector('input');
        if (!input) return;
        
        if (row.closest('.card').querySelector('.bi-plus-circle-fill')) {
            // Earnings section
            if (input.hasAttribute('readonly')) {
                // Calculate percentage
                const pct = parseFloat(input.dataset.percent) || 0;
                const of = input.dataset.of;
                let base = 0;
                if (of === 'BASIC') base = basic;
                else if (of === 'GROSS') base = gross; // Simplified
                const val = (pct / 100) * base;
                input.value = val.toFixed(2);
                gross += val;
            } else {
                gross += parseFloat(input.value) || 0;
            }
        }
    });
    
    // Recalculate deductions
    let deductions = 0;
    document.querySelectorAll('table tbody tr').forEach(row => {
        const input = row.querySelector('input');
        if (!input) return;
        
        if (row.closest('.card').querySelector('.bi-dash-circle-fill')) {
            // Deductions section
            if (input.hasAttribute('readonly')) {
                const pct = parseFloat(input.dataset.percent) || 0;
                const of = input.dataset.of;
                let base = 0;
                if (of === 'BASIC') base = basic;
                else if (of === 'GROSS') base = gross;
                const val = (pct / 100) * base;
                input.value = val.toFixed(2);
                deductions += val;
            } else {
                deductions += parseFloat(input.value) || 0;
            }
        }
    });
    
    const net = gross - deductions;
    const ctc = gross * 12;
    
    document.getElementById('grossTotal').textContent = '₹' + gross.toLocaleString('en-IN', {maximumFractionDigits: 0});
    document.getElementById('deductionTotal').textContent = '₹' + deductions.toLocaleString('en-IN', {maximumFractionDigits: 0});
    document.getElementById('netTotal').textContent = '₹' + net.toLocaleString('en-IN', {maximumFractionDigits: 0});
    document.getElementById('ctcPreview').textContent = '₹' + ctc.toLocaleString('en-IN', {maximumFractionDigits: 0});
}

// Initial calculation
recalcAll();
