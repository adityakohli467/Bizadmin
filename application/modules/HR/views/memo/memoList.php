<?php
$empNames = [];
foreach ((!empty($empLists) ? $empLists : []) as $e) { $empNames[$e['emp_id']] = trim($e['first_name'].' '.$e['last_name']); }
$positionNames = [];
foreach ((!empty($positionLists) ? $positionLists : []) as $p) { $positionNames[$p['position_id']] = $p['position_name']; }
?>
<style>
    .memo-subject { color:#000; font-weight:600; }
    .memo-subject:hover, .memo-subject:focus { color: rgba(var(--vz-link-color-rgb), 1); text-decoration: underline; }
    .memo-preview { max-width:380px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .memoBody { max-height:45vh; overflow:auto; word-break:break-word; }
</style>

<div class="main-content">
  <div class="page-content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-lg-12">
          <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
              <h5 class="card-title mb-0 text-black">Memos</h5>
              <div class="d-flex gap-2">
                <?php if ($canManageMemos) { ?>
                <button type="button" class="btn btn-danger d-none" id="deleteSelectedBtn" data-bs-toggle="modal" data-bs-target="#removeItemModal">
                  <i class="ri-delete-bin-5-line"></i> Delete Selected
                </button>
                <?php } ?>
                <?php if ($canManageMemos) { ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#composemodal">
                  <i class="ri-add-line"></i> New Memo
                </button>
                <?php } ?>
              </div>
            </div>

            <div class="card-body">
              <div class="table-responsive">
                <table id="memoList" class="table nowrap table-striped align-middle" style="width:100%">
                  <thead class="table-light">
                    <tr>
                      <?php if ($canManageMemos) { ?>
                      <th style="width:10px;"><div class="form-check"><input class="form-check-input fs-15" type="checkbox" id="checkall"></div></th>
                      <?php } ?>
                      <th>Subject</th>
                      <th>Message</th>
                      <?php if ($canManageMemos) { ?>
                      <th>Sent To</th>
                      <?php } ?>
                      <th>Date</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php foreach ((!empty($memoLists) ? $memoLists : []) as $memo) {
                      $id = (int) $memo['memo_id'];
                      $preview = trim(html_entity_decode(strip_tags(str_replace('<', ' <', (string) $memo['message'])), ENT_QUOTES, 'UTF-8'));

                      $sentTo = [];
                      if (!empty($memo['sendToAllEmp'])) {
                          $sentTo[] = 'All employees';
                      } else {
                          foreach (array_filter(explode(',', (string) $memo['position_ids'])) as $pid) {
                              if (isset($positionNames[$pid])) { $sentTo[] = $positionNames[$pid]; }
                          }
                          foreach (isset($memoRecipients[$id]) ? $memoRecipients[$id] : [] as $empId) {
                              if (isset($empNames[$empId])) { $sentTo[] = $empNames[$empId]; }
                          }
                      }
                      $sentToText = implode(', ', $sentTo);

                      $ts = strtotime((string) $memo['date_added']);
                      $hasDate = $ts !== false && strpos((string) $memo['date_added'], '0000-00-00') !== 0;
                  ?>
                    <tr>
                      <?php if ($canManageMemos) { ?>
                      <td><div class="form-check"><input class="form-check-input fs-15 memo-check" type="checkbox" value="<?php echo $id; ?>"></div></td>
                      <?php } ?>
                      <td>
                        <a href="#" class="memo-subject memo-view" data-id="<?php echo $id; ?>" data-bs-toggle="modal" data-bs-target="#viewMemoModal"><?php echo htmlspecialchars((string) $memo['subject'] !== '' ? $memo['subject'] : '(No subject)'); ?></a>
                        <template class="memo-message"><?php echo $memo['message']; ?></template>
                      </td>
                      <td><div class="memo-preview"><?php echo htmlspecialchars($preview); ?></div></td>
                      <?php if ($canManageMemos) { ?>
                      <td title="<?php echo htmlspecialchars($sentToText); ?>">
                        <?php
                        if (empty($sentTo)) { echo '-'; }
                        else {
                            echo htmlspecialchars(implode(', ', array_slice($sentTo, 0, 2)));
                            if (count($sentTo) > 2) { echo ' <span class="badge bg-info-subtle text-info">+' . (count($sentTo) - 2) . '</span>'; }
                        }
                        ?>
                      </td>
                      <?php } ?>
                      <td data-order="<?php echo $hasDate ? date('Y-m-d', $ts) : ''; ?>"><?php echo $hasDate ? date('d-m-Y', $ts) : '-'; ?></td>
                      <td>
                        <ul class="list-inline hstack gap-2 mb-0">
                          <li class="list-inline-item">
                            <a href="#" class="text-success d-inline-block memo-view" title="View" data-id="<?php echo $id; ?>" data-bs-toggle="modal" data-bs-target="#viewMemoModal"><i class="ri-eye-fill fs-16"></i></a>
                          </li>
                          <?php if ($canManageMemos) { ?>
                          <li class="list-inline-item">
                            <a href="#" class="text-danger d-inline-block memo-delete" title="Remove" data-id="<?php echo $id; ?>" data-bs-toggle="modal" data-bs-target="#removeItemModal"><i class="ri-delete-bin-5-fill fs-16"></i></a>
                          </li>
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

    <div class="modal fade" id="viewMemoModal" tabindex="-1" aria-labelledby="viewMemoTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header p-3 bg-light">
                    <h5 class="modal-title text-black" id="viewMemoTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="memoBody text-body mb-3"></div>
                    <?php if ($canManageMemos) { ?>
                    <form class="memoCommentsForm">
                        <input type="hidden" class="selectedMemoId" name="memo_id">
                        <label for="memoComments" class="form-label">Comments:</label>
                        <textarea class="form-control mb-2" name="memoComments" id="memoComments" rows="3" placeholder="Enter message"></textarea>
                        <div class="text-end">
                            <button type="button" class="btn btn-success" onclick="addMemoComments(this)"><i class="ri-send-plane-2-fill align-bottom"></i> Reply</button>
                        </div>
                    </form>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($canManageMemos) { ?>
    <div class="modal fade" id="composemodal" tabindex="-1" role="dialog" aria-labelledby="composemodalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header p-3 bg-light">
                    <h5 class="modal-title" id="composemodalTitle">New Memo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form class="newMemo">
                     <div class="mb-3">   
                     <div class="form-check form-check-success mb-3">
                     <input class="form-check-input" type="checkbox" id="sendToAllEmp" name="sendToAllEmp">
                      <label class="form-check-label" for="sendToAllEmp">Send to all employees</label>
                     </div> 
                     </div>
                     <div class="mb-3 selectedMemo">
                     <label for="choices-multiple-remove-button" class="form-label text-black">Employees</label>
                     <select class="form-control" id="choices-multiple-remove-button" data-choices data-choices-removeItem  multiple>
                     <?php if(isset($empLists) && !empty($empLists)) {  ?>
                     <?php foreach($empLists as $empList) {  ?>
                     <option value="<?php echo $empList['emp_id'] ?>"><?php echo $empList['first_name'].' '.$empList['last_name'] ?></option>
                     <?php } ?>
                     <?php } ?>
                    </select>
                    </div>
                    
                    <div class="mb-3 selectedMemo">
                     <label for="choices-multiple-remove-button" class="form-label text-black">Positions</label>
                     <select class="form-control" name="position_ids[]" id="choices-multiple-remove-button-pids" data-choices data-choices-removeItem  multiple>
                     <?php if(isset($positionLists) && !empty($positionLists)) {  ?>
                     <?php foreach($positionLists as $positionList) {  ?>
                     <option value="<?php echo $positionList['position_id'] ?>"><?php echo $positionList['position_name']; ?></option>
                     <?php } ?>
                     <?php } ?>
                    </select>
                    </div>
                                            

                        <div class="mb-3">
                            <input type="text" class="form-control" placeholder="Subject" name="subject">
                        </div>
                        <div class="ck-editor-reverse">
                            <div id="email-editor"></div>
                        </div>

                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><i class="ri-delete-back-2-fill"></i> Discard</button>

                    <div class="btn-group">
                        <button type="button" class="btn btn-success sendMemoBtn"><i class="ri-send-plane-fill"></i> Send</button>
                       
                        <!--<ul class="dropdown-menu dropdown-menu-end">-->
                        <!--    <li><a class="dropdown-item" href="#"><i class="ri-timer-line text-muted me-1 align-bottom"></i> Schedule Send</a></li>-->
                        <!--</ul>-->
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php } ?>

    <div id="removeItemModal" class="modal fade zoomIn" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-white">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="btn-close"></button>
                </div>
                <div class="modal-body">
                    <div class="mt-2 text-center">
                        <lord-icon src="https://cdn.lordicon.com/gsqxdxog.json" trigger="loop" colors="primary:#7C5CC4,secondary:#f06548" style="width:100px;height:100px"></lord-icon>
                        <div class="mt-4 pt-2 fs-14 mx-4 mx-sm-5">
                            <h4>Are you Sure ?</h4>
                            <p class="text-black mx-4 mb-0">Are you Sure You want to Remove this Record ?</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 justify-content-center mt-4 mb-2">
                        <button type="button" class="btn w-sm btn-light" data-bs-dismiss="modal">Close</button>
                        <button type="button" class="btn w-sm btn-danger " id="delete-record">Yes, Delete It!</button>
                    </div>
                </div>

            </div><!-- /.modal-content -->
        </div><!-- /.modal-dialog -->
    </div><!-- /.modal -->

    
<script>
let editor;

<?php if ($canManageMemos) { ?>
ClassicEditor
    .create(document.querySelector('#email-editor'))
    .then(newEditor => {
        editor = newEditor;
        editor.ui.view.editable.element.style.height = '200px';
    })
    .catch(error => { console.error(error); });
<?php } ?>

$(function () {
    const table = $('#memoList').DataTable({
        paging: false,
        lengthChange: false,
        info: false,
        order: [[<?php echo $canManageMemos ? 4 : 2; ?>, 'desc']],
        columnDefs: [{ orderable: false, targets: <?php echo $canManageMemos ? '[0, 5]' : '[3]'; ?> }],
        language: { emptyTable: 'No memos yet' }
    });
    let idsToDelete = [];

    function checkedIds() {
        return table.$('.memo-check:checked').map(function () { return this.value; }).get();
    }
    function syncSelection() {
        const total = table.$('.memo-check').length, checked = checkedIds().length;
        $('#deleteSelectedBtn').toggleClass('d-none', checked === 0);
        $('#checkall').prop('checked', total > 0 && checked === total)
                      .prop('indeterminate', checked > 0 && checked < total);
    }

    $('#checkall').on('change', function () {
        table.$('.memo-check').prop('checked', this.checked);
        syncSelection();
    });
    $('#memoList').on('change', '.memo-check', syncSelection);

    $('#memoList').on('click', '.memo-view', function (e) {
        e.preventDefault();
        const row = $(this).closest('tr');
        $('#viewMemoTitle').text(row.find('.memo-subject').text());
        $('.memoBody').empty().append(row.find('template.memo-message')[0].content.cloneNode(true));
        $('.selectedMemoId').val($(this).data('id'));
        $('#memoComments').val('');
    });

    $('#memoList').on('click', '.memo-delete', function (e) {
        e.preventDefault();
        idsToDelete = [String($(this).data('id'))];
    });
    $('#deleteSelectedBtn').on('click', function () { idsToDelete = checkedIds(); });

    $('#delete-record').on('click', function () {
        if (!idsToDelete.length) { return; }
        $.ajax({
            url: '/HR/memo/deleteMemo',
            type: 'POST',
            data: { values: idsToDelete },
            success: function () { location.reload(); },
            error: function () { alert('Could not delete the memo. Please try again.'); }
        });
    });
});

$('#sendToAllEmp').change(function () {
    $('.selectedMemo').toggleClass('d-none', this.checked);
});

$('.sendMemoBtn').on('click', function () {
    if ($('#sendToAllEmp').is(':checked')) {
        $('#choices-multiple-remove-button').val('');
        $('#choices-multiple-remove-button-pids').val('');
    }
    const $button = $(this);
    const formData = new FormData($('.newMemo')[0]);
    formData.append('editorData', editor.getData());
    formData.append('emp_ids[]', $('#choices-multiple-remove-button').val());
    $button.prop('disabled', true).html('Sending...');
    $.ajax({
        url: '/HR/memo/sendMemo',
        method: 'post',
        data: formData,
        contentType: false,
        processData: false,
        success: function () {
            $button.html('Memo Sent');
            location.reload();
        },
        error: function () {
            $button.prop('disabled', false).html('<i class="ri-send-plane-fill"></i> Send');
            alert('Could not send the memo. Please try again.');
        }
    });
});

function addMemoComments(obj) {
    const $button = $(obj);
    $button.html('<i class="ri-send-plane-2-fill align-bottom"></i> Sending...');
    $.ajax({
        url: '/HR/memo/addMemoComments',
        type: 'POST',
        processData: false,
        contentType: false,
        data: new FormData($('.memoCommentsForm')[0]),
        complete: function () {
            $button.html('<i class="ri-send-plane-2-fill align-bottom"></i> Reply');
        }
    });
}
</script>
