
// Auto-resize iframe to fit content
function resizeFrame(frame) {
    try {
        const doc = frame.contentDocument || frame.contentWindow.document;
        const height = doc.body.scrollHeight + 40;
        if (height > 400) {
            frame.style.height = height + 'px';
        }
    } catch (e) {
        // Fallback: set fixed height
        frame.style.height = '1100px';
    }
}

// Print all (triggers each iframe print)
function printAll() {
    window.print();
}
