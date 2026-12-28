<div class="main-content">
  <div class="page-content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-lg-12">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
              <h5 class="card-title mb-0 text-black">Timesheets</h5>
              <div class="d-flex gap-2 flex-wrap">
                <button type="button" id="downloadTxtBtn" class="btn btn-outline-primary"><i class="ri-download-2-line"></i> Download TXT</button>
                <button type="button" id="downloadExcelBtn" class="btn btn-outline-primary"><i class="ri-download-2-line"></i> Download CSV</button>
                <a href="/HR/addTimesheetWithoutRoster" class="btn btn-primary"><i class="ri-add-line"></i> Add Timesheet</a>
              </div>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table id="timesheetListTable" class="table nowrap table-striped align-middle" style="width:100%">
                  <thead class="table-light">
                    <tr>
                      <th style="width:10px;"><div class="form-check"><input type="checkbox" class="form-check-input fs-15" id="selectAllTimesheets" title="Select All"></div></th>
                      <th>Timesheet Week</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php foreach ((!empty($timesheets) && is_array($timesheets) ? $timesheets : []) as $t) {
                      $date_from = isset($t['date_from']) ? $t['date_from'] : '';
                      $date_to   = isset($t['date_to']) ? $t['date_to'] : '';
                      $fromFormatted = !empty($date_from) ? date("jS F", strtotime($date_from)) : '';
                      $toFormatted   = !empty($date_to) ? date("jS F", strtotime($date_to)) : '';
                  ?>
                    <tr>
                      <td><div class="form-check"><input type="checkbox" class="form-check-input fs-15 timesheet-checkbox" data-date-from="<?= htmlspecialchars($date_from) ?>" data-date-to="<?= htmlspecialchars($date_to) ?>"></div></td>
                      <td data-order="<?= htmlspecialchars($date_from) ?>"><?= $fromFormatted . ' – ' . $toFormatted ?></td>
                      <td>
                        <ul class="list-inline hstack gap-2 mb-0">
                          <?php if (isset($generalConfigData['timesheetWORoster_toggle']) && $generalConfigData['timesheetWORoster_toggle'] == 1) { ?>
                          <li class="list-inline-item"><a href="/HR/viewTimesheetWithoutRoster/<?php echo $t["id"]; ?>" class="text-success d-inline-block" title="View"><i class="ri-eye-fill fs-16"></i></a></li>
                          <li class="list-inline-item"><a href="/HR/addTimesheetWithoutRoster/<?php echo $t["id"]; ?>" class="text-success d-inline-block" title="Edit"><i class="ri-pencil-fill fs-16"></i></a></li>
                          <li class="list-inline-item"><a href="#" class="text-success d-inline-block" title="Recreate" onclick="showTimesheetRecreateModal(<?php echo $t["id"]; ?>); return false;"><i class="ri-file-copy-fill fs-16"></i></a></li>
                          <?php } ?>
                          <li class="list-inline-item"><a href="/HR/viewWeeklyTimesheet/<?php echo $date_from; ?>/<?php echo $date_to; ?>" class="text-success d-inline-block" title="Manage Timesheets"><i class="ri-time-fill fs-16"></i></a></li>
                          <li class="list-inline-item"><a href="/HR/Timesheet/payrollCalculation/<?php echo $t["id"]; ?>" class="text-success d-inline-block" title="Payroll"><i class="ri-calculator-fill fs-16"></i></a></li>
                          <li class="list-inline-item"><a href="/HR/Timesheet/downloadWeeklyReport/<?php echo $date_from; ?>/<?php echo $date_to; ?>" class="text-success d-inline-block" title="Download Report"><i class="ri-download-2-fill fs-16"></i></a></li>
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

<!-- Hidden form for bulk TXT export -->
<form id="bulkExportForm" method="POST" action="<?php echo base_url('HR/Timesheet/exportTimesheetTXBulk'); ?>" style="display:none;"></form>
<!-- Hidden form for bulk Excel export -->
<form id="bulkExcelExportForm" method="POST" action="<?php echo base_url('HR/Timesheet/exportTimesheetExcelBulk'); ?>" style="display:none;"></form>

<div class="modal fade" id="recreateTimesheetModal" tabindex="-1" aria-labelledby="recreateRoster" style="display: none;" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="recreateRoster">Select date for timesheet</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form  method="post" id="recreateTimesheetForm">
                    <div class="modal-body">
                        <input type="hidden" name="recreate_timesheet_id" class="recreate_timesheet_id">
                        <div class="mb-3">
                            <label for="startDate" class="col-form-label"> Start Date:</label>
                            <input type="text" name="start_date" id="startdatepicker" class="form-control flatpickr-input border-gray-300 rounded-lg p-2 text-sm" data-provider="flatpickr" data-date-format="d M, Y" readonly="readonly">
                        </div>
                        <div class="mb-3">
                            <label for="endDate" class="col-form-label"> End Date:</label>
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

function showTimesheetRecreateModal(roster_id) {
            $(".recreate_timesheet_id").val(roster_id);
            $("#recreateTimesheetModal").modal("show");
        }

const timesheetTable = $('#timesheetListTable').DataTable({
    paging: false,
    lengthChange: false,
    info: false,
    columnDefs: [{ orderable: false, targets: [0, 2] }],
    order: [[1, 'desc']],
    language: { emptyTable: 'No timesheets found.' }
});

// Select All applies to the rows matching the search
$('#selectAllTimesheets').on('change', function() {
    timesheetTable.$('.timesheet-checkbox', { search: 'applied' }).prop('checked', this.checked);
});

$('#timesheetListTable').on('change', '.timesheet-checkbox', function() {
    var shown = timesheetTable.$('.timesheet-checkbox', { search: 'applied' });
    $('#selectAllTimesheets').prop('checked', shown.length > 0 && shown.length === shown.filter(':checked').length);
});

// Download TXT for selected timesheets
$('#downloadTxtBtn').on('click', function() {
    var checked = timesheetTable.$('.timesheet-checkbox:checked');
    if (checked.length === 0) {
        alert('Please select at least one timesheet week to download.');
        return;
    }

    var form = $('#bulkExportForm');
    form.empty();

    checked.each(function() {
        var dateFrom = $(this).data('date-from');
        var dateTo = $(this).data('date-to');
        form.append('<input type="hidden" name="date_from[]" value="' + dateFrom + '">');
        form.append('<input type="hidden" name="date_to[]" value="' + dateTo + '">');
    });

    form.submit();
});

// Download Excel for selected timesheets
$('#downloadExcelBtn').on('click', function() {
    var checked = timesheetTable.$('.timesheet-checkbox:checked');
    if (checked.length === 0) {
        alert('Please select at least one timesheet week to download.');
        return;
    }

    var form = $('#bulkExcelExportForm');
    form.empty();

    checked.each(function() {
        var dateFrom = $(this).data('date-from');
        var dateTo = $(this).data('date-to');
        form.append('<input type="hidden" name="date_from[]" value="' + dateFrom + '">');
        form.append('<input type="hidden" name="date_to[]" value="' + dateTo + '">');
    });

    form.submit();
});
        
        
 $(document).ready(function() {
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

            $('#recreateTimesheetForm').on('submit', function() {
                $('#loaderContainer').show();
            });
        });
        
</script>
<script>
// Recreate timesheet 
$(document).ready(function() {
    $('#recreateTimesheetForm').on('submit', function(e) {
        e.preventDefault();

        let formData = new FormData(this);

        $.ajax({
            url: '<?php echo base_url("HR/Timesheet/recreateTimesheet"); ?>',
            type: 'POST',
            data: formData,
            dataType: 'json',
            contentType: false,
            processData: false,
            success: function(res) {
                if (res.status === 'error') {
                    alert(res.message);
                } else if (res.status === 'success') {
                    alert('Timesheet recreated successfully');
                    setTimeout(() => {
                     location.reload(true);   
                    }, 1000);
                }
            },
            error: function() {
                 alert('Something went wrong. Please try again.');
               
            }
        });
    });

  
});
</script>
