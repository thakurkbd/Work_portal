const PAGE = document.querySelector('.xl-page');
const CSRF = PAGE.dataset.csrf;
const CSRF_NAME = PAGE.dataset.csrfName;
const DATE_FROM = PAGE.dataset.dateFrom;
const DATE_TO = PAGE.dataset.dateTo;
const RANGE_FILE_LABEL = PAGE.dataset.rangeFileLabel;
const RANGE_DAYS = JSON.parse(PAGE.dataset.rangeDays);
const DAY_WISE_STATS = JSON.parse(PAGE.dataset.dayWiseStats);

const dirtyCells = new Map();
let activeCell = null;
let selStart = null;
let selEnd = null;
let selectionCells = new Set();
let isSelecting = false;
let isEditing = false;
let editingCell = null;
let clipboard = null;
let undoStack = [];
let redoStack = [];
let colMenuDate = null;
let currentGroupBy = 'none';
let selectedRows = new Set();
let audioCtx = null;
let autoSaveTimer = null;

/* ═══ SETTINGS ═══ */
const SETTINGS_KEY = 'xl_attendance_settings_v9';
const SETTINGS_DEFAULT = {
    showColCode:true, showColProject:true, showColDesignation:true, showColLocation:true,
    autoSatSun:true, lockSatSun:true,
    paperSize:'A4', orientation:'landscape', rowDensity:'normal', fontScale:100,
    primaryColor:'#217346', headerColor:'#1B365D', accentColor:'#2563eb',
    companyName:'DIC OFFICE', subtitle:'Monthly Attendance Register', title:'Attendance Sheet',
    pdfShowNames:true, pdfShowCode:true, pdfShowProject:true, pdfShowDesignation:true, pdfShowLocation:true,
    pdfShowSummary:true, pdfShowGenerated:true, pdfShowSignatures:true, pdfShowLegend:true,
    pdfShowHeader:true, pdfShowFooter:true,
    sigPrepared:'Prepared By (Sahil Kumar)', sigVerified:'Verified By (Sahil Kumar)', sigApproved:'Approved By',
    logoData:'', watermarkText:'', watermarkOpacity:5,
    autoSave:false, autoSaveDelay:5, showFavBtn:true, favoritesFirst:false,
    showRowCheckbox:false, soundOn:false, showGroupStats:true, freezeName:false,
    statusColors:{
        'P':{bg:'#d1fae5',fg:'#065f46'}, 'A':{bg:'#fee2e2',fg:'#991b1b'}, 'L':{bg:'#ede9fe',fg:'#5b21b6'},
        'WFH':{bg:'#e0f2fe',fg:'#075985'}, 'HD':{bg:'#cffafe',fg:'#0e7490'}, 'HO':{bg:'#fed7aa',fg:'#9a3412'}, 'WO':{bg:'#f1f5f9',fg:'#64748b'}
    }
};
let SETTINGS = Object.assign({}, SETTINGS_DEFAULT, JSON.parse(localStorage.getItem(SETTINGS_KEY) || '{}'));

function saveSettingsToStorage() { localStorage.setItem(SETTINGS_KEY, JSON.stringify(SETTINGS)); }

/* ═══ FAVORITES ═══ */
const FAV_KEY = 'xl_attendance_favorites_v9';
let FAVORITES = JSON.parse(localStorage.getItem(FAV_KEY) || '[]');
function saveFavorites() { localStorage.setItem(FAV_KEY, JSON.stringify(FAVORITES)); }
function isFavorite(uid) { return FAVORITES.indexOf(parseInt(uid)) >= 0; }
function toggleFavorite(uid) {
    uid = parseInt(uid);
    const idx = FAVORITES.indexOf(uid);
    if (idx >= 0) FAVORITES.splice(idx, 1); else FAVORITES.push(uid);
    saveFavorites(); refreshFavoriteUI(); playSound('click');
}

/* ═══ AUDIT LOG ═══ */
const AUDIT_KEY = 'xl_attendance_audit_v9';
let AUDIT_LOG = JSON.parse(localStorage.getItem(AUDIT_KEY) || '[]');
function saveAuditLog() { if (AUDIT_LOG.length > 500) AUDIT_LOG = AUDIT_LOG.slice(-500); localStorage.setItem(AUDIT_KEY, JSON.stringify(AUDIT_LOG)); }
function addAuditEntry(cell, oldVal, newVal, type) {
    if (!cell) return;
    const name = cell.closest('tr')?.querySelector('td[data-c="name"]')?.textContent.trim().split('Hidden')[0].trim() || '—';
    AUDIT_LOG.push({ ts:new Date().toISOString(), user:name, date:cell.dataset.date||'', old:oldVal, new:newVal, type:type||(oldVal&&newVal?'edit':newVal?'fill':'delete') });
    saveAuditLog();
}

/* ═══ SOUND ═══ */
function playSound(type) {
    if (!SETTINGS.soundOn) return;
    try {
        if (!audioCtx) audioCtx = new (window.AudioContext||window.webkitAudioContext)();
        const osc = audioCtx.createOscillator(); const gain = audioCtx.createGain();
        osc.connect(gain); gain.connect(audioCtx.destination);
        const now = audioCtx.currentTime;
        osc.frequency.value = type==='click'?800:type==='success'?600:type==='error'?220:500;
        gain.gain.value = 0.02;
        osc.start(now);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.1);
        osc.stop(now + 0.1);
    } catch (e) {}
}

/* ═══ APPLY SETTINGS ═══ */
function applySettings() {
    document.body.classList.toggle('hide-col-code', !SETTINGS.showColCode);
    document.body.classList.toggle('hide-col-project', !SETTINGS.showColProject);
    document.body.classList.toggle('hide-col-designation', !SETTINGS.showColDesignation);
    document.body.classList.toggle('hide-col-location', !SETTINGS.showColLocation);

    document.body.classList.toggle('pdf-hide-code', !SETTINGS.pdfShowCode);
    document.body.classList.toggle('pdf-hide-project', !SETTINGS.pdfShowProject);
    document.body.classList.toggle('pdf-hide-designation', !SETTINGS.pdfShowDesignation);
    document.body.classList.toggle('pdf-hide-location', !SETTINGS.pdfShowLocation);
    document.body.classList.toggle('pdf-hide-names', !SETTINGS.pdfShowNames);
    document.body.classList.toggle('pdf-hide-summary', !SETTINGS.pdfShowSummary);
    document.body.classList.toggle('pdf-hide-generated', !SETTINGS.pdfShowGenerated);
    document.body.classList.toggle('pdf-hide-signatures', !SETTINGS.pdfShowSignatures);
    document.body.classList.toggle('pdf-hide-legend', !SETTINGS.pdfShowLegend);
    document.body.classList.toggle('pdf-hide-header', !SETTINGS.pdfShowHeader);
    document.body.classList.toggle('pdf-hide-footer', !SETTINGS.pdfShowFooter);
    document.body.classList.toggle('freeze-name', SETTINGS.freezeName);

    document.body.classList.remove('pdf-row-compact','pdf-row-normal','pdf-row-spacious');
    document.body.classList.add('pdf-row-' + SETTINGS.rowDensity);
    const padMap = { compact:'2px', normal:'3px', spacious:'5px' };
    document.documentElement.style.setProperty('--pdf-row-pad', padMap[SETTINGS.rowDensity] || '3px');
    document.documentElement.style.setProperty('--pdf-font-scale', (SETTINGS.fontScale/100).toFixed(2));
    document.documentElement.style.setProperty('--pdf-primary', SETTINGS.primaryColor);
    document.documentElement.style.setProperty('--pdf-header', SETTINGS.headerColor);
    document.documentElement.style.setProperty('--pdf-accent', SETTINGS.accentColor);
    document.documentElement.style.setProperty('--pdf-wm-opacity', (SETTINGS.watermarkOpacity/100).toFixed(3));

    const wm = document.getElementById('xpWatermark');
    if (wm) {
        if (SETTINGS.watermarkText && SETTINGS.watermarkText.trim()) { wm.textContent = SETTINGS.watermarkText.trim(); wm.style.display = 'block'; }
        else wm.style.display = 'none';
    }

    applyPageRules();
    const c = document.getElementById('xpCompany'), s = document.getElementById('xpSubtitle'), t = document.getElementById('xpTitle');
    if (c) c.textContent = SETTINGS.companyName || 'DIC OFFICE';
    if (s) s.textContent = SETTINGS.subtitle || '';
    if (t) t.textContent = SETTINGS.title || 'Attendance Sheet';
    const s1 = document.getElementById('xpSig1'), s2 = document.getElementById('xpSig2'), s3 = document.getElementById('xpSig3');
    if (s1) s1.textContent = SETTINGS.sigPrepared;
    if (s2) s2.textContent = SETTINGS.sigVerified;
    if (s3) s3.textContent = SETTINGS.sigApproved;

    applyLogo(); applyAutoSatSun(); updatePreview(); applyV8Settings(); applyCustomStatusColors();
}

function applyPageRules() {
    const allowedSizes = ['A4', 'A3', 'Letter', 'Legal'];
    const paperSize = allowedSizes.includes(SETTINGS.paperSize) ? SETTINGS.paperSize : 'A4';
    const orientation = SETTINGS.orientation === 'portrait' ? 'portrait' : 'landscape';
    const pageClass = `pdf-page-${paperSize.toLowerCase()}-${orientation}`;

    document.body.classList.forEach(className => {
        if (className.startsWith('pdf-page-')) document.body.classList.remove(className);
    });
    document.body.classList.add(pageClass);
}

/* ═══ LOGO ═══ */
function applyLogo() {
    const img = document.getElementById('xpLogoImg'), fb = document.getElementById('xpLogoFallback');
    if (img && fb) { if (SETTINGS.logoData) { img.src = SETTINGS.logoData; img.style.display='block'; fb.style.display='none'; } else { img.style.display='none'; fb.style.display='flex'; } }
    const box = document.getElementById('logoPreviewBox');
    if (box) box.innerHTML = SETTINGS.logoData ? '<img src="'+SETTINGS.logoData+'" style="width:56px;height:56px;object-fit:contain;border-radius:8px;background:#fff;padding:4px;border:1px solid #d4d9e0;">' : '<div class="fallback">DIC</div>';
    const pvImg = document.getElementById('pvLogoImg'), pvFb = document.getElementById('pvLogoFallback');
    if (pvImg && pvFb) { if (SETTINGS.logoData) { pvImg.src=SETTINGS.logoData; pvImg.style.display='block'; pvFb.style.display='none'; } else { pvImg.style.display='none'; pvFb.style.display='inline'; } }
}
document.getElementById('logoFileInput')?.addEventListener('change', function(e) {
    const file = e.target.files[0]; if (!file) return;
    if (file.size > 2*1024*1024) { xlToast('❌ Logo max 2MB', 'warn'); return; }
    const reader = new FileReader();
    reader.onload = ev => { SETTINGS.logoData = ev.target.result; applyLogo(); updatePreview(); xlToast('🖼️ Logo loaded.', 'success'); };
    reader.readAsDataURL(file);
});
function removeLogo() { SETTINGS.logoData = ''; applyLogo(); updatePreview(); const inp = document.getElementById('logoFileInput'); if (inp) inp.value = ''; xlToast('🗑️ Logo removed', 'success'); }

/* ═══ AUTO SAT/SUN ═══ */
function applyAutoSatSun() {
    document.querySelectorAll('#gridBody td[data-field="attendance"]').forEach(td => {
        const isSat = td.dataset.saturday === '1', isSun = td.dataset.sunday === '1';
        if (!isSat && !isSun) return;
        const actual = td.dataset.actual !== undefined ? td.dataset.actual : td.textContent.trim();
        td.classList.remove('auto-wknd','auto-sat','auto-sun','cell-locked');
        if (SETTINGS.autoSatSun && !actual) {
            const label = isSat ? 'SAT' : 'SUN';
            td.textContent = label; td.classList.add('auto-wknd'); td.classList.add(isSat ? 'auto-sat' : 'auto-sun');
            if (SETTINGS.lockSatSun) { td.classList.add('cell-locked'); td.dataset.locked = '1'; }
            else td.dataset.locked = '0';
        } else {
            td.textContent = actual;
            td.dataset.locked = SETTINGS.autoSatSun && SETTINGS.lockSatSun ? '1' : '0';
            if (td.dataset.locked === '1') td.classList.add('cell-locked');
            applyCellStyle(td, actual);
        }
    });
}

/* ═══ LIVE PREVIEW ═══ */
function updatePreview() {
    if (document.getElementById('pvCompany')) document.getElementById('pvCompany').textContent = SETTINGS.companyName || 'DIC OFFICE';
    if (document.getElementById('pvSubtitle')) document.getElementById('pvSubtitle').textContent = SETTINGS.subtitle || '';
    if (document.getElementById('pvTitle')) document.getElementById('pvTitle').textContent = (SETTINGS.title || 'Attendance Sheet').toUpperCase();
    if (document.getElementById('pvSig1')) document.getElementById('pvSig1').textContent = SETTINGS.sigPrepared.split('(')[0].trim() || 'Prepared By';
    if (document.getElementById('pvSig2')) document.getElementById('pvSig2').textContent = SETTINGS.sigVerified.split('(')[0].trim() || 'Verified By';
    if (document.getElementById('pvSig3')) document.getElementById('pvSig3').textContent = SETTINGS.sigApproved.split('(')[0].trim() || 'Approved By';
}

