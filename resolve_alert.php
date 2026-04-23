<?php
require_once 'config.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $user_id = $_POST['user_id'];

    $sql = "UPDATE therapist_alerts SET status = 'resolved' WHERE user_id = ? AND status = 'pending'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
}

header('Location: therapist_dashboard.php');
exit();
?>
