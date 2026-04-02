<?php
session_start();
include('includes/config.php');
elms_require_employee();
// Code for change password 
if (isset($_POST['change']) && elms_assert_csrf($error) && elms_require_db($dbh, $error)) {
    $currentPassword = (string) ($_POST['password'] ?? '');
    $newPassword = (string) ($_POST['newpassword'] ?? '');
    $confirmPassword = (string) ($_POST['confirmpassword'] ?? '');
    $username = $_SESSION['emplogin'];

    if ($currentPassword === '' || $newPassword === '') {
        $error = 'Please fill in all password fields.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'New password must be at least 8 characters long.';
    } elseif (!hash_equals($newPassword, $confirmPassword)) {
        $error = 'New password and confirm password do not match.';
    } else {
        try {
            $sql = 'SELECT "Password" FROM tblemployees WHERE "EmailId" = :username LIMIT 1';
            $query = $dbh->prepare($sql);
            $query->execute([':username' => $username]);
            $employee = $query->fetch();

            if (!$employee || !elms_password_verify_compat($currentPassword, $employee->password ?? $employee->Password ?? null)) {
                $error = 'Your current password is incorrect.';
            } else {
                $con = 'UPDATE tblemployees SET "Password" = :newpassword WHERE "EmailId" = :username';
                $chngpwd1 = $dbh->prepare($con);
                $chngpwd1->execute([
                    ':username' => $username,
                    ':newpassword' => elms_password_hash($newPassword),
                ]);
                $msg = 'Your password was changed successfully.';
            }
        } catch (Throwable $exception) {
            elms_log_error('Employee change password failed', ['username' => $username], $exception);
            $error = 'Unable to change your password right now. Please try again later.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        
        <!-- Title -->
        <title>Employee | Change Password</title>
        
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
                        <div class="page-title">Change Pasword</div>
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
<input id="password" type="password"  class="validate" autocomplete="off" name="password"  required>
                                                <label for="password">Current Password</label>
                                            </div>

  <div class="input-field col s12">
 <input id="password" type="password" name="newpassword" class="validate" autocomplete="off" required>
                                                <label for="password">New Password</label>
                                            </div>

<div class="input-field col s12">
<input id="password" type="password" name="confirmpassword" class="validate" autocomplete="off" required>
 <label for="password">Confirm Password</label>
</div>


<div class="input-field col s12">
<button type="submit" name="change" class="waves-effect waves-light btn indigo m-b-xs">Change</button>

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
        <script src="assets/plugins/jquery/jquery-2.2.0.min.js"></script>
        <script src="assets/plugins/materialize/js/materialize.min.js"></script>
        <script src="assets/plugins/material-preloader/js/materialPreloader.min.js"></script>
        <script src="assets/plugins/jquery-blockui/jquery.blockui.js"></script>
        <script src="assets/js/alpha.min.js"></script>
        <script src="assets/js/pages/form_elements.js"></script>
        
    </body>
</html>