/* ═══ SETTINGS MODAL ═══ */
function openSettings(tab) {
    const set = (id,v) => { const el=document.getElementById(id); if(el) el.checked=!!v; };
    const val = (id,v) => { const el=document.getElementById(id); if(el) el.value=v; };
    set('setShowColCode',SETTINGS.showColCode); set('setShowColProject',SETTINGS.showColProject);
    set('setShowColDesignation',SETTINGS.showColDesignation); set('setShowColLocation',SETTINGS.showColLocation);
    set('setAutoSatSun',SETTINGS.autoSatSun); set('setLockSatSun',SETTINGS.lockSatSun);
    val('setPaperSize',SETTINGS.paperSize); val('setOrientation',SETTINGS.orientation);
    val('setRowDensity',SETTINGS.rowDensity); val('setFontScale',SETTINGS.fontScale);
    document.getElementById('fontScaleVal').textContent = SETTINGS.fontScale;
    val('setPrimaryColor',SETTINGS.primaryColor); val('setHeaderColor',SETTINGS.headerColor); val('setAccentColor',SETTINGS.accentColor);
    val('setCompanyName',SETTINGS.companyName); val('setSubtitle',SETTINGS.subtitle); val('setTitle',SETTINGS.title);
    set('setPdfShowNames',SETTINGS.pdfShowNames); set('setPdfShowCode',SETTINGS.pdfShowCode);
    set('setPdfShowProject',SETTINGS.pdfShowProject); set('setPdfShowDesignation',SETTINGS.pdfShowDesignation);
    set('setPdfShowLocation',SETTINGS.pdfShowLocation);
    set('setPdfShowSummary',SETTINGS.pdfShowSummary); set('setPdfShowGenerated',SETTINGS.pdfShowGenerated);
    set('setPdfShowSignatures',SETTINGS.pdfShowSignatures); set('setPdfShowLegend',SETTINGS.pdfShowLegend);
    set('setPdfShowHeader',SETTINGS.pdfShowHeader); set('setPdfShowFooter',SETTINGS.pdfShowFooter);
    val('setSigPrepared',SETTINGS.sigPrepared); val('setSigVerified',SETTINGS.sigVerified); val('setSigApproved',SETTINGS.sigApproved);
    val('setWatermarkText',SETTINGS.watermarkText); val('setWatermarkOpacity',SETTINGS.watermarkOpacity);
    document.getElementById('wmOpacityVal').textContent = SETTINGS.watermarkOpacity;
    set('setAutoSave',SETTINGS.autoSave); val('setAutoSaveDelay',SETTINGS.autoSaveDelay);
    document.getElementById('autoSaveDelayVal').textContent = SETTINGS.autoSaveDelay;
    set('setShowFavBtn',SETTINGS.showFavBtn); set('setFavoritesFirst',SETTINGS.favoritesFirst);
    set('setFreezeName',SETTINGS.freezeName); set('setShowRowCheckbox',SETTINGS.showRowCheckbox);
    set('setSoundOn',SETTINGS.soundOn); set('setShowGroupStats',SETTINGS.showGroupStats);
    renderStatusColorPicker(); applyLogo(); updatePreview();
    switchSettingsTab(tab || 'general');
    document.getElementById('settingsModal').classList.add('show');
}
function closeSettings() { document.getElementById('settingsModal').classList.remove('show'); }
function switchSettingsTab(name) {
    document.querySelectorAll('.xl-tab').forEach(t => t.classList.toggle('active', t.dataset.tab === name));
    document.querySelectorAll('.xl-tab-pane').forEach(p => p.classList.toggle('active', p.id === 'tab-' + name));
    if (name === 'preview') updatePreview();
}
function saveSettings() {
    const get = id => document.getElementById(id).checked;
    const getv = id => document.getElementById(id).value;
    SETTINGS.showColCode=get('setShowColCode'); SETTINGS.showColProject=get('setShowColProject');
    SETTINGS.showColDesignation=get('setShowColDesignation'); SETTINGS.showColLocation=get('setShowColLocation');
    SETTINGS.autoSatSun=get('setAutoSatSun'); SETTINGS.lockSatSun=get('setLockSatSun');
    SETTINGS.paperSize=getv('setPaperSize'); SETTINGS.orientation=getv('setOrientation');
    SETTINGS.rowDensity=getv('setRowDensity'); SETTINGS.fontScale=parseInt(getv('setFontScale'));
    SETTINGS.primaryColor=getv('setPrimaryColor'); SETTINGS.headerColor=getv('setHeaderColor'); SETTINGS.accentColor=getv('setAccentColor');
    SETTINGS.companyName=getv('setCompanyName').trim()||'DIC OFFICE';
    SETTINGS.subtitle=getv('setSubtitle').trim()||'Monthly Attendance Register';
    SETTINGS.title=getv('setTitle').trim()||'Attendance Sheet';
    SETTINGS.pdfShowNames=get('setPdfShowNames'); SETTINGS.pdfShowCode=get('setPdfShowCode');
    SETTINGS.pdfShowProject=get('setPdfShowProject'); SETTINGS.pdfShowDesignation=get('setPdfShowDesignation');
    SETTINGS.pdfShowLocation=get('setPdfShowLocation');
    SETTINGS.pdfShowSummary=get('setPdfShowSummary'); SETTINGS.pdfShowGenerated=get('setPdfShowGenerated');
    SETTINGS.pdfShowSignatures=get('setPdfShowSignatures'); SETTINGS.pdfShowLegend=get('setPdfShowLegend');
    SETTINGS.pdfShowHeader=get('setPdfShowHeader'); SETTINGS.pdfShowFooter=get('setPdfShowFooter');
    SETTINGS.sigPrepared=getv('setSigPrepared').trim()||'Prepared By';
    SETTINGS.sigVerified=getv('setSigVerified').trim()||'Verified By';
    SETTINGS.sigApproved=getv('setSigApproved').trim()||'Approved By';
    SETTINGS.watermarkText=getv('setWatermarkText').trim(); SETTINGS.watermarkOpacity=parseInt(getv('setWatermarkOpacity'));
    SETTINGS.autoSave=get('setAutoSave'); SETTINGS.autoSaveDelay=parseInt(getv('setAutoSaveDelay'));
    SETTINGS.showFavBtn=get('setShowFavBtn'); SETTINGS.favoritesFirst=get('setFavoritesFirst');
    SETTINGS.freezeName=get('setFreezeName'); SETTINGS.showRowCheckbox=get('setShowRowCheckbox');
    SETTINGS.soundOn=get('setSoundOn'); SETTINGS.showGroupStats=get('setShowGroupStats');
    saveSettingsToStorage(); applySettings();
    xlToast('⚙️ Settings saved', 'success'); closeSettings();
}
function resetSettings() {
    if (!confirm('Reset all settings?')) return;
    SETTINGS = Object.assign({}, SETTINGS_DEFAULT);
    saveSettingsToStorage(); applySettings(); openSettings();
    xlToast('♻️ Reset', 'success');
}

/* ═══ HELPERS ═══ */
function xlToast(msg, type) {
    const t = document.getElementById('xlToast');
    t.innerHTML = msg;
    t.className = 'xl-toast show ' + (type || 'success');
    clearTimeout(t._t); t._t = setTimeout(() => t.classList.remove('show'), 2600);
}
function getBody() { return document.getElementById('gridBody'); }
function getCols() { const r = getBody().rows[0]; if (!r) return []; return Array.from(r.cells).map(td => td.dataset.c).filter(Boolean); }
function getCellByRC(r, c) { const row = getBody().rows[r]; if (!row) return null; return row.querySelector(`td[data-c="${c}"]`); }
function getColLetter(colId) {
    const cols = getCols(); const idx = cols.indexOf(colId);
    if (idx < 0) return '';
    let n = idx, s = '';
    do { s = String.fromCharCode(65 + (n % 26)) + s; n = Math.floor(n / 26) - 1; } while (n >= 0);
    return s;
}
function getActualValue(cell) { return (cell.dataset.actual !== undefined ? cell.dataset.actual : cell.textContent.trim()); }

/* ═══ COMMAND PALETTE ═══ */
const CMDK_COMMANDS = [
    {icon:'📊', label:'Analytics Dashboard', action:'analytics', kbd:'Ctrl+Shift+A'},
    {icon:'⚙️', label:'Settings', action:'settings', kbd:'Ctrl+,'},
    {icon:'📄', label:'PDF Design', action:'pdfdesign'},
    {icon:'⚖️', label:'Compare Periods', action:'compare'},
    {icon:'💾', label:'Save Changes', action:'save', kbd:'Ctrl+S'},
    {icon:'🖨️', label:'Print / Save as PDF', action:'print', kbd:'Ctrl+P'},
    {icon:'🔍', label:'Find & Replace', action:'find', kbd:'Ctrl+F'},
    {icon:'✨', label:'Auto-Fill Patterns', action:'autofill'},
    {icon:'📍', label:'Go To Cell', action:'goto', kbd:'Ctrl+G'},
    {icon:'↩️', label:'Undo', action:'undo', kbd:'Ctrl+Z'},
    {icon:'↪️', label:'Redo', action:'redo', kbd:'Ctrl+Y'},
    {icon:'📋', label:'Select All', action:'selectall', kbd:'Ctrl+A'},
    {icon:'📅', label:'Date-wise Summary', action:'datewise'},
    {icon:'👥', label:'Employee Summary', action:'empsummary'},
    {icon:'🕐', label:'Change History', action:'history'},
    {icon:'📜', label:'Audit Log', action:'audit'},
    {icon:'❄️', label:'Toggle Freeze Name', action:'freeze'},
    {icon:'⭐', label:'Favorites First', action:'favfirst'},
    {icon:'📧', label:'Email Absentees', action:'email'},
    {icon:'📥', label:'Export CSV', action:'csv'},
    {icon:'📥', label:'Export Excel', action:'xlsx'},
    {icon:'📥', label:'Export JSON', action:'json'},
    {icon:'🔃', label:'Reload Data', action:'reload'},
];
let cmdkActiveIdx = 0, cmdkFiltered = CMDK_COMMANDS;

function openCommandPalette() {
    document.getElementById('cmdkOverlay').classList.add('show');
    const inp = document.getElementById('cmdkInput'); inp.value = ''; inp.focus();
    filterCmdk();
}
function closeCommandPalette() { document.getElementById('cmdkOverlay').classList.remove('show'); }
function filterCmdk() {
    const q = document.getElementById('cmdkInput').value.trim().toLowerCase();
    cmdkFiltered = q ? CMDK_COMMANDS.filter(c => c.label.toLowerCase().includes(q)) : CMDK_COMMANDS;
    cmdkActiveIdx = 0; renderCmdk();
}
function renderCmdk() {
    const list = document.getElementById('cmdkList');
    if (!cmdkFiltered.length) { list.innerHTML = '<div style="padding:30px;text-align:center;color:var(--xl-muted);">No commands</div>'; return; }
    list.innerHTML = cmdkFiltered.map((c, i) =>
        `<div style="padding:10px 14px;border-radius:8px;cursor:pointer;display:flex;align-items:center;gap:12px;font-size:13px;font-weight:700;color:var(--xl-text);${i===cmdkActiveIdx?'background:rgba(37,99,235,0.1);color:var(--xl-accent);':''}" onclick="runCmdk(${i})" onmouseover="cmdkActiveIdx=${i};renderCmdk()">
            <span style="font-size:15px;width:22px;text-align:center;">${c.icon}</span>
            <span>${c.label}</span>
            ${c.kbd ? `<span style="margin-left:auto;padding:2px 8px;background:var(--xl-header);border-radius:5px;font-size:10px;font-family:monospace;color:var(--xl-muted);border:1px solid var(--xl-border);">${c.kbd}</span>` : ''}
        </div>`
    ).join('');
}
function runCmdk(i) {
    const cmd = cmdkFiltered[i]; if (!cmd) return;
    closeCommandPalette();
    const map = {
        analytics:openAnalytics, settings:()=>openSettings('general'), pdfdesign:()=>openSettings('pdf'),
        compare:openCompareModal, save:saveChanges, print:openPrintPreview, find:openFindReplace,
        autofill:openAutoFill, goto:openGoto, undo, redo, selectall:selectAll,
        datewise:()=>openSidePanel('datewise'), empsummary:()=>openSidePanel('leave'),
        history:()=>openSidePanel('history'), audit:openAuditLog, freeze:toggleFreeze,
        favfirst:()=>{ SETTINGS.favoritesFirst=!SETTINGS.favoritesFirst; saveSettingsToStorage(); applyGrouping(); xlToast(SETTINGS.favoritesFirst?'⭐ Favorites first ON':'Favorites first OFF','success'); },
        email:openEmailAbsentees, csv:exportCSV, xlsx:exportXLSX, json:exportJSON, reload:reloadData
    };
    if (map[cmd.action]) map[cmd.action]();
}
function cmdkKeydown(e) {
    if (!document.getElementById('cmdkOverlay').classList.contains('show')) return;
    if (e.key === 'ArrowDown') { e.preventDefault(); cmdkActiveIdx = Math.min(cmdkActiveIdx + 1, cmdkFiltered.length - 1); renderCmdk(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); cmdkActiveIdx = Math.max(cmdkActiveIdx - 1, 0); renderCmdk(); }
    else if (e.key === 'Enter') { e.preventDefault(); runCmdk(cmdkActiveIdx); }
    else if (e.key === 'Escape') { e.preventDefault(); closeCommandPalette(); }
}

