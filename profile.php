<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

// Get user information
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get user statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM user_favorites WHERE user_id = ?");
$stmt->execute([$user_id]);
$favorites_count = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT mood, updated_at FROM user_moods WHERE user_id = ?");
$stmt->execute([$user_id]);
$mood_data = $stmt->fetch();

// Handle profile update
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $new_username = trim($_POST['username']);
    $new_email = trim($_POST['email']);
    
    if (empty($new_username) || empty($new_email)) {
        $message = 'Please fill in all fields';
    } else {
        // Check if username or email already exists (except current user)
        $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->execute([$new_username, $new_email, $user_id]);
        
        if ($stmt->fetch()) {
            $message = 'Username or email already exists';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            if ($stmt->execute([$new_username, $new_email, $user_id])) {
                $_SESSION['username'] = $new_username;
                $user['username'] = $new_username;
                $user['email'] = $new_email;
                $message = 'Profile updated successfully!';
            } else {
                $message = 'Failed to update profile';
            }
        }
    }
}

// Handle password change
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $message = 'Please fill in all password fields';
    } elseif ($new_password !== $confirm_password) {
        $message = 'New passwords do not match';
    } elseif (strlen($new_password) < 6) {
        $message = 'Password must be at least 6 characters long';
    } elseif (!password_verify($current_password, $user['password'])) {
        $message = 'Current password is incorrect';
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        if ($stmt->execute([$hashed_password, $user_id])) {
            $message = 'Password changed successfully!';
        } else {
            $message = 'Failed to change password';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Daily Affirmations</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg,rgb(97, 69, 8) 0%,rgb(77, 70, 13) 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            background: rgba(99, 58, 58, 0.9);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .header h1 {
            color:rgb(37, 146, 27);
            margin-bottom: 10px;
        }
        
        .profile-section {
            background: rgba(65, 192, 122, 0.95);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .profile-section h2 {
            color: #333;
            margin-bottom: 20px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: rgba(102, 126, 234, 0.1);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solidrgb(154, 170, 187);
            border-radius: 10px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            padding: 12px 20px;
            background: linear-gradient(135deg,rgb(53, 60, 94) 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background:rgb(79, 210, 219);
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .message {
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .message.success {
            background: rgba(39, 174, 96, 0.1);
            color: #27ae60;
        }
        
        .message.error {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
        }
        
        .back-link {
            text-align: center;
            margin-top: 30px;
        }
        
        .back-link a {
            color: white;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.2);
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            transition: background 0.3s;
        }
        
        .back-link a:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👤 My Profile</h1>
            <p>Manage your account settings and view your statistics</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?php echo (strpos($message, 'successfully') !== false) ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Section -->
        <div class="profile-section">
            <h2>📊 Your Statistics</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $favorites_count; ?></div>
                    <div class="stat-label">Favorite Affirmations</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $mood_data ? ucfirst($mood_data['mood']) : 'Not Set'; ?></div>
                    <div class="stat-label">Current Mood</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo date('M j, Y', strtotime($user['created_at'])); ?></div>
                    <div class="stat-label">Member Since</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $mood_data ? date('M j, Y', strtotime($mood_data['updated_at'])) : 'Never'; ?></div>
                    <div class="stat-label">Last Mood Update</div>
                </div>
            </div>
        </div>
        
        <!-- Profile Information Section -->
        <div class="profile-section">
            <h2>✏️ Edit Profile Information</h2>
            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <button type="submit" class="btn">Update Profile</button>
            </form>
        </div>
        
        <!-- Password Change Section -->
        <div class="profile-section">
            <h2>🔒 Change Password</h2>
            <form method="POST">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <input type="password" id="current_password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn btn-secondary">Change Password</button>
            </form>
        </div>
        
        <div class="back-link">
            <a href="index.php">← Back to Homepage</a>
        </div>
    </div>
</body>
</html>