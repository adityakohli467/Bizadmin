<?php
/**
 * Stress profile warnings for the Roster Builder. Advisory only: nothing here
 * stops a shift being added, saved or published.
 * Included by roster/roster.php.
 */
$stressLimits = get_instance()->employee_model->stressLimits();
if (empty($stressLimits)) { return; }
?>
<style>
.stress-panel,.stress-live{background:#fffbeb;border:1px solid #fbbf24;color:#78350f;font-size:13px;line-height:1.5;}
.stress-panel{margin:10px 16px 0;padding:10px 14px;max-height:140px;overflow:auto;}
.stress-live{margin-bottom:14px;padding:10px 12px;}
.stress-panel ul,.stress-live ul{margin:4px 0 0;padding-left:18px;list-style:disc;}
.dragEmployeeBox > div.stress-over{border:2px solid #f59e0b !important;}
</style>
<script>
(function () {
    var limits = <?php echo json_encode($stressLimits, JSON_HEX_TAG | JSON_HEX_AMP); ?>;

    // "9:00 AM", "09:00 PM" or "17:30:00" -> minutes after midnight, null if unreadable
    function toMinutes(value) {
        var m = String(value || '').trim().match(/^(\d{1,2}):(\d{2})(?::\d{2})?\s*([AaPp][Mm])?$/);
        if (!m) return null;
        var h = +m[1], min = +m[2];
        if (m[3]) {
            h = h % 12;
            if (m[3].toUpperCase() === 'PM') h += 12;
        }
        return (h > 23 || min > 59) ? null : h * 60 + min;
    }

    // Worked hours: an overnight shift rolls over, an unpaid break that has a time is taken off
    function shiftHours(s) {
        var start = toMinutes(s.empShiftStartTime), end = toMinutes(s.empShiftEndTime);
        if (start === null || end === null || start === end) return 0;
        var total = end - start;
        if (total < 0) total += 1440;
        if (s.empBreakTime && s.breakType !== 'paid') total -= parseInt(s.breakDuration, 10) || 0;
        return Math.max(0, total) / 60;
    }

    function cellDate(card) {
        var cell = card.closest('.drop-area-container');
        var add = cell && cell.querySelector('.addShiftForPrep');
        return add ? add.getAttribute('data-date') : '';
    }

    // Only the shifts on screen, so leftovers in localStorage from other weeks are ignored
    function shiftsOnScreen(skipKey) {
        var list = [];
        document.querySelectorAll('.dragEmployeeBox > div[id^="emp_"]').forEach(function (card) {
            if (card.id === skipKey) return;
            var s;
            try { s = JSON.parse(localStorage.getItem(card.id)); } catch (e) { return; }
            if (!s) return;
            var parts = card.id.split('_');
            list.push({ key: card.id, emp: String(s.employeeId), day: parts[1], date: cellDate(card) || s.rosterDate || '', hours: shiftHours(s) });
        });
        return list;
    }

    function fmt(h) { return (Math.round(h * 100) / 100) + 'h'; }

    // Every limit one employee is over, each with the shifts behind it. A blank or zero limit means no limit.
    function problems(emp, shifts) {
        var limit = limits[emp], out = [], days = {}, week = 0, all = [];
        if (!limit) return out;
        shifts.forEach(function (s) {
            if (s.emp !== emp) return;
            week += s.hours;
            all.push(s.key);
            (days[s.day] = days[s.day] || { hours: 0, date: s.date.trim(), keys: [] }).hours += s.hours;
            days[s.day].keys.push(s.key);
            if (limit.shift > 0 && s.hours > limit.shift) {
                out.push({ keys: [s.key], text: 'Shift on ' + s.date.trim() + ' is ' + fmt(s.hours) + ' (limit ' + fmt(limit.shift) + ' per shift)' });
            }
        });
        Object.keys(days).forEach(function (d) {
            // a single over-long shift is already reported above
            var repeat = days[d].keys.length === 1 && limit.shift > 0 && days[d].hours > limit.shift;
            if (!repeat && limit.day > 0 && days[d].hours > limit.day) {
                out.push({ keys: days[d].keys, text: days[d].date + ' totals ' + fmt(days[d].hours) + ' (limit ' + fmt(limit.day) + ' per day)' });
            }
        });
        if (limit.week > 0 && week > limit.week) {
            out.push({ keys: all, text: 'Week totals ' + fmt(week) + ' (limit ' + fmt(limit.week) + ' per week)' });
        }
        return out;
    }

    function fill(box, heading, lines) {
        box.textContent = '';
        var title = document.createElement('strong');
        title.textContent = heading;
        var ul = document.createElement('ul');
        lines.forEach(function (line) {
            var li = document.createElement('li');
            li.textContent = line;
            ul.appendChild(li);
        });
        box.appendChild(title);
        box.appendChild(ul);
    }

    // ---------- Summary above the grid ----------
    var panel = document.createElement('div');
    panel.className = 'stress-panel';
    panel.setAttribute('role', 'status');

    function refreshPanel() {
        var shifts = shiftsOnScreen(null), lines = [], over = {};
        Object.keys(limits).forEach(function (emp) {
            problems(emp, shifts).forEach(function (problem) {
                problem.keys.forEach(function (k) { over[k] = true; });
                lines.push(limits[emp].name + ' (' + limits[emp].profile + '): ' + problem.text);
            });
        });
        document.querySelectorAll('.dragEmployeeBox > div[id^="emp_"]').forEach(function (card) {
            card.classList.toggle('stress-over', !!over[card.id]);
        });
        var grid = document.getElementById('schedule-grid');
        if (!lines.length) { panel.remove(); return; }
        fill(panel, 'Stress profile limits exceeded. You can still save or publish.', lines);
        if (!panel.isConnected && grid) {
            grid.parentElement.insertBefore(panel, grid);
        }
    }

    var timer = null;
    function queueRefresh() {
        clearTimeout(timer);
        timer = setTimeout(refreshPanel, 150);
    }

    // ---------- Warning inside the Create / Edit Shift popup ----------
    function refreshPopup(box) {
        var emp = String($('#empName-shift').val() || '');
        var editing = $('.btnAddShift').hasClass('d-none');
        var key = editing ? $('#localStorageKey').val() : null;
        var day = String($('#shiftBoxName').val() || '').split('_')[0];
        var draft = {
            key: 'draft', emp: emp, day: day, date: $('#shift-start-date-tag').text(),
            hours: shiftHours({
                empShiftStartTime: $('.empShiftStartTime').val(), empShiftEndTime: $('.empShiftEndTime').val(),
                empBreakTime: $('.empBreakTime').val(), breakType: $('[name="breakType"]').val(),
                breakDuration: $('[name="breakDuration"]').val()
            })
        };
        var messages = [];
        if (limits[emp] && draft.hours > 0) {
            // only what this shift is part of
            messages = problems(emp, shiftsOnScreen(key).concat([draft]))
                .filter(function (p) { return p.keys.indexOf('draft') !== -1; })
                .map(function (p) { return p.text; });
        }
        if (!messages.length) { box.style.display = 'none'; return; }
        var html = messages.join('|');
        if (box.getAttribute('data-shown') !== html) {
            fill(box, limits[emp].name + ' would exceed "' + limits[emp].profile + '". You can still add the shift.', messages);
            box.setAttribute('data-shown', html);
        }
        box.style.display = '';
    }

    $(function () {
        var observer = new MutationObserver(queueRefresh);
        var scheduleGrid = document.getElementById('schedule-grid');
        if (scheduleGrid) observer.observe(scheduleGrid, { childList: true, subtree: true });
        queueRefresh();

        var modal = document.getElementById('addShift-modal'), form = document.getElementById('form-shift');
        if (!modal || !form) return;
        var live = document.createElement('div');
        live.className = 'stress-live';
        live.setAttribute('role', 'alert');
        live.style.display = 'none';
        form.insertBefore(live, form.firstChild);
        // the time picker and select2 do not fire consistent events, so check while open
        var poll = null;
        modal.addEventListener('shown.bs.modal', function () {
            refreshPopup(live);
            clearInterval(poll);
            poll = setInterval(function () { refreshPopup(live); }, 400);
        });
        modal.addEventListener('hidden.bs.modal', function () {
            clearInterval(poll);
            live.style.display = 'none';
            live.removeAttribute('data-shown');
        });
    });
})();
</script>