/* ═══ ANALYTICS ═══ */
function openAnalytics() {
    const stats = { P:0, A:0, L:0, WFH:0, HD:0 };
    const empStats = [];
    document.querySelectorAll('#gridBody tr[data-user-id]').forEach(tr => {
        const name = tr.querySelector('td[data-c="name"]')?.textContent.trim().split('Hidden')[0].trim() || '—';
        const p=parseInt(tr.querySelector('td[data-c="sum-p"]')?.textContent.trim()||0);
        const a=parseInt(tr.querySelector('td[data-c="sum-a"]')?.textContent.trim()||0);
        const l=parseInt(tr.querySelector('td[data-c="sum-l"]')?.textContent.trim()||0);
        const w=parseInt(tr.querySelector('td[data-c="sum-w"]')?.textContent.trim()||0);
        const hd=parseInt(tr.querySelector('td[data-c="sum-hd"]')?.textContent.trim()||0);
        stats.P+=p; stats.A+=a; stats.L+=l; stats.WFH+=w; stats.HD+=hd;
        const total = p+a+l+w+hd;
        const rate = total>0 ? Math.round(((p+w+hd*0.5)/total)*100) : 0;
        empStats.push({name,p,a,l,w,hd,total,rate});
    });
    const grandTotal = stats.P+stats.A+stats.L+stats.WFH+stats.HD;
    const overallRate = grandTotal>0 ? Math.round(((stats.P+stats.WFH+stats.HD*0.5)/grandTotal)*100) : 0;
    document.getElementById('anTotalP').textContent = stats.P;
    document.getElementById('anTotalA').textContent = stats.A;
    document.getElementById('anTotalL').textContent = stats.L;
    document.getElementById('anTotalW').textContent = stats.WFH;
    document.getElementById('anEmps').textContent = empStats.length;
    document.getElementById('anRate').textContent = overallRate + '%';
    const pct = n => grandTotal>0 ? Math.round((n/grandTotal)*100) : 0;
    document.getElementById('anPctP').textContent = pct(stats.P) + '% of records';
    document.getElementById('anPctA').textContent = pct(stats.A) + '% of records';
    document.getElementById('anPctL').textContent = pct(stats.L) + '% of records';

    const chart = document.getElementById('anChart'), labels = document.getElementById('anChartLabels');
    const dates = Object.keys(DAY_WISE_STATS);
    const maxVal = Math.max(1, ...dates.map(d => DAY_WISE_STATS[d].P + DAY_WISE_STATS[d].WFH));
    chart.innerHTML = dates.map(d => {
        const s = DAY_WISE_STATS[d]; const val = s.P + s.WFH;
        const h = Math.max(3, Math.round((val/maxVal)*100));
        const dateObj = RANGE_DAYS.find(x => x.date === d) || {};
        let bg = 'linear-gradient(180deg,#10b981,#059669)';
        if (dateObj.sun) bg = 'linear-gradient(180deg,#f87171,#dc2626)';
        else if (dateObj.sat) bg = 'linear-gradient(180deg,#fbbf24,#d97706)';
        else if (dateObj.hol) bg = 'linear-gradient(180deg,#fb923c,#ea580c)';
        return `<div style="flex:1;min-width:14px;height:${h}%;background:${bg};border-radius:3px 3px 0 0;" title="${d}: P${s.P} A${s.A} L${s.L} W${s.WFH}"></div>`;
    }).join('');
    labels.innerHTML = dates.map(d => `<span style="flex:1;min-width:14px;font-size:8px;text-align:center;color:var(--xl-muted);font-weight:700;">${d.split('-')[2]}</span>`).join('');

    const topAbsent = [...empStats].sort((a,b) => b.a - a.a).slice(0,5);
    const topPresent = [...empStats].sort((a,b) => b.p - a.p).slice(0,5);
    const renderList = (list,key,color) => list.map((e,i) =>
        `<div style="display:flex;align-items:center;gap:8px;padding:5px 8px;border-radius:6px;${i%2===0?'background:rgba(0,0,0,0.02);':''}">
            <span style="font-weight:900;color:var(--xl-muted);font-size:11px;width:18px;">${i+1}.</span>
            <span style="flex:1;font-weight:700;font-size:12px;">${e.name}</span>
            <span style="font-weight:900;color:${color};font-size:13px;">${e[key]}</span>
        </div>`
    ).join('') || '<div style="padding:10px;text-align:center;color:var(--xl-muted);font-size:12px;">No data</div>';
    document.getElementById('anTopAbsent').innerHTML = renderList(topAbsent, 'a', '#dc2626');
    document.getElementById('anTopPresent').innerHTML = renderList(topPresent, 'p', '#059669');
    document.getElementById('analyticsModal').classList.add('show');
}
function closeAnalytics() { document.getElementById('analyticsModal').classList.remove('show'); }

/* ═══ EMPLOYEE DETAIL ═══ */
async function openEmployeeDetail(uid) {
    document.getElementById('empDetailModal').classList.add('show');
    document.getElementById('empDetailBody').innerHTML = '<div style="text-align:center;padding:40px;color:var(--xl-muted);">Loading...</div>';
    const fd = new FormData();
    fd.append('action','employee_detail'); fd.append(CSRF_NAME,CSRF);
    fd.append('user_id',uid); fd.append('from',DATE_FROM); fd.append('to',DATE_TO);
    try {
        const res = await fetch(location.href, { method:'POST', body:fd });
        const data = await res.json();
        if (!data.success) throw new Error(data.message);
        renderEmployeeDetail(data);
    } catch (e) {
        document.getElementById('empDetailBody').innerHTML = '<div style="text-align:center;padding:40px;color:#dc2626;">❌ ' + e.message + '</div>';
    }
}
function closeEmployeeDetail() { document.getElementById('empDetailModal').classList.remove('show'); }
function renderEmployeeDetail(data) {
    const emp = data.employee, stats = data.stats, days = data.days;
    const total = stats.P + stats.A + stats.L + stats.WFH + stats.HD;
    const rate = total>0 ? Math.round(((stats.P + stats.WFH + stats.HD*0.5)/total)*100) : 0;
    const initials = (emp.full_name||'?').split(' ').map(w=>w[0]).join('').slice(0,2).toUpperCase();
    const metaParts = [emp.employee_code, emp.designation, emp.location].filter(Boolean);

    const html = `
        <div style="display:flex;align-items:center;gap:14px;padding:16px;background:linear-gradient(135deg,rgba(33,115,70,0.08),rgba(37,99,235,0.08));border-radius:12px;margin-bottom:14px;">
            <div style="width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,var(--xl-primary),var(--xl-accent));color:#fff;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:900;flex-shrink:0;">${initials}</div>
            <div style="flex:1;">
                <div style="font-size:16px;font-weight:900;">${emp.full_name||'—'}</div>
                <div style="font-size:11.5px;color:var(--xl-muted);font-weight:600;margin-top:2px;">${metaParts.join(' • ') || '—'}</div>
                ${emp.email ? `<div style="font-size:11.5px;color:var(--xl-muted);font-weight:600;">📧 ${emp.email}</div>` : ''}
            </div>
            <div style="text-align:right;">
                <div style="font-size:24px;font-weight:900;color:${rate>=80?'#059669':rate>=50?'#d97706':'#dc2626'};">${rate}%</div>
                <div style="font-size:10px;color:var(--xl-muted);font-weight:700;text-transform:uppercase;">Rate</div>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:16px;">
            <div style="padding:10px;background:rgba(16,185,129,0.15);border-radius:8px;border-left:3px solid #10b981;"><div style="font-size:9.5px;font-weight:800;color:var(--xl-muted);text-transform:uppercase;">Present</div><div style="font-size:18px;font-weight:900;color:#059669;">${stats.P}</div></div>
            <div style="padding:10px;background:rgba(220,38,38,0.15);border-radius:8px;border-left:3px solid #dc2626;"><div style="font-size:9.5px;font-weight:800;color:var(--xl-muted);text-transform:uppercase;">Absent</div><div style="font-size:18px;font-weight:900;color:#dc2626;">${stats.A}</div></div>
            <div style="padding:10px;background:rgba(124,58,237,0.15);border-radius:8px;border-left:3px solid #7c3aed;"><div style="font-size:9.5px;font-weight:800;color:var(--xl-muted);text-transform:uppercase;">Leave</div><div style="font-size:18px;font-weight:900;color:#7c3aed;">${stats.L}</div></div>
            <div style="padding:10px;background:rgba(3,105,161,0.15);border-radius:8px;border-left:3px solid #0369a1;"><div style="font-size:9.5px;font-weight:800;color:var(--xl-muted);text-transform:uppercase;">WFH</div><div style="font-size:18px;font-weight:900;color:#0369a1;">${stats.WFH}</div></div>
        </div>
        <h6 style="font-size:12.5px;font-weight:800;color:var(--xl-primary);text-transform:uppercase;letter-spacing:0.6px;margin:16px 0 8px;">Attendance Heatmap</h6>
        <div style="display:grid;grid-template-columns:repeat(7,1fr);gap:3px;margin:12px 0;">
            ${days.map(d => {
                const colors = {'P':['#d1fae5','#065f46'],'A':['#fee2e2','#991b1b'],'L':['#ede9fe','#5b21b6'],'WFH':['#e0f2fe','#075985'],'HD':['#cffafe','#0e7490'],'HO':['#fed7aa','#9a3412'],'WO':['#f1f5f9','#94a3b8']};
                const c = colors[d.code] || ['#f1f5f9','#64748b'];
                return `<div style="aspect-ratio:1;border-radius:4px;background:${c[0]};color:${c[1]};display:flex;align-items:center;justify-content:center;font-size:8px;font-weight:800;" title="${d.attendance_date} — ${d.code||'N/A'}">${d.attendance_date.split('-')[2]}</div>`;
            }).join('')}
        </div>
    `;
    document.getElementById('empDetailBody').innerHTML = html;
}

