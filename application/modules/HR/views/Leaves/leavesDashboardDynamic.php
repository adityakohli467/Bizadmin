<?php
// $summary, $recent_requests, $csrf_name, $csrf_hash passed from controller
$summary = isset($summary) && is_array($summary) ? $summary : [];
$recent_requests = isset($recent_requests) && is_array($recent_requests) ? $recent_requests : [];

$pending_count  = isset($summary['pending'])  ? (int)$summary['pending']  : 0;
$approved_count = isset($summary['approved']) ? (int)$summary['approved'] : 0;
$rejected_count = isset($summary['rejected']) ? (int)$summary['rejected'] : 0;
$upcoming_count = isset($summary['upcoming']) ? (int)$summary['upcoming'] : 0;

// Build dynamic notifications from the most recent pending requests
$pending_requests = array_values(array_filter($recent_requests, function ($r) {
    return isset($r['leave_status']) && (int)$r['leave_status'] === 1;
}));
?>
<div class="main-content">
  <div class="page-content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-lg-12">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
              <h5 class="card-title mb-0 text-black">Leave Management</h5>
              <div class="d-flex gap-2 flex-wrap">
              </div>
            </div>
            <div class="card-body">
              <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3"><div class="p-3 rounded" style="background:#EFF5FB;">
                  <div class="text-muted fw-medium">Pending Requests</div>
                  <div class="fs-22 fw-bold text-black" id="pending_count"><?php echo $pending_count; ?></div>
                </div></div>
                <div class="col-6 col-lg-3"><div class="p-3 rounded" style="background:#F4F1FA;">
                  <div class="text-muted fw-medium">Approved Leaves</div>
                  <div class="fs-22 fw-bold text-black" id="approved_count"><?php echo $approved_count; ?></div>
                </div></div>
                <div class="col-6 col-lg-3"><div class="p-3 rounded" style="background:#FCF1F3;">
                  <div class="text-muted fw-medium">Rejected Leaves</div>
                  <div class="fs-22 fw-bold text-black" id="rejected_count"><?php echo $rejected_count; ?></div>
                </div></div>
                <div class="col-6 col-lg-3"><div class="p-3 rounded" style="background:#FBF4EE;">
                  <div class="text-muted fw-medium">Upcoming (30 days)</div>
                  <div class="fs-22 fw-bold text-black" id="upcoming_count"><?php echo $upcoming_count; ?></div>
                </div></div>
              </div>
              <div class="table-responsive">
                <table id="leaveRequestsTable" class="table nowrap table-striped align-middle" style="width:100%">
                  <thead class="table-light">
                    <tr>
                      <th>Employee</th>
                      <th>Leave Type</th>
                      <th>Dates</th>
                      <th>Days</th>
                      <th>Status</th>
                      <th>Comments</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($recent_requests as $r) {
                      $employee_name = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                      if ($employee_name === '') { $employee_name = 'Employee #' . ($r['emp_id'] ?? ''); }
                      $st = (int) ($r['leave_status'] ?? 0);
                      $status_label = ($st == 1) ? 'Pending' : (($st == 2) ? 'Approved' : 'Rejected');
                      $badge = ($st == 1) ? 'bg-info-subtle text-info' : (($st == 2) ? 'bg-primary-subtle text-primary' : 'bg-danger-subtle text-danger');
                      $start = !empty($r['start_date']) ? strtotime($r['start_date']) : null;
                      $end   = !empty($r['end_date']) ? strtotime($r['end_date']) : null;
                      $days  = ($start && $end) ? (int) round(($end - $start) / 86400) + 1 : 0;
                      $rid   = (int) $r['id'];
                  ?>
                    <tr>
                      <td><?php echo htmlspecialchars($employee_name); ?></td>
                      <td><?php echo htmlspecialchars($r['leaveTypeName'] ?? 'N/A'); ?></td>
                      <td data-order="<?php echo $start ? date('Y-m-d', $start) : ''; ?>"><?php echo ($start ? date('d-m-Y', $start) : '') . ' to ' . ($end ? date('d-m-Y', $end) : ''); ?></td>
                      <td><?php echo $days; ?></td>
                      <td><span class="badge <?php echo $badge; ?>"><?php echo $status_label; ?></span></td>
                      <td><div class="text-truncate" style="max-width:220px;" title="<?php echo htmlspecialchars($r['leaveComments'] ?? ''); ?>"><?php echo htmlspecialchars($r['leaveComments'] ?? ''); ?></div></td>
                      <td>
                        <ul class="list-inline hstack gap-2 mb-0">
                          <li class="list-inline-item"><a href="#" class="text-success details-btn d-inline-block" title="View Details" data-id="<?php echo $rid; ?>"><i class="ri-eye-fill fs-16"></i></a></li>
                          <?php if ($st == 1) { ?>
                          <li class="list-inline-item"><a href="#" class="text-success approve-btn d-inline-block" title="Approve" data-id="<?php echo $rid; ?>"><i class="ri-check-line fs-16"></i></a></li>
                          <li class="list-inline-item"><a href="#" class="text-danger reject-btn d-inline-block" title="Reject" data-id="<?php echo $rid; ?>"><i class="ri-close-line fs-16"></i></a></li>
                          <?php } ?>
                        </ul>
                      </td>
                    </tr>
                  <?php } ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="leaveModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header p-3 bg-light">
        <h5 class="modal-title text-black">Leave Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="modalContent"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script>
