<?php
$host = "localhost";
$database = "healthslotdb";
$username = "root";
$password = "";

try {
	$conn = new PDO("mysql:host=$host;dbname=$database",$username,$password);
	$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

}catch(PDOException $e){
    error_log('HealthSlot database connection failed: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('The service is temporarily unavailable. Please try again later.');
}

// Marks a service or vaccination session as Completed once its end time has passed
if (isset($conn)) {
    date_default_timezone_set('Asia/Manila');
    $now = date('Y-m-d H:i:s');

    try {
        $sql = $conn->prepare("UPDATE service_tbl SET status = 'Completed'
            WHERE status IN ('Available', 'Full') AND TIMESTAMP(servicedate, endtime) <= :now");
        $sql->execute([':now' => $now]);

        $sql = $conn->prepare("UPDATE vaccination_schedules SET availability_status = 'Completed'
            WHERE availability_status IN ('Available', 'Limited Slots', 'Full')
              AND TIMESTAMP(vaccination_date, end_time) <= :now");
        $sql->execute([':now' => $now]);
    } catch (PDOException $e) {
        error_log('HealthSlot completion status update failed: ' . $e->getMessage());
    }
}
?>