/* ═══ AUDIT LOG ═══ */
function openAuditLog() {
    const body = document.getElementById('auditBody');
    if (!AUDIT_LOG.length) body.innerHTML = '<div style="text-align:center;padding:30px;color:var(--xl-muted);">No audit entries yet.</div>';
    else body.innerHTML = [...AUDIT_LOG].reverse().map(e => {
        const d = new Date(e.ts);
        const t = d.toLocaleTimeString('en-IN', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
        return `<div class="xl-audit-entry ${e.type}">
            <span class="a-time">${t}</span>
            <span class="a-msg"><strong>${e.user}</strong> • ${e.date || '—'}<br><del>${e.old || '∅'}</del> → <ins>${e.new || '∅'}</ins></span>
            <span class="a-badge">${e.type}</span>
        </div>`;
    }).join('');
    document.getElementById('auditModal').classList.add('show');
    closeSettings();
}
function closeAuditLog() { document.getElementById('auditModal').classList.remove('show'); }
function clearAuditLog() { if (!confirm('Clear audit log?')) return; AUDIT_LOG = []; saveAuditLog(); xlToast('🗑️ Cleared', 'success'); }
function exportAuditLog() {
    if (!AUDIT_LOG.length) { xlToast('❌ No entries', 'warn'); return; }
    const csv = 'Timestamp,User,Date,Old,New,Type\n' + AUDIT_LOG.map(e => `"${e.ts}","${e.user}","${e.date}","${e.old}","${e.new}","${e.type}"`).join('\n');
    const blob = new Blob(['\ufeff' + csv], {type:'text/csv;charset=utf-8;'});
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = `audit_log_${new Date().toISOString().slice(0,10)}.csv`; a.click();
    xlToast('📥 Exported', 'success');
}

/* ═══ ROW GROUPING ═══ */
function setGroupBy(field) { currentGroupBy = field; hideGroupMenu(); applyGrouping(); xlToast(`📂 Grouped by ${field === 'none' ? 'none' : field}`, 'success'); }
function applyGrouping() {
    const tbody = getBody();
    const rows = Array.from(tbody.querySelectorAll('tr[data-user-id]'));
    tbody.querySelectorAll('tr.xl-group-header').forEach(g => g.remove());
    rows.forEach(r => { r.classList.remove('group-hidden'); r.dataset.groupKey = ''; });
    if (currentGroupBy === 'none') {
        if (SETTINGS.favoritesFirst) { rows.sort((a,b) => (isFavorite(b.dataset.userId)?1:0) - (isFavorite(a.dataset.userId)?1:0)); rows.forEach(r => tbody.appendChild(r)); }
        return;
    }
    const groups = {};
    rows.forEach(r => {
        const cell = r.querySelector(`td[data-c="${currentGroupBy}"]`);
        const key = (cell?.textContent.trim() || '—').split('Hidden')[0].trim() || '—';
        if (!groups[key]) groups[key] = [];
        groups[key].push(r);
    });
    const sortedKeys = Object.keys(groups).sort();
    tbody.innerHTML = '';
    sortedKeys.forEach(key => {
        const groupRows = groups[key];
        if (SETTINGS.favoritesFirst) groupRows.sort((a,b) => (isFavorite(b.dataset.userId)?1:0) - (isFavorite(a.dataset.userId)?1:0));
        let gP=0, gA=0, gL=0, gTotal=0;
        groupRows.forEach(r => {
            gP += parseInt(r.querySelector('td[data-c="sum-p"]')?.textContent.trim() || 0);
            gA += parseInt(r.querySelector('td[data-c="sum-a"]')?.textContent.trim() || 0);
            gL += parseInt(r.querySelector('td[data-c="sum-l"]')?.textContent.trim() || 0);
            gTotal += parseInt(r.querySelector('td[data-c="sum-rate"]')?.textContent.trim() || 0);
        });
        const avgRate = groupRows.length > 0 ? Math.round(gTotal / groupRows.length) : 0;
        const colCount = getCols().length + 1;
        const statsHtml = SETTINGS.showGroupStats ? `<div class="grp-stats"><span class="gs-p">P ${gP}</span><span class="gs-a">A ${gA}</span><span class="gs-l">L ${gL}</span><span class="gs-rate">${avgRate}%</span></div>` : '';
        const header = document.createElement('tr');
        header.className = 'xl-group-header';
        header.dataset.groupKey = key;
        header.innerHTML = `<td colspan="${colCount}" style="display:flex;align-items:center;"><span class="grp-toggle">▼</span><span>${key}</span><span class="grp-count">${groupRows.length}</span>${statsHtml}</td>`;
        header.addEventListener('click', () => toggleGroup(header, groupRows));
        tbody.appendChild(header);
        groupRows.forEach(r => tbody.appendChild(r));
    });
}
function toggleGroup(header, rows) { const c = header.classList.toggle('collapsed'); rows.forEach(r => r.classList.toggle('group-hidden', c)); }
function collapseAllGroups() {
    document.querySelectorAll('.xl-group-header').forEach(h => { h.classList.add('collapsed'); const key = h.dataset.groupKey;
        document.querySelectorAll('#gridBody tr[data-user-id]').forEach(r => { const cell = r.querySelector(`td[data-c="${currentGroupBy}"]`); const k = (cell?.textContent.trim()||'—').split('Hidden')[0].trim()||'—'; if (k === key) r.classList.add('group-hidden'); });
    });
    hideGroupMenu();
}
function expandAllGroups() { document.querySelectorAll('.xl-group-header').forEach(h => h.classList.remove('collapsed')); document.querySelectorAll('#gridBody tr.group-hidden').forEach(r => r.classList.remove('group-hidden')); hideGroupMenu(); }
function openGroupMenu(e) {
    e.stopPropagation();
    const m = document.getElementById('groupMenu');
    m.style.left = e.clientX + 'px'; m.style.top = e.clientY + 'px'; m.classList.add('show');
    const r = m.getBoundingClientRect();
    if (r.right > window.innerWidth) m.style.left = (window.innerWidth - r.width - 10) + 'px';
    if (r.bottom > window.innerHeight) m.style.top = (window.innerHeight - r.height - 10) + 'px';
}
function hideGroupMenu() { document.getElementById('groupMenu').classList.remove('show'); }

/* ═══ FREEZE ═══ */
function toggleFreeze() {
    SETTINGS.freezeName = !SETTINGS.freezeName;
    document.body.classList.toggle('freeze-name', SETTINGS.freezeName);
    saveSettingsToStorage();
    xlToast(SETTINGS.freezeName ? '❄️ Frozen' : '🔓 Freeze off', 'success');
}

/* ═══ MULTI-SELECT ═══ */
function refreshRowCheckboxes() {
    document.querySelectorAll('#gridBody tr[data-user-id]').forEach(tr => {
        const uid = parseInt(tr.dataset.userId);
        const numCell = tr.querySelector('td.xl-row-num');
        if (!numCell) return;
        if (SETTINGS.showRowCheckbox) {
            numCell.innerHTML = `<input type="checkbox" class="xl-select-cb" ${selectedRows.has(uid)?'checked':''} onchange="toggleRowSelect(${uid})">`;
        } else {
            const idx = Array.from(getBody().rows).filter(r => r.dataset.userId).indexOf(tr) + 1;
            numCell.textContent = idx;
        }
        tr.classList.toggle('row-selected', selectedRows.has(uid));
    });
    updateBulkBar();
}
function toggleRowSelect(uid) {
    uid = parseInt(uid);
    if (selectedRows.has(uid)) selectedRows.delete(uid); else selectedRows.add(uid);
    refreshRowCheckboxes();
}
function updateBulkBar() {
    const bar = document.getElementById('bulkBar'), cnt = document.getElementById('bulkCount');
    if (selectedRows.size > 0) { bar.classList.add('show'); cnt.textContent = selectedRows.size; }
    else bar.classList.remove('show');
}
function bulkMark(val) {
    if (!selectedRows.size) return;
    let applied = 0;
    selectedRows.forEach(uid => {
        document.querySelectorAll(`#gridBody td[data-field="attendance"][data-user-id="${uid}"]`).forEach(cell => {
            if (cell.dataset.locked === '1') return;
            const oldVal = getActualValue(cell);
            if (oldVal === val) return;
            cell.dataset.actual = val; cell.textContent = val;
            applyCellStyle(cell, val); recordChange(cell, oldVal, val); applied++;
        });
    });
    applyAutoSatSun(); updateAllSummaries(); playSound('success');
    xlToast(`✅ ${applied} cells in ${selectedRows.size} employees`, 'success');
}
function bulkClearSelection() { selectedRows.clear(); refreshRowCheckboxes(); }

/* ═══ STATUS COLORS ═══ */
function renderStatusColorPicker() {
    const grid = document.getElementById('statusColorsGrid'); if (!grid) return;
    const codes = ['P','A','L','WFH','HD','HO','WO'];
    grid.innerHTML = codes.map(code => {
        const c = SETTINGS.statusColors[code] || {bg:'#f1f5f9',fg:'#64748b'};
        return `<div class="xl-status-color-row"><span class="code-badge" style="background:${c.bg};color:${c.fg};">${code}</span><input type="color" value="${c.bg}" onchange="setStatusBg('${code}',this.value)"><input type="color" value="${c.fg}" onchange="setStatusFg('${code}',this.value)"></div>`;
    }).join('');
}
function setStatusBg(code, color) { if (!SETTINGS.statusColors[code]) SETTINGS.statusColors[code] = {}; SETTINGS.statusColors[code].bg = color; saveSettingsToStorage(); applyCustomStatusColors(); }
function setStatusFg(code, color) { if (!SETTINGS.statusColors[code]) SETTINGS.statusColors[code] = {}; SETTINGS.statusColors[code].fg = color; saveSettingsToStorage(); applyCustomStatusColors(); }
function resetStatusColors() { SETTINGS.statusColors = JSON.parse(JSON.stringify(SETTINGS_DEFAULT.statusColors)); saveSettingsToStorage(); applyCustomStatusColors(); renderStatusColorPicker(); xlToast('♻️ Reset', 'success'); }
function applyCustomStatusColors() {
    document.querySelectorAll('#gridBody td[data-field="attendance"]').forEach(cell => {
        const v = getActualValue(cell);
        if (cell.classList.contains('auto-wknd')) return;
        if (v && SETTINGS.statusColors[v]) { cell.style.background = SETTINGS.statusColors[v].bg; cell.style.color = SETTINGS.statusColors[v].fg; }
    });
}

/* ═══ COMPARE PERIODS ═══ */
function openCompareModal() {
    const today = new Date(); const y = today.getFullYear(), m = today.getMonth();
    document.getElementById('cmpAFrom').value = new Date(y, m-1, 1).toISOString().slice(0,10);
    document.getElementById('cmpATo').value = new Date(y, m, 0).toISOString().slice(0,10);
    document.getElementById('cmpBFrom').value = new Date(y, m, 1).toISOString().slice(0,10);
    document.getElementById('cmpBTo').value = new Date(y, m+1, 0).toISOString().slice(0,10);
    document.getElementById('compareResult').style.display = 'none';
    document.getElementById('compareModal').classList.add('show');
}
function closeCompareModal() { document.getElementById('compareModal').classList.remove('show'); }
async function runCompare() {
    const aF = document.getElementById('cmpAFrom').value, aT = document.getElementById('cmpATo').value;
    const bF = document.getElementById('cmpBFrom').value, bT = document.getElementById('cmpBTo').value;
    if (!aF || !aT || !bF || !bT) { xlToast('❌ Fill all fields', 'warn'); return; }
    const res = document.getElementById('compareResult');
    res.style.display = 'block'; res.innerHTML = '<div style="text-align:center;padding:20px;color:var(--xl-muted);">Loading...</div>';
    try {
        const [aData, bData] = await Promise.all([fetchPeriodStats(aF, aT), fetchPeriodStats(bF, bT)]);
        renderCompare(aF, aT, aData, bF, bT, bData);
    } catch (e) { res.innerHTML = `<div style="color:#dc2626;text-align:center;">❌ ${e.message}</div>`; }
}
async function fetchPeriodStats(from, to) {
    const url = location.pathname + '?from=' + from + '&to=' + to;
    const res = await fetch(url);
    const html = await res.text();
    const doc = new DOMParser().parseFromString(html, 'text/html');
    const stats = { P:0, A:0, L:0, WFH:0, HD:0 };
    ['P','A','L','WFH','HD'].forEach(k => { const el = doc.getElementById('stat' + (k==='WFH'?'W':k==='HD'?'HD':k)); if (el) stats[k] = parseInt(el.textContent.trim() || 0); });
    return stats;
}
function renderCompare(aF, aT, aData, bF, bT, bData) {
    const pct = (a,b) => a>0 ? Math.round(((b-a)/a)*100) : (b>0?100:0);
    const diffClass = n => n>0?'up':n<0?'down':'same';
    const diffSign = n => n>0?'+':'';
    const aGrand = aData.P+aData.A+aData.L+aData.WFH+aData.HD;
    const bGrand = bData.P+bData.A+bData.L+bData.WFH+bData.HD;
    const aRate = aGrand>0 ? Math.round(((aData.P+aData.WFH+aData.HD*0.5)/aGrand)*100) : 0;
    const bRate = bGrand>0 ? Math.round(((bData.P+bData.WFH+bData.HD*0.5)/bGrand)*100) : 0;
    const renderStats = (data, rate) => `
        <div class="xl-compare-stat"><span>Present</span><span class="val" style="color:#059669;">${data.P}</span></div>
        <div class="xl-compare-stat"><span>Absent</span><span class="val" style="color:#dc2626;">${data.A}</span></div>
        <div class="xl-compare-stat"><span>Leave</span><span class="val" style="color:#7c3aed;">${data.L}</span></div>
        <div class="xl-compare-stat"><span>WFH</span><span class="val" style="color:#0369a1;">${data.WFH}</span></div>
        <div class="xl-compare-stat"><span>Rate</span><span class="val" style="color:var(--xl-primary);">${rate}%</span></div>
    `;
    document.getElementById('compareResult').innerHTML = `
        <div class="xl-compare-grid">
            <div class="xl-compare-panel"><h6>📅 Period A: ${aF} → ${aT}</h6>${renderStats(aData, aRate)}</div>
            <div class="xl-compare-panel"><h6>📅 Period B: ${bF} → ${bT}</h6>${renderStats(bData, bRate)}</div>
        </div>
        <div style="margin-top:16px;"><h6 style="font-size:12.5px;font-weight:900;color:var(--xl-primary);text-transform:uppercase;margin-bottom:8px;">Differences (B - A)</h6>
            <div class="xl-compare-diff ${diffClass(bData.P - aData.P)}"><span>Present</span><span>${diffSign(bData.P-aData.P)}${bData.P-aData.P} (${diffSign(pct(aData.P,bData.P))}${pct(aData.P,bData.P)}%)</span></div>
            <div class="xl-compare-diff ${diffClass((bData.A - aData.A) * -1)}"><span>Absent</span><span>${diffSign(bData.A-aData.A)}${bData.A-aData.A} (${diffSign(pct(aData.A,bData.A))}${pct(aData.A,bData.A)}%)</span></div>
            <div class="xl-compare-diff ${diffClass(bRate - aRate)}"><span>Attendance Rate</span><span>${diffSign(bRate-aRate)}${bRate-aRate} pts</span></div>
        </div>
    `;
}

/* ═══ ADVANCED FILTER ═══ */
let advFilterCounter = 0;
const ADV_FIELDS = [
    {id:'name',label:'Employee Name'},{id:'code',label:'Code'},{id:'project',label:'Project'},
    {id:'designation',label:'Designation'},{id:'location',label:'Location'},
    {id:'statP',label:'Present Count'},{id:'statA',label:'Absent Count'},
    {id:'statL',label:'Leave Count'},{id:'statW',label:'WFH Count'},{id:'sumRate',label:'Attendance %'}
];
function openAdvancedFilter() { document.getElementById('advFilterRows').innerHTML = ''; advFilterCounter = 0; addFilterRow(); document.getElementById('advFilterModal').classList.add('show'); closeSettings(); }
function closeAdvancedFilter() { document.getElementById('advFilterModal').classList.remove('show'); }
function addFilterRow() {
    advFilterCounter++;
    const id = 'afr_' + advFilterCounter;
    const row = document.createElement('div'); row.className = 'xl-filter-row'; row.id = id;
    row.innerHTML = `
        <select><option value="">Field...</option>${ADV_FIELDS.map(f => `<option value="${f.id}">${f.label}</option>`).join('')}</select>
        <select><option value="contains">Contains</option><option value="equals">Equals</option><option value="not_equals">Not equals</option><option value="gt">Greater</option><option value="lt">Less</option><option value="starts">Starts with</option></select>
        <input type="text" placeholder="Value...">
        <button type="button" class="remove-btn" onclick="document.getElementById('${id}').remove()">✕</button>
    `;
    document.getElementById('advFilterRows').appendChild(row);
}
function applyAdvancedFilter() {
    const logic = document.getElementById('advFilterLogic').value;
    const rows = Array.from(document.querySelectorAll('#advFilterRows .xl-filter-row'));
    const conds = [];
    rows.forEach(r => { const s = r.querySelectorAll('select'); const f = s[0].value, o = s[1].value, v = r.querySelector('input').value.trim(); if (f && v) conds.push({field:f,op:o,val:v}); });
    if (!conds.length) { xlToast('❌ Add a condition', 'warn'); return; }
    let visible = 0, total = 0;
    document.querySelectorAll('#gridBody tr[data-user-id]').forEach(tr => {
        total++;
        const results = conds.map(c => {
            let cv = '';
            if (['name','code','project','designation','location'].includes(c.field)) cv = tr.querySelector(`td[data-c="${c.field}"]`)?.textContent.trim().split('Hidden')[0].trim() || '';
            else if (c.field === 'statP') cv = tr.querySelector('td[data-c="sum-p"]')?.textContent.trim() || '0';
            else if (c.field === 'statA') cv = tr.querySelector('td[data-c="sum-a"]')?.textContent.trim() || '0';
            else if (c.field === 'statL') cv = tr.querySelector('td[data-c="sum-l"]')?.textContent.trim() || '0';
            else if (c.field === 'statW') cv = tr.querySelector('td[data-c="sum-w"]')?.textContent.trim() || '0';
            else if (c.field === 'sumRate') cv = (tr.querySelector('td[data-c="sum-rate"]')?.textContent.trim()||'0%').replace('%','');
            return evalCondition(cv, c.op, c.val);
        });
        const match = logic === 'AND' ? results.every(r => r) : results.some(r => r);
        tr.style.display = match ? '' : 'none';
        if (match) visible++;
    });
    document.querySelectorAll('#gridBody .xl-group-header').forEach(h => h.style.display = 'none');
    closeAdvancedFilter(); xlToast(`🔍 ${visible}/${total} rows`, 'success'); playSound('success');
}
function evalCondition(cv, op, fv) {
    const c = String(cv).toLowerCase(), f = String(fv).toLowerCase();
    const cn = parseFloat(c), fn = parseFloat(f);
    switch (op) {
        case 'contains': return c.includes(f);
        case 'equals': return c === f;
        case 'not_equals': return c !== f;
        case 'gt': return !isNaN(cn) && !isNaN(fn) && cn > fn;
        case 'lt': return !isNaN(cn) && !isNaN(fn) && cn < fn;
        case 'starts': return c.startsWith(f);
    }
    return true;
}
function clearAdvancedFilter() {
    document.querySelectorAll('#gridBody tr[data-user-id]').forEach(tr => tr.style.display = '');
    document.querySelectorAll('#gridBody .xl-group-header').forEach(h => h.style.display = '');
    document.getElementById('advFilterRows').innerHTML = ''; advFilterCounter = 0; addFilterRow();
    xlToast('♻️ Cleared', 'success');
}

/* ═══ AUTO-SAVE ═══ */
function scheduleAutoSave() {
    if (autoSaveTimer) clearTimeout(autoSaveTimer);
    autoSaveTimer = setTimeout(() => { if (dirtyCells.size > 0) autoSave(); }, SETTINGS.autoSaveDelay * 1000);
}
async function autoSave() {
    if (dirtyCells.size === 0) return;
    const ind = document.getElementById('autoSaveIndicator');
    if (ind) { ind.style.display = 'inline-flex'; ind.classList.add('saving'); ind.innerHTML = '<span class="dot"></span> Saving...'; }
    await saveChanges();
    if (ind) { ind.classList.remove('saving'); ind.innerHTML = '<span class="dot"></span> Auto-saved'; setTimeout(() => { ind.style.display = 'none'; }, 2500); }
}

/* ═══ V8 APPLY ═══ */
function applyV8Settings() {
    document.body.classList.toggle('freeze-name', SETTINGS.freezeName);
    refreshRowCheckboxes();
    applyCustomStatusColors();
    document.querySelectorAll('#gridBody tr[data-user-id]').forEach(tr => {
        const nameCell = tr.querySelector('td[data-c="name"]');
        if (!nameCell) return;
        const existing = nameCell.querySelector('.xl-fav-btn');
        if (SETTINGS.showFavBtn && !existing) {
            const uid = tr.dataset.userId;
            const btn = document.createElement('button');
            btn.className = 'xl-fav-btn' + (isFavorite(uid)?' active':'');
            btn.innerHTML = '★';
            btn.title = 'Toggle favorite';
            btn.onclick = e => { e.stopPropagation(); toggleFavorite(uid); };
            btn.onmousedown = e => e.stopPropagation();
            const avatar = nameCell.querySelector('.xl-employee-avatar');
            if (avatar) avatar.insertAdjacentElement('afterend', btn);
            else nameCell.insertBefore(btn, nameCell.firstChild);
        } else if (!SETTINGS.showFavBtn && existing) existing.remove();
    });
    document.querySelectorAll('#gridBody tr[data-user-id]').forEach(tr => {
        const uid = parseInt(tr.dataset.userId);
        tr.classList.toggle('favorite-row', isFavorite(uid));
    });
}

/* ═══ HIDE ═══ */
function hideEmployee(uid, name) {
    document.getElementById('hideUserId').value = uid;
    document.getElementById('hideEmpName').textContent = name;
    document.getElementById('hideReason').value = '';
    document.getElementById('hideModal').classList.add('show');
    setTimeout(() => document.getElementById('hideReason').focus(), 100);
}
function closeHideModal() { document.getElementById('hideModal').classList.remove('show'); }

/* ═══ DATE RANGE ═══ */
function setDateRange(from, to) { document.getElementById('fFrom').value = from; document.getElementById('fTo').value = to; applyFilter(); }
function openCustomRange() { document.getElementById('customRangeModal').classList.add('show'); }
function closeCustomRange() { document.getElementById('customRangeModal').classList.remove('show'); }
function applyCustomRange() {
    const f = document.getElementById('crFrom').value, t = document.getElementById('crTo').value;
    if (!f || !t) { xlToast('❌ Select dates', 'warn'); return; }
    if ((new Date(t) - new Date(f)) / 86400000 > 92) { xlToast('❌ Max 90 days', 'warn'); return; }
    setDateRange(f, t);
}

/* ═══ EXPORT MENU ═══ */
function toggleExportMenu(e) { if (e && e.stopPropagation) e.stopPropagation(); document.getElementById('exportMenu')?.classList.toggle('show'); }
document.addEventListener('click', function(e) {
    if (!e.target.closest('.xl-menu-wrap')) document.querySelectorAll('.xl-menu-dropdown').forEach(m => m.classList.remove('show'));
    if (!e.target.closest('#colMenu') && !e.target.closest('.xl-col-menu-btn')) hideColMenu();
    if (!e.target.closest('#groupMenu')) hideGroupMenu();
});
function openPrintPreview() { openSettings('preview'); }
function previewPDF() { closeSettings(); setTimeout(() => window.print(), 250); }

/* ═══ COLUMN MENU ═══ */
function showColMenu(e, date) {
    e.stopPropagation(); colMenuDate = date;
    const m = document.getElementById('colMenu');
    m.style.left = e.clientX + 'px'; m.style.top = e.clientY + 'px'; m.classList.add('show');
    const r = m.getBoundingClientRect();
    if (r.right > window.innerWidth) m.style.left = (window.innerWidth - r.width - 10) + 'px';
    if (r.bottom > window.innerHeight) m.style.top = (window.innerHeight - r.height - 10) + 'px';
}
function hideColMenu() { document.getElementById('colMenu').classList.remove('show'); }
function colAction(action) {
    hideColMenu(); if (!colMenuDate) return;
    const cells = document.querySelectorAll(`#gridBody td[data-date="${colMenuDate}"][data-field="attendance"]`);
    if (!cells.length) return;
    let count = 0;
    const applyVal = val => cells.forEach(cell => {
        if (cell.dataset.locked === '1') return;
        const oldVal = getActualValue(cell);
        if (oldVal === val) return;
        cell.dataset.actual = val; cell.textContent = val;
        applyCellStyle(cell, val); recordChange(cell, oldVal, val); count++;
    });
    if (action === 'markAllP') applyVal('P');
    else if (action === 'markAllA') applyVal('A');
    else if (action === 'markAllWO') applyVal('WO');
    else if (action === 'clearAll') applyVal('');
    else if (action === 'fillEmptyP') cells.forEach(cell => {
        if (cell.dataset.locked === '1') return;
        if (getActualValue(cell) !== '') return;
        cell.dataset.actual = 'P'; cell.textContent = 'P'; applyCellStyle(cell, 'P'); recordChange(cell, '', 'P'); count++;
    });
    else if (action === 'selectCol') {
        const first = cells[0]; if (first) { const colId = first.dataset.c; const cols = getCols(); if (cols.indexOf(colId) >= 0) { clearRange(true); selStart = { r:0, c:colId }; selEnd = { r:getBody().rows.length-1, c:colId }; renderRange(); } }
        return;
    }
    applyAutoSatSun(); updateAllSummaries();
    xlToast(`✅ ${count} cells`, 'success');
}

/* ═══ NAVIGATION ═══ */
function setActiveCell(cell) {
    if (activeCell === cell) return;
    if (activeCell) { activeCell.classList.remove('kb-focus'); const oldRow = activeCell.closest('tr'); if (oldRow) oldRow.classList.remove('active-row'); }
    document.querySelectorAll('.xl-cell.active-col').forEach(c => c.classList.remove('active-col'));
    activeCell = cell;
    if (activeCell) {
        activeCell.classList.add('kb-focus');
        const row = activeCell.closest('tr'); if (row) row.classList.add('active-row');
        const colId = activeCell.dataset.c;
        document.querySelectorAll(`#gridBody td[data-c="${colId}"]`).forEach(c => c.classList.add('active-col'));
    }
    updateFormulaBar(); updateCellRefBox(); scrollCellIntoView(cell);
}
function scrollCellIntoView(cell) {
    if (!cell) return;
    const wrap = document.getElementById('gridWrap');
    const cr = cell.getBoundingClientRect(), wr = wrap.getBoundingClientRect();
    if (cr.right > wr.right - 20) wrap.scrollLeft += cr.right - wr.right + 30;
    if (cr.left < wr.left + 60) wrap.scrollLeft -= wr.left - cr.left + 30;
    if (cr.bottom > wr.bottom - 20) wrap.scrollTop += cr.bottom - wr.bottom + 30;
    if (cr.top < wr.top + 80) wrap.scrollTop -= wr.top - cr.top + 30;
}
function updateFormulaBar() { if (!activeCell) { document.getElementById('formulaInput').value = ''; return; } document.getElementById('formulaInput').value = getActualValue(activeCell); }
function updateCellRefBox() {
    const box = document.getElementById('cellRefBox');
    if (!activeCell) { box.value = ''; return; }
    box.value = getColLetter(activeCell.dataset.c) + (parseInt(activeCell.dataset.r) + 1);
}
function moveActive(dr, dc, extend) {
    if (!activeCell) { const cols = getCols(); if (cols.length) { const c = getCellByRC(0, cols[0]); selectSingle(c); setActiveCell(c); } return; }
    const cols = getCols();
    let ri = parseInt(activeCell.dataset.r) + dr;
    let ci = cols.indexOf(activeCell.dataset.c) + dc;
    const maxR = getBody().rows.length - 1;
    if (ri < 0) ri = 0; if (ri > maxR) ri = maxR;
    if (ci < 0) ci = 0; if (ci >= cols.length) ci = cols.length - 1;
    const next = getCellByRC(ri, cols[ci]); if (!next) return;
    if (extend) { selEnd = { r:ri, c:cols[ci] }; renderRange(); } else selectSingle(next);
    setActiveCell(next);
}

/* ═══ SELECTION ═══ */
function selectSingle(cell) { clearRange(); activeCell = cell; if (activeCell) activeCell.classList.add('active'); selectionCells.add(cell); selStart = { r:parseInt(cell.dataset.r), c:cell.dataset.c }; selEnd = { r:selStart.r, c:selStart.c }; updateStatusBar(); }
function renderRange() {
    clearRange(true); if (!selStart || !selEnd) return;
    const r1 = Math.min(selStart.r, selEnd.r), r2 = Math.max(selStart.r, selEnd.r);
    const cols = getCols();
    const c1 = cols.indexOf(selStart.c), c2 = cols.indexOf(selEnd.c);
    const cMin = Math.min(c1, c2), cMax = Math.max(c1, c2);
    for (let r = r1; r <= r2; r++) for (let ci = cMin; ci <= cMax; ci++) { const cell = getCellByRC(r, cols[ci]); if (!cell) continue; cell.classList.add('in-range'); selectionCells.add(cell); }
    if (activeCell) activeCell.classList.add('active'); updateStatusBar();
}
function clearRange(keepActive) { selectionCells.forEach(c => c.classList.remove('in-range')); selectionCells.clear(); if (!keepActive && activeCell) activeCell.classList.remove('active'); selStart = selEnd = null; }
function selectAll() { clearRange(true); const cols = getCols(), rows = getBody().rows; selStart = { r:0, c:cols[0] }; selEnd = { r:rows.length-1, c:cols[cols.length-1] }; renderRange(); xlToast('📋 All selected', 'success'); }
function selectRow(rIdx) { clearRange(true); const cols = getCols(); selStart = { r:rIdx, c:cols[0] }; selEnd = { r:rIdx, c:cols[cols.length-1] }; renderRange(); }

/* ═══ EDITING ═══ */
function startEdit(cell, initialValue) {
    if (isEditing || !cell) return;
    if (cell.dataset.field !== 'attendance' && cell.dataset.field !== 'name') return;
    if (cell.dataset.locked === '1') { xlToast('🔒 Locked', 'warn'); return; }
    isEditing = true; editingCell = cell; cell.classList.add('editing');
    const input = document.createElement('input');
    input.type = 'text'; input.className = 'xl-edit-input';
    input.value = initialValue !== undefined ? initialValue : getActualValue(cell);
    input.maxLength = 10; input.autocomplete = 'off'; input.spellcheck = false;
    cell.innerHTML = ''; cell.appendChild(input); input.focus();
    if (initialValue === undefined) input.select(); else input.setSelectionRange(input.value.length, input.value.length);
    input.addEventListener('keydown', e => {
        if (e.key === 'Enter') { e.preventDefault(); commitEdit(); setTimeout(() => moveActive(1,0), 10); }
        else if (e.key === 'Tab') { e.preventDefault(); commitEdit(); setTimeout(() => moveActive(0, e.shiftKey ? -1 : 1), 10); }
        else if (e.key === 'Escape') { e.preventDefault(); cancelEdit(); }
    });
    input.addEventListener('blur', () => { if (isEditing) commitEdit(false); });
}
function commitEdit() {
    if (!isEditing || !editingCell) return;
    const input = editingCell.querySelector('input');
    const val = input ? input.value.trim().toUpperCase() : '';
    const cell = editingCell; isEditing = false; editingCell = null; cell.classList.remove('editing');
    const oldVal = getActualValue(cell);
    cell.dataset.actual = val; cell.textContent = val;
    if (val !== oldVal) recordChange(cell, oldVal, val);
    applyCellStyle(cell, val);
    if (cell === activeCell) updateFormulaBar();
    updateRowSummary(cell.dataset.r);
    if (cell.dataset.saturday === '1' || cell.dataset.sunday === '1') applyAutoSatSun();
}
function cancelEdit() {
    if (!isEditing || !editingCell) return;
    const cell = editingCell; const val = getActualValue(cell);
    isEditing = false; editingCell = null; cell.classList.remove('editing'); cell.textContent = val;
    if (cell.dataset.saturday === '1' || cell.dataset.sunday === '1') applyAutoSatSun();
    if (cell === activeCell) updateFormulaBar();
    setActiveCell(cell);
}
function applyCellStyle(cell, val) {
    if (cell.dataset.field !== 'attendance') return;
    if (cell.classList.contains('auto-wknd')) return;
    cell.style.background = ''; cell.style.color = '';
    if (val && SETTINGS.statusColors[val]) {
        cell.style.background = SETTINGS.statusColors[val].bg;
        cell.style.color = SETTINGS.statusColors[val].fg;
    }
}

/* ═══ CHANGE TRACKING ═══ */
function recordChange(cell, oldVal, newVal) {
    const uid = cell.dataset.userId, date = cell.dataset.date || '', field = cell.dataset.field;
    if (field === 'attendance' && uid && date) {
        const key = uid + '|' + date;
        if (!dirtyCells.has(key)) dirtyCells.set(key, { u:parseInt(uid), d:date, v:newVal, old:oldVal });
        else { dirtyCells.get(key).v = newVal; if (dirtyCells.get(key).old === newVal) dirtyCells.delete(key); }
        updateDirtyCount();
    }
    addAuditEntry(cell, oldVal, newVal);
    if (SETTINGS.autoSave) scheduleAutoSave();
    undoStack.push({ cell, oldVal, newVal });
    if (undoStack.length > 200) undoStack.shift();
    redoStack = [];
}
function updateDirtyCount() {
    const el = document.getElementById('dirtyCount'); if (el) el.textContent = dirtyCells.size ? `(${dirtyCells.size})` : '';
    const btn = document.getElementById('saveBtn');
    if (btn) { if (dirtyCells.size > 0) { btn.style.background = '#fbbf24'; btn.style.color = '#000'; } else { btn.style.background = '#fff'; btn.style.color = 'var(--xl-primary)'; } }
}

/* ═══ SAVE ═══ */
async function saveChanges() {
    if (dirtyCells.size === 0) { xlToast('✓ Nothing to save', 'warn'); return; }
    const cells = Array.from(dirtyCells.values()).map(x => ({ u:x.u, d:x.d, v:x.v }));
    const fd = new FormData();
    fd.append('action','save_cells'); fd.append(CSRF_NAME,CSRF); fd.append('cells', JSON.stringify(cells));
    const btn = document.getElementById('saveBtn'); const orig = btn.innerHTML;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving...'; btn.disabled = true;
    try {
        const res = await fetch(location.href, { method:'POST', body:fd });
        const data = await res.json();
        if (data.success) {
            xlToast(`✅ Saved ${data.saved}`, 'success');
            dirtyCells.forEach((v,k) => {
                const [uid, date] = k.split('|');
                const cell = document.querySelector(`#gridBody td[data-field="attendance"][data-user-id="${uid}"][data-date="${date}"]`);
                if (cell) cell.dataset.actual = v.v;
            });
            dirtyCells.clear(); updateDirtyCount(); updateAllSummaries(); playSound('success');
        } else { xlToast('❌ ' + data.message, 'error'); playSound('error'); }
    } catch (e) { xlToast('❌ ' + e.message, 'error'); }
    btn.innerHTML = orig; btn.disabled = false;
    if (autoSaveTimer) { clearTimeout(autoSaveTimer); autoSaveTimer = null; }
}

/* ═══ QUICK MARK ═══ */
function quickMark(val) {
    if (!selectionCells.size) { xlToast('❌ Select cells', 'warn'); return; }
    let count = 0, locked = 0;
    selectionCells.forEach(cell => {
        if (cell.dataset.field !== 'attendance') return;
        if (cell.dataset.locked === '1') { locked++; return; }
        const oldVal = getActualValue(cell);
        if (oldVal === val) return;
        cell.dataset.actual = val; cell.textContent = val;
        applyCellStyle(cell, val); recordChange(cell, oldVal, val); count++;
    });
    applyAutoSatSun(); updateStatusBar();
    const rowsAffected = new Set();
    selectionCells.forEach(c => { if (c.dataset.r) rowsAffected.add(c.dataset.r); });
    rowsAffected.forEach(r => updateRowSummary(r));
    updateStatsStrip();
    if (locked > 0) xlToast(`✓ ${count} marked, ${locked} locked`, 'warn');
    else if (count > 0) xlToast(`✓ ${count} marked`, 'success');
}

/* ═══ ROW SUMMARY ═══ */
function updateRowSummary(rIdx) {
    const row = getBody().rows[rIdx]; if (!row) return;
    let p=0,a=0,l=0,w=0,hd=0;
    row.querySelectorAll('td[data-field="attendance"]').forEach(td => {
        const v = getActualValue(td);
        if (v==='P') p++; else if (v==='A') a++; else if (v==='L') l++; else if (v==='WFH') w++; else if (v==='HD') hd++;
    });
    const total = p+a+l+w+hd;
    const rate = total>0 ? Math.round((((p+w+hd*0.5)/total)*100)) : 0;
    const set = (col,v) => { const c = row.querySelector(`td[data-c="${col}"]`); if (c) c.textContent = v; };
    set('sum-p', p||''); set('sum-a', a||''); set('sum-l', l||''); set('sum-w', w||''); set('sum-hd', hd||''); set('sum-rate', rate + '%');
}
function updateAllSummaries() { for (let r = 0; r < getBody().rows.length; r++) updateRowSummary(r); updateStatsStrip(); }
function updateStatsStrip() {
    let p=0,a=0,l=0,w=0,hd=0,ho=0,wo=0;
    document.querySelectorAll('#gridBody td[data-field="attendance"]').forEach(td => {
        const v = getActualValue(td);
        if (v==='P') p++; else if (v==='A') a++; else if (v==='L') l++; else if (v==='WFH') w++; else if (v==='HD') hd++; else if (v==='HO') ho++; else if (v==='WO') wo++;
    });
    document.getElementById('statP').textContent = p;
    document.getElementById('statA').textContent = a;
    document.getElementById('statL').textContent = l;
    document.getElementById('statW').textContent = w;
    document.getElementById('statHD').textContent = hd;
    document.getElementById('statHO').textContent = ho;
    document.getElementById('statWO').textContent = wo;
}

/* ═══ STATUS BAR ═══ */
function updateStatusBar() {
    const sel = document.getElementById('selInfo'), sumEl = document.getElementById('sumInfo');
    const avgEl = document.getElementById('avgInfo'), cntEl = document.getElementById('countInfo');
    if (!selectionCells.size) { sel.textContent = '—'; sumEl.textContent = '0'; avgEl.textContent = '0'; cntEl.textContent = '0'; return; }
    if (selectionCells.size === 1) {
        const c = Array.from(selectionCells)[0];
        sel.textContent = getColLetter(c.dataset.c) + (parseInt(c.dataset.r) + 1);
        sumEl.textContent = getActualValue(c) || '0'; avgEl.textContent = '—'; cntEl.textContent = '1'; return;
    }
    let count = 0, sum = 0, numCount = 0;
    selectionCells.forEach(c => { count++; const n = parseFloat(getActualValue(c)); if (!isNaN(n)) { sum += n; numCount++; } });
    sel.textContent = selectionCells.size + ' cells';
    sumEl.textContent = sum || 0;
    avgEl.textContent = numCount > 0 ? (sum / numCount).toFixed(1) : '0';
    cntEl.textContent = count;
}

/* ═══ COPY / PASTE / FILL ═══ */
function copySelection(mode) {
    if (!selectionCells.size) return;
    const cols = getCols();
    const r1 = Math.min(selStart.r, selEnd.r), r2 = Math.max(selStart.r, selEnd.r);
    const c1 = cols.indexOf(selStart.c), c2 = cols.indexOf(selEnd.c);
    const ciMin = Math.min(c1, c2), ciMax = Math.max(c1, c2);
    const data = [];
    for (let r = r1; r <= r2; r++) { const row = []; for (let ci = ciMin; ci <= ciMax; ci++) { const cell = getCellByRC(r, cols[ci]); row.push(cell ? getActualValue(cell) : ''); } data.push(row); }
    clipboard = { data, mode: mode || 'copy' };
    const tsv = data.map(row => row.join('\t')).join('\n');
    if (navigator.clipboard) navigator.clipboard.writeText(tsv).catch(() => {});
    xlToast(`📋 Copied ${data.length}×${data[0].length}`, 'success');
}
function pasteClipboard() {
    if (!clipboard || !activeCell) { xlToast('❌ Nothing', 'warn'); return; }
    const cols = getCols();
    const r0 = parseInt(activeCell.dataset.r), c0 = cols.indexOf(activeCell.dataset.c);
    const { data } = clipboard; let applied = 0;
    for (let ri = 0; ri < data.length; ri++) for (let ci = 0; ci < data[ri].length; ci++) {
        const r = r0 + ri, c = c0 + ci;
        if (r >= getBody().rows.length || c >= cols.length) continue;
        const cell = getCellByRC(r, cols[c]);
        if (!cell || cell.dataset.locked === '1') continue;
        if (cell.dataset.field !== 'attendance' && cell.dataset.field !== 'name') continue;
        const oldVal = getActualValue(cell), newVal = data[ri][ci];
        if (oldVal === newVal) continue;
        cell.dataset.actual = newVal; cell.textContent = newVal;
        applyCellStyle(cell, newVal); recordChange(cell, oldVal, newVal); applied++;
    }
    applyAutoSatSun(); updateAllSummaries(); xlToast(`✅ Pasted ${applied}`, 'success');
}
function fillDown() {
    if (!selectionCells.size) return;
    const cols = getCols();
    const r1 = Math.min(selStart.r, selEnd.r), r2 = Math.max(selStart.r, selEnd.r);
    const ci1 = cols.indexOf(selStart.c), ci2 = cols.indexOf(selEnd.c);
    const ciMin = Math.min(ci1, ci2), ciMax = Math.max(ci1, ci2);
    if (r1 === r2) { xlToast('❌ Multi-rows needed', 'warn'); return; }
    let applied = 0;
    for (let ci = ciMin; ci <= ciMax; ci++) {
        const srcCell = getCellByRC(r1, cols[ci]); if (!srcCell) continue;
        const srcVal = getActualValue(srcCell);
        for (let r = r1 + 1; r <= r2; r++) {
            const cell = getCellByRC(r, cols[ci]);
            if (!cell || cell.dataset.field !== 'attendance' || cell.dataset.locked === '1') continue;
            const oldVal = getActualValue(cell);
            cell.dataset.actual = srcVal; cell.textContent = srcVal;
            applyCellStyle(cell, srcVal); recordChange(cell, oldVal, srcVal); applied++;
        }
    }
    applyAutoSatSun(); updateAllSummaries(); xlToast(`✅ ${applied}`, 'success');
}
function fillRight() {
    if (!selectionCells.size) return;
    const cols = getCols();
    const r1 = Math.min(selStart.r, selEnd.r), r2 = Math.max(selStart.r, selEnd.r);
    const ci1 = cols.indexOf(selStart.c), ci2 = cols.indexOf(selEnd.c);
    const ciMin = Math.min(ci1, ci2), ciMax = Math.max(ci1, ci2);
    if (ciMin === ciMax) { xlToast('❌ Multi-cols needed', 'warn'); return; }
    let applied = 0;
    for (let r = r1; r <= r2; r++) {
        const srcCell = getCellByRC(r, cols[ciMin]); if (!srcCell) continue;
        const srcVal = getActualValue(srcCell);
        for (let ci = ciMin + 1; ci <= ciMax; ci++) {
            const cell = getCellByRC(r, cols[ci]);
            if (!cell || cell.dataset.field !== 'attendance' || cell.dataset.locked === '1') continue;
            const oldVal = getActualValue(cell);
            cell.dataset.actual = srcVal; cell.textContent = srcVal;
            applyCellStyle(cell, srcVal); recordChange(cell, oldVal, srcVal); applied++;
        }
    }
    applyAutoSatSun(); updateAllSummaries(); xlToast(`✅ ${applied}`, 'success');
}

/* ═══ KEYBOARD ═══ */
document.addEventListener('keydown', function(e) {
    if (document.getElementById('cmdkOverlay').classList.contains('show')) { cmdkKeydown(e); return; }
    if (document.querySelector('.xl-modal-overlay.show')) {
        if (e.key === 'Escape') document.querySelectorAll('.xl-modal-overlay.show').forEach(m => m.classList.remove('show'));
        return;
    }
    if (e.ctrlKey || e.metaKey) {
        const k = e.key.toLowerCase();
        if (k === 'k') { e.preventDefault(); openCommandPalette(); return; }
        if (k === 'a' && e.shiftKey) { e.preventDefault(); openAnalytics(); return; }
        if (k === 's') { e.preventDefault(); saveChanges(); return; }
        if (k === 'z') { e.preventDefault(); undo(); return; }
        if (k === 'y') { e.preventDefault(); redo(); return; }
        if (k === 'c') { e.preventDefault(); copySelection('copy'); return; }
        if (k === 'x') { e.preventDefault(); copySelection('cut'); return; }
        if (k === 'v') { e.preventDefault(); pasteClipboard(); return; }
        if (k === 'a') { e.preventDefault(); selectAll(); return; }
        if (k === 'f') { e.preventDefault(); openFindReplace(); return; }
        if (k === 'd') { e.preventDefault(); fillDown(); return; }
        if (k === 'g') { e.preventDefault(); openGoto(); return; }
        if (k === 'n') { e.preventDefault(); if (activeCell && activeCell.dataset.field === 'attendance') openNoteModalFor(activeCell); return; }
        if (k === ',') { e.preventDefault(); openSettings(); return; }
        if (k === 'p') { e.preventDefault(); openPrintPreview(); return; }
    }
    if (document.getElementById('formulaInput') === document.activeElement) return;
    if (isEditing) return;
    if (e.key === '?') { e.preventDefault(); openShortcuts(); return; }
    if (e.key === 'ArrowUp') { e.preventDefault(); moveActive(-1, 0, e.shiftKey); return; }
    if (e.key === 'ArrowDown') { e.preventDefault(); moveActive(1, 0, e.shiftKey); return; }
    if (e.key === 'ArrowLeft') { e.preventDefault(); moveActive(0, -1, e.shiftKey); return; }
    if (e.key === 'ArrowRight') { e.preventDefault(); moveActive(0, 1, e.shiftKey); return; }
    if (e.key === 'Tab') { e.preventDefault(); moveActive(0, e.shiftKey ? -1 : 1, false); return; }
    if (e.key === 'Enter' && activeCell) { e.preventDefault(); startEdit(activeCell); return; }
    if (e.key === 'F2' && activeCell) { e.preventDefault(); startEdit(activeCell); return; }
    if (e.key === 'Delete' || e.key === 'Backspace') { if (selectionCells.size) { e.preventDefault(); quickMark(''); return; } }
    if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey && activeCell) { e.preventDefault(); startEdit(activeCell, e.key.toUpperCase()); }
});

