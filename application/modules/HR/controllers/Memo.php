<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Memo extends MY_Controller {

    function __construct() {
        parent::__construct();
        !$this->ion_auth->logged_in() ? redirect('auth/login', 'refresh') : '';
        // $this->load->helper('notification');
		$this->load->model('employee_model');
		$this->load->model('auth_model');
	    $this->load->model('common_model');
        $this->location_id = $this->session->userdata('location_id') ? $this->session->userdata('location_id') : ($this->session->userdata('User_location_ids') ? $this->session->userdata('User_location_ids')[0] : null);
        $this->tenantIdentifier = $this->session->userdata('tenantIdentifier');
        $this->roleId = get_logged_in_user_role($this->ion_auth,'id');

        // Employees can only read memos; sending and deleting is for admin/manager.
        // Method names are case-insensitive in PHP.
        if (!$this->canManageMemos() && !in_array(strtolower($this->router->fetch_method()), ['memolist', 'fetchmemolist'], true)) {
            show_error('You do not have permission to perform this action.', 403);
        }
    }

    private function canManageMemos()
    {
        return $this->ion_auth->is_admin() || $this->ion_auth->in_group(['manager']);
    }

    // Keep only the memos addressed to the logged-in employee: sent to everyone,
    // to one of their positions, or to them personally.
    private function memosForCurrentEmployee($memos)
    {
        $employee = $this->common_model->fetchRecordsDynamically('HR_employee', ['emp_id', 'primary_position'], ['userId' => $this->ion_auth->get_user_id()]);
        if (empty($employee)) {
            return [];
        }
        $empId = $employee[0]['emp_id'];

        $positionIds = array_column((array) $this->common_model->fetchRecordsDynamically('HR_emp_to_position', ['position_id'], ['emp_id' => $empId]), 'position_id');
        $positionIds[] = $employee[0]['primary_position'];
        $positionIds = array_filter(array_map('intval', $positionIds));

        $ownMemoIds = array_column((array) $this->common_model->fetchRecordsDynamically('HR_memo_to_employee', ['memo_id'], ['emp_id' => $empId]), 'memo_id');

        return array_values(array_filter($memos, function ($memo) use ($positionIds, $ownMemoIds) {
            $memoPositions = array_map('intval', explode(',', (string) $memo['position_ids']));
            return !empty($memo['sendToAllEmp'])
                || in_array($memo['memo_id'], $ownMemoIds)
                || count(array_intersect($memoPositions, $positionIds)) > 0;
        }));
    }
    
    function memoList(){
      $conditions = array('location_id' => $this->location_id, 'is_deleted' => '0');
      $empFields = ['emp_id','first_name','last_name'];
      $positionFields = ['position_id','position_name'];
      $data['positionLists'] = $this->common_model->fetchRecordsDynamically('HR_emp_position',$positionFields,$conditions);
      $data['empLists'] = $this->common_model->fetchRecordsDynamically('HR_employee',$empFields,$conditions);
      // Newest first, with the recipients of individually addressed memos.
      $memos = $this->common_model->fetchRecordsDynamically('HR_memo','',$conditions);
      $data['memoLists'] = !empty($memos) ? $memos : [];
      $data['canManageMemos'] = $this->canManageMemos();
      if (!$data['canManageMemos']) {
          $data['memoLists'] = $this->memosForCurrentEmployee($data['memoLists']);
          // the compose form is not rendered, so no staff list is needed
          $data['empLists'] = [];
      }
      usort($data['memoLists'], function ($a, $b) { return $b['memo_id'] <=> $a['memo_id']; });

      $data['memoRecipients'] = [];
      if (!empty($data['memoLists'])) {
          $rows = $this->tenantDb->where_in('memo_id', array_column($data['memoLists'], 'memo_id'))
                                 ->get('HR_memo_to_employee')->result_array();
          foreach ($rows as $row) {
              $data['memoRecipients'][$row['memo_id']][] = $row['emp_id'];
          }
      }
      $this->load->view('general/header');
	  $this->load->view('memo/memoList',$data);
	  $this->load->view('general/footer');
    }
    
    function sendMemo(){
        $data =array();
        $empIdsArray = array();
        $allEmp = false;
        $data['location_id'] = $this->location_id;
        $data['date_added'] = date('Y-m-d');
        $data['subject'] = (isset($_POST['subject']) ? $_POST['subject'] : '');
        if(isset($_POST['sendToAllEmp']) && $_POST['sendToAllEmp'] == 'on'){
            $data['sendToAllEmp'] = 1;
            $allEmp = true;
        }else if(isset($_POST['position_ids']) && !empty($_POST['position_ids'])){
        $data['position_ids'] = implode(",", $_POST['position_ids']);       
        }
       
      
        if(isset($_POST['editorData']) && $_POST['editorData'] != ''){
           $data['message'] = $_POST['editorData']; 
        }
        $memoId =$this->common_model->commonRecordCreate('HR_memo',$data);
        if(isset($_POST['emp_ids']) && !empty($_POST['emp_ids']) && $allEmp == false){
            $empIdsArray = explode(',', $_POST['emp_ids'][0]);
            $dataMemo = [];
     
        foreach ($empIdsArray as $empId) {
            $dataMemo[] = [
                'memo_id' => $memoId,
                'emp_id' => $empId
            ];
        }
      $this->common_model->commonBulkRecordCreate('HR_memo_to_employee',$dataMemo);  
        }

        echo $memoId ; exit;
    }
    
    function fetchMemoList(){
      $conditions = array('location_id' => $this->location_id, 'is_deleted' => '0');    
      $memoLists = $this->common_model->fetchRecordsDynamically('HR_memo','',$conditions); 
      if (!$this->canManageMemos() && !empty($memoLists)) {
          $memoLists = $this->memosForCurrentEmployee($memoLists);
      }
      echo (isset($memoLists) && !empty($memoLists) ? json_encode($memoLists) : '');
    }
    
    function deleteMemo(){
        foreach($_POST['values'] as $memoId){
          if($memoId !=''){ 
             $data['status'] = 0; $data['is_deleted'] = 1;$data['tabtype'] = 'Trash';
           $this->common_model->commonRecordUpdate('HR_memo','memo_id',$memoId,$data);
          }  
        }
        
      echo "success";
    }
    
    function addMemoComments(){
       $memoId = $_POST['memo_id'];
       echo "Still needs to be implemented emp wise comments need to discuss with kj"; exit;
       $this->common_model->commonRecordUpdate('HR_memo','memo_id',$memoId,$data); 
    }
    
  }
    
    ?>