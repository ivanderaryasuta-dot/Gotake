<?php
/**
 * reports.php  —  BORROWING REPORTS & ANALYTICS (R2 Redesign)
 * ------------------------------------------------------------
 * Preserves all date-range queries, metrics, and Excel export
 * while upgrading UI/UX with quick date presets, guided empty
 * state, KPI cards, gridlined bar chart, donut chart, and clean tables.
 * ------------------------------------------------------------
 */
$page_title = 'Reports';
require_once 'includes/header.php';
require_role('admin');
require_once 'includes/report_data.php';

// ---- Quick date preset ranges ----
$today_iso      = date('Y-m-d');
$preset_7d_from = date('Y-m-d', strtotime('-6 days'));
$preset_mo_from = date('Y-m-01');
$preset_mo_to   = date('Y-m-t');
$cur_month_num  = (int)date('n');
$preset_sem_from = ($cur_month_num >= 7) ? date('Y-07-01') : date('Y-01-01');
$preset_sem_to   = ($cur_month_num >= 7) ? date('Y-12-31') : date('Y-06-30');

// ---- 1. Which dates did the admin choose? ----
[$from, $to, $range_error] = report_parse_range($_GET['from'] ?? '', $_GET['to'] ?? '');
$has_range = ($from !== '' && $range_error === '');

$active_preset = '';
if ($has_range) {
    if ($from === $preset_7d_from && $to === $today_iso)        $active_preset = '7d';
    elseif ($from === $preset_mo_from && $to === $preset_mo_to) $active_preset = 'month';
    elseif ($from === $preset_sem_from && $to === $preset_sem_to) $active_preset = 'sem';
}

