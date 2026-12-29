 <div class="main-content">
                <div class="page-content">
                    <div class="container-fluid">
                    
           <div class="col-12">
               <div class="alert alert-success fade show" role="alert" style="display:none">
                   Area Added Succesfully
                    </div>
                    </div>
                      

                        <div class="row">
                            <div class="col-lg-12">
                                <div class="card">
                                  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
  <h5 class="card-title mb-0 text-black">Manage Prep Areas</h5>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#flipModal"> <i class="ri-add-line"></i> Add Area </button>
    <button type="button" class="btn btn-primary" id="editModal" data-bs-toggle="modal" data-bs-target="#flipEditModal" style="display:none"></button>
  </div>
</div>

<div class="card-body">
                                        <div id="siteList">
                                            <div class="table-responsive">
                                                <table class="table nowrap table-striped align-middle" id="prepListDatatable">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th class="sort" data-sort="prep_name">Area Name</th>
                                                            <th class="sort" data-sort="site_name">Site Name</th>
                                                            <th class="sort" data-sort="prep_name">Color Code</th>
                                                            <th class="sort" data-sort="status">Status</th>
                                                            <th class="no-sort" >Action</th>
                                                            </tr>
                                                    </thead>
                                                     <tbody class="list form-check-all" id="sortable">
                                                        <?php if(!empty($prep_detail)) {  ?>
                                                        <?php foreach($prep_detail as $prep){   ?>
                                                        <tr id="row_<?php echo  $prep['id']; ?>" >
                                                            <td class="customer_name"><?php echo $prep['prep_name']; ?></td>
                                                             <td class="customer_name"><?php echo $prep['site_name']; ?></td>
                                                             <td class="color">
                                                                <?php $swatch = array('bg-purple-500' => '#a855f7', 'bg-blue-500' => '#3b82f6', 'bg-green-500' => '#22c55e', 'bg-orange-500' => '#f97316', 'bg-orange-600' => '#eab308', 'bg-red-500' => '#ef4444', 'bg-blue-600' => '#1e3a8a'); ?>
                                                                <?php if (isset($swatch[$prep['color']])) { ?>
                                                                    <div class="p-2 w-25" style="background-color:<?php echo $swatch[$prep['color']]; ?>" title="Color code"></div>
                                                                <?php } else { ?>
                                                                    <span>Not set</span>
                                                                <?php } ?>
                                                             </td>

                                                            <td><div class="form-check form-switch form-switch-custom form-switch-success">
                                                    <input class="form-check-input toggle-demo" type="checkbox" role="switch" id="<?php echo  $prep['id']; ?>" <?php if(isset($prep['status']) && $prep['status']  == '1'){ echo 'checked'; }?>>
                                                    
                                                </div>
                                            </td>
                                            
                                                            <td>
                                                             <div class="d-flex gap-2">
                                                                    <div class="edit">
                                                                        <a class="btn btn-sm btn-primary edit-item-btn"  onclick="showEditModal(<?php echo htmlspecialchars(json_encode((string) $prep['prep_name']), ENT_QUOTES); ?>,<?php echo (int) $prep['site_id']; ?>,<?php echo (int) $prep['id']; ?>,<?php echo htmlspecialchars(json_encode((string) $prep['color']), ENT_QUOTES); ?>)">Edit</a>
                                                                    </div>
                                                                    <div class="remove">
                                                                        <a class="btn btn-sm btn-danger remove-item-btn"  data-rel-id="<?php echo  $prep['id']; ?>">Delete</a>
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                        <?php } ?>
                                                          <?php } ?>
                                                    </tbody>
                                                </table>
                                                <div class="noresult" style="display: none">
                                                    <div class="text-center">
                                                        <lord-icon src="https://cdn.lordicon.com/msoeawqm.json" trigger="loop"
                                                            colors="primary:#121331,secondary:#08a88a" style="width:75px;height:75px">
                                                        </lord-icon>
                                                        <h5 class="mt-2">Sorry! No Result Found</h5>
                                                       <p class="text-muted mb-0">We did not find any record for you search.</p>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                           
                                        </div>
                                    </div><!-- end card -->
                                </div>
                                <!-- end col -->
                            </div>
                            <!-- end col -->
                        </div>
                        </div>
                    <!-- container-fluid -->
                </div>
                <!-- End Page-content -->

               
            </div>
 
         <?php 
      $colors = array(
    "bg-purple-500" => "Purple",
    "bg-blue-500" => "Blue",
    "bg-green-500" => "Green",
    "bg-orange-500" => "Orange",
    "bg-orange-600" => "Yellow",
    "bg-red-500" => "Red",
    "bg-blue-600" => "Navy"
); 
      ?>

        <div id="flipModal" class="modal fade flip" tabindex="-1" aria-labelledby="flipModalLabel" aria-hidden="true" style="display: none;">
                                                   <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0">
                                                <div class="modal-header bg-soft-info p-3">
                                                    <h5 class="modal-title" id="exampleModalLabel">Add Area </h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="close-modal"></button>
                                                </div>
                                                <form class="tablelist-form prepAdd" autocomplete="off">
                                                    <div class="modal-body">
                                                        <input type="hidden" id="id-field">
                                                        <div class="row g-3">
                                                            <div class="col-lg-12">
                                                                <div class="text-center">
                                                                    <div class="position-relative d-inline-block">
                                                                        <div class="position-absolute  bottom-0 end-0">
                                                                            <input class="form-control d-none" value="" id="customer-image-input" type="file" accept="image/png, image/gif, image/jpeg">
                                                                        </div>
                                                                       
                                                                    </div>
                                                                </div>
                                                               
                                                                    <label for="name-field" class="form-label">Area Name</label>
                                                                    <input type="text"  name="prep_name" id="input_prep_name" class="form-control" placeholder="Enter prep area name" required="">
                                                                <div class="invalid-feedback prepNameError" style="display:none">
                                                                    Please enter  area name
                                                                    </div>
                                                               
                                                                
                                            <div class="col-md-12">
                                            <h6 class="fw-semibold">Select Site</h6>
                                            <select class="js-example-basic-single" name="site_id" id="site_id">
                                                <?php if(isset($site_detail) && !empty($site_detail)) { ?>
                                                <?php foreach($site_detail as $site){  ?>
                                           <option value="<?php echo $site['id'] ?>"><?php echo $site['site_name'] ?></option>        
                                                <?php } ?>
                                                 <?php } ?>
                                               
                                            </select>
                                        </div>
                                       
                                           <div class="col-md-12">
    <h6 class="fw-semibold">Select Color</h6>
    <select class="form-select" name="color" id="color">
        <option value="" selected> Select prep area color</option>
        <?php if(isset($colors) && !empty($colors)) { ?>
            <?php foreach($colors as $code => $name) { ?>
                <option value="<?php echo $code; ?>" class=".<?php echo $code; ?>"><?php echo $name; ?></option>
            <?php } ?>
        <?php } ?>
    </select>
