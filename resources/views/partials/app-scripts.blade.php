{{--
  Shared behaviour for both themes: chaseup shift reminders, staff pay-date
  reminders, 24-hour time normalising (V6-P1) and the Paid On autofill (V6-P4).

  Extracted from layouts/default.blade.php so the classic shell and the V9
  shell run exactly the same code. Edit here, both get it.
--}}
    @auth
    {{-- Chaseup shift reminders: client-side poller + toasts (no cron, UK time). --}}
    <div id="shiftReminderToasts" class="fixed top-4 right-4 z-[9999] flex w-80 max-w-[90vw] flex-col gap-2"></div>
    <script>
    (function () {
        const ENDPOINT = "{{ route('chaseup.reminders') }}";
        const TIERS = [120, 90, 60];   // minutes before shift start
        const CATCH = 30;              // catch window (min) per tier
        const POLL_MS = 60000;
        const STORE_KEY = 'gms_shift_reminders_shown';

        function loadShown() {
            try { return new Set(JSON.parse(localStorage.getItem(STORE_KEY) || '[]')); }
            catch (e) { return new Set(); }
        }
        function saveShown(set) {
            try { localStorage.setItem(STORE_KEY, JSON.stringify([].concat([...set]).slice(-500))); } catch (e) {}
        }

        function showToast(r, tier) {
            const wrap = document.getElementById('shiftReminderToasts');
            if (!wrap) return;
            const label = tier === 60 ? '1 hour' : (tier === 90 ? '1.5 hours' : '2 hours');
            const el = document.createElement('div');
            el.className = 'rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-gray-800 shadow-lg';
            let html = '<div class="flex items-start justify-between gap-2"><div>';
            html += '<div class="font-semibold text-amber-800">Shift in ~' + label + '</div>';
            html += '<div class="mt-0.5 font-medium">' + (r.guard_name || 'Guard') + '</div>';
            if (r.label)    html += '<div class="text-xs text-gray-600">' + r.label + '</div>';
            if (r.location) html += '<div class="text-xs text-gray-600">' + r.location + '</div>';
            html += '<div class="mt-0.5 text-xs text-gray-600">Starts ' + r.start_time + ' &middot; ' + r.date + '</div>';
            html += '</div><button type="button" class="text-lg leading-none text-gray-400 hover:text-gray-700">&times;</button></div>';
            el.innerHTML = html;
            el.querySelector('button').addEventListener('click', function () { el.remove(); });
            wrap.appendChild(el);
            setTimeout(function () { el.remove(); }, 60000);
        }

        async function poll() {
            let data;
            try {
                const res = await fetch(ENDPOINT, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) return;
                data = await res.json();
            } catch (e) { return; }

            const shown = loadShown();
            const now = Date.now();

            (data.reminders || []).forEach(function (r) {
                const start = new Date(r.starts_at).getTime();
                if (isNaN(start)) return;
                const mins = (start - now) / 60000;
                if (mins < 0) return;

                for (let i = 0; i < TIERS.length; i++) {
                    const T = TIERS[i];
                    if (mins <= T && mins > (T - CATCH)) {
                        const id = r.key + '|' + T;
                        if (!shown.has(id)) { showToast(r, T); shown.add(id); }
                        break; // most urgent applicable tier only
                    }
                }
            });

            saveShown(shown);
        }

        document.addEventListener('DOMContentLoaded', function () {
            poll();
            setInterval(poll, POLL_MS);
        });
    })();
    </script>

    {{-- V3-P5: staff pay-date reminders. Same architecture as the shift
         poller above (client-side, no cron), with its own endpoint and its
         own localStorage key so the two never collide. Fires the day
         before; the server stops feeding an event once every guard on it
         is marked paid. --}}
    <script>
    (function () {
        const ENDPOINT  = "{{ route('chaseup.payDateReminders') }}";
        const POLL_MS   = 300000;   // 5 min — this is a date-level signal, not minute-level
        const STORE_KEY = 'gms_paydate_reminders_shown';

        function loadShown() {
            try { return new Set(JSON.parse(localStorage.getItem(STORE_KEY) || '[]')); }
            catch (e) { return new Set(); }
        }
        function saveShown(set) {
            try { localStorage.setItem(STORE_KEY, JSON.stringify([].concat([...set]).slice(-200))); } catch (e) {}
        }

        function showToast(r) {
            const wrap = document.getElementById('shiftReminderToasts');
            if (!wrap) return;
            const el = document.createElement('div');
            el.className = 'rounded-lg border border-blue-300 bg-blue-50 p-3 text-sm text-gray-800 shadow-lg';
            let html = '<div class="flex items-start justify-between gap-2"><div>';
            html += '<div class="font-semibold text-blue-800">Staff pay due tomorrow</div>';
            html += '<div class="mt-0.5 font-medium">' + (r.event_name || 'Event') + '</div>';
            html += '<div class="mt-0.5 text-xs text-gray-600">' + r.guards_due + ' of ' + r.guards_total + ' guards still unpaid</div>';
            html += '<div class="text-xs text-gray-600">Pay date ' + r.pay_date + '</div>';
            if (r.url) html += '<a href="' + r.url + '" class="mt-1 inline-block text-xs font-semibold text-blue-700 underline">Open pay sheet</a>';
            html += '</div><button type="button" class="text-lg leading-none text-gray-400 hover:text-gray-700">&times;</button></div>';
            el.innerHTML = html;
            el.querySelector('button').addEventListener('click', function () { el.remove(); });
            wrap.appendChild(el);
            setTimeout(function () { el.remove(); }, 120000);
        }

        async function pollPayDates() {
            let data;
            try {
                const res = await fetch(ENDPOINT, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) return;
                data = await res.json();
            } catch (e) { return; }

            const shown = loadShown();
            (data.reminders || []).forEach(function (r) {
                if (!r.key || shown.has(r.key)) return;
                showToast(r);
                shown.add(r.key);
            });
            saveShown(shown);
        }

        document.addEventListener('DOMContentLoaded', function () {
            pollPayDates();
            setInterval(pollPayDates, POLL_MS);
        });
    })();
    </script>
    @endauth

    {{-- V6-P1: 24-hour time entry. Every time box is a text input with
         data-time24; values are normalised to HH:MM on leaving the box
         ("730" -> 07:30, "19" -> 19:00, "7:30pm" -> 19:30). The list below
         gives 5-minute suggestions; any exact minute can still be typed. --}}
    <datalist id="gms-times24">
        @for ($h = 0; $h < 24; $h++)
            @for ($m = 0; $m < 60; $m += 5)
                <option value="{{ sprintf('%02d:%02d', $h, $m) }}"></option>
            @endfor
        @endfor
    </datalist>
    <script>
    (function () {
        function normTime(raw) {
            var s = String(raw == null ? '' : raw).trim().toLowerCase();
            if (s === '') return '';
            var ampm = null;
            var mm = s.match(/^(.*?)\s*(am|pm|a|p)$/);
            if (mm) { s = mm[1].trim(); ampm = mm[2].charAt(0); }
            var h, m;
            var sep = s.match(/^(\d{1,2})\s*[:.\s]\s*(\d{1,2})(?::\d{2})?$/);
            if (sep) {
                h = parseInt(sep[1], 10); m = parseInt(sep[2], 10);
                if (sep[2].length === 1) m = m * 10;
            } else if (/^\d{1,4}$/.test(s)) {
                if (s.length <= 2) { h = parseInt(s, 10); m = 0; }
                else if (s.length === 3) { h = parseInt(s.charAt(0), 10); m = parseInt(s.slice(1), 10); }
                else { h = parseInt(s.slice(0, 2), 10); m = parseInt(s.slice(2), 10); }
            } else {
                return null;
            }
            if (ampm) {
                if (h < 1 || h > 12) return null;
                if (ampm === 'a' && h === 12) h = 0;
                if (ampm === 'p' && h !== 12) h += 12;
            }
            if (isNaN(h) || isNaN(m) || h > 23 || m > 59) return null;
            return (h < 10 ? '0' : '') + h + ':' + (m < 10 ? '0' : '') + m;
        }
        window.gmsNormTime = normTime;

        function apply(el) {
            var n = normTime(el.value);
            if (n === null) {
                el.classList.add('border-red-500', 'bg-red-50');
                el.title = 'Use 24-hour time, e.g. 07:30 or 19:00';
                return false;
            }
            el.classList.remove('border-red-500', 'bg-red-50');
            el.removeAttribute('title');
            if (n !== el.value) {
                el.value = n;
                el.dispatchEvent(new Event('input', { bubbles: true }));
            }
            return true;
        }

        // 'blur' in the capture phase reaches this document listener BEFORE the
        // box's own @blur handler (e.g. the chaseup auto-save), so that handler
        // always reads the normalised HH:MM. ('focusout' would fire too late.)
        document.addEventListener('blur', function (e) {
            if (e.target && e.target.matches && e.target.matches('input[data-time24]')) apply(e.target);
        }, true);

        document.addEventListener('submit', function (e) {
            var bad = false;
            e.target.querySelectorAll('input[data-time24]').forEach(function (el) {
                if (!el.disabled && !apply(el)) bad = true;
            });
            if (bad) {
                e.preventDefault();
                e.stopImmediatePropagation();
                alert('Please enter times in 24-hour format, e.g. 07:30 or 19:00.');
            }
        }, true);
    })();

    // V6-P4: Paid On boxes (data-autofill-today). Clicking an EMPTY box fills
    // today's date (UK date) — still editable; clearing it leaves it blank.
    // Mouse/touch only, never on Tab, so tabbing through a row cannot record
    // a payment by accident. A newly set date shows the "marks paid" warning.
    (function () {
        function ukToday() {
            try {
                return new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/London', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date());
            } catch (e) {
                var d = new Date();
                return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
            }
        }

        function warn(el) {
            var box = el.parentElement ? el.parentElement.querySelector('[data-paid-warning]') : null;
            if (box) box.style.display = (el.value && el.value !== el.defaultValue) ? '' : 'none';
        }

        document.addEventListener('click', function (e) {
            var el = e.target;
            if (!el || !el.matches || !el.matches('input[data-autofill-today]') || el.disabled || el.readOnly) return;
            if (!el.value) {
                el.value = ukToday();
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }
            warn(el);
        }, true);

        ['input', 'change'].forEach(function (type) {
            document.addEventListener(type, function (e) {
                if (e.target && e.target.matches && e.target.matches('input[data-autofill-today]')) warn(e.target);
            }, true);
        });
    })();
    </script>

