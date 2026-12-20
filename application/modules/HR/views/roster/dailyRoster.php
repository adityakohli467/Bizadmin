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
$hourCount   = $gridEndHour - $gridStartHour;
?>
<div id="dailyRoster" class="dr-wrap">
<style>
.dr-wrap{--dr-teal:#25A69A;--dr-navy:#1a2f52;padding:90px 24px 48px;width:100%;color:#1a1a1a;}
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
.dr-filter{min-width:210px;height:38px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;color:#1a1a1a;font-size:.88rem;padding:0 12px;}
.dr-filter:focus{outline:none;border-color:var(--dr-teal);}

.dr-legend{display:flex;align-items:center;gap:18px;margin-bottom:12px;font-size:.85rem;color:#475569;}
.dr-legend .k{display:inline-flex;align-items:center;gap:7px;}
.dr-sw{width:26px;height:14px;border-radius:4px;display:inline-block;}
.dr-sw.work{background:#bfdbfe;border:1px solid #93c5fd;}
.dr-sw.brk{background:#fed7aa;border:1px solid #fdba74;}

.dr-card{border:1px solid #eef2f6;border-radius:10px;background:#fff;overflow:hidden;}
.dr-scroll{overflow-x:auto;}
.dr-inner{min-width:900px;}
.dr-row{display:flex;border-bottom:1px solid #f0f3f7;}
.dr-row:last-child{border-bottom:0;}
.dr-row.head{background:#f8fafc;}
.dr-name{flex:0 0 230px;padding:12px 16px;border-right:1px solid #eef2f6;background:#fff;position:sticky;left:0;z-index:2;}
.dr-row.head .dr-name{background:#f8fafc;font-weight:700;color:#1a2f52;display:flex;align-items:center;}
.dr-name .n{font-weight:700;color:#1a2f52;font-size:.92rem;line-height:1.25;}
.dr-name .r{color:#64748b;font-size:.8rem;margin-top:2px;}
.dr-track{flex:1;position:relative;min-width:0;}

.dr-hours{display:flex;height:100%;}
.dr-hours .h{flex:1 0 0;min-width:64px;border-left:1px solid #eef2f6;padding:12px 0;text-align:center;font-size:.78rem;color:#64748b;font-weight:600;}
.dr-hours .h:first-child{border-left:0;}

.dr-lane{position:relative;height:72px;}
.dr-lane .cols{position:absolute;inset:0;display:flex;}
.dr-lane .cols span{flex:1 0 0;min-width:64px;border-left:1px solid #f2f5f9;}
.dr-lane .cols span:first-child{border-left:0;}

.dr-bar{position:absolute;top:18px;height:36px;background:#bfdbfe;border:1px solid #93c5fd;border-radius:6px;display:flex;align-items:center;padding:0 10px;font-size:.8rem;font-weight:600;color:#1e3a5f;white-space:nowrap;overflow:hidden;z-index:1;}
.dr-break{position:absolute;top:18px;height:36px;background:#fed7aa;border:1px solid #fdba74;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:600;color:#7c4a11;z-index:2;overflow:hidden;}
.dr-nobreak{margin-left:8px;font-weight:500;color:#1e3a5f;opacity:.75;}

.dr-empty{padding:40px 16px;text-align:center;color:#94a3b8;font-size:.92rem;}

@media(max-width:991px){.dr-wrap{padding:16px 14px 40px;}.dr-name{flex-basis:170px;}}
@media(max-width:575px){.dr-toolbar{flex-direction:column;align-items:stretch;}.dr-filter{width:100%;}.dr-day{justify-content:space-between;}}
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
    <select class="dr-filter" id="drEmpFilter" onchange="drLoadDay('<?php echo $selectedDate; ?>', this.value)">
        <option value="">All employees</option>
        <?php foreach ($rosterEmployees as $re) {
            $reName = trim((string) $re['emp_name']);
            if ($reName === '') { $reName = 'Employee #' . $re['employee_id']; }
            ?>
            <option value="<?php echo (int) $re['employee_id']; ?>"
                <?php echo ((string) $empFilter === (string) $re['employee_id']) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($reName); ?>
            </option>
        <?php } ?>
    </select>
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
            No shifts rostered for <?php echo date('l, j F Y', strtotime($selectedDate)); ?><?php echo $empFilter !== '' ? ' for this employee' : ''; ?>.
        </div>
    <?php } else { ?>
    <div class="dr-scroll">
        <div class="dr-inner">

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
function drLoadDay(date, emp){
    if(!date){ return; }
    if(typeof emp === 'undefined'){
        var sel = document.getElementById('drEmpFilter');
        emp = sel ? sel.value : '';
    }
    var l = document.getElementById('drLoader');
    if(l){ l.classList.add('show'); }

    var url = '<?php echo site_url('HR/dailyRosterView/' . (int) $rosterId); ?>'
            + '?ajax=1&date=' + encodeURIComponent(date)
            + '&emp=' + encodeURIComponent(emp || '');

    fetch(url)
        .then(function(r){ return r.text(); })
        .then(function(html){
            var wrap = document.getElementById('dailyRoster');
            wrap.outerHTML = html;
            // Keep the address bar in step so the day can be bookmarked / refreshed.
            if(window.history && window.history.replaceState){
                window.history.replaceState({}, '',
                    '<?php echo site_url('HR/dailyRosterView/' . (int) $rosterId); ?>'
                    + '?date=' + encodeURIComponent(date)
                    + (emp ? '&emp=' + encodeURIComponent(emp) : ''));
            }
        })
        .catch(function(){ if(l){ l.classList.remove('show'); } });
}
</script>
</div>