</div>

                                           </div>
                                                            
                                                           
                                                          
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer" style="display: block;">
                                                        <div class="hstack gap-2 justify-content-end">
                                                            <button type="button" class="btn btn-light pm-btn pm-cancel" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="button" class="btn btn-primary submitButtonSite pm-btn" onclick="addPrep()">Add </button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                                </div>
        <div id="flipEditModal" class="modal fade flip"  role="dialog">
                                                   <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0">
                                                <div class="modal-header bg-soft-info p-3">
                                                    <h5 class="modal-title" id="exampleModalLabel">Update Area</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="close-modal"></button>
                                                </div>
                                                <form class="tablelist-form" autocomplete="off">
                                                    <div class="modal-body">
                                                        <input type="hidden" id="id-field">
                                                        <div class="row g-3">
                                                            <div class="col-lg-12">
                                                                <div class="text-center">
                                                                    <div class="position-relative d-inline-block">
                                                                        <div class="position-absolute  bottom-0 end-0">
                                                                            <input class="form-control d-none" value="" id="customer-image-input" type="file" accept="image/png, image/gif, image/jpeg">
                                                                        </div>
                                                                      
                                                                    </div>
                                                                </div>
                                                                <div>
                                                                    <label for="name-field" class="form-label">Area Name</label>
                                                                    <input type="hidden" id="prepIdToUpdate" value="">
                                                                    <input type="text" id="edited_input_prep_name" name="prep_name" class="form-control" placeholder="Enter prep area name" required="">
                                                                <div class="invalid-feedback prepNameError" style="display:none">
                                                                    Please enter area name
                                                                    </div>
                                                                </div>
                                                                
                                             <div class="col-md-12">
                                            <h6 class="fw-semibold">Select Site</h6>
                                            <select class="form-control" name="site_id" id="edited_site_id">
                                                <?php if(isset($site_detail) && !empty($site_detail)) { ?>
                                                <?php foreach($site_detail as $site){  ?>
                                           <option value="<?php echo $site['id'] ?>"><?php echo $site['site_name'] ?></option>        
                                                <?php } ?>
                                                 <?php } ?>
                                               
                                            </select>
                                        </div>
                                        
                                        
                                           <div class="col-md-12">
    <h6 class="fw-semibold">Select Color</h6>
    <select class="form-select" name="color" id="edited_color">
        <option value="" selected> Select prep area color</option>
        <?php if(isset($colors) && !empty($colors)) { ?>
            <?php foreach($colors as $code => $name) { ?>
                <option value="<?php echo $code; ?>" class=".<?php echo $code; ?>"><?php echo $name; ?></option>
            <?php } ?>
        <?php } ?>
    </select>
