{{-- Global Custom Minimalist Indonesian Calendar Picker (Enhances input[type=date|month|datetime-local]) --}}
<style>
    .mas-cal-native-hidden {
        position: absolute !important;
        width: 1px !important;
        height: 1px !important;
        padding: 0 !important;
        margin: 0 !important;
        overflow: hidden !important;
        clip: rect(0, 0, 0, 0) !important;
        white-space: nowrap !important;
        border: 0 !important;
        opacity: 0 !important;
        pointer-events: none !important;
    }

    .mas-cal-wrap {
        position: relative;
        width: 100%;
    }

    .mas-cal-trigger {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        width: 100%;
        text-align: left;
        cursor: pointer;
        user-select: none;
        line-height: 1.4;
    }

    .mas-cal-trigger:disabled,
    .mas-cal-trigger[aria-disabled="true"] {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .mas-cal-trigger-main {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        min-width: 0;
        flex: 1;
    }

    .mas-cal-trigger-icon {
        flex-shrink: 0;
        width: 15px;
        height: 15px;
        color: #64748b;
        transition: color 0.15s ease;
    }

    .mas-cal-trigger:hover .mas-cal-trigger-icon,
    .mas-cal-trigger[aria-expanded="true"] .mas-cal-trigger-icon {
        color: #0055ff;
    }

    html.dark .mas-cal-trigger-icon {
        color: #94a3b8;
    }

    html.dark .mas-cal-trigger:hover .mas-cal-trigger-icon,
    html.dark .mas-cal-trigger[aria-expanded="true"] .mas-cal-trigger-icon {
        color: #60a5fa;
    }

    .mas-cal-trigger-text {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-variant-numeric: tabular-nums;
    }

    .mas-cal-trigger-text.is-placeholder {
        color: #94a3b8;
        font-weight: 400;
    }

    html.dark .mas-cal-trigger-text.is-placeholder {
        color: #64748b;
    }

    .mas-cal-clear-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 18px;
        height: 18px;
        border-radius: 9999px;
        flex-shrink: 0;
        color: #94a3b8;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .mas-cal-clear-btn:hover {
        background-color: rgba(148, 163, 184, 0.18);
        color: #ef4444;
    }

    /* Floating Popover */
    .mas-cal-popover {
        position: fixed;
        z-index: 99999;
        width: 292px;
        max-width: calc(100vw - 16px);
        background-color: #ffffff;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 14px;
        box-shadow: 0 18px 40px -12px rgba(15, 23, 42, 0.16), 0 4px 12px -4px rgba(15, 23, 42, 0.06);
        font-family: 'Outfit', system-ui, -apple-system, sans-serif;
        opacity: 0;
        transform: translateY(-4px) scale(0.985);
        transition: opacity 0.14s ease, transform 0.14s ease;
    }

    .mas-cal-popover.is-open {
        opacity: 1;
        transform: translateY(0) scale(1);
    }

    html.dark .mas-cal-popover {
        background-color: #0f172a;
        color: #f1f5f9;
        border-color: #1e293b;
        box-shadow: 0 22px 46px -12px rgba(2, 6, 23, 0.72), 0 0 0 1px rgba(255, 255, 255, 0.03);
    }

    .mas-cal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 10px;
    }

    .mas-cal-nav-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 9px;
        border: 1px solid transparent;
        background: transparent;
        color: #475569;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .mas-cal-nav-btn:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }

    html.dark .mas-cal-nav-btn {
        color: #94a3b8;
    }

    html.dark .mas-cal-nav-btn:hover {
        background-color: #1e293b;
        color: #f8fafc;
    }

    .mas-cal-title-group {
        display: flex;
        align-items: center;
        gap: 2px;
    }

    .mas-cal-title-btn {
        padding: 4px 8px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 600;
        color: #0f172a;
        background: transparent;
        border: none;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease;
    }

    .mas-cal-title-btn:hover {
        background-color: #f1f5f9;
        color: #0055ff;
    }

    html.dark .mas-cal-title-btn {
        color: #f1f5f9;
    }

    html.dark .mas-cal-title-btn:hover {
        background-color: #1e293b;
        color: #60a5fa;
    }

    .mas-cal-weekdays {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 2px;
        margin-bottom: 4px;
    }

    .mas-cal-weekday {
        text-align: center;
        font-size: 10.5px;
        font-weight: 600;
        letter-spacing: 0.03em;
        color: #94a3b8;
        padding: 4px 0;
        text-transform: uppercase;
    }

    .mas-cal-weekday.is-sunday {
        color: #f43f5e;
        opacity: 0.8;
    }

    .mas-cal-days {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 2px;
    }

    .mas-cal-day {
        position: relative;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        font-size: 12.5px;
        font-weight: 500;
        font-variant-numeric: tabular-nums;
        border: 1px solid transparent;
        background: transparent;
        color: #1e293b;
        cursor: pointer;
        transition: background-color 0.12s ease, color 0.12s ease, border-color 0.12s ease;
    }

    html.dark .mas-cal-day {
        color: #e2e8f0;
    }

    .mas-cal-day.is-outside {
        color: #cbd5e1;
    }

    html.dark .mas-cal-day.is-outside {
        color: #475569;
    }

    .mas-cal-day.is-sunday:not(.is-selected):not(.is-outside):not(:disabled) {
        color: #e11d48;
    }

    html.dark .mas-cal-day.is-sunday:not(.is-selected):not(.is-outside):not(:disabled) {
        color: #fb7185;
    }

    .mas-cal-day:not(:disabled):not(.is-selected):hover {
        background-color: #f1f5f9;
    }

    html.dark .mas-cal-day:not(:disabled):not(.is-selected):hover {
        background-color: #1e293b;
    }

    .mas-cal-day.is-today:not(.is-selected) {
        border-color: rgba(0, 85, 255, 0.4);
        color: #0055ff;
        font-weight: 700;
    }

    html.dark .mas-cal-day.is-today:not(.is-selected) {
        border-color: rgba(96, 165, 250, 0.45);
        color: #60a5fa;
    }

    .mas-cal-day.is-selected {
        background-color: #0055ff !important;
        color: #ffffff !important;
        font-weight: 600;
        box-shadow: 0 3px 10px rgba(0, 85, 255, 0.28);
    }

    .mas-cal-day:disabled {
        opacity: 0.28;
        cursor: not-allowed;
    }

    /* Month & Year Grid */
    .mas-cal-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 6px;
        padding: 4px 0;
    }

    .mas-cal-cell-btn {
        height: 38px;
        border-radius: 10px;
        font-size: 12.5px;
        font-weight: 500;
        font-variant-numeric: tabular-nums;
        border: 1px solid transparent;
        background: transparent;
        color: #334155;
        cursor: pointer;
        transition: background-color 0.12s ease, color 0.12s ease;
    }

    html.dark .mas-cal-cell-btn {
        color: #cbd5e1;
    }

    .mas-cal-cell-btn:not(:disabled):not(.is-selected):hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }

    html.dark .mas-cal-cell-btn:not(:disabled):not(.is-selected):hover {
        background-color: #1e293b;
        color: #ffffff;
    }

    .mas-cal-cell-btn.is-current:not(.is-selected) {
        border-color: rgba(0, 85, 255, 0.35);
        color: #0055ff;
        font-weight: 600;
    }

    .mas-cal-cell-btn.is-selected {
        background-color: #0055ff;
        color: #ffffff;
        font-weight: 600;
        box-shadow: 0 3px 10px rgba(0, 85, 255, 0.25);
    }

    .mas-cal-cell-btn:disabled {
        opacity: 0.3;
        cursor: not-allowed;
    }

    /* Time Picker for datetime-local */
    .mas-cal-time-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid #f1f5f9;
    }

    html.dark .mas-cal-time-row {
        border-top-color: #1e293b;
    }

    .mas-cal-time-label {
        font-size: 11.5px;
        font-weight: 600;
        color: #64748b;
    }

    html.dark .mas-cal-time-label {
        color: #94a3b8;
    }

    .mas-cal-time-inputs {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .mas-cal-time-select {
        padding: 4px 6px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        color: #0f172a;
        font-size: 12.5px;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        cursor: pointer;
    }

    html.dark .mas-cal-time-select {
        border-color: #334155;
        background-color: #1e293b;
        color: #f1f5f9;
    }

    /* Footer */
    .mas-cal-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid #f1f5f9;
    }

    html.dark .mas-cal-foot {
        border-top-color: #1e293b;
    }

    .mas-cal-foot-btn {
        font-size: 12px;
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 7px;
        border: none;
        background: transparent;
        cursor: pointer;
        transition: background-color 0.12s ease, color 0.12s ease;
    }

    .mas-cal-foot-btn.is-primary {
        color: #0055ff;
    }

    .mas-cal-foot-btn.is-primary:hover:not(:disabled) {
        background-color: rgba(0, 85, 255, 0.08);
    }

    html.dark .mas-cal-foot-btn.is-primary {
        color: #60a5fa;
    }

    .mas-cal-foot-btn.is-muted {
        color: #64748b;
    }

    .mas-cal-foot-btn.is-muted:hover {
        background-color: #f1f5f9;
        color: #0f172a;
    }

    html.dark .mas-cal-foot-btn.is-muted {
        color: #94a3b8;
    }

    html.dark .mas-cal-foot-btn.is-muted:hover {
        background-color: #1e293b;
        color: #f1f5f9;
    }

    .mas-cal-foot-btn:disabled {
        opacity: 0.35;
        cursor: not-allowed;
    }

    .mas-cal-foot-confirm {
        font-size: 12px;
        font-weight: 600;
        padding: 5px 12px;
        border-radius: 8px;
        border: none;
        background-color: #0055ff;
        color: #ffffff;
        cursor: pointer;
        transition: background-color 0.12s ease;
    }

    .mas-cal-foot-confirm:hover {
        background-color: #0040d6;
    }
