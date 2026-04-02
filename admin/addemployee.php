<?php
session_start();
include('includes/config.php');
elms_require_admin();
if (isset($_POST['add']) && elms_assert_csrf($error) && elms_require_db($dbh, $error)) {
    $empid = elms_post_string('empcode', 100);
    $fname = elms_post_string('firstName', 150);
    $lname = elms_post_string('lastName', 150);
    $email = strtolower(elms_post_string('email', 200));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirmpassword'] ?? '');
    $gender = elms_post_string('gender', 20);
    $dob = elms_post_string('dob', 100);
    $department = elms_post_string('department', 255);
    $address = elms_post_string('address', 255);
    $city = elms_post_string('city', 200);
    $country = elms_post_string('country', 150);
    $mobileno = elms_post_string('mobileno', 15);
    $status = 1;

    if ($empid === '' || $fname === '' || $lname === '' || $email === '' || $password === '' || $department === '' || $address === '' || $city === '' || $country === '' || $mobileno === '') {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!hash_equals($password, $confirmPassword)) {
        $error = 'Password and confirm password do not match.';
    } elseif (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
        $error = 'Please select a valid gender.';
    } elseif (!preg_match('/^[0-9]{7,15}$/', $mobileno)) {
        $error = 'Please enter a valid mobile number.';
    } else {
        try {
            $departmentQuery = $dbh->prepare('SELECT 1 FROM tbldepartments WHERE "DepartmentName" = :department LIMIT 1');
            $departmentQuery->execute([':department' => $department]);

            if (!$departmentQuery->fetchColumn()) {
                $error = 'The selected department is invalid.';
            } else {
                $duplicateQuery = $dbh->prepare('SELECT 1 FROM tblemployees WHERE "EmpId" = :empid OR "EmailId" = :email LIMIT 1');
                $duplicateQuery->execute([
                    ':empid' => $empid,
                    ':email' => $email,
                ]);

                if ($duplicateQuery->fetchColumn()) {
                    $error = 'Employee code or email already exists.';
                } else {
                    $sql = 'INSERT INTO tblemployees("EmpId", "FirstName", "LastName", "EmailId", "Password", "Gender", "Dob", "Department", "Address", "City", "Country", "Phonenumber", "Status") VALUES(:empid, :fname, :lname, :email, :password, :gender, :dob, :department, :address, :city, :country, :mobileno, :status) RETURNING id';
                    $query = $dbh->prepare($sql);
                    $query->execute([
                        ':empid' => $empid,
                        ':fname' => $fname,
                        ':lname' => $lname,
                        ':email' => $email,
                        ':password' => elms_password_hash($password),
                        ':gender' => $gender,
                        ':dob' => $dob,
                        ':department' => $department,
                        ':address' => $address,
                        ':city' => $city,
                        ':country' => $country,
                        ':mobileno' => $mobileno,
                        ':status' => $status,
                    ]);
                    $newEmployeeId = $query->fetchColumn();

                    if ($newEmployeeId) {
                        $msg = 'Employee record added successfully.';
                        $_POST = [];
                    } else {
                        $error = 'Something went wrong. Please try again.';
                    }
                }
            }
        } catch (Throwable $exception) {
            elms_log_error('Add employee failed', ['employee_code' => $empid, 'email' => $email], $exception);
            $error = 'Unable to add the employee right now. Please try again later.';
        }
    }
}

    ?>

<!DOCTYPE html>
<html lang="en">
    <head>
        
        <!-- Title -->
        <title>Admin | Add Employee</title>
        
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
    <script type="text/javascript">
function valid()
{
if(document.addemp.password.value!= document.addemp.confirmpassword.value)
{
alert("New Password and Confirm Password Field do not match  !!");
document.addemp.confirmpassword.focus();
return false;
}
return true;
}
</script>

<script>
function checkAvailabilityEmpid() {
$("#loaderIcon").show();
jQuery.ajax({
url: "check_availability.php",
data:'empcode='+$("#empcode").val(),
type: "POST",
success:function(data){
$("#empid-availability").html(data);
$("#loaderIcon").hide();
},
error:function (){}
});
}
</script>

<script>
function checkAvailabilityEmailid() {
$("#loaderIcon").show();
jQuery.ajax({
url: "check_availability.php",
data:'emailid='+$("#email").val(),
type: "POST",
success:function(data){
$("#emailid-availability").html(data);
$("#loaderIcon").hide();
},
error:function (){}
});
}
</script>



    </head>
    <body>
  <?php include('includes/header.php');?>
            
       <?php include('includes/sidebar.php');?>
   <main class="mn-inner">
                <div class="row">
                    <div class="col s12">
                        <div class="page-title">Add employee</div>
                    </div>
                    <div class="col s12 m12 l12">
                        <div class="card">
                            <div class="card-content">
                                <form id="example-form" method="post" name="addemp">
                                    <div>
                                        <h3>Employee Info</h3>
                                        <section>
                                            <div class="wizard-content">
                                                <div class="row">
                                                    <div class="col m6">
                                                        <div class="row">
     <?php if($error){?><div class="errorWrap"><strong>ERROR</strong>:<?php echo h($error); ?> </div><?php } 
                else if($msg){?><div class="succWrap"><strong>SUCCESS</strong>:<?php echo h($msg); ?> </div><?php }?>
