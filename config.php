<?php
$host = 'localhost';
$dbname = 'daily_affirmations';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to sanitize user input 
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}



// Helper function to clean expired sessions
function cleanExpiredSessions($pdo) {
    $stmt = $pdo->prepare("DELETE FROM user_sessions WHERE expires_at < NOW()");
    $stmt->execute();
}

// Auto-clean expired sessions (run occasionally)
if (rand(1, 100) <= 5) { // 5% chance to run cleanup
    cleanExpiredSessions($pdo);
}
?>