<?php
require_once '../config.php';

$name = 'Dr. josh';
$email = 'drsmith123@gmail.com';
$plainPassword = 'secure123';

$sql = "SELECT * FROM therapists_2 WHERE email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($stmt->rowCount() === 0) {
    $error = 'no account found with that email';
    $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
    $insert = $conn->prepare("INSERT INTO therapists_2 (name, email, password) VALUES (?, ?, ?)");
    $insert->bind_param("sss", $name, $email, $hashedPassword);
    $insert->execute();
    echo "Therapist inserted successfully.";
} else {
    echo "Therapist already exists.";
}
?>
