
        function applyPreset(p) {
            const form = document.getElementById('colorsForm');
            const set = (name, val) => {
                const el = form.querySelector(`input[name="settings[${name}]"], select[name="settings[${name}]"]`);
                if (!el) return;
                el.value = val;
                // sync color picker + text
                if (el.type === 'text' && el.previousElementSibling?.type === 'color') {
                    el.previousElementSibling.value = val;
                }
                if (el.type === 'color' && el.nextElementSibling?.type === 'text') {
                    el.nextElementSibling.value = val;
                }
            };
            set('header_bg', p.bg);
            set('header_text', p.text);
            set('header_accent', p.accent);
            set('header_gradient_from', p.from);
            set('header_gradient_to', p.to);
            shToast('✨ ' + p.label + ' preset applied — click Save');
        }
        