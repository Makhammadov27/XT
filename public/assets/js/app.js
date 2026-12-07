(function () {
    'use strict';

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

    function setupNav() {
        const toggle = $('.nav-toggle');
        const nav = $('#site-nav');
        if (!toggle || !nav) return;

        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(open));
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && nav.classList.contains('is-open')) {
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
                toggle.focus();
            }
        });
    }

    function setupAlerts() {
        $$('.alert__close').forEach((btn) => {
            btn.hidden = false;
            btn.addEventListener('click', () => btn.closest('.alert').remove());
        });
    }

    const messages = {
        valueMissing: 'Bu maydonni to‘ldiring.',
        typeMismatch: 'Qiymat formati noto‘g‘ri.',
        tooShort: (el) => `Kamida ${el.minLength} ta belgi kiriting.`,
        tooLong: (el) => `${el.maxLength} ta belgidan oshmasin.`,
        rangeUnderflow: (el) => `Qiymat ${el.min} dan kam bo‘lmasin.`,
        rangeOverflow: (el) => `Qiymat ${el.max} dan oshmasin.`,
        patternMismatch: 'Qiymat talab qilingan ko‘rinishda emas.',
        badInput: 'Son kiriting.',
    };

    function fieldOf(el) {
        return el.closest('.field') || el.parentElement;
    }

    function showError(el, text) {
        const field = fieldOf(el);
        let box = field.querySelector('.field__error');
        if (!box) {
            box = document.createElement('p');
            box.className = 'field__error';
            box.id = (el.id || el.name) + '-error';
            el.insertAdjacentElement('afterend', box);
        }
        box.textContent = text;
        el.setAttribute('aria-invalid', 'true');
        el.setAttribute('aria-describedby', box.id);
        field.classList.add('field--invalid');
    }

    function clearError(el) {
        const field = fieldOf(el);
        const box = field.querySelector('.field__error');
        if (box) box.remove();
        el.removeAttribute('aria-invalid');
        field.classList.remove('field--invalid');
    }

    function checkFileSize(el) {
        if (!el.dataset.maxSizes || !el.files || !el.files[0]) return '';
        const file = el.files[0];
        const ext = file.name.split('.').pop().toLowerCase();
        const rules = Object.values(JSON.parse(el.dataset.maxSizes));
        const rule = rules.find((r) => r.ext.includes(ext));
        if (!rule) return 'Bu turdagi faylni yuklab bo‘lmaydi.';
        if (file.size > rule.max) {
            return `Fayl juda katta: ${(file.size / 1048576).toFixed(1)} MB. Ruxsat: ${(rule.max / 1048576).toFixed(0)} MB.`;
        }
        return '';
    }

    function validateField(el, form) {
        if (el.disabled || el.type === 'hidden' || el.type === 'submit') return true;
        const value = el.value.trim();

        if (el.value !== value && el.type !== 'password' && el.type !== 'file') {
            el.value = value;
        }

        let error = '';
        const v = el.validity;

        if (!v.valid) {
            const key = Object.keys(messages).find((k) => v[k]);
            if (key) {
                const custom = el.dataset['msg' + key.charAt(0).toUpperCase() + key.slice(1).replace('Mismatch', '')];
                const msg = messages[key];
                error = custom || (typeof msg === 'function' ? msg(el) : msg);
                if (key === 'typeMismatch' && el.type === 'email') error = 'Email manzilini to‘g‘ri yozing, masalan: ism@mail.uz';
            }
        }

        if (!error && el.value !== '' && el.minLength > 0 && el.value.length < el.minLength) {
            error = messages.tooShort(el);
        }

        if (!error && el.dataset.match) {
            const other = form.querySelector('#' + el.dataset.match);
            if (other && other.value !== el.value) error = 'Parollar mos kelmadi.';
        }

        if (!error && el.dataset.requires && value !== '') {
            const other = form.querySelector('#' + el.dataset.requires);
            if (other && other.value.trim() === '') error = el.dataset.msgRequires || 'Bog‘liq maydonni ham to‘ldiring.';
        }

        if (!error && el.dataset.requiredWith && value === '') {
            const other = form.querySelector('#' + el.dataset.requiredWith);
            if (other && other.value !== '') error = 'Bu maydonni ham to‘ldiring.';
        }

        if (!error && el.type === 'file') {
            error = checkFileSize(el);
        }

        if (error) {
            showError(el, error);
            return false;
        }
        clearError(el);
        return true;
    }

    function setupValidation() {
        $$('form[data-validate]').forEach((form) => {
            const fields = $$('input, select, textarea', form);

            form.addEventListener('submit', (e) => {
                let firstBad = null;
                fields.forEach((el) => {
                    if (!validateField(el, form) && !firstBad) firstBad = el;
                });
                if (firstBad) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    firstBad.focus();
                }
            });

            fields.forEach((el) => {
                el.addEventListener('blur', () => {
                    if (el.value !== '' || el.getAttribute('aria-invalid')) validateField(el, form);
                });
                el.addEventListener('change', () => {
                    if (el.type === 'file' || el.getAttribute('aria-invalid')) validateField(el, form);
                });
            });
        });
    }

    function setupCounters() {
        $$('[data-counter][maxlength]').forEach((el) => {
            const out = document.createElement('p');
            out.className = 'field__counter';
            out.setAttribute('aria-live', 'polite');
            el.insertAdjacentElement('afterend', out);
            const update = () => {
                const left = el.maxLength - el.value.length;
                out.textContent = `${el.value.length} / ${el.maxLength}`;
                out.classList.toggle('field__counter--over', left < 10);
            };
            el.addEventListener('input', update);
            update();
        });
    }

    function setupConfirm() {
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
                e.preventDefault();
                return;
            }
            if (form.method.toLowerCase() === 'post') {
                if (form.dataset.sent) {
                    e.preventDefault();
                    return;
                }
                form.dataset.sent = '1';
                setTimeout(() => delete form.dataset.sent, 4000);
            }
        });
    }

    function setupAutosubmit() {
        $$('form[data-autosubmit]').forEach((form) => {
            $$('select, input[type="checkbox"]', form).forEach((el) => {
                el.addEventListener('change', () => {
                    const page = form.querySelector('input[name="page"]');
                    if (page) page.remove();
                    form.requestSubmit ? form.requestSubmit() : form.submit();
                });
            });
        });
    }

    function setupLiveFilter() {
        $$('[data-live-filter]').forEach((input) => {
            const target = $(input.dataset.liveFilter);
            if (!target) return;
            const empty = document.getElementById(target.id + '-empty');
            const items = $$('[data-filter-text]', target);

            input.addEventListener('input', () => {
                const words = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
                let shown = 0;
                items.forEach((item) => {
                    const text = item.dataset.filterText;
                    const match = words.every((w) => text.includes(w));
                    item.hidden = !match;
                    if (match) shown++;
                });
                if (empty) empty.hidden = shown > 0;
            });
        });
    }

    function setupSuggest() {
        const input = $('[data-suggest]');
        if (!input || !window.fetch) return;
        const list = input.parentElement.querySelector('.suggest__list');
        let timer = null;
        let active = -1;
        let items = [];
        let controller = null;

        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');

        const close = () => {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            active = -1;
        };

        const highlight = () => {
            $$('li', list).forEach((li, i) => li.setAttribute('aria-selected', String(i === active)));
        };

        const render = () => {
            list.innerHTML = '';
            items.forEach((item, i) => {
                const li = document.createElement('li');
                li.setAttribute('role', 'option');
                const term = document.createElement('b');
                term.textContent = item.term;
                const tr = document.createElement('span');
                tr.textContent = item.translation;
                li.append(term, tr);
                li.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    window.location.href = input.dataset.target + '/' + item.id;
                });
                list.appendChild(li);
            });
            list.hidden = items.length === 0;
            input.setAttribute('aria-expanded', String(items.length > 0));
        };

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const q = input.value.trim();
            if (q.length < 2) {
                close();
                return;
            }
            timer = setTimeout(async () => {
                if (controller) controller.abort();
                controller = new AbortController();
                try {
                    const res = await fetch(input.dataset.suggest + '?q=' + encodeURIComponent(q), { signal: controller.signal });
                    const data = await res.json();
                    items = data.items || [];
                    active = -1;
                    render();
                } catch (err) {
                    if (err.name !== 'AbortError') close();
                }
            }, 220);
        });

        input.addEventListener('keydown', (e) => {
            if (list.hidden) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                active = Math.min(items.length - 1, active + 1);
                highlight();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                active = Math.max(-1, active - 1);
                highlight();
            } else if (e.key === 'Enter' && active >= 0) {
                e.preventDefault();
                window.location.href = input.dataset.target + '/' + items[active].id;
            } else if (e.key === 'Escape') {
                close();
            }
        });

        input.addEventListener('blur', () => setTimeout(close, 150));
    }

    function setupSpeech() {
        if (!('speechSynthesis' in window)) return;
        $$('[data-speak]').forEach((btn) => {
            btn.hidden = false;
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                window.speechSynthesis.cancel();
                const say = new SpeechSynthesisUtterance(btn.dataset.speak);
                say.lang = btn.dataset.lang || 'en-US';
                say.rate = 0.9;
                window.speechSynthesis.speak(say);
            });
        });
    }

    function setupFlip() {
        $$('[data-flip]').forEach((card) => {
            card.addEventListener('click', () => {
                card.setAttribute('aria-pressed', card.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
            });
        });
    }

    function nextInterval(reps, interval, ease, quality) {
        if (quality < 3) return 1;
        reps += 1;
        if (reps === 1) return 1;
        if (reps === 2) return 6;
        return Math.min(365, Math.round(Math.max(1, interval) * ease));
    }

    function intervalText(days) {
        if (days === 1) return 'ertaga';
        if (days < 30) return `${days} kun`;
        const months = Math.round(days / 30);
        return `~${months} oy`;
    }

    function setupStudyCard() {
        const card = $('[data-study-card]');
        if (!card) return;
        const back = $('[data-back]', card);
        const reveal = $('[data-reveal]', card);
        const form = $('[data-sm2]', card);

        if (form) {
            const reps = parseInt(form.dataset.reps, 10) || 0;
            const interval = parseInt(form.dataset.interval, 10) || 0;
            const ease = parseFloat(form.dataset.ease) || 2.5;
            $$('button[name="quality"]', form).forEach((btn) => {
                const days = nextInterval(reps, interval, ease, parseInt(btn.value, 10));
                $('[data-preview]', btn).textContent = intervalText(days);
            });
        }

        back.hidden = true;
        reveal.hidden = false;

        const show = () => {
            if (!back.hidden) return;
            back.hidden = false;
            reveal.hidden = true;
            const first = $('.grade__btn--q4', back);
            if (first) first.focus({ preventScroll: true });
        };

        reveal.addEventListener('click', show);
        reveal.focus();

        document.addEventListener('keydown', (e) => {
            if (e.target.matches('input, textarea, select')) return;
            if ((e.key === ' ' || e.key === 'Enter') && back.hidden) {
                e.preventDefault();
                show();
                return;
            }
            if (!back.hidden && /^[1-4]$/.test(e.key)) {
                const btn = $(`.grade__btn[data-key="${e.key}"]`, back);
                if (btn) {
                    btn.classList.add('is-pressed');
                    btn.click();
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        setupNav();
        setupAlerts();
        setupValidation();
        setupCounters();
        setupConfirm();
        setupAutosubmit();
        setupLiveFilter();
        setupSuggest();
        setupSpeech();
        setupFlip();
        setupStudyCard();
    });
})();
