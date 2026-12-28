<?php
// $empId, $empName, $leaves, $balances, $csrf_name, $csrf_hash passed from controller
$leaves   = isset($leaves) && is_array($leaves) ? $leaves : [];
$balances = isset($balances) && is_array($balances) ? $balances : [];

$total_leaves   = count($leaves);
$pending_leaves = 0;
$approved_leaves = 0;
$rejected_leaves = 0;
foreach ($leaves as $lv) {
    $st = (int)($lv['leave_status'] ?? 0);
    if ($st === 1) { $pending_leaves++; }
    elseif ($st === 2) { $approved_leaves++; }
    elseif ($st === 3) { $rejected_leaves++; }
}
?>
<div class="main-content">
  <div class="page-content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-lg-12">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
              <h5 class="card-title mb-0 text-black">My Leaves</h5>
              <div class="d-flex gap-2 flex-wrap">
                <button type="button" id="openApplyLeave" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#applyLeaveModal"><i class="ri-add-line"></i> Apply for Leave</button>
              </div>
            </div>
            <div class="card-body">
              <div class="row g-3 mb-3">
                <div class="col-6 col-lg-3"><div class="p-3 rounded" style="background:#F4F1FA;">
                  <div class="text-muted fw-medium">Total Requests</div>
                  <div class="fs-22 fw-bold text-black"><?php echo $total_leaves; ?></div>
                </div></div>
                <div class="col-6 col-lg-3"><div class="p-3 rounded" style="background:#EFF5FB;">
                  <div class="text-muted fw-medium">Pending</div>
                  <div class="fs-22 fw-bold text-black"><?php echo $pending_leaves; ?></div>
                </div></div>
                <div class="col-6 col-lg-3"><div class="p-3 rounded" style="background:#FBF4EE;">
                  <div class="text-muted fw-medium">Approved</div>
                  <div class="fs-22 fw-bold text-black"><?php echo $approved_leaves; ?></div>
                </div></div>
                <div class="col-6 col-lg-3"><div class="p-3 rounded" style="background:#FCF1F3;">
                  <div class="text-muted fw-medium">Rejected</div>
                  <div class="fs-22 fw-bold text-black"><?php echo $rejected_leaves; ?></div>
                </div></div>
              </div>
              <div class="row g-3 mb-3">
                <?php foreach ($balances as $b) {
                    $entitlement = (float) ($b['entitlements'] ?? 0);
                    $used        = (float) ($b['used_days'] ?? 0);
                    $remaining   = isset($b['remaining']) ? (float) $b['remaining'] : max(0, $entitlement - $used);
                ?>
                <div class="col-6 col-lg-3"><div class="p-3 rounded border">
                  <div class="fw-medium text-black"><?php echo htmlspecialchars($b['leaveTypeName'] ?? ''); ?> balance</div>
                  <div class="text-muted"><?php echo $used; ?> / <?php echo $entitlement; ?> days used, <?php echo $remaining; ?> remaining</div>
                </div></div>
                <?php } ?>
              </div>
              <div class="table-responsive">
                <table id="myLeavesTable" class="table nowrap table-striped align-middle" style="width:100%">
                  <thead class="table-light">
                    <tr>
                      <th>Leave Type</th>
                      <th>Dates</th>
                      <th>Days</th>
                      <th>Applied</th>
                      <th>Status</th>
                      <th>Reason</th>
                      <th>Manager Note</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php foreach ($leaves as $lv) {
                      $st = (int) ($lv['leave_status'] ?? 0);
                      $status_label = ($st == 1) ? 'Pending' : (($st == 2) ? 'Approved' : 'Rejected');
                      $badge = ($st == 1) ? 'bg-info-subtle text-info' : (($st == 2) ? 'bg-primary-subtle text-primary' : 'bg-danger-subtle text-danger');
                      $start = !empty($lv['start_date']) ? strtotime($lv['start_date']) : null;
                      $end   = !empty($lv['end_date']) ? strtotime($lv['end_date']) : null;
                      $days  = ($start && $end) ? (int) round(($end - $start) / 86400) + 1 : 0;
                      $note  = ($st == 2 || $st == 3) ? ($lv['approver_comment'] ?? '') : '';
                  ?>
                    <tr>
                      <td><?php echo htmlspecialchars($lv['leaveTypeName'] ?? 'N/A'); ?></td>
                      <td data-order="<?php echo $start ? date('Y-m-d', $start) : ''; ?>"><?php echo ($start ? date('d-m-Y', $start) : '') . ' to ' . ($end ? date('d-m-Y', $end) : ''); ?></td>
                      <td><?php echo $days; ?></td>
                      <td><?php echo !empty($lv['date_added']) ? date('d-m-Y', strtotime($lv['date_added'])) : '-'; ?></td>
                      <td><span class="badge <?php echo $badge; ?>"><?php echo $status_label; ?></span></td>
                      <td class="text-wrap"><?php echo htmlspecialchars($lv['leaveComments'] ?? ''); ?></td>
                      <td class="text-wrap"><?php echo htmlspecialchars($note); ?></td>
                      <td>
                        <?php if ($st == 1) { ?>
                        <a href="#" data-id="<?php echo $lv['id']; ?>" class="cancel-leave-btn text-danger" title="Cancel Request"><i class="ri-close-circle-fill fs-16"></i></a>
                        <?php } ?>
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

<div class="modal fade" id="applyLeaveModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
    <div class="modal-content">
      <div class="modal-header p-3 bg-light">
        <h5 class="modal-title text-black">Request Leave</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="applyLeaveSuccess" class="alert alert-success d-none"><i class="fa-solid fa-check-circle me-1"></i>Leave request submitted successfully!</div>
            <div id="applyLeaveError" class="alert alert-danger d-none"></div>

            <form id="applyLeaveForm" enctype="multipart/form-data">
                <input type="hidden" name="emp_id" value="<?php echo htmlspecialchars($empId ?? ''); ?>">
                <input type="hidden" name="<?php echo $csrf_name; ?>" value="<?php echo $csrf_hash; ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" id="al_start_date" required class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">End Date <span class="text-danger">*</span></label>
                        <input type="date" name="end_date" id="al_end_date" required class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Leave Type <span class="text-danger">*</span></label>
                        <select name="leave_type" id="al_leave_type" required class="form-select">
                            <option value="">Select Leave Type</option>
                            <?php if (!empty($leaveTypes)): ?>
                                <?php foreach ($leaveTypes as $type): ?>
                                    <option value="<?php echo $type['id']; ?>"><?php echo htmlspecialchars($type['leaveTypeName']); ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div id="al_cert_field" class="col-md-6 d-none">
                        <label class="form-label">Medical Certificate <span class="text-danger">*</span></label>
                        <input type="file" name="userfile[]" id="al_cert" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" multiple class="form-control">
                        <p class="text-muted fs-12 mt-1 mb-0">Required for sick leave (PDF, JPG, PNG, DOC).</p>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Comments</label>
                        <textarea name="leaveComments" rows="3" placeholder="Enter reason for leave..." class="form-control"></textarea>
                    </div>
                </div>
            </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="button" id="submitApplyLeave" class="btn btn-primary"><i class="ri-send-plane-fill"></i> <span class="btn-label">Submit Request</span></button>
      </div>
    </div>
  </div>
</div>

<script>
const leaveBaseUrl = '<?php echo site_url('HR/Leave'); ?>';
const leaveCsrfName = '<?php echo $csrf_name; ?>';
const leaveCsrfHash = '<?php echo $csrf_hash; ?>';

document.addEventListener('click', function (e) {
    const cancelEl = e.target.closest('.cancel-leave-btn');
    if (!cancelEl) return;
    e.preventDefault();
    const id = cancelEl.dataset.id;
    if (!confirm('Cancel this leave request?')) return;
    fetch(leaveBaseUrl + '/cancelLeave', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: `id=${encodeURIComponent(id)}&${encodeURIComponent(leaveCsrfName)}=${encodeURIComponent(leaveCsrfHash)}`
    }).then(function () {
        location.reload();
    }).catch(function () {
        alert('Could not cancel the request. Please try again.');
    });
});

