<div class="container-fluid mb-5" style="margin-top: 130px !important;">
   <div class="row">
                        <div class="col-12 tempDiv">
                            <div class="card">
                              <div class="card-header align-items-center d-flex">
                               <h4 class="card-title mb-0 flex-grow-1 text-faded">Equipment Temperature History</h4>   
                                  
                                   </div>  
                                
                                 <div class="card-body">
                                     <?php if($this->session->flashdata('historyError')) { ?>
                                     <div class="alert alert-warning" role="alert">
                                        <?php echo $this->session->flashdata('historyError'); ?>
                                     </div>
                                     <?php } ?>
                                     <form id="tempHistoryFilterForm" action="<?php echo base_url('/Temp/home/historyData') ?>" method="post">
                                <div class="col-md-10 mt-2 d-flex gap-3">
                                    
                       <div class="date col-md-4">             
                      <label class="form-label mb-0 fw-semibold">Date</label>
                      <input type="text" required class="form-control flatpickr-input" id="historyDateRange" data-provider="flatpickr"  name="date_range" data-date-format="d M, Y" data-range-date="true"  placeholder="Select date" readonly="readonly">         
                      <small>Select a from and to date. You can view up to <strong>31 days</strong> at a time &ndash; a full calendar month is fine.</small>
                      <div class="mt-2 d-flex flex-wrap gap-2">
                          <button type="button" class="btn btn-sm btn-soft-primary rangeShortcut" data-range="thisWeek">This Week</button>
                          <button type="button" class="btn btn-sm btn-soft-primary rangeShortcut" data-range="thisMonth">This Month</button>
                          <button type="button" class="btn btn-sm btn-soft-primary rangeShortcut" data-range="lastMonth">Last Month</button>
                          <button type="button" class="btn btn-sm btn-soft-primary rangeShortcut" data-range="last30">Last 30 Days</button>
                      </div>
                      </div>
                       <div class="date col-md-4">  
                         <label class="form-label mb-0 fw-semibold">Site</label>
                       <select class="form-select siteDropdown" name="site_id">
                                             <option value=''> All Site</option>
                                                <?php if(!empty($site_detail)) { $count =0; foreach($site_detail as $sites) {  ?>
                                                <option  class="dropdown-item" href="#" value="<?php echo $sites['id'] ?>"><?php echo $sites['site_name'] ?></option>
                                                <?php $count++; } } ?>
                                       </select>
                                       </div>  
                      <div class="buttonTemp col-md-1 mt-3">
            <button type="submit" class="btn btn-success btn-label waves-effect waves-light"><i class="ri-check-double-line label-icon align-middle fs-16 me-2"></i> View</button>              
                    
                      </div>
                          
                     
                    </div>
                    </form>
                   
                                 
                                     
                                
                                 </div>
                                </div>
                                
                                </div>
                                
                                </div>
                                </div>

<script>
(function () {
    var MAX_DAYS = 31;                 // keep in sync with $maxHistoryDays in Temp/controllers/Home.php
    var MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

    function fmt(d) {
        return ('0' + d.getDate()).slice(-2) + ' ' + MONTHS[d.getMonth()] + ', ' + d.getFullYear();
    }

    function input() {
        return document.getElementById('historyDateRange');
    }

    // Set the range on the flatpickr instance when it exists, otherwise write the
    // text straight into the field (the server parses the text, not the instance).
    function setRange(from, to) {
        var el = input();
        if (!el) { return; }
        if (el._flatpickr) {
            el._flatpickr.setDate([from, to], true);
        } else {
            el.value = fmt(from) + ' to ' + fmt(to);
        }
    }

    function rangeFor(key) {
        var now = new Date(), from, to;
        if (key === 'thisWeek') {
            from = new Date(now); from.setDate(now.getDate() - now.getDay());   // Sunday
            to = new Date(from);  to.setDate(from.getDate() + 6);
        } else if (key === 'thisMonth') {
            from = new Date(now.getFullYear(), now.getMonth(), 1);
            to   = new Date(now.getFullYear(), now.getMonth() + 1, 0);
        } else if (key === 'lastMonth') {
            from = new Date(now.getFullYear(), now.getMonth() - 1, 1);
            to   = new Date(now.getFullYear(), now.getMonth(), 0);
        } else {                                                                // last30
            to = new Date(now);
            from = new Date(now); from.setDate(now.getDate() - 29);
        }
        return [from, to];
    }

    document.addEventListener('click', function (e) {
        var btn = e.target.closest ? e.target.closest('.rangeShortcut') : null;
        if (!btn) { return; }
        var r = rangeFor(btn.getAttribute('data-range'));
        setRange(r[0], r[1]);
    });

    // Block an over-long range before the round trip; the controller enforces it too.
    var form = document.getElementById('tempHistoryFilterForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            var el = input();
            if (!el || !el._flatpickr) { return; }
            var sel = el._flatpickr.selectedDates;
            if (sel.length !== 2) { return; }
            var days = Math.round((sel[1] - sel[0]) / 86400000) + 1;
            if (days > MAX_DAYS) {
                e.preventDefault();
                alert('Please select a range of ' + MAX_DAYS + ' days or less. You selected ' + days + ' days.');
            }
        });
    }
})();
</script>
