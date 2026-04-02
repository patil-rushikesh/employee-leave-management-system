<?php
session_start();
include('includes/config.php');
elms_require_admin();
if (isset($_POST['add']) && elms_assert_csrf($error) && elms_require_db($dbh, $error)) {
    $deptname = elms_post_string('departmentname', 150);
    $deptshortname = elms_post_string('departmentshortname', 100);
    $deptcode = strtoupper(elms_post_string('deptcode', 50));

    if ($deptname === '' || $deptshortname === '' || $deptcode === '') {
        $error = 'All department fields are required.';
    } else {
        try {
            $duplicateQuery = $dbh->prepare('SELECT 1 FROM tbldepartments WHERE "DepartmentName" = :name OR "DepartmentCode" = :code LIMIT 1');
            $duplicateQuery->execute([
                ':name' => $deptname,
                ':code' => $deptcode,
            ]);

            if ($duplicateQuery->fetchColumn()) {
                $error = 'Department name or code already exists.';
            } else {
                $sql = 'INSERT INTO tbldepartments("DepartmentName", "DepartmentCode", "DepartmentShortName") VALUES(:deptname, :deptcode, :deptshortname) RETURNING id';
                $query = $dbh->prepare($sql);
                $query->execute([
                    ':deptname' => $deptname,
                    ':deptcode' => $deptcode,
                    ':deptshortname' => $deptshortname,
                ]);
                $newDepartmentId = $query->fetchColumn();

                if ($newDepartmentId) {
                    $msg = 'Department created successfully.';
                    $_POST = [];
                } else {
                    $error = 'Something went wrong. Please try again.';
                }
            }
        } catch (Throwable $exception) {
            elms_log_error('Add department failed', ['department' => $deptname], $exception);
            $error = 'Unable to create the department right now. Please try again later.';
        }
    }
}

    ?>

<!DOCTYPE html>
<html lang="en">
    <head>
        
        <!-- Title -->
        <title>Admin | Add Department</title>
        
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
        <meta charset="UTF-8">
        <meta name="description" content="Responsive Admin Dashboard Template" />
        <meta name="keywords" content="admin,dashboard" />
        <meta name="author" content="Steelcoders" />
        
        <!-- Styles -->
        <link type="text/css" rel="stylesheet" href="../assets/plugins/materialize/css/materialize.min.css"/>
        <link href="http://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link href="../assets/plugins/material-preloader/css/materialPreloader.min.css" rel="stylesheet"> 
        <link href="../assets/css/alpha.min.css" rel="stylesheet" type="text/css"/>
        <link href="../assets/css/custom.css" rel="stylesheet" type="text/css"/>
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
                        <div class="page-title">Add Department</div>
                    </div>
                    <div class="col s12 m12 l6">
                        <div class="card">
                            <div class="card-content">
                              
                                <div class="row">
                                    <form class="col s12" name="chngpwd" method="post">
                                          <?php if($error){?><div class="errorWrap"><strong>ERROR</strong>:<?php echo h($error); ?> </div><?php } 
                else if($msg){?><div class="succWrap"><strong>SUCCESS</strong>:<?php echo h($msg); ?> </div><?php }?>
                                        <?php echo elms_csrf_input(); ?>
                                        <div class="row">
                                            <div class="input-field col s12">
<input id="departmentname" type="text"  class="validate" autocomplete="off" name="departmentname" value="<?php echo h($_POST['departmentname'] ?? ''); ?>" required>
                                                <label for="deptname">Department Name</label>
                                            </div>


          <div class="input-field col s12">
<input id="departmentshortname" type="text"  class="validate" autocomplete="off" name="departmentshortname" value="<?php echo h($_POST['departmentshortname'] ?? ''); ?>" required>
                                                <label for="deptshortname">Department Short Name</label>
                                            </div>
  <div class="input-field col s12">
 <input id="deptcode" type="text" name="deptcode" class="validate" autocomplete="off" value="<?php echo h($_POST['deptcode'] ?? ''); ?>" required>
                                                <label for="password">Department Code</label>
                                            </div>




<div class="input-field col s12">
<button type="submit" name="add" class="waves-effect waves-light btn indigo m-b-xs">ADD</button>

</div>




                                        </div>
                                       
                                    </form>
                                </div>
                            </div>
                        </div>
                     
             
                   
                    </div>
                
                </div>
            </main>

        </div>
        <div class="left-sidebar-hover"></div>
        
        <!-- Javascripts -->
        <script src="../assets/plugins/jquery/jquery-2.2.0.min.js"></script>
        <script src="../assets/plugins/materialize/js/materialize.min.js"></script>
        <script src="../assets/plugins/material-preloader/js/materialPreloader.min.js"></script>
        <script src="../assets/plugins/jquery-blockui/jquery.blockui.js"></script>
        <script src="../assets/js/alpha.min.js"></script>
        <script src="../assets/js/pages/form_elements.js"></script>
        
    </body>
</html>