// ---------- Apply for Leave modal ----------
(function () {
    const submitBtn = document.getElementById('submitApplyLeave');
    const form     = document.getElementById('applyLeaveForm');
    const typeSel  = document.getElementById('al_leave_type');
    const certField = document.getElementById('al_cert_field');
    const certInput = document.getElementById('al_cert');
    const successBox = document.getElementById('applyLeaveSuccess');
    const errorBox   = document.getElementById('applyLeaveError');

    // Start with a clean message area each time the form is opened
    document.getElementById('applyLeaveModal').addEventListener('show.bs.modal', function () {
        successBox.classList.add('d-none');
        errorBox.classList.add('d-none');
    });

    // Keep end date on or after start date
    const startInput = document.getElementById('al_start_date');
    const endInput   = document.getElementById('al_end_date');
    startInput.addEventListener('change', function () {
        endInput.min = startInput.value;
        if (endInput.value && endInput.value < startInput.value) {
            endInput.value = startInput.value;
        }
    });

    // Show medical certificate field for sick leave
    typeSel.addEventListener('change', function () {
        const isSick = /sick/i.test(typeSel.options[typeSel.selectedIndex].text);
        if (isSick) {
            certField.classList.remove('d-none');
            certInput.setAttribute('required', 'required');
        } else {
            certField.classList.add('d-none');
            certInput.removeAttribute('required');
            certInput.value = '';
        }
    });

    submitBtn.addEventListener('click', function () {
        errorBox.classList.add('d-none');
        successBox.classList.add('d-none');

        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const startVal = document.getElementById('al_start_date').value;
        const endVal   = document.getElementById('al_end_date').value;
        if (startVal && endVal && endVal < startVal) {
            errorBox.textContent = 'End date must be the same as or after the start date.';
            errorBox.classList.remove('d-none');
            return;
        }

        const isSick = /sick/i.test(typeSel.options[typeSel.selectedIndex].text);
        if (isSick && certInput.files.length === 0) {
            errorBox.textContent = 'Medical certificate is required for sick leave.';
            errorBox.classList.remove('d-none');
            return;
        }

        const label = submitBtn.querySelector('.btn-label');
        const original = label.textContent;
        submitBtn.disabled = true;
        label.textContent = 'Submitting...';

        fetch('<?php echo base_url("HR/Leaves/requestLeave"); ?>', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form)
        }).then(r => r.json().catch(() => ({ success: true })))
          .then(res => {
              if (res === 'success' || (res && res.success)) {
                  successBox.classList.remove('d-none');
                  setTimeout(function () { location.reload(); }, 1200);
              } else {
                  errorBox.textContent = (res && res.message) || 'Failed to submit leave request.';
                  errorBox.classList.remove('d-none');
                  submitBtn.disabled = false;
                  label.textContent = original;
              }
          }).catch(function () {
              errorBox.textContent = 'An error occurred. Please try again.';
              errorBox.classList.remove('d-none');
              submitBtn.disabled = false;
              label.textContent = original;
          });
    });
})();
$('#myLeavesTable').DataTable({
    paging: false,
    lengthChange: false,
    info: false,
    columnDefs: [{ orderable: false, targets: [7] }],
    order: [[1, 'desc']],
    language: { emptyTable: 'You have not applied for any leave yet.' }
});
</script>
