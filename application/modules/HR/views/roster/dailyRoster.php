<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Daily roster - one row per employee, shifts drawn on an hour grid.
 * Rendered whole on first load and re-rendered on its own for the arrows /
 * employee filter (Roster::dailyRosterView with ?ajax=1 returns just this file).
 */

if (!function_exists('dr_hour_label')) {
    // 6 -> "6 AM", 13 -> "1 PM", 25 -> "1 AM" (hour after a midnight rollover)
    function dr_hour_label($h) {
        $h = $h % 24;
        $suffix = $h < 12 ? 'AM' : 'PM';
        $display = $h % 12;
        if ($display === 0) { $display = 12; }
        return $display . ' ' . $suffix;
    }
}

$gridMinutes = max(60, ($gridEndHour - $gridStartHour) * 60);
$gridOrigin  = $gridStartHour * 60;
$hourCount    = max(1, $gridEndHour - $gridStartHour);
$empFilterIds = isset($empFilterIds) ? $empFilterIds : [];
?>
<div id="dailyRoster" class="dr-wrap">
<style>
.dr-wrap{--dr-teal:#25A69A;--dr-navy:#1a2f52;--dr-name-w:230px;--dr-colw:78px;padding:90px 24px 48px;width:100%;color:#1a1a1a;}
.dr-loader{position:fixed;inset:0;background:rgba(255,255,255,.6);display:none;align-items:center;justify-content:center;z-index:9999;}
.dr-loader.show{display:flex;}
.dr-spin{width:46px;height:46px;border:4px solid #d7eee9;border-top-color:var(--dr-teal);border-radius:50%;animation:drspin .8s linear infinite;}
@keyframes drspin{to{transform:rotate(360deg)}}

.dr-head{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:6px;}
.dr-wrap h3.dr-title{font-size:clamp(20px,2.4vw,28px);font-weight:700;color:#1a2f52!important;margin:0;}
.dr-sub{color:#475569;font-size:.92rem;margin:0 0 14px;}
.dr-back{border:1px solid #e2e8f0;background:#fff;color:#1a2f52;border-radius:8px;padding:7px 16px;font-size:.85rem;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;}
.dr-back:hover{border-color:var(--dr-teal);color:var(--dr-teal);}

.dr-toolbar{display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-bottom:14px;}
.dr-day{display:flex;align-items:center;gap:6px;}
.dr-day .btn-nav{width:38px;height:38px;border:1px solid #e2e8f0;background:#fff;border-radius:8px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:#1a1a1a;}
.dr-day .btn-nav:hover:not(:disabled){border-color:var(--dr-teal);color:var(--dr-teal);}
.dr-day .btn-nav:disabled{opacity:.4;cursor:not-allowed;}
.dr-day .label{padding:8px 14px;border:1px solid #e2e8f0;border-radius:8px;font-weight:600;color:#1a1a1a;background:#fff;display:inline-flex;align-items:center;gap:8px;white-space:nowrap;}
.dr-day .label i{color:#64748b;}
/* Employee filter - several people can be picked at once */
.dr-filterbox{min-width:260px;max-width:460px;}
.dr-filterbox select{width:100%;}
.dr-filter-native{min-height:38px;width:100%;border:1px solid #e2e8f0;border-radius:8px;background:#fff;color:#1a1a1a;font-size:.88rem;padding:6px 10px;}
.dr-filter-native:focus{outline:none;border-color:var(--dr-teal);}
.dr-wrap .select2-container--default .select2-selection--multiple{min-height:38px;border:1px solid #e2e8f0;border-radius:8px;}
.dr-wrap .select2-container--default.select2-container--focus .select2-selection--multiple{border-color:var(--dr-teal);}
.dr-wrap .select2-container--default .select2-selection--multiple .select2-selection__choice{background:#e6f5f3;border:1px solid #b8e2dc;color:#155d55;border-radius:6px;font-size:.82rem;}
.dr-hint{font-size:.76rem;color:#94a3b8;margin-top:4px;}

.dr-legend{display:flex;align-items:center;gap:18px;margin-bottom:12px;font-size:.85rem;color:#475569;}
.dr-legend .k{display:inline-flex;align-items:center;gap:7px;}
.dr-sw{width:26px;height:14px;border-radius:4px;display:inline-block;}
.dr-sw.work{background:#bfdbfe;border:1px solid #93c5fd;}
.dr-sw.brk{background:#fed7aa;border:1px solid #fdba74;}

.dr-card{border:1px solid #eef2f6;border-radius:10px;background:#fff;}
/* The one scroll container: sideways for the hours, down for the employees.
   .dr-inner MUST carry an explicit width - without it the extra hour columns
   overflow the container and are clipped with no scrollbar at all. */
.dr-scroll{overflow:auto;max-height:calc(100vh - 290px);min-height:300px;border-radius:10px;}
.dr-inner{width:calc(var(--dr-name-w) + (var(--dr-cols) * var(--dr-colw)));min-width:100%;}
.dr-row{display:flex;border-bottom:1px solid #f0f3f7;}
.dr-row:last-child{border-bottom:0;}
.dr-row.head{background:#f8fafc;position:sticky;top:0;z-index:5;}
.dr-name{flex:0 0 var(--dr-name-w);width:var(--dr-name-w);padding:12px 16px;border-right:1px solid #eef2f6;background:#fff;position:sticky;left:0;z-index:2;}
.dr-row.head .dr-name{background:#f8fafc;font-weight:700;color:#1a2f52;display:flex;align-items:center;z-index:6;}
.dr-name .n{font-weight:700;color:#1a2f52;font-size:.92rem;line-height:1.25;}
.dr-name .r{color:#64748b;font-size:.8rem;margin-top:2px;}
.dr-track{flex:1 1 auto;position:relative;min-width:0;}

.dr-hours{display:flex;height:100%;}
.dr-hours .h{flex:1 1 0;min-width:0;border-left:1px solid #eef2f6;padding:12px 0;text-align:center;font-size:.78rem;color:#64748b;font-weight:600;}
.dr-hours .h:first-child{border-left:0;}

.dr-lane{position:relative;height:72px;}
.dr-lane .cols{position:absolute;inset:0;display:flex;}
.dr-lane .cols span{flex:1 1 0;min-width:0;border-left:1px solid #f2f5f9;}
.dr-lane .cols span:first-child{border-left:0;}

.dr-bar{position:absolute;top:18px;height:36px;background:#bfdbfe;border:1px solid #93c5fd;border-radius:6px;display:flex;align-items:center;padding:0 10px;font-size:.8rem;font-weight:600;color:#1e3a5f;white-space:nowrap;overflow:hidden;z-index:1;}
.dr-break{position:absolute;top:18px;height:36px;background:#fed7aa;border:1px solid #fdba74;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:600;color:#7c4a11;z-index:2;overflow:hidden;}
.dr-nobreak{margin-left:8px;font-weight:500;color:#1e3a5f;opacity:.75;}

.dr-empty{padding:40px 16px;text-align:center;color:#94a3b8;font-size:.92rem;}

@media(max-width:991px){.dr-wrap{padding:16px 14px 40px;--dr-name-w:170px;}.dr-scroll{max-height:calc(100vh - 230px);}}
@media(max-width:575px){.dr-toolbar{flex-direction:column;align-items:stretch;}.dr-filterbox{max-width:none;min-width:0;}.dr-day{justify-content:space-between;}}
</style>

<div class="dr-loader" id="drLoader"><div class="dr-spin"></div></div>

<div class="dr-head">
    <h3 class="dr-title">Daily Roster</h3>
    <a class="dr-back" href="<?php echo site_url('HR/roster'); ?>"><i class="fa-solid fa-arrow-left"></i> Back</a>
</div>
<p class="dr-sub">
    Roster week <?php echo date('j M Y', strtotime($weekStart)); ?> &ndash; <?php echo date('j M Y', strtotime($weekEnd)); ?>
</p>

<div class="dr-toolbar">
    <div class="dr-day">
        <button class="btn-nav" type="button"
                onclick="drLoadDay('<?php echo $prevDate; ?>')"
                <?php echo $prevDate === '' ? 'disabled' : ''; ?>
                title="Previous day">
            <i class="fa-solid fa-chevron-left"></i>
        </button>
        <span class="label">
            <i class="fa-regular fa-calendar"></i>
            <?php echo date('l, j F Y', strtotime($selectedDate)); ?>
        </span>
        <button class="btn-nav" type="button"
                onclick="drLoadDay('<?php echo $nextDate; ?>')"
                <?php echo $nextDate === '' ? 'disabled' : ''; ?>
                title="Next day">
            <i class="fa-solid fa-chevron-right"></i>
        </button>
    </div>

    <?php if ((int) $roleId !== 4) { ?>
    <div class="dr-filterbox">
        <select class="dr-filter-native" id="drEmpFilter" multiple
                data-placeholder="All employees"
                data-date="<?php echo $selectedDate; ?>">
            <?php foreach ($rosterEmployees as $re) {
                $reName = trim((string) $re['emp_name']);
                if ($reName === '') { $reName = 'Employee #' . $re['employee_id']; }
                ?>
                <option value="<?php echo (int) $re['employee_id']; ?>"
                    <?php echo in_array((int) $re['employee_id'], $empFilterIds, true) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($reName); ?>
                </option>
            <?php } ?>
        </select>
        <div class="dr-hint">Pick one or more employees. Leave empty for everyone.</div>
    </div>
    <?php } ?>
</div>

<div class="dr-legend">
    <span style="font-weight:600;color:#1a2f52;">Legend:</span>
    <span class="k"><span class="dr-sw work"></span> Working shift</span>
    <span class="k"><span class="dr-sw brk"></span> Break</span>
</div>

<div class="dr-card">
    <?php if (empty($rows)) { ?>
        <div class="dr-empty">
            <i class="fa-solid fa-calendar-xmark" style="font-size:22px;display:block;margin-bottom:8px;"></i>
            No shifts rostered for <?php echo date('l, j F Y', strtotime($selectedDate)); ?><?php echo !empty($empFilterIds) ? ' for the selected employee(s)' : ''; ?>.
        </div>
    <?php } else { ?>
    <div class="dr-scroll">
        <div class="dr-inner" style="--dr-cols:<?php echo (int) $hourCount; ?>;">

            <div class="dr-row head">
                <div class="dr-name">Employee (Role)</div>
                <div class="dr-track">
                    <div class="dr-hours">
                        <?php for ($h = $gridStartHour; $h < $gridEndHour; $h++) { ?>
                            <div class="h"><?php echo dr_hour_label($h); ?></div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <?php foreach ($rows as $row) { ?>
            <div class="dr-row">
                <div class="dr-name">
                    <div class="n"><?php echo htmlspecialchars($row['name']); ?></div>
                    <div class="r"><?php echo $row['role'] !== '' ? htmlspecialchars($row['role']) : '&mdash;'; ?></div>
                </div>
                <div class="dr-track">
                    <div class="dr-lane">
                        <div class="cols">
                            <?php for ($h = $gridStartHour; $h < $gridEndHour; $h++) { ?><span></span><?php } ?>
                        </div>

                        <?php foreach ($row['shifts'] as $sh) {
                            // Position everything as a percentage of the visible hour span.
                            $left  = (($sh['start_min'] - $gridOrigin) / $gridMinutes) * 100;
                            $width = (($sh['end_min'] - $sh['start_min']) / $gridMinutes) * 100;
                            $left  = max(0, min(100, $left));
                            $width = max(0, min(100 - $left, $width));

                            $tip = $sh['label'];
                            if ($sh['break_mins'] > 0) { $tip .= ' | Break ' . $sh['break_mins'] . 'm (' . $sh['break_type'] . ')'; }
                            if ($sh['area'] !== '')    { $tip .= ' | ' . $sh['area']; }
                            if (!empty($sh['task']))   { $tip .= ' | ' . $sh['task']; }
                            ?>
                            <div class="dr-bar"
                                 style="left:<?php echo round($left, 4); ?>%;width:<?php echo round($width, 4); ?>%;"
                                 title="<?php echo htmlspecialchars($tip); ?>">
                                <span><?php echo htmlspecialchars($sh['label']); ?></span>
                                <?php if ($sh['break_start'] === null && $sh['break_mins'] > 0) { ?>
                                    <span class="dr-nobreak">&middot; <?php echo (int) $sh['break_mins']; ?>m break</span>
                                <?php } ?>
                            </div>

                            <?php if ($sh['break_start'] !== null && $sh['break_mins'] > 0) {
                                $bLeft  = (($sh['break_start'] - $gridOrigin) / $gridMinutes) * 100;
                                $bWidth = ($sh['break_mins'] / $gridMinutes) * 100;
                                $bLeft  = max(0, min(100, $bLeft));
                                $bWidth = max(0, min(100 - $bLeft, $bWidth));
                                ?>
                                <div class="dr-break"
                                     style="left:<?php echo round($bLeft, 4); ?>%;width:<?php echo round($bWidth, 4); ?>%;"
                                     title="Break <?php echo (int) $sh['break_mins']; ?> minutes (<?php echo htmlspecialchars($sh['break_type']); ?>)">
                                    <?php echo (int) $sh['break_mins']; ?>m
                                </div>
                            <?php } ?>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <?php } ?>

        </div>
    </div>
    <?php } ?>
</div>

<script>
// Defined once on the full page load. The AJAX swap below replaces the markup
// but not this script (an injected <script> tag does not execute), so anything
// that must run again after a swap lives in drInit().
if (typeof window.drBaseUrl === 'undefined') {
    window.drBaseUrl = '<?php echo site_url('HR/dailyRosterView/' . (int) $rosterId); ?>';
}

function drSelectedEmps(){
    var sel = document.getElementById('drEmpFilter');
    if (!sel) { return ''; }
    var out = [];
    for (var i = 0; i < sel.options.length; i++) {
        if (sel.options[i].selected) { out.push(sel.options[i].value); }
    }
    return out.join(',');
}

function drLoadDay(date, emp){
    if (!date) { return; }
    if (typeof emp === 'undefined') { emp = drSelectedEmps(); }

    var l = document.getElementById('drLoader');
    if (l) { l.classList.add('show'); }

    var qs = '?ajax=1&date=' + encodeURIComponent(date) + '&emp=' + encodeURIComponent(emp || '');

    fetch(window.drBaseUrl + qs)
        .then(function(r){ return r.text(); })
        .then(function(html){
            var wrap = document.getElementById('dailyRoster');
            wrap.outerHTML = html;
            drInit();
            // Keep the address bar in step so the day can be bookmarked / refreshed.
            if (window.history && window.history.replaceState) {
                window.history.replaceState({}, '', window.drBaseUrl
                    + '?date=' + encodeURIComponent(date)
                    + (emp ? '&emp=' + encodeURIComponent(emp) : ''));
            }
        })
        .catch(function(){ if (l) { l.classList.remove('show'); } });
}

function drInit(){
    var sel = document.getElementById('drEmpFilter');
    if (!sel) { return; }
    var date = sel.getAttribute('data-date');

    // select2 ships with the app (loaded from the footer) and gives a tag-style
    // multi select. Reload when the dropdown closes rather than on every tick,
    // so several people can be picked in one go.
    if (window.jQuery && jQuery.fn && jQuery.fn.select2) {
        var $sel = jQuery(sel);
        if ($sel.hasClass('select2-hidden-accessible')) { $sel.select2('destroy'); }
        $sel.select2({ placeholder: 'All employees', allowClear: true, width: '100%' });
        // Only reload if the picked set actually changed while the menu was open.
        var before = '';
        $sel.on('select2:open', function(){ before = drSelectedEmps(); });
        $sel.on('select2:close', function(){
            if (drSelectedEmps() !== before) { drLoadDay(date); }
        });
        // Clearing the whole selection fires change without opening the menu.
        $sel.on('change.drclear', function(){
            if (drSelectedEmps() === '' && before !== '') { before = ''; drLoadDay(date, ''); }
        });
    } else {
        // No select2 - the native multi select still works (ctrl/cmd click).
        sel.size = Math.min(6, Math.max(3, sel.options.length));
        sel.onchange = function(){ drLoadDay(date); };
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', drInit);
} else {
    drInit();
}
</script>
</div>