/* ═══ MOUSE ═══ */
document.addEventListener('DOMContentLoaded', () => {
    const grid = document.getElementById('attGrid');
    grid.addEventListener('mousedown', function(e) {
        const cell = e.target.closest('td.xl-cell');
        if (!cell) return;
        if (e.target.closest('.xl-hide-btn') || e.target.closest('.xl-col-menu-btn') || e.target.closest('.xl-fav-btn') || e.target.closest('.xl-select-cb')) return;
        if (isEditing && editingCell !== cell) commitEdit();
        if (e.shiftKey && activeCell) { selEnd = { r:parseInt(cell.dataset.r), c:cell.dataset.c }; renderRange(); e.preventDefault(); }
        else { selectSingle(cell); setActiveCell(cell); isSelecting = true; e.preventDefault(); }
    });
    grid.addEventListener('mouseover', function(e) {
        if (!isSelecting) return;
        const cell = e.target.closest('td.xl-cell'); if (!cell) return;
        selEnd = { r:parseInt(cell.dataset.r), c:cell.dataset.c }; renderRange();
    });
    document.addEventListener('mouseup', () => { isSelecting = false; });

    grid.addEventListener('dblclick', function(e) {
        const nameCell = e.target.closest('td[data-c="name"]');
        if (nameCell && nameCell.dataset.userId) { openEmployeeDetail(parseInt(nameCell.dataset.userId)); return; }
        const cell = e.target.closest('td[data-field="attendance"]');
        if (!cell) return;
        if (cell.dataset.locked === '1') { xlToast('🔒 Locked', 'warn'); return; }
        if (e.shiftKey) { e.preventDefault(); e.stopPropagation(); openTimeModalFor(cell); return; }
        startEdit(cell);
    });

    document.querySelectorAll('#attGrid thead th.xl-col-letter, #attGrid thead th.xl-col-day').forEach(th => {
        th.addEventListener('click', function(e) {
            if (e.target.closest('.xl-col-menu-btn')) return;
            const colId = this.dataset.col; if (!colId) return;
            const cols = getCols(); if (cols.indexOf(colId) < 0) return;
            clearRange(true); selStart = { r:0, c:colId }; selEnd = { r:getBody().rows.length-1, c:colId }; renderRange();
        });
    });

    grid.addEventListener('contextmenu', function(e) {
        const cell = e.target.closest('td.xl-cell'); if (!cell) return;
        e.preventDefault();
        if (!selectionCells.has(cell)) { selectSingle(cell); setActiveCell(cell); }
        showCtxMenu(e.clientX, e.clientY);
    });
    document.addEventListener('click', function(e) { if (!e.target.closest('#ctxMenu')) hideCtxMenu(); });

    const cols = getCols();
    if (cols.length) { const first = getCellByRC(0, cols[0]); if (first) { selectSingle(first); setActiveCell(first); } }

    document.querySelectorAll('#gridBody td[data-field="attendance"]').forEach(td => { if (td.dataset.actual === undefined) td.dataset.actual = td.textContent.trim(); });

    applySettings();
    bindLiveInputs();
    setTimeout(() => { if (SETTINGS.autoSave) { const ind = document.getElementById('autoSaveIndicator'); if (ind) { ind.style.display = 'inline-flex'; ind.innerHTML = '<span class="dot"></span> Auto-save ON'; setTimeout(() => ind.style.display = 'none', 2000); } } }, 500);
});