const baseUrl  = '<?php echo site_url('HR/Leave'); ?>';
const csrfName = '<?php echo $csrf_name; ?>';
const csrfHash = '<?php echo $csrf_hash; ?>';

const ajaxHeaders = {
    'Content-Type': 'application/x-www-form-urlencoded',
    'X-Requested-With': 'XMLHttpRequest'
};

const esc = v => String(v == null ? '' : v).replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));

document.addEventListener('click', function (e) {
    const approveEl = e.target.closest('.approve-btn');
    const rejectEl  = e.target.closest('.reject-btn');
    const detailsEl = e.target.closest('.details-btn');

    if (approveEl || rejectEl || detailsEl) e.preventDefault();

    if (approveEl) {
        const id = approveEl.dataset.id;
        if (!confirm('Approve this leave request?')) return;
        fetch(baseUrl + '/approve', {
            method: 'POST',
            headers: ajaxHeaders,
            body: `id=${encodeURIComponent(id)}&${encodeURIComponent(csrfName)}=${encodeURIComponent(csrfHash)}`
        }).then(r => r.json()).then(res => {
            if (res.success) location.reload();
            else alert(res.message || 'Failed to approve');
        }).catch(() => alert('Request failed'));
    }

    if (rejectEl) {
        const id = rejectEl.dataset.id;
        const comment = prompt('Please provide a reason for rejection (required):');
        if (comment === null) return;
        if (!comment.trim()) { alert('A rejection reason is required'); return; }
        fetch(baseUrl + '/reject', {
            method: 'POST',
            headers: ajaxHeaders,
            body: `id=${encodeURIComponent(id)}&comment=${encodeURIComponent(comment)}&${encodeURIComponent(csrfName)}=${encodeURIComponent(csrfHash)}`
        }).then(r => r.json()).then(res => {
            if (res.success) location.reload();
            else alert(res.message || 'Failed to reject');
        }).catch(() => alert('Request failed'));
    }

    if (detailsEl) {
        const id = detailsEl.dataset.id;
        fetch(baseUrl + '/details/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json()).then(res => {
                if (!res.success) { alert(res.message || 'No data'); return; }
                const d = res.data || {};
                const balances = res.balances || [];
                const hist = res.history || {};
                const name = ((d.first_name || '') + ' ' + (d.last_name || '')).trim() || 'Employee';
                const statusMap = { 1: 'Pending', 2: 'Approved', 3: 'Rejected' };

                let balanceRows = '';
                if (balances.length) {
                    balanceRows = balances.map(b => {
                        const ent = parseFloat(b.entitlements || 0);
                        const used = parseFloat(b.used_days || 0);
                        const rem = (b.remaining !== undefined) ? parseFloat(b.remaining) : Math.max(0, ent - used);
                        return `<tr><td>${esc(b.leaveTypeName)}</td><td>${used}</td><td>${ent}</td><td>${rem}</td></tr>`;
                    }).join('');
                } else {
                    balanceRows = `<tr><td colspan="4" class="text-muted">No balance data.</td></tr>`;
                }

                const tile = (v, label) => `<div class="col-3"><div class="bg-light rounded p-2 text-center"><div class="fs-18 fw-bold text-black">${v || 0}</div><div class="text-muted fs-12">${label}</div></div></div>`;
                const html = `
                    <h5 class="text-black mb-1">${esc(name)}</h5>
                    <p class="text-muted">${esc(d.email)}</p>
                    <div class="row g-2 mb-3">
                        ${tile(hist.total, 'Total')}${tile(hist.pending, 'Pending')}${tile(hist.approved, 'Approved')}${tile(hist.approved_days, 'Days taken')}
                    </div>
                    <p><span class="fw-medium">Leave Type:</span> ${esc(d.leaveTypeName || 'N/A')}</p>
                    <p><span class="fw-medium">Dates:</span> ${esc(d.start_date)} to ${esc(d.end_date)}</p>
                    <p><span class="fw-medium">Reason:</span> ${esc(d.leaveComments || '-')}</p>
                    <p><span class="fw-medium">Status:</span> ${statusMap[d.leave_status] || 'Unknown'}</p>
                    ${d.approver_comment ? `<p><span class="fw-medium">Manager Comment:</span> ${esc(d.approver_comment)}</p>` : ''}
                    <h6 class="text-black mt-3">Leave Balance</h6>
                    <table class="table table-sm align-middle">
                        <thead class="table-light"><tr><th>Type</th><th>Used</th><th>Entitled</th><th>Remaining</th></tr></thead>
                        <tbody>${balanceRows}</tbody>
                    </table>`;
                document.getElementById('modalContent').innerHTML = html;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('leaveModal')).show();
            }).catch(() => alert('Request failed'));
    }
});

$('#leaveRequestsTable').DataTable({
    paging: false,
    lengthChange: false,
    info: false,
    columnDefs: [{ orderable: false, targets: [6] }],
    order: [[2, 'desc']],
    language: { emptyTable: 'No leave requests yet.' }
});
</script>