<?php echo elms_csrf_input(); ?>


 <div class="input-field col  s12">
<label for="empcode">Employee Code(Must be unique)</label>
<input  name="empcode" id="empcode" onBlur="checkAvailabilityEmpid()" type="text" autocomplete="off" value="<?php echo h($_POST['empcode'] ?? ''); ?>" required>
<span id="empid-availability" style="font-size:12px;"></span> 
</div>


<div class="input-field col m6 s12">
<label for="firstName">First name</label>
<input id="firstName" name="firstName" type="text" value="<?php echo h($_POST['firstName'] ?? ''); ?>" required>
</div>

<div class="input-field col m6 s12">
<label for="lastName">Last name</label>
<input id="lastName" name="lastName" type="text" autocomplete="off" value="<?php echo h($_POST['lastName'] ?? ''); ?>" required>
</div>

<div class="input-field col s12">
<label for="email">Email</label>
<input  name="email" type="email" id="email" onBlur="checkAvailabilityEmailid()" autocomplete="off" value="<?php echo h($_POST['email'] ?? ''); ?>" required>
<span id="emailid-availability" style="font-size:12px;"></span> 
</div>

<div class="input-field col s12">
<label for="password">Password</label>
<input id="password" name="password" type="password" autocomplete="off" required>
</div>

<div class="input-field col s12">
<label for="confirm">Confirm password</label>
<input id="confirm" name="confirmpassword" type="password" autocomplete="off" required>
</div>
</div>
</div>
                                                    
<div class="col m6">
<div class="row">
<div class="input-field col m6 s12">
<select  name="gender" autocomplete="off">
<option value="">Gender...</option>                                          
<option value="Male">Male</option>
<option value="Female">Female</option>
<option value="Other">Other</option>
</select>
</div>

<div class="input-field col m6 s12">
<label for="birthdate">Birthdate</label>
<input id="birthdate" name="dob" type="date" class="datepicker" autocomplete="off" value="<?php echo h($_POST['dob'] ?? ''); ?>" >
</div>

                                                    

<div class="input-field col m6 s12">
<select  name="department" autocomplete="off">
<option value="">Department...</option>
<?php $sql = "SELECT \"DepartmentName\" from tbldepartments";
$query = $dbh -> prepare($sql);
$query->execute();
$results=$query->fetchAll(PDO::FETCH_OBJ);
$cnt=1;
if($query->rowCount() > 0)
{
foreach($results as $result)
{   ?>                                            
<option value="<?php echo htmlentities($result->DepartmentName);?>"><?php echo htmlentities($result->DepartmentName);?></option>
<?php }} ?>
</select>
</div>

<div class="input-field col m6 s12">
<label for="address">Address</label>
<input id="address" name="address" type="text" autocomplete="off" value="<?php echo h($_POST['address'] ?? ''); ?>" required>
</div>

<div class="input-field col m6 s12">
<label for="city">City/Town</label>
<input id="city" name="city" type="text" autocomplete="off" value="<?php echo h($_POST['city'] ?? ''); ?>" required>
 </div>
   
<div class="input-field col m6 s12">
<label for="country">Country</label>
<input id="country" name="country" type="text" autocomplete="off" value="<?php echo h($_POST['country'] ?? ''); ?>" required>
</div>

                                                            
<div class="input-field col s12">
<label for="phone">Mobile number</label>
<input id="phone" name="mobileno" type="tel" maxlength="15" autocomplete="off" value="<?php echo h($_POST['mobileno'] ?? ''); ?>" required>
 </div>

                                                        
<div class="input-field col s12">
<button type="submit" name="add" onclick="return valid();" id="add" class="waves-effect waves-light btn indigo m-b-xs">ADD</button>

</div>

                                                        </div>
                                                    </div>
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
        <script src="../assets/plugins/jquery/jquery-2.2.0.min.js"></script>
        <script src="../assets/plugins/materialize/js/materialize.min.js"></script>
        <script src="../assets/plugins/material-preloader/js/materialPreloader.min.js"></script>
        <script src="../assets/plugins/jquery-blockui/jquery.blockui.js"></script>
        <script src="../assets/js/alpha.min.js"></script>
        <script src="../assets/js/pages/form_elements.js"></script>
        
    </body>
</html>