function bindLiveInputs() {
    const ids = ['setPaperSize','setOrientation','setRowDensity','setFontScale','setPrimaryColor','setHeaderColor','setAccentColor','setCompanyName','setSubtitle','setTitle','setSigPrepared','setSigVerified','setSigApproved','setWatermarkText','setWatermarkOpacity','setAutoSaveDelay'];
    ids.forEach(id => {
        const el = document.getElementById(id); if (!el) return;
        el.addEventListener('input', function() {
            const v = el.value;
            const map = { setPaperSize:'paperSize', setOrientation:'orientation', setRowDensity:'rowDensity', setPrimaryColor:'primaryColor', setHeaderColor:'headerColor', setAccentColor:'accentColor', setCompanyName:'companyName', setSubtitle:'subtitle', setTitle:'title', setSigPrepared:'sigPrepared', setSigVerified:'sigVerified', setSigApproved:'sigApproved', setWatermarkText:'watermarkText' };
            if (id === 'setFontScale') { SETTINGS.fontScale = parseInt(v); document.getElementById('fontScaleVal').textContent = v; }
            else if (id === 'setWatermarkOpacity') { SETTINGS.watermarkOpacity = parseInt(v); document.getElementById('wmOpacityVal').textContent = v; }
            else if (id === 'setAutoSaveDelay') { SETTINGS.autoSaveDelay = parseInt(v); document.getElementById('autoSaveDelayVal').textContent = v; }
            else if (map[id]) SETTINGS[map[id]] = v;
            applySettings();
        });
    });
}