</div>
                                        
                                        
                                                            </div>
                                                            
                                                           
                                                          
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer" style="display: block;">
                                                        <div class="hstack gap-2 justify-content-end">
                                                            <button type="button" class="btn btn-light pm-btn pm-cancel" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="button" class="btn btn-green submitButtonSite pm-btn" onclick="updatePrep()">Save </button>
                                                        </div>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                                </div>
     
      
       
        <script>
     $(document).on("click", ".remove-item-btn" , function() {
                var id = $(this).attr('data-rel-id');
                    Swal.fire({
                      title: "Are you sure?",
                      icon: "warning",
                      showCancelButton: !0,
                      confirmButtonClass: "btn btn-danger w-xs me-2 mt-2",
                      cancelButtonClass: "btn btn-light w-xs mt-2",
                      confirmButtonText: "Yes, delete it!",
                      buttonsStyling: !1,
                      showCloseButton: !0,
                  }).then(function (e) {
                      if (e.value) {
                        $.ajax({
                            type: "POST",
                            url: "Prep/delete",
                            data:'id='+id,
                            success: function(data){
                              $('#row_'+id).remove();
                            }
                        });
                      }
                  })
                
                
            });
            
      $('#prepListDatatable').DataTable({
                 paging: false,
    lengthChange: false,
    info: false,
                 ordering: false,
                "columnDefs": [ {
                  "targets"  : 'no-sort',
                  "orderable": false
                }]
        });
        
        function showEditModal(prepName,site_id,prepId,colorClass){
            console.log("site_id",site_id);
            $("#edited_input_prep_name").val(prepName);
            $("#edited_color").val(colorClass);
            $("#edited_site_id").val(site_id);
            $("#prepIdToUpdate").val(prepId)
           $("#flipEditModal").modal('show');
        }
       function addPrep(){
            let prepName = $("#input_prep_name").val()
            if(prepName == ''){
               $(".prepNameError").show();
               return false;
            }else{
                $(".submitButtonSite").html("Loading...")
            }
           let formData = $(".prepAdd").serialize();
            $.ajax({
                 type: "POST",
                 url: "/HR/prep/add",
                 data:formData,
                 success: function(data){
                    location.reload();
                }
                });
        }
        function updatePrep(){
            let prepName = $("#edited_input_prep_name").val();
            let colorClass = $("#edited_color").val();
            
            let siteId = $("#edited_site_id").val()
            console.log("edited_input_prep_name",edited_input_prep_name)
            let id = $("#prepIdToUpdate").val()
            if(prepName == ''){
               $(".prepNameError").show();
               return false;
            }else{
                $(".submitButtonSite").html("Loading...")
            }
            $.ajax({
                 type: "POST",
                 url: "Prep/updatePrep",
                 data: { prep_name: prepName, id: id, site_id: siteId, color: colorClass },
                 success: function(data){
                    location.reload();
                }
                });
        }
        
        $(document).ready(()=>{
            setTimeout(()=>{
              $(".alert-success").fadeOut();   
            },7000);
        })
        $('.toggle-demo').on('change',function() {
         let id = $(this).attr('id');
        
        let status = 1;
     if($(this).prop('checked')){
          status = 1;
     }else{
          status = 0;
         
     }
     
      $.ajax({
      type: "POST",
      enctype: 'multipart/form-data',
        url: "Prep/change_status",
        data: {"status":status,"id":id},
        success: function(data){
                 console.log(data);
                //  location.reload();
        }
    });
    })   
    
    $(function() {
    // Make the table rows sortable
    $("#sortable").sortable({
      
        update: function(event, ui) {
            let sortOrder = $(this).sortable("toArray", { attribute: "id" });

            $.ajax({
                url: "/Temp/Prep/updateSortOrder",
                type: "POST",
                data: { order: sortOrder },
                success: function(response) {
                    console.log("Order updated successfully");
                },
                error: function() {
        
                    console.log("Error updating order");
                }
            });
        }
    });
    
});
        </script>
 