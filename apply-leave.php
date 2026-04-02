<?php
session_start();
include('includes/config.php');
elms_require_employee();

if (isset($_POST['apply']) && elms_assert_csrf($error) && elms_require_db($dbh, $error)) {
    $empid = (int) $_SESSION['eid'];
    $leavetype = elms_post_string('leavetype', 110);
    $fromdateInput = elms_post_string('fromdate', 20);
    $todateInput = elms_post_string('todate', 20);
    $description = elms_post_string('description', 500);
    $status = 0;
    $isread = 0;
    $fromDate = elms_parse_leave_date($fromdateInput);
    $toDate = elms_parse_leave_date($todateInput);

    if ($leavetype === '' || $description === '') {
        $error = 'All fields are required.';
    } elseif (!$fromDate || !$toDate) {
        $error = 'Please provide valid leave dates.';
    } elseif ($fromDate > $toDate) {
        $error = 'To Date must be on or after From Date.';
    } else {
        try {
            $typeQuery = $dbh->prepare('SELECT 1 FROM tblleavetype WHERE "LeaveType" = :leavetype LIMIT 1');
            $typeQuery->execute([':leavetype' => $leavetype]);

            if (!$typeQuery->fetchColumn()) {
                $error = 'The selected leave type is no longer available.';
            } else {
                $sql = 'INSERT INTO tblleaves("LeaveType", "ToDate", "FromDate", "Description", "Status", "IsRead", empid) VALUES(:leavetype, :todate, :fromdate, :description, :status, :isread, :empid) RETURNING id';
                $query = $dbh->prepare($sql);
                $query->execute([
                    ':leavetype' => $leavetype,
                    ':todate' => $toDate->format('d/m/Y'),
                    ':fromdate' => $fromDate->format('d/m/Y'),
                    ':description' => $description,
                    ':status' => $status,
                    ':isread' => $isread,
                    ':empid' => $empid,
                ]);
                $newLeaveId = $query->fetchColumn();

                if ($newLeaveId) {
                    $msg = 'Leave applied successfully.';
                    $_POST = [];
                } else {
                    $error = 'Something went wrong. Please try again.';
                }
            }
        } catch (Throwable $exception) {
            elms_log_error('Leave application failed', ['employee_id' => $empid], $exception);
            $error = 'Unable to submit your leave request right now. Please try again later.';
        }
    }
}

    ?>

<!DOCTYPE html>
<html lang="en">
    <head>
        
        <!-- Title -->
        <title>Employe | Apply Leave</title>
        
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
        <meta charset="UTF-8">
        <meta name="description" content="Responsive Admin Dashboard Template" />
        <meta name="keywords" content="admin,dashboard" />
        <meta name="author" content="Steelcoders" />
        
        <!-- Styles -->
        <link type="text/css" rel="stylesheet" href="assets/plugins/materialize/css/materialize.min.css"/>
        <link href="http://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link href="assets/plugins/material-preloader/css/materialPreloader.min.css" rel="stylesheet"> 
        <link href="assets/css/alpha.min.css" rel="stylesheet" type="text/css"/>
        <link href="assets/css/custom.css" rel="stylesheet" type="text/css"/>
  <style>
        .errorWrap {
    padding: 10px;
    margin: 0 0 20px 0;
    background: #fff;
    border-left: 4px solid #dd3d36;
    -webkit-box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
    box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
}
.succWrap{
    padding: 10px;
    margin: 0 0 20px 0;
    background: #fff;
    border-left: 4px solid #5cb85c;
    -webkit-box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
    box-shadow: 0 1px 1px 0 rgba(0,0,0,.1);
}
        </style>
 


    </head>
    <body>
  <?php include('includes/header.php');?>
            
       <?php include('includes/sidebar.php');?>
   <main class="mn-inner">
                <div class="row">
                    <div class="col s12">
                        <div class="page-title">Apply for Leave</div>
                    </div>
                    <div class="col s12 m12 l8">
                        <div class="card">
                            <div class="card-content">
                                <form id="example-form" method="post" name="addemp">
                                    <div>
                                        <h3>Apply for Leave</h3>
                                        <section>
                                            <div class="wizard-content">
                                                <div class="row">
                                                    <div class="col m12">
                                                        <div class="row">
     <?php if($error){?><div class="errorWrap"><strong>ERROR </strong>:<?php echo h($error); ?> </div><?php } 
                else if($msg){?><div class="succWrap"><strong>SUCCESS</strong>:<?php echo h($msg); ?> </div><?php }?>
                                    <?php echo elms_csrf_input(); ?>


 <div class="input-field col  s12">
<select  name="leavetype" autocomplete="off">
<option value="">Select leave type...</option>
<?php $sql = "SELECT \"LeaveType\" from tblleavetype";
$query = $dbh -> prepare($sql);
$query->execute();
$results=$query->fetchAll(PDO::FETCH_OBJ);
$cnt=1;
if($query->rowCount() > 0)
{
foreach($results as $result)
{   ?>                                            
<option value="<?php echo htmlentities($result->LeaveType);?>"><?php echo htmlentities($result->LeaveType);?></option>
<?php }} ?>
</select>
</div>


<div class="input-field col m6 s12">
<label for="fromdate">From  Date</label>
<input placeholder="" id="mask1" name="fromdate" class="masked" type="text" data-inputmask="'alias': 'date'" value="<?php echo h($_POST['fromdate'] ?? ''); ?>" required>
</div>
<div class="input-field col m6 s12">
<label for="todate">To Date</label>
<input placeholder="" id="mask1" name="todate" class="masked" type="text" data-inputmask="'alias': 'date'" value="<?php echo h($_POST['todate'] ?? ''); ?>" required>
</div>
<div class="input-field col m12 s12">
<label for="birthdate">Description</label>    

<textarea id="textarea1" name="description" class="materialize-textarea" length="500" required><?php echo h($_POST['description'] ?? ''); ?></textarea>
</div>
</div>
      <button type="submit" name="apply" id="apply" class="waves-effect waves-light btn indigo m-b-xs">Apply</button>                                             

                                                </div>
                                            </div>
                                        </section>
                                     
                                    
                                        </section>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
        <div class="left-sidebar-hover"></div>
        
        <!-- Javascripts -->
        <script src="assets/plugins/jquery/jquery-2.2.0.min.js"></script>
        <script src="assets/plugins/materialize/js/materialize.min.js"></script>
        <script src="assets/plugins/material-preloader/js/materialPreloader.min.js"></script>
        <script src="assets/plugins/jquery-blockui/jquery.blockui.js"></script>
        <script src="assets/js/alpha.min.js"></script>
        <script src="assets/js/pages/form_elements.js"></script>
          <script src="assets/js/pages/form-input-mask.js"></script>
                <script src="assets/plugins/jquery-inputmask/jquery.inputmask.bundle.js"></script>
    </body>
</html>