/* ═══ CONTEXT MENU ═══ */
function showCtxMenu(x, y) {
    const m = document.getElementById('ctxMenu');
    m.style.left = x + 'px'; m.style.top = y + 'px'; m.classList.add('show');
    const r = m.getBoundingClientRect();
    if (r.right > window.innerWidth) m.style.left = (window.innerWidth - r.width - 10) + 'px';
    if (r.bottom > window.innerHeight) m.style.top = (window.innerHeight - r.height - 10) + 'px';
}
function hideCtxMenu() { document.getElementById('ctxMenu').classList.remove('show'); }
function ctxAction(a) {
    hideCtxMenu();
    switch (a) {
        case 'copy': copySelection('copy'); break;
        case 'cut': copySelection('cut'); break;
        case 'paste': pasteClipboard(); break;
        case 'clear': quickMark(''); break;
        case 'copyDown': fillDown(); break;
        case 'fillRight': fillRight(); break;
        case 'find': openFindReplace(); break;
        case 'goto': openGoto(); break;
        case 'note': if (activeCell && activeCell.dataset.field === 'attendance') openNoteModalFor(activeCell); break;
        case 'time': if (activeCell && activeCell.dataset.field === 'attendance') openTimeModalFor(activeCell); break;
    }
}

/* ═══ UNDO / REDO ═══ */
function undo() {
    if (!undoStack.length) { xlToast('⏪ Nothing to undo', 'warn'); return; }
    const item = undoStack.pop(); const cell = item.cell; if (!cell) return;
    cell.dataset.actual = item.oldVal; cell.textContent = item.oldVal; applyCellStyle(cell, item.oldVal);
    if (cell.dataset.saturday === '1' || cell.dataset.sunday === '1') applyAutoSatSun();
    const uid = cell.dataset.userId, date = cell.dataset.date;
    if (uid && date) { const key = uid + '|' + date; if (dirtyCells.has(key)) { if (dirtyCells.get(key).old === item.oldVal) dirtyCells.delete(key); else dirtyCells.get(key).v = item.oldVal; } }
    redoStack.push(item); updateRowSummary(cell.dataset.r); updateDirtyCount(); updateStatsStrip();
    xlToast('⏪ Undone', 'success');
}
function redo() {
    if (!redoStack.length) { xlToast('⏩ Nothing to redo', 'warn'); return; }
    const item = redoStack.pop(); const cell = item.cell; if (!cell) return;
    cell.dataset.actual = item.newVal; cell.textContent = item.newVal; applyCellStyle(cell, item.newVal);
    if (cell.dataset.saturday === '1' || cell.dataset.sunday === '1') applyAutoSatSun();
    const uid = cell.dataset.userId, date = cell.dataset.date;
    if (uid && date) { const key = uid + '|' + date; if (!dirtyCells.has(key)) dirtyCells.set(key, { u:parseInt(uid), d:date, v:item.newVal, old:item.oldVal }); else dirtyCells.get(key).v = item.newVal; }
    undoStack.push(item); updateRowSummary(cell.dataset.r); updateDirtyCount(); updateStatsStrip();
    xlToast('⏩ Redone', 'success');
}

/* ═══ FIND / REPLACE ═══ */
function openFindReplace() { document.getElementById('findModal').classList.add('show'); setTimeout(() => document.getElementById('findInput').focus(), 100); }
function closeFindReplace() { document.getElementById('findModal').classList.remove('show'); }
function findNext() {
    const q = document.getElementById('findInput').value.trim().toUpperCase(); if (!q) return;
    const cells = Array.from(document.querySelectorAll('#gridBody td[data-field="attendance"]'));
    const start = activeCell ? cells.indexOf(activeCell) : -1;
    for (let i = 1; i <= cells.length; i++) { const cell = cells[(start + i) % cells.length]; if (getActualValue(cell).toUpperCase() === q) { selectSingle(cell); setActiveCell(cell); return; } }
    xlToast('❌ Not found', 'warn');
}
function replaceOne() {
    if (!activeCell || activeCell.dataset.field !== 'attendance' || activeCell.dataset.locked === '1') return;
    const q = document.getElementById('findInput').value.trim().toUpperCase();
    const r = document.getElementById('replaceInput').value.trim().toUpperCase();
    if (getActualValue(activeCell).toUpperCase() !== q) { findNext(); return; }
    const oldVal = getActualValue(activeCell);
    activeCell.dataset.actual = r; activeCell.textContent = r;
    applyCellStyle(activeCell, r); recordChange(activeCell, oldVal, r);
    applyAutoSatSun(); updateRowSummary(activeCell.dataset.r); findNext();
}
function replaceAll() {
    const q = document.getElementById('findInput').value.trim().toUpperCase();
    const r = document.getElementById('replaceInput').value.trim().toUpperCase();
    if (!q) return;
    if (!confirm(`Replace all "${q}" with "${r}"?`)) return;
    let count = 0;
    document.querySelectorAll('#gridBody td[data-field="attendance"]').forEach(cell => {
        if (cell.dataset.locked === '1') return;
        if (getActualValue(cell).toUpperCase() === q) { const oldVal = getActualValue(cell); cell.dataset.actual = r; cell.textContent = r; applyCellStyle(cell, r); recordChange(cell, oldVal, r); count++; }
    });
    applyAutoSatSun(); updateAllSummaries(); closeFindReplace();
    xlToast(`✅ Replaced ${count}`, 'success');
}

/* ═══ AUTO-FILL ═══ */
function openAutoFill() { document.getElementById('autoFillModal').classList.add('show'); }
function closeAutoFill() { document.getElementById('autoFillModal').classList.remove('show'); }
async function applyAutoFill() {
    const pattern = document.getElementById('afPattern').value;
    const scope = document.getElementById('afScope').value;
    const overwrite = document.getElementById('afOverwrite').checked;
    let userIds = [];
    if (scope === 'all') document.querySelectorAll('#gridBody tr[data-user-id]').forEach(tr => userIds.push(parseInt(tr.dataset.userId)));
    else {
        if (!selectionCells.size) { xlToast('❌ No rows selected', 'warn'); return; }
        const rows = new Set(); selectionCells.forEach(c => rows.add(c.dataset.r));
        rows.forEach(r => { const tr = getBody().rows[r]; if (tr) userIds.push(parseInt(tr.dataset.userId)); });
    }
    if (!userIds.length) { xlToast('❌ No employees', 'warn'); return; }
    const overwriteMessage = overwrite ? ' Existing attendance marks may be replaced.' : ' Existing attendance marks will be preserved.';
    if (!confirm(`Apply "${pattern}" to ${userIds.length} employees?${overwriteMessage}`)) return;
    const fd = new FormData();
    fd.append('action','auto_fill'); fd.append(CSRF_NAME,CSRF);
    fd.append('pattern',pattern); fd.append('from',DATE_FROM); fd.append('to',DATE_TO); fd.append('overwrite',overwrite ? '1' : '0');
    userIds.forEach(u => fd.append('user_ids[]', u));
    try {
        const res = await fetch(location.href, { method:'POST', body:fd });
        const data = await res.json();
        if (data.success) { xlToast(`✅ Auto-filled ${data.count}; preserved ${data.skipped || 0} existing marks`, 'success'); closeAutoFill(); setTimeout(() => location.reload(), 800); }
        else xlToast('❌ ' + data.message, 'error');
    } catch (e) { xlToast('❌ ' + e.message, 'error'); }
}

/* ═══ GO TO ═══ */
function openGoto() { document.getElementById('gotoModal').classList.add('show'); setTimeout(() => document.getElementById('gotoInput').focus(), 100); }
function closeGoto() { document.getElementById('gotoModal').classList.remove('show'); }
function doGoto() {
    const ref = document.getElementById('gotoInput').value.trim().toUpperCase();
    const m = ref.match(/^([A-Z]+)(\d+)$/);
    if (!m) { xlToast('❌ Invalid', 'warn'); return; }
    const rowNum = parseInt(m[2]) - 1;
    const idx = letterToIdx(m[1]);
    const cols = getCols();
    if (idx < 0 || idx >= cols.length || rowNum < 0 || rowNum >= getBody().rows.length) { xlToast('❌ Out of range', 'warn'); return; }
    const cell = getCellByRC(rowNum, cols[idx]);
    if (cell) { selectSingle(cell); setActiveCell(cell); closeGoto(); }
}
function letterToIdx(letters) { let n = 0; for (let i = 0; i < letters.length; i++) n = n * 26 + (letters.charCodeAt(i) - 64); return n - 1; }

/* ═══ NOTES ═══ */
let noteCellCtx = null;
function openNoteModalFor(cell) {
    noteCellCtx = cell;
    const name = cell.closest('tr').querySelector('td[data-c="name"]')?.textContent.trim().split('Hidden')[0].trim() || 'Employee';
    document.getElementById('noteEmpName').textContent = name;
    document.getElementById('noteDate').textContent = cell.dataset.date;
    document.getElementById('noteText').value = cell.dataset.note || '';
    document.getElementById('noteModal').classList.add('show');
    setTimeout(() => document.getElementById('noteText').focus(), 100);
}
function closeNoteModal() { document.getElementById('noteModal').classList.remove('show'); noteCellCtx = null; }
async function saveNote() {
    if (!noteCellCtx) return;
    const note = document.getElementById('noteText').value.trim();
    const fd = new FormData();
    fd.append('action','save_note'); fd.append(CSRF_NAME,CSRF);
    fd.append('user_id',noteCellCtx.dataset.userId); fd.append('date',noteCellCtx.dataset.date); fd.append('note',note);
    try {
        const res = await fetch(location.href, { method:'POST', body:fd });
        const data = await res.json();
        if (data.success) { noteCellCtx.dataset.note = note; noteCellCtx.classList.toggle('has-note', !!note); xlToast('📝 Saved', 'success'); closeNoteModal(); }
        else xlToast('❌ ' + data.message, 'error');
    } catch (e) { xlToast('❌ ' + e.message, 'error'); }
}
async function deleteNote() { if (!noteCellCtx) return; if (!confirm('Delete note?')) return; document.getElementById('noteText').value = ''; await saveNote(); }

/* ═══ TIME ENTRY ═══ */
let timeCellCtx = null;
function openTimeModalFor(cell) {
    timeCellCtx = cell;
    const name = cell.closest('tr').querySelector('td[data-c="name"]')?.textContent.trim().split('Hidden')[0].trim() || 'Employee';
    document.getElementById('timeEmpName').textContent = name;
    document.getElementById('timeDate').textContent = cell.dataset.date;
    document.getElementById('timeCheckIn').value = cell.dataset.checkin || '09:30';
    document.getElementById('timeCheckOut').value = cell.dataset.checkout || '18:00';
    updateTimeHours(); document.getElementById('timeModal').classList.add('show');
}
function closeTimeModal() { document.getElementById('timeModal').classList.remove('show'); timeCellCtx = null; }
function updateTimeHours() {
    const ci = document.getElementById('timeCheckIn').value, co = document.getElementById('timeCheckOut').value;
    if (!ci || !co) { document.getElementById('timeTotalHours').textContent = '0'; return; }
    const t1 = new Date('2000-01-01 ' + ci), t2 = new Date('2000-01-01 ' + co);
    document.getElementById('timeTotalHours').textContent = Math.max(0, (t2-t1)/3600000).toFixed(2);
}
document.getElementById('timeCheckIn')?.addEventListener('change', updateTimeHours);
document.getElementById('timeCheckOut')?.addEventListener('change', updateTimeHours);
async function saveTime() {
    if (!timeCellCtx) return;
    const fd = new FormData();
    fd.append('action','save_time'); fd.append(CSRF_NAME,CSRF);
    fd.append('user_id',timeCellCtx.dataset.userId); fd.append('date',timeCellCtx.dataset.date);
    fd.append('check_in',document.getElementById('timeCheckIn').value); fd.append('check_out',document.getElementById('timeCheckOut').value);
    try {
        const res = await fetch(location.href, { method:'POST', body:fd });
        const data = await res.json();
        if (data.success) { timeCellCtx.dataset.checkin = document.getElementById('timeCheckIn').value; timeCellCtx.dataset.checkout = document.getElementById('timeCheckOut').value; xlToast(`⏰ Saved (${data.hours}h)`, 'success'); closeTimeModal(); }
        else xlToast('❌ ' + data.message, 'error');
    } catch (e) { xlToast('❌ ' + e.message, 'error'); }
}

