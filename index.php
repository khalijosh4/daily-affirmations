<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get user's current mood
$stmt = $pdo->prepare("SELECT mood FROM user_moods WHERE user_id = ?");
$stmt->execute([$user_id]);
$current_mood = $stmt->fetchColumn() ?: 'neutral';

// Get all affirmations with favorite status
$stmt = $pdo->prepare("
    SELECT a.*, 
           CASE WHEN f.id IS NOT NULL THEN 1 ELSE 0 END as is_favorite
    FROM affirmations a 
    LEFT JOIN user_favorites f ON a.id = f.affirmation_id AND f.user_id = ?
    ORDER BY a.id
");
$stmt->execute([$user_id]);
$affirmations = $stmt->fetchAll();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'toggle_favorite') {
        $affirmation_id = $_POST['affirmation_id'];
        
        // Check if already favorite
        $stmt = $pdo->prepare("SELECT id FROM user_favorites WHERE user_id = ? AND affirmation_id = ?");
        $stmt->execute([$user_id, $affirmation_id]);
        
        if ($stmt->fetch()) {
            // Remove from favorites
            $stmt = $pdo->prepare("DELETE FROM user_favorites WHERE user_id = ? AND affirmation_id = ?");
            $stmt->execute([$user_id, $affirmation_id]);
            echo json_encode(['status' => 'removed']);
        } else {
            // Add to favorites
            $stmt = $pdo->prepare("INSERT INTO user_favorites (user_id, affirmation_id) VALUES (?, ?)");
            $stmt->execute([$user_id, $affirmation_id]);
            echo json_encode(['status' => 'added']);
        }
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Affirmations - Homepage</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg,rgb(26, 22, 21) 0%,rgb(36, 30, 23) 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            background: rgba(197, 99, 99, 0.9);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .logo {
            font-size: 36px;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .welcome {
            font-size: 24px;
            color: #333;
            margin-bottom: 20px;
        }
        
        .nav-menu {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .nav-btn {
            padding: 10px 20px;
            background:rgb(114, 52, 60);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .nav-btn:hover {
            background: #5a67d8;
            transform: translateY(-2px);
        }
        
        .affirmations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .affirmation-card {
            background: rgba(165, 90, 90, 0.95);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
        }
        
        .affirmation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }
        
        .affirmation-text {
            font-size: 18px;
            line-height: 1.6;
            color: #333;
            margin-bottom: 20px;
            font-style: italic;
        }
        
        .card-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .favorite-btn {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            transition: transform 0.2s;
            color: #ccc;
        }
        
        .favorite-btn:hover {
            transform: scale(1.2);
        }
        
        .favorite-btn.active {
            color: #e74c3c;
        }
        
        .share-btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .share-btn:hover {
            background: #2980b9;
        }
        
        @media (max-width: 768px) {
            .nav-menu {
                flex-direction: column;
                align-items: center;
            }
            
            .affirmations-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .mood-indicator {
            display: inline-block;
            padding: 5px 15px;
            background: rgba(102, 126, 234, 0.2);
            border-radius: 15px;
            font-size: 14px;
            color: #667eea;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">✨Homepage</div>
            <div class="welcome">Welcome back, <?php echo htmlspecialchars($username); ?>!</div>
            <div class="mood-indicator">Current mood: <?php echo ucfirst($current_mood); ?></div>
            
            <nav class="nav-menu">
                <a href="change-mood.php" class="nav-btn">Change Mood</a>
                <a href="favorites.php" class="nav-btn">Favorites</a>
                <a href="profile.php" class="nav-btn">Profile</a>
                <a href="manage.php" class="nav-btn">Manage</a>
                <a href="logout.php" class="nav-btn">Logout</a>
            </nav>
        </div>
        
        <div class="affirmations-grid">
            <?php foreach ($affirmations as $affirmation): ?>
                <div class="affirmation-card">
                    <div class="affirmation-text">
                        "<?php echo htmlspecialchars($affirmation['text']); ?>"
                    </div>
                    <div class="card-actions">
                        <button class="favorite-btn <?php echo $affirmation['is_favorite'] ? 'active' : ''; ?>" 
                                onclick="toggleFavorite(<?php echo $affirmation['id']; ?>, this)">
                            ❤️
                        </button>
                        <button class="share-btn" onclick="shareAffirmation('<?php echo addslashes(htmlspecialchars($affirmation['text'], ENT_QUOTES)); ?>')">
    📤 Share
</button>

                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <script>
        function toggleFavorite(affirmationId, button) {
            fetch('index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=toggle_favorite&affirmation_id=${affirmationId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'added') {
                    button.classList.add('active');
                } else {
                    button.classList.remove('active');
                }
            })
            .catch(error => console.error('Error:', error));
        }
        
        function shareAffirmation(text) {
    const shareText = `"${text}" - Shared from Daily Affirmations`;

    if (navigator.share) {
        navigator.share({
            title: "Daily Affirmation",
            text: shareText
            // Do NOT include URL to avoid sharing the localhost link
        }).then(() => {
            console.log("Thanks for sharing!");
        }).catch((err) => {
            console.error("Share failed:", err);
        });
            } else {
                // Fallback for browsers that don't support Web Share API
                // Fallback: copy to clipboard or show custom share options
                 navigator.clipboard.writeText(shareText).then(() => {
                 alert("Affirmation copied to clipboard! You can now paste it anywhere.");
                 });
                const twitterUrl = `https://twitter.com/intent/tweet?text=${encodeURIComponent(shareText)}&url=${encodeURIComponent(shareUrl)}`;
                const facebookUrl = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(shareUrl)}&quote=${encodeURIComponent(shareText)}`;
                
                const choice = confirm('Choose sharing platform:\nOK for Twitter\nCancel for Facebook');
                if (choice) {
                    window.open(twitterUrl, '_blank');
                } else {
                    window.open(facebookUrl, '_blank');
                }
            }
        }
    </script>
</body>
</html>
