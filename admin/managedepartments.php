<?php
session_start();
include('includes/config.php');
elms_require_admin();
if (isset($_POST['delete_department']) && elms_assert_csrf($error) && elms_require_db($dbh, $error)) {
    $id = max(0, (int) ($_POST['department_id'] ?? 0));

    if ($id <= 0) {
        $error = 'Invalid department selected.';
    } else {
        try {
            $sql = 'DELETE FROM tbldepartments WHERE id = :id';
            $query = $dbh->prepare($sql);
            $query->execute([':id' => $id]);
            $msg = 'Department record deleted.';
        } catch (Throwable $exception) {
            elms_log_error('Delete department failed', ['department_id' => $id], $exception);
            $error = 'Unable to delete the department right now. Please try again later.';
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
    <head>
        
        <!-- Title -->
        <title>Admin | Manage Departments</title>
        
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
        <meta charset="UTF-8">
        <meta name="description" content="Responsive Admin Dashboard Template" />
        <meta name="keywords" content="admin,dashboard" />
        <meta name="author" content="Steelcoders" />
        
        <!-- Styles -->
        <link type="text/css" rel="stylesheet" href="../assets/plugins/materialize/css/materialize.min.css"/>
        <link href="http://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link href="../assets/plugins/material-preloader/css/materialPreloader.min.css" rel="stylesheet">
        <link href="../assets/plugins/datatables/css/jquery.dataTables.min.css" rel="stylesheet">

            
        <!-- Theme Styles -->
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
                        <div class="page-title">Manage Departments</div>
                    </div>
                    <div class="col s12 m12 l12">
                        <div class="card">
                            <div class="card-content">
                                <span class="card-title">Departments Info</span>
                                 <?php if($error){?><div class="errorWrap"><strong>ERROR</strong> : <?php echo h($error); ?> </div><?php } elseif($msg){?><div class="succWrap"><strong>SUCCESS</strong> : <?php echo h($msg); ?> </div><?php }?>
                                <table id="example" class="display responsive-table ">
                                    <thead>
                                        <tr>
                                            <th>Sr no</th>
                                            <th>Dept Name</th>
                                            <th>Dept Short Name</th>
                                            <th>Dept Code</th>
                                            <th>Creation Date</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                 
                                    <tbody>
<?php $sql = "SELECT * from tbldepartments";
$query = $dbh -> prepare($sql);
$query->execute();
$results=$query->fetchAll(PDO::FETCH_OBJ);
$cnt=1;
if($query->rowCount() > 0)
{
foreach($results as $result)
{               ?>  
                                        <tr>
                                            <td> <?php echo htmlentities($cnt);?></td>
                                            <td><?php echo htmlentities($result->DepartmentName);?></td>
                                            <td><?php echo htmlentities($result->DepartmentShortName);?></td>
                                            <td><?php echo htmlentities($result->DepartmentCode);?></td>
                                            <td><?php echo htmlentities($result->CreationDate);?></td>
                                            <td><a href="editdepartment.php?deptid=<?php echo htmlentities($result->id);?>"><i class="material-icons">mode_edit</i></a>
                                            <form method="post" style="display:inline;" onsubmit="return confirm('Do you want to delete this department?');">
                                                <input type="hidden" name="department_id" value="<?php echo h($result->id); ?>">
                                                <input type="hidden" name="csrf_token" value="<?php echo h(elms_csrf_token()); ?>">
                                                <button type="submit" name="delete_department" style="background:none;border:0;padding:0;cursor:pointer;"><i class="material-icons">delete_forever</i></button>
                                            </form></td>
                                        </tr>
                                         <?php $cnt++;} } else { ?>
                                        <tr><td colspan="6">No departments found.</td></tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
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
        <script src="../assets/plugins/datatables/js/jquery.dataTables.min.js"></script>
        <script src="../assets/js/alpha.min.js"></script>
        <script src="../assets/js/pages/table-data.js"></script>
        
    </body>
</html>