/* ═══ SIDE PANEL ═══ */
function openSidePanel(type) {
    const panel = document.getElementById('sidePanel');
    const title = document.getElementById('sidePanelTitle');
    const body = document.getElementById('sidePanelBody');
    panel.classList.toggle('wide', type === 'datewise');

    if (type === 'leave') {
        title.innerHTML = '<i class="bi bi-clipboard-data"></i> Employee Summary';
        let html = '';
        document.querySelectorAll('#gridBody tr[data-user-id]').forEach(tr => {
            const name = tr.querySelector('td[data-c="name"]')?.textContent.trim().split('Hidden')[0].trim() || '—';
            const code = tr.querySelector('td[data-c="code"]')?.textContent.trim() || '';
            const p = parseInt(tr.querySelector('td[data-c="sum-p"]')?.textContent.trim() || 0);
            const a = parseInt(tr.querySelector('td[data-c="sum-a"]')?.textContent.trim() || 0);
            const l = parseInt(tr.querySelector('td[data-c="sum-l"]')?.textContent.trim() || 0);
            const w = parseInt(tr.querySelector('td[data-c="sum-w"]')?.textContent.trim() || 0);
            const r = tr.querySelector('td[data-c="sum-rate"]')?.textContent.trim() || '0%';
            html += `<div class="xl-side-card"><div style="font-weight:800;font-size:13px;">${name}</div><div style="font-size:11px;color:var(--xl-muted);margin-bottom:6px;">${code}</div>
                <div style="display:flex;gap:10px;font-size:11.5px;font-weight:700;flex-wrap:wrap;">
                    <span style="color:#059669;">P ${p}</span><span style="color:#dc2626;">A ${a}</span><span style="color:#7c3aed;">L ${l}</span><span style="color:#0369a1;">W ${w}</span><span style="color:#d97706;margin-left:auto;">${r}</span>
                </div></div>`;
        });
        body.innerHTML = html || '<p style="color:var(--xl-muted);">No data</p>';
    } else if (type === 'history') {
        title.innerHTML = '<i class="bi bi-clock-history"></i> Change History';
        if (!undoStack.length) body.innerHTML = '<p style="color:var(--xl-muted);text-align:center;padding:20px;">No changes yet</p>';
        else {
            let html = '<div style="font-size:12px;line-height:1.6;">';
            [...undoStack].reverse().slice(0, 50).forEach(item => {
                const cell = item.cell; if (!cell) return;
                const name = cell.closest('tr')?.querySelector('td[data-c="name"]')?.textContent.trim().split('Hidden')[0].trim() || '—';
                html += `<div style="padding:8px 10px;background:var(--xl-header);border-radius:6px;margin-bottom:6px;border-left:2px solid var(--xl-primary);">
                    <strong>${name}</strong><br><small style="color:var(--xl-muted);">${cell.dataset.date || ''}</small>
                    <del style="color:#dc2626;">${item.oldVal || '∅'}</del> → <strong style="color:#059669;">${item.newVal || '∅'}</strong>
                </div>`;
            });
            html += '</div>'; body.innerHTML = html;
        }
    } else if (type === 'datewise') {
        title.innerHTML = '<i class="bi bi-calendar3"></i> Date-wise Summary';
        const dates = Object.keys(DAY_WISE_STATS);
        let html = `<div style="font-size:11.5px;font-weight:800;color:var(--xl-muted);display:grid;grid-template-columns:80px 60px 1fr;gap:10px;padding:8px 0;border-bottom:2px solid var(--xl-border);"><span>DATE</span><span>DAY</span><span>BREAKDOWN</span></div>`;
        let totals = { P:0, A:0, L:0, WFH:0 };
        dates.forEach(d => {
            const s = DAY_WISE_STATS[d];
            const dateObj = RANGE_DAYS.find(x => x.date === d) || {};
            const total = s.P + s.A + s.L + s.WFH + s.HD;
            const seg = (n,c) => n > 0 ? `<div style="flex:${n};background:${c};height:100%;border-radius:2px;min-width:3px;" title="${n}"></div>` : '';
            const bars = total > 0 ? seg(s.P,'#10b981') + seg(s.A,'#dc2626') + seg(s.L,'#7c3aed') + seg(s.WFH,'#0369a1') + seg(s.HD,'#0e7490') : '<div style="flex:1;background:#e5e7eb;border-radius:2px;height:100%;"></div>';
            totals.P += s.P; totals.A += s.A; totals.L += s.L; totals.WFH += s.WFH;
            html += `<div style="display:grid;grid-template-columns:80px 60px 1fr;align-items:center;gap:10px;padding:6px 0;border-bottom:1px dashed var(--xl-border);font-size:12px;">
                <div style="font-weight:800;font-family:monospace;">${d}</div>
                <div style="font-size:10.5px;font-weight:700;color:var(--xl-muted);text-transform:uppercase;">${dateObj.dow_short || ''} ${dateObj.sat ? '📅' : dateObj.sun ? '🔴' : ''}</div>
                <div style="display:flex;gap:2px;height:14px;">${bars}</div>
            </div>`;
        });
        html += `<div style="margin-top:16px;padding:12px;background:var(--xl-header);border-radius:10px;">
            <div style="font-size:11.5px;font-weight:800;text-transform:uppercase;color:var(--xl-muted);margin-bottom:8px;">Totals</div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:12.5px;font-weight:700;">
                <div style="color:#059669;">P: ${totals.P}</div><div style="color:#dc2626;">A: ${totals.A}</div>
                <div style="color:#7c3aed;">L: ${totals.L}</div><div style="color:#0369a1;">WFH: ${totals.WFH}</div>
            </div></div>`;
        body.innerHTML = html;
    }
    panel.classList.add('show');
}
function closeSidePanel() { document.getElementById('sidePanel').classList.remove('show'); }

/* ═══ EMAIL ═══ */
function openEmailAbsentees() { document.getElementById('emailDate').value = new Date().toISOString().slice(0,10); document.getElementById('emailPreview').style.display = 'none'; document.getElementById('emailModal').classList.add('show'); }
function closeEmailModal() { document.getElementById('emailModal').classList.remove('show'); }
async function previewEmailAbsentees() {
    const date = document.getElementById('emailDate').value;
    const fd = new FormData(); fd.append('action','email_absentees'); fd.append(CSRF_NAME,CSRF); fd.append('date',date);
    try {
        const res = await fetch(location.href, { method:'POST', body:fd });
        const data = await res.json();
        const prev = document.getElementById('emailPreview');
        if (data.count > 0) prev.innerHTML = `<strong>${data.count} recipient(s):</strong><br>` + data.recipients.map(r => `• ${r.full_name} (${r.email}) — ${r.status}`).join('<br>');
        else prev.innerHTML = '<em>No absentees</em>';
        prev.style.display = 'block';
    } catch (e) { xlToast('❌ ' + e.message, 'error'); }
}
async function sendEmailToAbsentees() { await previewEmailAbsentees(); xlToast('📧 Queued', 'success'); }

/* ═══ SHORTCUTS ═══ */
function openShortcuts() { document.getElementById('shortcutsModal').classList.add('show'); }
function closeShortcuts() { document.getElementById('shortcutsModal').classList.remove('show'); }

/* ═══ EXPORT ═══ */
function exportCSV() {
    const rows = []; const header = ['S.No'];
    document.querySelectorAll('#attGrid thead th.xl-col-letter, #attGrid thead th.xl-col-day').forEach(th => header.push(th.textContent.trim().split('\n')[0]));
    rows.push(header);
    Array.from(getBody().rows).forEach((tr, idx) => {
        if (tr.classList.contains('xl-group-header')) return;
        const row = [idx + 1];
        tr.querySelectorAll('td.xl-cell').forEach(td => row.push(td.dataset.field === 'attendance' ? getActualValue(td) : td.textContent.trim()));
        rows.push(row);
    });
    const csv = rows.map(r => r.map(c => `"${(c || '').replace(/"/g, '""')}"`).join(',')).join('\n');
    const blob = new Blob(['\ufeff' + csv], { type:'text/csv;charset=utf-8;' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = `attendance_${RANGE_FILE_LABEL}.csv`; a.click(); URL.revokeObjectURL(a.href);
    xlToast('📥 CSV downloaded', 'success');
}
function exportXLSX() {
    const rows = []; const header = ['S.No','Name','Code','Project','Designation','Location'];
    document.querySelectorAll('#attGrid thead th.xl-col-day').forEach(th => header.push(th.dataset.date || th.textContent.trim()));
    header.push('P','A','L','WFH','HD','Rate%'); rows.push(header);
    Array.from(getBody().rows).forEach((tr, idx) => {
        if (tr.classList.contains('xl-group-header')) return;
        const row = [idx + 1];
        tr.querySelectorAll('td.xl-cell').forEach(td => row.push(td.dataset.field === 'attendance' ? getActualValue(td) : td.textContent.trim()));
        rows.push(row);
    });
    let html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8"></head><body><table border="1">';
    rows.forEach(r => { html += '<tr>'; r.forEach(c => html += '<td>' + String(c || '').replace(/&/g,'&amp;').replace(/</g,'&lt;') + '</td>'); html += '</tr>'; });
    html += '</table></body></html>';
    const blob = new Blob(['\ufeff' + html], { type:'application/vnd.ms-excel' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = `attendance_${RANGE_FILE_LABEL}.xls`; a.click(); URL.revokeObjectURL(a.href);
    xlToast('📥 Excel downloaded', 'success');
}
function exportJSON() {
    const data = [];
    Array.from(getBody().rows).forEach(tr => {
        if (tr.classList.contains('xl-group-header')) return;
        const row = {
            name: tr.querySelector('td[data-c="name"]')?.textContent.trim().split('Hidden')[0].trim(),
            code: tr.querySelector('td[data-c="code"]')?.textContent.trim(),
            project: tr.querySelector('td[data-c="project"]')?.textContent.trim(),
            designation: tr.querySelector('td[data-c="designation"]')?.textContent.trim(),
            location: tr.querySelector('td[data-c="location"]')?.textContent.trim(),
            days: {}, summary: {}
        };
        tr.querySelectorAll('td[data-field="attendance"]').forEach(td => { row.days[td.dataset.date] = getActualValue(td); });
        ['sum-p','sum-a','sum-l','sum-w','sum-hd','sum-rate'].forEach(k => { const v = tr.querySelector(`td[data-c="${k}"]`)?.textContent.trim(); row.summary[k] = v || ''; });
        data.push(row);
    });
    const blob = new Blob([JSON.stringify({ period:{ from:DATE_FROM, to:DATE_TO }, generated:new Date().toISOString(), employees:data }, null, 2)], { type:'application/json' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = `attendance_${RANGE_FILE_LABEL}.json`; a.click(); URL.revokeObjectURL(a.href);
    xlToast('📥 JSON downloaded', 'success');
}

/* ═══ FILTERS ═══ */
function applyFilter() {
    const p = new URLSearchParams();
    p.set('from', document.getElementById('fFrom').value);
    p.set('to', document.getElementById('fTo').value);
    const dept = document.getElementById('fDept')?.value;
    const loc = document.getElementById('fLoc')?.value;
    const st = document.getElementById('fStatus').value;
    const q = document.getElementById('fSearch').value;
    const sh = document.getElementById('fShowHidden').checked;
    const ha = document.getElementById('fHasAbsences')?.checked;
    const sort = document.getElementById('fSort')?.value;
    if (dept) p.set('dept', dept);
    if (loc) p.set('loc', loc);
    if (st) p.set('status', st);
    if (q) p.set('q', q);
    if (sh) p.set('show_hidden', '1');
    if (ha) p.set('has_absences', '1');
    if (sort) p.set('sort', sort);
    location.href = location.pathname + '?' + p.toString();
}
function reloadData() { if (dirtyCells.size && !confirm('Unsaved changes. Reload?')) return; location.reload(); }

/* ═══ FORMULA BAR ═══ */
function formulaKeydown(e) {
    if (e.key === 'Enter') {
        e.preventDefault(); if (!activeCell) return;
        if (activeCell.dataset.locked === '1') { xlToast('🔒 Locked', 'warn'); return; }
        const newVal = document.getElementById('formulaInput').value.trim().toUpperCase();
        const oldVal = getActualValue(activeCell);
        if (newVal !== oldVal) { activeCell.dataset.actual = newVal; activeCell.textContent = newVal; applyCellStyle(activeCell, newVal); recordChange(activeCell, oldVal, newVal); applyAutoSatSun(); updateRowSummary(activeCell.dataset.r); }
        document.getElementById('formulaInput').blur(); setActiveCell(activeCell);
    } else if (e.key === 'Escape') { updateFormulaBar(); document.getElementById('formulaInput').blur(); }
}

/* ═══ ZOOM ═══ */
function setZoom(v, btn) {
    document.querySelectorAll('.xl-zoom-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    document.querySelectorAll('#attGrid td.xl-cell, #attGrid th').forEach(el => {
        const base = el.classList.contains('text-cell') ? 12 : 11.5;
        el.style.fontSize = (v / 100 * base) + 'px';
    });
}

/* ═══ UNSAVED WARNING ═══ */
window.addEventListener('beforeunload', function(e) { if (dirtyCells.size > 0) { e.preventDefault(); e.returnValue = ''; } });

/* Modal backdrop close */
document.querySelectorAll('.xl-modal-overlay').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) m.classList.remove('show'); });
});