if ($has_range) {
    // ---- 2. The loan list ----
    $loans = report_loans($pdo, $from, $to);

    // ---- 3. Summary numbers ----
    $total_requests = count($loans);
    $handed_over    = 0;
    $on_time = 0; $late = 0;
    $total_fines = 0.0; $fines_paid = 0.0;
    $damage_cases = 0;
    $by_status = [];
    foreach ($loans as $l) {
        if ($l['handed_over_at']) $handed_over++;
        if ($l['returned_at']) {
            if ($l['was_late']) $late++; else $on_time++;
            if ($l['fine'] > 0 || !empty($l['has_damage'])) $damage_cases++;
        }
        $total_fines += $l['fine'];
        if ($l['fine'] > 0 && $l['fine_paid']) $fines_paid += $l['fine'];
        $st = $l['status'];
        $by_status[$st] = ($by_status[$st] ?? 0) + 1;
    }
    $returns_total = $on_time + $late;
    $on_time_pct   = $returns_total > 0 ? (int)round(100 * $on_time / $returns_total) : 0;

    // ---- 4. Items handed over in the range: top items + categories ----
    $stmt = $pdo->prepare("
        SELECT i.name, i.code, c.name AS category, COUNT(*) AS times
        FROM loan_items li
        JOIN loans l      ON l.id = li.loan_id
        JOIN items i      ON i.id = li.item_id
        JOIN categories c ON c.id = i.category_id
        WHERE l.borrow_date BETWEEN ? AND ? AND l.handed_over_at IS NOT NULL
        GROUP BY i.name, i.code, c.name
        ORDER BY times DESC, i.name
    ");
    $stmt->execute([$from, $to]);
    $item_rows = $stmt->fetchAll();

    $top_items     = array_slice($item_rows, 0, 5);
    $most_borrowed = $top_items[0]['name'] ?? '—';
    $by_category   = [];
    $cat_sum       = 0;
    foreach ($item_rows as $r) {
        $by_category[$r['category']] = ($by_category[$r['category']] ?? 0) + (int)$r['times'];
        $cat_sum += (int)$r['times'];
    }
    arsort($by_category);

    // ---- 5. One bar per month of the range ----
    $months = [];
    $cur = new DateTime(substr($from, 0, 7) . '-01');
    $end = new DateTime(substr($to, 0, 7) . '-01');
    while ($cur <= $end) {
        $months[$cur->format('Y-m')] = ['label' => $cur->format('M y'), 'count' => 0, 'damage' => 0, 'fines' => 0.0];
        $cur->modify('+1 month');
    }
    foreach ($loans as $l) {
        $ym = substr($l['borrow_date'], 0, 7);
        if (!isset($months[$ym])) continue;
        $months[$ym]['count']++;
        if ($l['returned_at'] && ($l['fine'] > 0 || $l['has_damage'])) {
            $months[$ym]['damage']++;
            $months[$ym]['fines'] += $l['fine'];
        }
    }
    $max_count  = max(1, max(array_column($months, 'count')));
    $max_damage = max(1, max(array_column($months, 'damage')));

    $status_chart = [
        'requested' => ['Pending',  'yellow'],
        'approved'  => ['Approved', 'blue'],
        'borrowed'  => ['Borrowed', 'blue'],
        'returned'  => ['Returned', 'green'],
        'rejected'  => ['Rejected', 'red'],
    ];

    $excel_url = 'api/export_report.php?' . http_build_query(['from' => $from, 'to' => $to]);
}
?>

<div class="ui-page-hdr">
    <div>
        <h1>Borrowing Reports &amp; Analytics</h1>
        <p class="ui-page-sub">
            <?php if ($has_range): ?>
                Showing loan activity, return punctuality, and fines from <strong><?= e(format_date($from)) ?></strong> to <strong><?= e(format_date($to)) ?></strong>.
            <?php else: ?>
                Pick a quick preset or choose a custom date range to analyze campus borrowing performance.
            <?php endif; ?>
        </p>
    </div>
    <?php if ($has_range): ?>
    <div class="ui-hdr-actions">
        <a href="<?= e($excel_url) ?>" class="ui-btn ui-btn-white"><?= ui_icon('download', 15) ?> Download Excel</a>
        <button type="button" class="ui-btn ui-btn-blue" onclick="window.print()"><?= ui_icon('printer', 15) ?> Print Report PDF</button>
    </div>
    <?php endif; ?>
</div>

<!-- ============ SMART DATE FILTER BAR (Quick Presets + Custom Pickers) ============ -->
<form method="GET" class="ui-filter-bar">
    <div class="ui-preset-group">
        <a href="reports.php?from=<?= e($preset_7d_from) ?>&amp;to=<?= e($today_iso) ?>" class="ui-preset-chip <?= $active_preset === '7d' ? 'active' : '' ?>">Last 7 Days</a>
        <a href="reports.php?from=<?= e($preset_mo_from) ?>&amp;to=<?= e($preset_mo_to) ?>" class="ui-preset-chip <?= $active_preset === 'month' ? 'active' : '' ?>">This Month (<?= e(date('M Y')) ?>)</a>
        <a href="reports.php?from=<?= e($preset_sem_from) ?>&amp;to=<?= e($preset_sem_to) ?>" class="ui-preset-chip <?= $active_preset === 'sem' ? 'active' : '' ?>">This Semester</a>
    </div>

    <div class="ui-date-group">
        <input type="date" id="from" name="from" class="ui-input" value="<?= e($from) ?>" aria-label="From date" required>
        <span style="color:#94A3B8; font-weight:700;">→</span>
        <input type="date" id="to" name="to" class="ui-input" value="<?= e($to) ?>" aria-label="To date" required>
        <button type="submit" class="ui-btn ui-btn-yellow ui-btn-sm" style="padding:9px 18px;">Show Report</button>
        <?php if ($has_range): ?>
            <a href="reports.php" class="ui-btn ui-btn-white ui-btn-sm" style="padding:9px 14px;">Clear</a>
        <?php endif; ?>
    </div>
</form>

<?php if ($range_error !== ''): ?>
    <div class="ui-callout red"><?= ui_icon('alert', 16) ?> <span><?= e($range_error) ?></span></div>
<?php endif; ?>

<?php if (!$has_range): ?>
<!-- ============ GUIDED EMPTY STATE ============ -->
<div class="ui-empty-card">
    <div class="ui-empty-ico"><?= ui_icon('chart-bar', 30) ?></div>
    <h2>Ready to generate your borrowing report</h2>
    <p>
        Select a start and end date above (or click a quick preset) to view monthly loan trends,
        on-time return rates, damage fines, top borrowed equipment, and the exportable Excel loan list.
    </p>
    <a href="reports.php?from=<?= e($preset_mo_from) ?>&amp;to=<?= e($preset_mo_to) ?>" class="ui-btn ui-btn-blue" style="padding:12px 24px;">
        <?= ui_icon('zap', 15) ?> Load This Month's Report (<?= e(date('M Y')) ?>)
    </a>
    <div class="ui-feature-pills">
        <span><?= ui_icon('trending-up', 14) ?> Monthly Trends</span>
        <span><?= ui_icon('check-circle', 14) ?> On-Time Punctuality</span>
        <span><?= ui_icon('dollar', 14) ?> Damage Fines Summary</span>
        <span><?= ui_icon('download', 14) ?> Excel Export Included</span>
    </div>
</div>

<?php else: ?>

<!-- ============ 4 EXECUTIVE KPI CARDS ============ -->
<div class="ui-kpi-grid">
    <div class="ui-kpi-card">
        <div class="ui-kpi-top">
            <span class="ui-kpi-label">Total Loan Requests</span>
            <span class="ui-kpi-icon blue"><?= ui_icon('clipboard', 16) ?></span>
        </div>
        <div class="ui-kpi-val"><?= $total_requests ?></div>
        <div class="ui-kpi-sub"><?= $handed_over ?> handed over · <?= (int)($by_status['returned'] ?? 0) ?> returned</div>
    </div>

    <div class="ui-kpi-card">
        <div class="ui-kpi-top">
            <span class="ui-kpi-label">On-Time Return Rate</span>
            <span class="ui-kpi-icon green"><?= ui_icon('check', 16) ?></span>
        </div>
        <div class="ui-kpi-val green"><?= $returns_total > 0 ? $on_time_pct . '%' : '—' ?></div>
        <div class="ui-kpi-sub"><?= $on_time ?> on time · <?= $late ?> late returns</div>
    </div>

    <div class="ui-kpi-card">
        <div class="ui-kpi-top">
            <span class="ui-kpi-label">Damage Fines (Paid / Total)</span>
            <span class="ui-kpi-icon red"><?= ui_icon('alert', 16) ?></span>
        </div>
        <div class="ui-kpi-val sm <?= $total_fines > 0 ? 'red' : '' ?>"><?= e(format_rupiah($fines_paid)) ?> / <?= e(format_rupiah($total_fines)) ?></div>
        <div class="ui-kpi-sub">From <?= $damage_cases ?> damage case<?= $damage_cases === 1 ? '' : 's' ?></div>
    </div>

    <div class="ui-kpi-card">
        <div class="ui-kpi-top">
            <span class="ui-kpi-label">Most Borrowed Item</span>
            <span class="ui-kpi-icon amber"><?= ui_icon('box', 16) ?></span>
        </div>
        <div class="ui-kpi-val sm"><?= e($most_borrowed) ?></div>
        <div class="ui-kpi-sub"><?= count($item_rows) ?> unique item<?= count($item_rows) === 1 ? '' : 's' ?> handed over</div>
    </div>
</div>

<!-- ============ CHARTS TOP: BORROW TREND + ON-TIME DONUT ============ -->
<div class="ui-charts-top">
    <div class="ui-card" style="margin-bottom:0;">
        <div class="ui-card-hdr" style="margin-bottom:8px;">
            <div>
                <h3 class="ui-card-title">Borrow Trend (Loan Requests per Month)</h3>
                <p class="ui-card-sub">Monthly request volume across the selected range</p>
            </div>
        </div>
        <div style="overflow-x:auto;">
            <div class="ui-bar-chart" style="min-width:<?= max(300, count($months) * 76) ?>px;">
                <?php foreach ($months as $m):
                    $cnt    = (int)$m['count'];
                    $ratio  = $cnt / $max_count;
                    $height = $cnt > 0 ? max(18, (int)round(100 * $ratio)) : 6;
                    $isPeak = ($cnt > 0 && $cnt === $max_count);
                    $barCls = $cnt === 0 ? '' : ($ratio >= 0.66 ? 'active' : 'mid');
                ?>
                <div class="ui-bar-col <?= $isPeak ? 'peak' : '' ?>">
                    <div class="ui-bar-val"><?= $cnt ?><?= $isPeak ? ' loans' : '' ?></div>
                    <div class="ui-bar-pill <?= $barCls ?>" style="height:<?= $height ?>%;"></div>
                    <div class="ui-bar-lbl"><?= e($m['label']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="ui-card" style="margin-bottom:0;">
        <div class="ui-card-hdr" style="margin-bottom:8px;">
            <div>
                <h3 class="ui-card-title">On-Time vs Late Returns</h3>
                <p class="ui-card-sub">Punctuality across <?= $returns_total ?> returned loan<?= $returns_total === 1 ? '' : 's' ?></p>
            </div>
        </div>
        <?php if ($returns_total === 0): ?>
            <p class="muted" style="text-align:center; padding:42px 10px;">No returns recorded in this date range.</p>
        <?php else: ?>
            <div class="ui-donut-wrap">
                <div class="ui-donut" style="background: conic-gradient(#22C55E 0 <?= $on_time_pct ?>%, #EF4444 <?= $on_time_pct ?>% 100%);">
                    <div class="ui-donut-hole">
                        <span class="ui-donut-pct"><?= $on_time_pct ?>%</span>
                        <span class="ui-donut-sub">On-time</span>
                    </div>
                </div>
                <div class="ui-donut-legend">
                    <div class="ui-leg-pill green"><span class="ui-dot green"></span> On time: <?= $on_time ?> (<?= $on_time_pct ?>%)</div>
                    <div class="ui-leg-pill red <?= $late > 0 ? 'has-late' : '' ?>"><span class="ui-dot red"></span> Late: <?= $late ?> (<?= 100 - $on_time_pct ?>%)</div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- ============ CHARTS MIDDLE: 3-COL BREAKDOWN ============ -->
<div class="ui-charts-mid">
    <div class="ui-card" style="margin-bottom:0;">
        <h3 class="ui-card-title" style="margin-bottom:14px;">Borrowing by Category</h3>
        <?php if (empty($by_category)): ?>
            <p class="muted">No items handed over in this range.</p>
        <?php else:
            $cat_max = max(1, max($by_category));
            $ci = 0;
            foreach ($by_category as $cname => $ctotal):
                $pct = $cat_sum > 0 ? (int)round(100 * $ctotal / $cat_sum) : 0;
        ?>
            <div class="ui-hbar-item">
                <div class="ui-hbar-top">
                    <span><?= e($cname) ?></span>
                    <span style="color:#1E6FD9;"><?= (int)$ctotal ?> loan<?= $ctotal === 1 ? '' : 's' ?> (<?= $pct ?>%)</span>
                </div>
                <div class="ui-hbar-track">
                    <div class="ui-hbar-fill <?= $ci % 2 === 1 ? 'cyan' : '' ?>" style="width:<?= round(100 * $ctotal / $cat_max) ?>%;"></div>
                </div>
            </div>
        <?php $ci++; endforeach; endif; ?>
    </div>

    <div class="ui-card" style="margin-bottom:0;">
        <h3 class="ui-card-title" style="margin-bottom:14px;">Requests by Status</h3>
        <?php $st_max = max(1, max($by_status ?: [1])); ?>
        <?php foreach ($status_chart as $key => [$label, $color_name]): $n = (int)($by_status[$key] ?? 0); ?>
            <div class="ui-hbar-item">
                <div class="ui-hbar-top">
                    <span><?= e($label) ?></span>
                    <span><?= $n ?></span>
                </div>
                <div class="ui-hbar-track">
                    <div class="ui-hbar-fill <?= e($color_name) ?>" style="width:<?= $n > 0 ? max(8, round(100 * $n / $st_max)) : 0 ?>%;"></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="ui-card" style="margin-bottom:0;">
        <h3 class="ui-card-title" style="margin-bottom:14px;">Damage &amp; Fines per Month</h3>
        <?php foreach ($months as $dm): ?>
            <div class="ui-hbar-item">
                <div class="ui-hbar-top">
                    <span><?= e($dm['label']) ?> · <?= (int)$dm['damage'] ?> report<?= $dm['damage'] === 1 ? '' : 's' ?></span>
                    <span style="color:<?= $dm['fines'] > 0 ? '#DC2626' : '#64748B' ?>;"><?= e(format_rupiah($dm['fines'])) ?></span>
                </div>
                <div class="ui-hbar-track">
                    <div class="ui-hbar-fill red" style="width:<?= $dm['damage'] > 0 ? max(10, round(100 * $dm['damage'] / $max_damage)) : 0 ?>%;"></div>
                </div>
            </div>
        <?php endforeach; ?>
        <p style="margin:14px 0 0; font-size:0.8rem;">
            <a href="damage_reports.php" style="color:#1E6FD9; font-weight:700; text-decoration:none;">Open Damage Reports →</a>
        </p>
    </div>
</div>

<!-- ============ TOP BORROWED ITEMS LEADERBOARD ============ -->
<div class="ui-card">
    <div class="ui-card-hdr" style="margin-bottom:12px;">
        <div>
            <h3 class="ui-card-title">Top Borrowed Items</h3>
            <p class="ui-card-sub">Most frequently requested equipment in this period</p>
        </div>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>Rank &amp; Item</th><th>Category</th><th style="text-align:right;">Times Borrowed</th></tr>
            </thead>
            <tbody>
            <?php if (empty($top_items)): ?>
                <tr><td colspan="3" class="muted" style="text-align:center; padding:24px;">No items handed over in this range.</td></tr>
            <?php else: foreach ($top_items as $rank => $it): ?>
                <tr>
                    <td>
                        <span class="ui-rank-badge <?= $rank === 0 ? 'r1' : '' ?>">#<?= $rank + 1 ?></span>
                        <strong><?= e($it['name']) ?></strong>
                        <?php if (!empty($it['code'])): ?>
                            <span style="color:#64748B; font-size:0.78rem; margin-left:6px;">(<?= e($it['code']) ?>)</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="ui-pill blue"><?= e($it['category']) ?></span></td>
                    <td style="text-align:right; font-weight:800;"><?= (int)$it['times'] ?> loan<?= (int)$it['times'] === 1 ? '' : 's' ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ============ DETAILED LOAN LIST (WHO BORROWED WHAT) ============ -->
<div class="ui-card">
    <div class="ui-card-hdr" style="margin-bottom:12px;">
        <div>
            <h3 class="ui-card-title">Who Borrowed What (<?= $total_requests ?>)</h3>
            <p class="ui-card-sub">Complete loan log matching the selected borrow date range</p>
        </div>
        <a href="<?= e($excel_url) ?>" class="ui-btn ui-btn-yellow ui-btn-sm"><?= ui_icon('download', 14) ?> Download Excel</a>
    </div>
    <div class="table-wrapper">
        <table style="min-width:980px;">
            <thead>
                <tr>
                    <th>Loan</th><th>Student</th><th>Student ID</th><th>Items Borrowed</th><th>Borrowed</th>
                    <th>Due</th><th>Returned</th><th>Fine</th><th>Status</th><th>Detail</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($loans)): ?>
                <tr><td colspan="10" class="muted" style="text-align:center; padding:24px;">No loans in this date range.</td></tr>
            <?php else: foreach ($loans as $l): ?>
                <tr>
                    <td><strong>#<?= (int)$l['id'] ?></strong><?php if ($l['item_count'] > 1): ?> <span class="ui-pill blue" style="margin-left:4px;">Bulk · <?= (int)$l['item_count'] ?></span><?php endif; ?></td>
                    <td><strong><?= e($l['full_name']) ?></strong></td>
                    <td><?= e($l['nim'] ?? '-') ?></td>
                    <td style="white-space:normal; min-width:200px;"><?= e($l['items'] ?? '') ?></td>
                    <td><?= e(format_date($l['borrow_date'])) ?></td>
                    <td><?= e(format_date($l['return_date'])) ?></td>
                    <td><?= $l['returned_at'] ? e(format_date($l['returned_at'], 'd M Y H:i')) . ($l['was_late'] ? ' <span class="ui-pill red">Late</span>' : '') : '<span class="muted">Not returned</span>' ?></td>
                    <td><?= $l['fine'] > 0 ? e(report_fine_text($l)) : '<span class="muted">No fine</span>' ?></td>
                    <td><?= status_badge($l['display_status'] ?? $l['status']) ?></td>
                    <td><a class="link-action" href="admin_loan_detail.php?id=<?= (int)$l['id'] ?>" style="font-weight:700;">Detail →</a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