</style>

<script>
(function() {
    if (window.MasPklCalendar) return;

    const BULAN_PENUH = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    const BULAN_SINGKAT = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    const HARI_SINGKAT = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

    const CALENDAR_SVG = `<svg class="mas-cal-trigger-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>`;
    const CLEAR_SVG = `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>`;
    const PREV_SVG = `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>`;
    const NEXT_SVG = `<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>`;

    const pad = (n) => String(n).padStart(2, '0');

    function parseIsoDate(str) {
        if (!str) return null;
        const m = String(str).match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (!m) return null;
        return { year: +m[1], month: +m[2] - 1, day: +m[3] };
    }

    function parseIsoMonth(str) {
        if (!str) return null;
        const m = String(str).match(/^(\d{4})-(\d{2})/);
        if (!m) return null;
        return { year: +m[1], month: +m[2] - 1 };
    }

    function parseIsoDateTime(str) {
        if (!str) return null;
        const m = String(str).match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/);
        if (!m) return null;
        return {
            year: +m[1],
            month: +m[2] - 1,
            day: +m[3],
            hour: m[4] !== undefined ? +m[4] : 23,
            minute: m[5] !== undefined ? +m[5] : 59,
        };
    }

    function toIsoDate(y, m, d) {
        return `${y}-${pad(m + 1)}-${pad(d)}`;
    }

    function toIsoMonth(y, m) {
        return `${y}-${pad(m + 1)}`;
    }

    function formatDisplay(type, val) {
        if (!val) {
            if (type === 'month') return 'Pilih bulan...';
            if (type === 'datetime-local') return 'Pilih tanggal & waktu...';
            return 'Pilih tanggal...';
        }
        if (type === 'month') {
            const p = parseIsoMonth(val);
            return p ? `${BULAN_PENUH[p.month]} ${p.year}` : val;
        }
        if (type === 'datetime-local') {
            const p = parseIsoDateTime(val);
            return p ? `${p.day} ${BULAN_SINGKAT[p.month]} ${p.year}, ${pad(p.hour)}:${pad(p.minute)} WIB` : val;
        }
        const p = parseIsoDate(val);
        return p ? `${p.day} ${BULAN_SINGKAT[p.month]} ${p.year}` : val;
    }

    function isDateDisabled(iso, minAttr, maxAttr) {
        if (minAttr) {
            const minDate = minAttr.slice(0, 10);
            if (iso < minDate) return true;
        }
        if (maxAttr) {
            const maxDate = maxAttr.slice(0, 10);
            if (iso > maxDate) return true;
        }
        return false;
    }

    function isMonthDisabled(ym, minAttr, maxAttr) {
        if (minAttr) {
            const minYm = minAttr.slice(0, 7);
            if (ym < minYm) return true;
        }
        if (maxAttr) {
            const maxYm = maxAttr.slice(0, 7);
            if (ym > maxYm) return true;
        }
        return false;
    }

    let activePopover = null;
    let activeController = null;

    function closePopover() {
        if (activePopover) {
            activePopover.remove();
            activePopover = null;
        }
        if (activeController && activeController.trigger) {
            activeController.trigger.setAttribute('aria-expanded', 'false');
        }
        activeController = null;
    }

    function positionPopover(popover, trigger) {
        const rect = trigger.getBoundingClientRect();
        const popW = popover.offsetWidth || 292;
        const popH = popover.offsetHeight || 320;
        const gap = 6;
        const margin = 8;

        let top = rect.bottom + gap;
        if (top + popH > window.innerHeight - margin && rect.top - gap - popH >= margin) {
            top = rect.top - gap - popH;
        } else if (top + popH > window.innerHeight - margin) {
            top = Math.max(margin, window.innerHeight - popH - margin);
        }

        let left = rect.left;
        if (left + popW > window.innerWidth - margin) {
            left = Math.max(margin, rect.right - popW);
        }
        if (left < margin) left = margin;

        popover.style.top = `${Math.round(top)}px`;
        popover.style.left = `${Math.round(left)}px`;
    }

    function openPopoverFor(ctrl) {
        if (activeController === ctrl && activePopover) {
            closePopover();
            return;
        }
        closePopover();

        const { input, type, trigger } = ctrl;
        if (input.disabled || input.readOnly) return;

        const now = new Date();
        const todayIso = toIsoDate(now.getFullYear(), now.getMonth(), now.getDate());
        const todayYm = toIsoMonth(now.getFullYear(), now.getMonth());

        let state = {
            mode: type === 'month' ? 'months' : 'days',
            viewYear: now.getFullYear(),
            viewMonth: now.getMonth(),
            yearStart: Math.floor(now.getFullYear() / 12) * 12,
            selectedDate: null,
            selectedHour: 23,
            selectedMinute: 59,
        };

        if (type === 'month') {
            const p = parseIsoMonth(input.value);
            if (p) {
                state.viewYear = p.year;
                state.viewMonth = p.month;
            }
        } else if (type === 'datetime-local') {
            const p = parseIsoDateTime(input.value);
            if (p) {
                state.viewYear = p.year;
                state.viewMonth = p.month;
                state.selectedDate = toIsoDate(p.year, p.month, p.day);
                state.selectedHour = p.hour;
                state.selectedMinute = p.minute;
            }
        } else {
            const p = parseIsoDate(input.value);
            if (p) {
                state.viewYear = p.year;
                state.viewMonth = p.month;
                state.selectedDate = toIsoDate(p.year, p.month, p.day);
            } else if (input.max && input.max.slice(0, 10) < todayIso) {
                const pm = parseIsoDate(input.max);
                if (pm) {
                    state.viewYear = pm.year;
                    state.viewMonth = pm.month;
                }
            }
        }
        state.yearStart = Math.floor(state.viewYear / 12) * 12;

        const popover = document.createElement('div');
        popover.className = 'mas-cal-popover';
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-label', 'Pilih Tanggal');

        function commitValue(newVal, shouldClose = true) {
            const prev = input.value;
            input.value = newVal;
            ctrl.syncDisplay();
            if (shouldClose) closePopover();
            if (prev !== newVal) {
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function render() {
            popover.innerHTML = '';

            // Header
            const head = document.createElement('div');
            head.className = 'mas-cal-head';

            const prevBtn = document.createElement('button');
            prevBtn.type = 'button';
            prevBtn.className = 'mas-cal-nav-btn';
            prevBtn.title = 'Sebelumnya';
            prevBtn.innerHTML = PREV_SVG;
            prevBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (state.mode === 'days') {
                    state.viewMonth--;
                    if (state.viewMonth < 0) {
                        state.viewMonth = 11;
                        state.viewYear--;
                    }
                } else if (state.mode === 'months') {
                    state.viewYear--;
                } else {
                    state.yearStart -= 12;
                }
                render();
            });

            const titleGroup = document.createElement('div');
            titleGroup.className = 'mas-cal-title-group';

            if (state.mode === 'days') {
                const mBtn = document.createElement('button');
                mBtn.type = 'button';
                mBtn.className = 'mas-cal-title-btn';
                mBtn.textContent = BULAN_PENUH[state.viewMonth];
                mBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    state.mode = 'months';
                    render();
                });

                const yBtn = document.createElement('button');
                yBtn.type = 'button';
                yBtn.className = 'mas-cal-title-btn';
                yBtn.textContent = String(state.viewYear);
                yBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    state.yearStart = Math.floor(state.viewYear / 12) * 12;
                    state.mode = 'years';
                    render();
                });

                titleGroup.appendChild(mBtn);
                titleGroup.appendChild(yBtn);
            } else if (state.mode === 'months') {
                const yBtn = document.createElement('button');
                yBtn.type = 'button';
                yBtn.className = 'mas-cal-title-btn';
                yBtn.textContent = String(state.viewYear);
                yBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    state.yearStart = Math.floor(state.viewYear / 12) * 12;
                    state.mode = 'years';
                    render();
                });
                titleGroup.appendChild(yBtn);
            } else {
                const rangeLabel = document.createElement('span');
                rangeLabel.className = 'mas-cal-title-btn';
                rangeLabel.style.cursor = 'default';
                rangeLabel.textContent = `${state.yearStart} – ${state.yearStart + 11}`;
                titleGroup.appendChild(rangeLabel);
            }

            const nextBtn = document.createElement('button');
            nextBtn.type = 'button';
            nextBtn.className = 'mas-cal-nav-btn';
            nextBtn.title = 'Berikutnya';
            nextBtn.innerHTML = NEXT_SVG;
            nextBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (state.mode === 'days') {
                    state.viewMonth++;
                    if (state.viewMonth > 11) {
                        state.viewMonth = 0;
                        state.viewYear++;
                    }
                } else if (state.mode === 'months') {
                    state.viewYear++;
                } else {
                    state.yearStart += 12;
                }
                render();
            });

            head.appendChild(prevBtn);
            head.appendChild(titleGroup);
            head.appendChild(nextBtn);
            popover.appendChild(head);

            // Body
            if (state.mode === 'days') {
                const wdRow = document.createElement('div');
                wdRow.className = 'mas-cal-weekdays';
                HARI_SINGKAT.forEach((d, idx) => {
                    const span = document.createElement('div');
                    span.className = 'mas-cal-weekday' + (idx === 6 ? ' is-sunday' : '');
                    span.textContent = d;
                    wdRow.appendChild(span);
                });
                popover.appendChild(wdRow);

                const daysGrid = document.createElement('div');
                daysGrid.className = 'mas-cal-days';

                const firstDay = new Date(state.viewYear, state.viewMonth, 1);
                const startOffset = (firstDay.getDay() + 6) % 7; // Monday = 0
                const daysInMonth = new Date(state.viewYear, state.viewMonth + 1, 0).getDate();
                const prevMonthDays = new Date(state.viewYear, state.viewMonth, 0).getDate();

                const totalCells = Math.ceil((startOffset + daysInMonth) / 7) * 7;

                for (let i = 0; i < totalCells; i++) {
                    let y = state.viewYear;
                    let m = state.viewMonth;
                    let dayNum;
                    let isOutside = false;

                    if (i < startOffset) {
                        dayNum = prevMonthDays - startOffset + 1 + i;
                        m--;
                        if (m < 0) { m = 11; y--; }
                        isOutside = true;
                    } else if (i >= startOffset + daysInMonth) {
                        dayNum = i - (startOffset + daysInMonth) + 1;
                        m++;
                        if (m > 11) { m = 0; y++; }
                        isOutside = true;
                    } else {
                        dayNum = i - startOffset + 1;
                    }

                    const iso = toIsoDate(y, m, dayNum);
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'mas-cal-day';
                    if (isOutside) btn.classList.add('is-outside');
                    if (i % 7 === 6) btn.classList.add('is-sunday');
                    if (iso === todayIso) btn.classList.add('is-today');
                    if (iso === state.selectedDate) btn.classList.add('is-selected');
                    if (isDateDisabled(iso, input.min, input.max)) btn.disabled = true;

                    btn.textContent = String(dayNum);
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        state.selectedDate = iso;
                        if (type === 'datetime-local') {
                            commitValue(`${iso}T${pad(state.selectedHour)}:${pad(state.selectedMinute)}`, false);
                            render();
                        } else {
                            commitValue(iso, true);
                        }
                    });
                    daysGrid.appendChild(btn);
                }
                popover.appendChild(daysGrid);

                if (type === 'datetime-local') {
                    const timeRow = document.createElement('div');
                    timeRow.className = 'mas-cal-time-row';

                    const tLabel = document.createElement('span');
                    tLabel.className = 'mas-cal-time-label';
                    tLabel.textContent = 'Pukul (WIB)';

                    const tInputs = document.createElement('div');
                    tInputs.className = 'mas-cal-time-inputs';

                    const hourSel = document.createElement('select');
                    hourSel.className = 'mas-cal-time-select';
                    for (let h = 0; h < 24; h++) {
                        const opt = document.createElement('option');
                        opt.value = String(h);
                        opt.textContent = pad(h);
                        if (h === state.selectedHour) opt.selected = true;
                        hourSel.appendChild(opt);
                    }

                    const colon = document.createElement('span');
                    colon.textContent = ':';
                    colon.style.fontWeight = '700';

                    const minSel = document.createElement('select');
                    minSel.className = 'mas-cal-time-select';
                    for (let m = 0; m < 60; m++) {
                        const opt = document.createElement('option');
                        opt.value = String(m);
                        opt.textContent = pad(m);
                        if (m === state.selectedMinute) opt.selected = true;
                        minSel.appendChild(opt);
                    }

                    const onTimeChange = () => {
                        state.selectedHour = +hourSel.value;
                        state.selectedMinute = +minSel.value;
                        const baseDate = state.selectedDate || todayIso;
                        state.selectedDate = baseDate;
                        commitValue(`${baseDate}T${pad(state.selectedHour)}:${pad(state.selectedMinute)}`, false);
                    };

                    hourSel.addEventListener('change', onTimeChange);
                    minSel.addEventListener('change', onTimeChange);

                    tInputs.appendChild(hourSel);
                    tInputs.appendChild(colon);
                    tInputs.appendChild(minSel);
                    timeRow.appendChild(tLabel);
                    timeRow.appendChild(tInputs);
                    popover.appendChild(timeRow);
                }
            } else if (state.mode === 'months') {
                const grid = document.createElement('div');
                grid.className = 'mas-cal-grid-3';
                const currentSel = type === 'month' ? parseIsoMonth(input.value) : (state.selectedDate ? parseIsoDate(state.selectedDate) : null);

                BULAN_SINGKAT.forEach((mLabel, mIdx) => {
                    const ym = toIsoMonth(state.viewYear, mIdx);
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'mas-cal-cell-btn';
                    if (ym === todayYm) btn.classList.add('is-current');
                    if (currentSel && currentSel.year === state.viewYear && currentSel.month === mIdx) {
                        btn.classList.add('is-selected');
                    }
                    if (isMonthDisabled(ym, input.min, input.max)) btn.disabled = true;

                    btn.textContent = mLabel;
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        state.viewMonth = mIdx;
                        if (type === 'month') {
                            commitValue(ym, true);
                        } else {
                            state.mode = 'days';
                            render();
                        }
                    });
                    grid.appendChild(btn);
                });
                popover.appendChild(grid);
            } else {
                const grid = document.createElement('div');
                grid.className = 'mas-cal-grid-3';
                for (let y = state.yearStart; y < state.yearStart + 12; y++) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'mas-cal-cell-btn';
                    if (y === now.getFullYear()) btn.classList.add('is-current');
                    if (y === state.viewYear) btn.classList.add('is-selected');
                    btn.textContent = String(y);
                    btn.addEventListener('click', (e) => {
                        e.stopPropagation();
                        state.viewYear = y;
                        state.mode = 'months';
                        render();
                    });
                    grid.appendChild(btn);
                }
                popover.appendChild(grid);
            }

            // Footer
            const foot = document.createElement('div');
            foot.className = 'mas-cal-foot';

            const todayBtn = document.createElement('button');
            todayBtn.type = 'button';
            todayBtn.className = 'mas-cal-foot-btn is-primary';
            todayBtn.textContent = type === 'month' ? 'Bulan Ini' : 'Hari Ini';
            if (type === 'month' ? isMonthDisabled(todayYm, input.min, input.max) : isDateDisabled(todayIso, input.min, input.max)) {
                todayBtn.disabled = true;
            }
            todayBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (type === 'month') {
                    commitValue(todayYm, true);
                } else if (type === 'datetime-local') {
                    state.viewYear = now.getFullYear();
                    state.viewMonth = now.getMonth();
                    state.selectedDate = todayIso;
                    commitValue(`${todayIso}T${pad(state.selectedHour)}:${pad(state.selectedMinute)}`, false);
                    state.mode = 'days';
                    render();
                } else {
                    commitValue(todayIso, true);
                }
            });

            const rightGroup = document.createElement('div');
            rightGroup.style.display = 'flex';
            rightGroup.style.alignItems = 'center';
            rightGroup.style.gap = '4px';

            if (!input.required) {
                const clearBtn = document.createElement('button');
                clearBtn.type = 'button';
                clearBtn.className = 'mas-cal-foot-btn is-muted';
                clearBtn.textContent = 'Hapus';
                clearBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    commitValue('', true);
                });
                rightGroup.appendChild(clearBtn);
            }

            if (type === 'datetime-local') {
                const okBtn = document.createElement('button');
                okBtn.type = 'button';
                okBtn.className = 'mas-cal-foot-confirm';
                okBtn.textContent = 'Selesai';
                okBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    closePopover();
                });
                rightGroup.appendChild(okBtn);
            } else {
                const closeBtn = document.createElement('button');
                closeBtn.type = 'button';
                closeBtn.className = 'mas-cal-foot-btn is-muted';
                closeBtn.textContent = 'Tutup';
                closeBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    closePopover();
                });
                rightGroup.appendChild(closeBtn);
            }

            foot.appendChild(todayBtn);
            foot.appendChild(rightGroup);
            popover.appendChild(foot);
        }

        render();
        document.body.appendChild(popover);
        positionPopover(popover, trigger);
        requestAnimationFrame(() => popover.classList.add('is-open'));

        trigger.setAttribute('aria-expanded', 'true');
        activePopover = popover;
        activeController = ctrl;
    }

    function enhanceInput(input) {
        if (!input || input.dataset.masCalInit === '1') return;
        if (input.hasAttribute('data-native-picker')) return;

        const type = input.getAttribute('type');
        if (!['date', 'month', 'datetime-local'].includes(type)) return;

        input.dataset.masCalInit = '1';

        const wrap = document.createElement('div');
        wrap.className = 'mas-cal-wrap';

        const parent = input.parentNode;
        if (!parent) return;

        parent.insertBefore(wrap, input);
        wrap.appendChild(input);

        const originalClass = input.className || 'w-full px-3.5 py-2.5 text-sm bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-slate-200';

        // Keep native input in DOM for form submission, required validation, and change listeners
        input.className = 'mas-cal-native-hidden';
        input.tabIndex = -1;

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = `${originalClass} mas-cal-trigger`;
        trigger.setAttribute('aria-haspopup', 'dialog');
        trigger.setAttribute('aria-expanded', 'false');
        if (input.disabled) trigger.disabled = true;

        const mainSpan = document.createElement('span');
        mainSpan.className = 'mas-cal-trigger-main';
        mainSpan.innerHTML = CALENDAR_SVG;

        const textSpan = document.createElement('span');
        textSpan.className = 'mas-cal-trigger-text';
        mainSpan.appendChild(textSpan);
        trigger.appendChild(mainSpan);

        let clearSpan = null;
        if (!input.required) {
            clearSpan = document.createElement('span');
            clearSpan.className = 'mas-cal-clear-btn';
            clearSpan.title = 'Hapus tanggal';
            clearSpan.innerHTML = CLEAR_SVG;
            clearSpan.style.display = 'none';
            clearSpan.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const prev = input.value;
                input.value = '';
                syncDisplay();
                if (activeController === ctrl) closePopover();
                if (prev !== '') {
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
            trigger.appendChild(clearSpan);
        }

        function syncDisplay() {
            const val = input.value;
            textSpan.textContent = formatDisplay(type, val);
            textSpan.classList.toggle('is-placeholder', !val);
            if (clearSpan) {
                clearSpan.style.display = (val && !input.disabled && !input.readOnly) ? 'inline-flex' : 'none';
            }
        }

        const ctrl = { input, type, trigger, syncDisplay };

        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            openPopoverFor(ctrl);
        });

        // Reflect invalid HTML5 validation state visibly on the trigger instead of failing silently on a hidden input
        input.addEventListener('invalid', (e) => {
            e.preventDefault();
            trigger.style.borderColor = '#ef4444';
            trigger.scrollIntoView({ behavior: 'smooth', block: 'center' });
            trigger.focus();
            if (typeof window.showToast === 'function') {
                window.showToast(input.validationMessage || 'Silakan periksa kembali tanggal yang dipilih.', 'error');
            } else {
                alert(input.validationMessage || 'Silakan periksa kembali tanggal yang dipilih.');
            }
        });
        input.addEventListener('change', () => {
            trigger.style.borderColor = '';
            syncDisplay();
        });

        wrap.appendChild(trigger);
        syncDisplay();
    }

    function scan(root = document) {
        if (!root || !root.querySelectorAll) return;
        root.querySelectorAll('input[type="date"], input[type="month"], input[type="datetime-local"]').forEach(enhanceInput);
    }

    document.addEventListener('click', (e) => {
        if (activePopover && !activePopover.contains(e.target) && (!activeController || !activeController.trigger.contains(e.target))) {
            closePopover();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && activePopover) {
            closePopover();
        }
    });

    window.addEventListener('resize', () => {
        if (activePopover && activeController) {
            positionPopover(activePopover, activeController.trigger);
        }
    });

    window.addEventListener('scroll', (e) => {
        if (activePopover && activeController && e.target !== activePopover && !activePopover.contains(e.target)) {
            positionPopover(activePopover, activeController.trigger);
        }
    }, true);

    document.addEventListener('DOMContentLoaded', () => {
        scan(document);

        if (typeof MutationObserver !== 'undefined') {
            const observer = new MutationObserver((mutations) => {
                for (const m of mutations) {
                    m.addedNodes.forEach((node) => {
                        if (node.nodeType === 1) {
                            if (node.matches && node.matches('input[type="date"], input[type="month"], input[type="datetime-local"]')) {
                                enhanceInput(node);
                            } else {
                                scan(node);
                            }
                        }
                    });
                }
            });
            observer.observe(document.body, { childList: true, subtree: true });
        }
    });

    window.MasPklCalendar = { scan, enhanceInput, close: closePopover };
})();
</script>
