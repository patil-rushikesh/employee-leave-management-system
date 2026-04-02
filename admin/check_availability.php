<?php 
require_once("includes/config.php");
header('Content-Type: text/html; charset=UTF-8');
// code for empid availablity
if (!elms_require_db($dbh, $error)) {
echo "<span style='color:red'>" . h($error) . "</span>";
echo "<script>$('#add').prop('disabled',true);</script>";
exit;
}

if(!empty($_POST["empcode"])) {
	$empid = elms_post_string('empcode', 100);
	try {
        $sql ="SELECT \"EmpId\" FROM tblemployees WHERE \"EmpId\"=:empid";
        $query= $dbh->prepare($sql);
        $query->execute([':empid' => $empid]);
        if($query->fetch())
        {
        echo "<span style='color:red'>Employee ID already exists.</span>";
         echo "<script>$('#add').prop('disabled',true);</script>";
        } else{
        	
        echo "<span style='color:green'>Employee ID is available.</span>";
        echo "<script>$('#add').prop('disabled',false);</script>";
        }
    } catch (Throwable $exception) {
        elms_log_error('Employee code availability check failed', ['empcode' => $empid], $exception);
        echo "<span style='color:red'>Unable to validate employee ID right now.</span>";
        echo "<script>$('#add').prop('disabled',true);</script>";
    }
}

// code for emailid availablity
if(!empty($_POST["emailid"])) {
$email = strtolower(elms_post_string('emailid', 200));
try {
    $sql ="SELECT \"EmailId\" FROM tblemployees WHERE \"EmailId\"=:emailid";
    $query= $dbh -> prepare($sql);
    $query->execute([':emailid' => $email]);
    if($query->fetch())
    {
    echo "<span style='color:red'>Email ID already exists.</span>";
     echo "<script>$('#add').prop('disabled',true);</script>";
    } else{
    	
    echo "<span style='color:green'>Email ID is available.</span>";
    echo "<script>$('#add').prop('disabled',false);</script>";
    }
} catch (Throwable $exception) {
    elms_log_error('Employee email availability check failed', ['email' => $email], $exception);
    echo "<span style='color:red'>Unable to validate email right now.</span>";
    echo "<script>$('#add').prop('disabled',true);</script>";
}
}




?>
