<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mood = $_POST['mood'] ?? '';

 error_log("ALERT TRIGGERED for user $user_id");

    if (!empty($mood)) {
        // 1. Insert into mood history
        $stmt = $pdo->prepare("INSERT INTO mood_history (user_id, mood) VALUES (?, ?)");
        $stmt->execute([$user_id, $mood]);

        // 2. Get last 3 moods
        $stmt = $pdo->prepare("SELECT mood FROM mood_history WHERE user_id = ? ORDER BY timestamp DESC LIMIT 3");
        $stmt->execute([$user_id]);
        $recentMoods = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // 3. Check if all 3 are 'Sad'
        if (count($recentMoods) === 3 && count(array_unique($recentMoods)) === 1 && ($recentMoods[0] === 'Sad' || 'tired' || 'anxious')) {
            // Check for existing pending alert
            $stmt = $pdo->prepare("SELECT id FROM therapist_alerts WHERE user_id = ? AND status = 'pending'");
            $stmt->execute([$user_id]);

            if ($stmt->rowCount() === 0) {
                $stmt = $pdo->prepare("INSERT INTO therapist_alerts (user_id, mood, status) VALUES (?, 'Sad', 'pending')");
                $stmt->execute([$user_id]);
            }
        }

        // 4. Update user's current mood
        $stmt = $pdo->prepare("INSERT INTO user_moods (user_id, mood) VALUES (?, ?)
                               ON DUPLICATE KEY UPDATE mood = ?, updated_at = NOW()");
        $stmt->execute([$user_id, $mood, $mood]);

        $message = 'Mood updated successfully!';
    }
}

// Get current mood
$stmt = $pdo->prepare("SELECT mood FROM user_moods WHERE user_id = ?");
$stmt->execute([$user_id]);
$current_mood = $stmt->fetchColumn() ?: 'neutral';
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Mood - Daily Affirmations</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg,rgb(41, 34, 29) 0%,rgb(41, 34, 29) 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 50px auto;
            background: rgba(75, 37, 37, 0.95);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .mood-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 15px;
            margin: 30px 0;
        }
        
        .mood-option {
            text-align: center;
            padding: 20px 10px;
            border: 2px solid #e1e5e9;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }
        
        .mood-option:hover {
            border-color: #667eea;
            transform: translateY(-3px);
        }
        
        .mood-option.selected {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.1);
        }
        
        .mood-emoji {
            font-size: 40px;
            margin-bottom: 10px;
        }
        
        .mood-label {
            font-weight: 600;
            color: #333;
        }
        
        .btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg,rgb(64, 70, 95) 0%,rgb(64, 70, 95) 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .back-link a {
            color:rgb(25, 177, 63);
            text-decoration: none;
            font-weight: 600;
        }
        
        .back-link a:hover {
            text-decoration: underline;
        }
        
        .message {
            background: rgba(39, 174, 96, 0.1);
            color: #27ae60;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>How are you feeling today?</h1>
            <p>Your current mood: <strong><?php echo ucfirst($current_mood); ?></strong></p>
        </div>
        
        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mood-grid">
                <div class="mood-option <?php echo $current_mood === 'happy' ? 'selected' : ''; ?>" onclick="selectMood('happy', this)">
                    <div class="mood-emoji">😊</div>
                    <div class="mood-label">Happy</div>
                </div>
                <div class="mood-option <?php echo $current_mood === 'excited' ? 'selected' : ''; ?>" onclick="selectMood('excited', this)">
                    <div class="mood-emoji">🤗</div>
                    <div class="mood-label">Excited</div>
                </div>
                <div class="mood-option <?php echo $current_mood === 'calm' ? 'selected' : ''; ?>" onclick="selectMood('calm', this)">
                    <div class="mood-emoji">😌</div>
                    <div class="mood-label">Calm</div>
                </div>
                <div class="mood-option <?php echo $current_mood === 'motivated' ? 'selected' : ''; ?>" onclick="selectMood('motivated', this)">
                    <div class="mood-emoji">💪</div>
                    <div class="mood-label">Motivated</div>
                </div>
                <div class="mood-option <?php echo $current_mood === 'neutral' ? 'selected' : ''; ?>" onclick="selectMood('neutral', this)">
                    <div class="mood-emoji">😐</div>
                    <div class="mood-label">Neutral</div>
                </div>
                <div class="mood-option <?php echo $current_mood === 'tired' ? 'selected' : ''; ?>" onclick="selectMood('tired', this)">
                    <div class="mood-emoji">😴</div>
                    <div class="mood-label">Tired</div>
                </div>
                <div class="mood-option <?php echo $current_mood === 'anxious' ? 'selected' : ''; ?>" onclick="selectMood('anxious', this)">
                    <div class="mood-emoji">😰</div>
                    <div class="mood-label">Anxious</div>
                </div>
                <div class="mood-option <?php echo $current_mood === 'sad' ? 'selected' : ''; ?>" onclick="selectMood('sad', this)">
                    <div class="mood-emoji">😢</div>
                    <div class="mood-label">Sad</div>
                </div>
            </div>
            
            <input type="hidden" name="mood" id="selected-mood" value="<?php echo $current_mood; ?>">
            <button type="submit" class="btn">Update Mood</button>
        </form>
        
        <div class="back-link">
            <a href="index.php">← Back to Homepage</a>
        </div>
    </div>
    
    <script>
        function selectMood(mood, element) {
            // Remove selected class from all options
            document.querySelectorAll('.mood-option').forEach(option => {
                option.classList.remove('selected');
            });
            
            // Add selected class to clicked option
            element.classList.add('selected');
            
            // Update hidden input
            document.getElementById('selected-mood').value = mood;
        }
    </script>
</body>
</html>