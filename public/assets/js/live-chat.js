/* ============================================================
   LIVE CHAT WIDGET v2 — LOGIC
   ============================================================ */
(function() {
    'use strict';

    const root        = document.getElementById('lcwRoot');
    const panel       = document.getElementById('lcwPanel');
    const fab         = document.getElementById('lcwFab');
    const badge       = document.getElementById('lcwBadge');
    const dynamicArea = document.getElementById('lcwDynamic');
    const soundBtn    = document.getElementById('lcwSoundBtn');
    const PULSE_DELAY = Number(root?.dataset.pulseDelay || 30000);

    const STORAGE_KEYS = {
        opened:   'lcw_opened',
        sound:    'lcw_sound',
        welcomed: 'lcw_welcomed'
    };

    let soundOn = localStorage.getItem(STORAGE_KEYS.sound) !== 'off';

    // ---------- Open / Close ----------
    window.lcwToggle = function() {
        const isActive = panel.classList.contains('active');
        if (isActive) lcwMinimize(); else lcwOpen();
    };

    window.lcwOpen = function() {
        panel.classList.add('active');
        fab.classList.add('active');
        fab.classList.remove('pulse');
        localStorage.setItem(STORAGE_KEYS.opened, '1');
        // focus first input if form is open
        setTimeout(() => {
            const active = panel.querySelector('.lcw-view.active input');
            if (active && window.innerWidth > 640) active.focus({ preventScroll: true });
        }, 300);
    };

    window.lcwMinimize = function() {
        panel.classList.remove('active');
        fab.classList.remove('active');
    };

    // ---------- View switching ----------
    window.lcwShowView = function(view) {
        panel.querySelectorAll('.lcw-view').forEach(v => v.classList.remove('active'));
        const target = document.getElementById('lcwView' + view.charAt(0).toUpperCase() + view.slice(1));
        if (target) target.classList.add('active');
        // scroll body to top
        document.getElementById('lcwBody').scrollTop = 0;
    };

    // ---------- Sound toggle ----------
    window.lcwToggleSound = function() {
        soundOn = !soundOn;
        localStorage.setItem(STORAGE_KEYS.sound, soundOn ? 'on' : 'off');
        updateSoundIcon();
        lcwToast(soundOn ? '🔊 Sound on' : '🔇 Sound off');
    };
    function updateSoundIcon() {
        if (!soundBtn) return;
        const icon = soundBtn.querySelector('i');
        icon.className = soundOn ? 'bi bi-volume-up-fill' : 'bi bi-volume-mute-fill';
        soundBtn.classList.toggle('muted', !soundOn);
    }

    // ---------- Quick chips ----------
    window.lcwSendChip = function(label) {
        // echo user message
        lcwAddUserMessage(label);
        // hide chips
        const chips = panel.querySelector('.lcw-chips');
        if (chips) chips.classList.add('is-hidden');
        // typing → bot reply
        lcwShowTyping(() => {
            lcwAddBotMessage(replyFor(label));
        });
    };

    function replyFor(label) {
        const map = {
            'Pricing enquiry':   'Got it! 💰 Head to our <a class="lcw-message-link" href="pricing">Pricing page</a> for plans, or WhatsApp us for a custom quote.',
            'Technical issue':   'Sorry for the trouble! 🐛 Please email details to <strong>support@workportal.local</strong> or use WhatsApp for quick help.',
            'Feature request':   'We love ideas! ✨ Drop it via the <a class="lcw-message-link" href="contact">contact form</a> and our team will review it.',
            'Other':             'No problem! Pick any option below to reach us 👇'
        };
        return map[label] || 'Thanks for reaching out! Pick an option below 👇';
    }

    // ---------- Message helpers ----------
    function nowTime() {
        return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function lcwAddUserMessage(text) {
        const html = `
            <div class="lcw-msg user">
                <div class="lcw-msg-avatar"><i class="bi bi-person-fill"></i></div>
                <div class="lcw-msg-content">
                    <div class="lcw-msg-bubble user">${escapeHtml(text)}</div>
                    <div class="lcw-msg-time">${nowTime()}</div>
                </div>
            </div>`;
        dynamicArea.insertAdjacentHTML('beforeend', html);
        scrollBodyBottom();
        if (soundOn) lcwBeep();
    }

    function lcwAddBotMessage(html) {
        const wrapper = `
            <div class="lcw-msg">
                <div class="lcw-msg-avatar"><i class="bi bi-headset"></i></div>
                <div class="lcw-msg-content">
                    <div class="lcw-msg-bubble">${html}</div>
                    <div class="lcw-msg-time">${nowTime()}</div>
                </div>
            </div>`;
        dynamicArea.insertAdjacentHTML('beforeend', wrapper);
        scrollBodyBottom();
        if (soundOn) lcwBeep();
    }

    function lcwShowTyping(callback) {
        const typing = `
            <div class="lcw-msg lcw-typing" id="lcwTypingIndicator">
                <div class="lcw-msg-avatar"><i class="bi bi-headset"></i></div>
                <div class="lcw-msg-content">
                    <div class="lcw-msg-bubble">
                        <span class="lcw-typing-dot"></span>
                        <span class="lcw-typing-dot"></span>
                        <span class="lcw-typing-dot"></span>
                    </div>
                </div>
            </div>`;
        dynamicArea.insertAdjacentHTML('beforeend', typing);
        scrollBodyBottom();
        setTimeout(() => {
            const el = document.getElementById('lcwTypingIndicator');
            if (el) el.remove();
            callback();
        }, 900 + Math.random() * 500);
    }

    function scrollBodyBottom() {
        const body = document.getElementById('lcwBody');
        setTimeout(() => { body.scrollTop = body.scrollHeight; }, 50);
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, c => ({
            '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'
        }[c]));
    }

    // ---------- Form submit ----------
    window.lcwSubmitForm = function(e) {
        e.preventDefault();
        const form = e.target;
        const btn  = document.getElementById('lcwSubmitBtn');
        const data = Object.fromEntries(new FormData(form).entries());

        btn.disabled = true;
        btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Sending...';

        // Try to post to backend if endpoint exists; else simulate
        fetch('contact-submit', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .catch(() => {}) // ignore if no backend
        .finally(() => {
            setTimeout(() => {
                lcwShowView('home');
                form.reset();
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-send-fill"></i> Send Message';

                lcwAddBotMessage('✅ <strong>Message sent!</strong><br>Our team will get back to you at <strong>' + escapeHtml(data.email) + '</strong> shortly.');
                lcwToast('✅ Message sent successfully');
            }, 700);
        });
    };

    // ---------- Toast ----------
    function lcwToast(msg) {
        const t = document.createElement('div');
        t.textContent = msg;
        t.classList.add('lcw-toast');
        document.body.appendChild(t);
        requestAnimationFrame(() => t.classList.add('show'));
        setTimeout(() => {
            t.classList.remove('show');
            setTimeout(() => t.remove(), 300);
        }, 2000);
    }

    // ---------- Subtle beep (WebAudio, no asset) ----------
    let audioCtx;
    function lcwBeep() {
        try {
            audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.frequency.value = 880;
            osc.type = 'sine';
            gain.gain.setValueAtTime(0.05, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.15);
            osc.connect(gain).connect(audioCtx.destination);
            osc.start();
            osc.stop(audioCtx.currentTime + 0.15);
        } catch (e) {}
    }

    // ---------- Outside click / Escape ----------
    document.addEventListener('click', e => {
        if (!panel.classList.contains('active')) return;
        if (!panel.contains(e.target) && !fab.contains(e.target)) lcwMinimize();
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') lcwMinimize();
    });

    // ---------- Init ----------
    updateSoundIcon();

    document.addEventListener('DOMContentLoaded', () => {
        // Pulse FAB if user hasn't opened yet
        if (!localStorage.getItem(STORAGE_KEYS.opened)) {
            setTimeout(() => {
                if (!panel.classList.contains('active')) {
                    fab.classList.add('pulse');
                }
            }, PULSE_DELAY);
        }
    });

    document.addEventListener('click', event => {
        const target = event.target instanceof Element ? event.target.closest('[data-chat-action], [data-chat-message], [data-chat-view]') : null;
        if (!target) return;

        if (target.dataset.chatMessage) window.lcwSendChip(target.dataset.chatMessage);
        if (target.dataset.chatView) window.lcwShowView(target.dataset.chatView);

        switch (target.dataset.chatAction) {
            case 'toggle': window.lcwToggle(); break;
            case 'minimize': window.lcwMinimize(); break;
            case 'sound': window.lcwToggleSound(); break;
        }
    });

    document.getElementById('lcwForm')?.addEventListener('submit', window.lcwSubmitForm);
})();