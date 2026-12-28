<div class="main-content">
  <div class="page-content">
    <div class="container-fluid">
      <?php if ($this->session->flashdata('success_message')): ?>
        <div class="alert alert-success"><?php echo $this->session->flashdata('success_message'); ?></div>
      <?php endif; ?>
      <?php if ($this->session->flashdata('error_message')): ?>
        <div class="alert alert-danger"><?php echo $this->session->flashdata('error_message'); ?></div>
      <?php endif; ?>
      <div class="row">
        <div class="col-lg-12">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
              <h5 class="card-title mb-0 text-black">Rosters</h5>
              <div class="d-flex gap-2 flex-wrap">
                <?php if (!isset($roleId) || $roleId != 4) { ?>
                <a href="/HR/rosterForm" class="btn btn-primary"><i class="ri-add-line"></i> Add Roster</a>
                <?php } ?>
              </div>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table id="rosterListDatatable" class="table nowrap table-striped align-middle" style="width:100%">
                  <thead class="table-light">
                    <tr>
                      <th>Roster Id</th>
                      <th>Roster Name</th>
                      <th>Roster Week</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php foreach ((!empty($rosterList) ? $rosterList : []) as $roster) {
                      $start_datetime = new DateTime($roster['start_date']);
                            $end_datetime = new DateTime($roster['end_date']);
                            
                            $start_formatted = $start_datetime->format('jS F');
                            $end_formatted = $end_datetime->format('jS F');
                            $week_range = $start_formatted . ' - ' . $end_formatted;
                            
                            $dates = explode(' to ', $roster['rosterName']);
                            $from = date('d-m-Y', strtotime($dates[0]));
                            $to = date('d-m-Y', strtotime($dates[1]));
                      $rid = (int) $roster['roster_id'];
                  ?>
                    <tr id="row_<?php echo $rid; ?>">
                      <td><?php echo $rid; ?></td>
                      <td><?php echo $from . ' to ' . $to; ?></td>
                      <td data-order="<?php echo $start_datetime->format('Y-m-d'); ?>"><?php echo $week_range; ?></td>
                      <td>
                        <ul class="list-inline hstack gap-2 mb-0">
                          <li class="list-inline-item"><a href="/HR/rosterView/<?php echo $rid; ?>" class="text-success d-inline-block" title="View"><i class="ri-eye-fill fs-16"></i></a></li>
                          <li class="list-inline-item"><a href="/HR/dailyRosterView/<?php echo $rid; ?>" class="text-success d-inline-block" title="View Daily Roster"><i class="ri-calendar-todo-fill fs-16"></i></a></li>
                          <?php if (!isset($roleId) || $roleId != 4) { ?>
                          <li class="list-inline-item"><a href="#" class="text-success d-inline-block" title="Recreate" onclick="showRosterRecreateModal(<?php echo $rid; ?>); return false;"><i class="ri-file-copy-fill fs-16"></i></a></li>
                          <li class="list-inline-item"><a href="#" class="text-danger remove-item-btn d-inline-block" title="Delete" data-rel-id="<?php echo $rid; ?>"><i class="ri-delete-bin-5-fill fs-16"></i></a></li>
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

<div class="modal fade" id="recreateRosterModal" tabindex="-1" aria-labelledby="recreateRoster" style="display: none;" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="recreateRoster">Select date for roster</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo base_url('/HR/recreateRoster') ?>" method="post" id="recreateRosterForm">
                <div class="modal-body">
                    <input type="hidden" name="roster_id" class="recreate_roster_id">
                    <div class="mb-3">
                        <label for="startDate" class="col-form-label">Roster Start Date:</label>
                        <input type="text" name="start_date" id="startdatepicker" class="form-control flatpickr-input border-gray-300 rounded-lg p-2 text-sm" data-provider="flatpickr" data-date-format="d M, Y" readonly="readonly">
                    </div>
                    <div class="mb-3">
                        <label for="endDate" class="col-form-label">Roster End Date:</label>
                        <input type="text" name="end_date" id="enddatepicker" class="form-control flatpickr-input border-gray-300 rounded-lg p-2 text-sm" data-provider="flatpickr" data-date-format="d M, Y" readonly="readonly">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light px-3 py-1.5 text-sm" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success px-3 py-1.5 text-sm">Recreate</button>
                </div>
            </form>
        </div>
    </div>
</div>


<script>
// Remove roster localstorage that we save while creating
window.onload = function() {
    const keysToRemove = Object.keys(localStorage).filter(key => key.startsWith('emp_'));
    keysToRemove.forEach(key => localStorage.removeItem(key));
};

$(document).ready(function(){
    // Automatically close flash messages after 5 seconds
    setTimeout(function() {
        $(".alert").fadeOut("slow");
    }, 4000);
  
    flatpickr("#startdatepicker", {
        dateFormat: "d M, Y",
        disable: [
            function(date) {
                return (date.getDay() !== 1);
            }
        ]
    });
    
    flatpickr("#enddatepicker", {
        dateFormat: "d M, Y",
        disable: [
            function(date) {
                return (date.getDay() !== 0);
            }
        ]
    });

    $('#recreateRosterForm').on('submit', function() {
        $('#loaderContainer').show();
    });
});

function showRosterRecreateModal(roster_id){
    $(".recreate_roster_id").val(roster_id);
    $("#recreateRosterModal").modal("show");
}
</script>

<script>
$('#rosterListDatatable').DataTable({
    paging: false,
    lengthChange: false,
    info: false,
    columnDefs: [{ orderable: false, targets: [3] }],
    order: [[0, 'desc']],
    language: { emptyTable: 'No rosters found.' }
});

$(document).on("click", ".remove-item-btn", function(e) {
    e.preventDefault();
    let rosterId = $(this).attr('data-rel-id');
    Swal.fire({
        title: "Are you sure?",
        icon: "warning",
        showCancelButton: true,
        confirmButtonClass: "btn btn-primary w-xs me-2 mt-2",
        cancelButtonClass: "btn btn-danger w-xs mt-2",
        confirmButtonText: "Yes, delete it!",
        buttonsStyling: false,
        showCloseButton: true,
    }).then(function (e) {
        if (e.value) {
            $.ajax({
                type: "POST",
                url: "/HR/Roster/deleteRoster",
                data: 'rosterId=' + rosterId,
                success: function(data){
                    $('#row_' + rosterId).remove();
                }
            });
        }
    });
});
</script>
 