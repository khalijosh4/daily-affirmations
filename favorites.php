<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user's favorite affirmations
$stmt = $pdo->prepare("
    SELECT a.*, f.created_at as favorited_at
    FROM affirmations a 
    JOIN user_favorites f ON a.id = f.affirmation_id 
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
");
$stmt->execute([$user_id]);
$favorites = $stmt->fetchAll();

// Handle removing from favorites
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'remove_favorite') {
    $affirmation_id = $_POST['affirmation_id'];
    $stmt = $pdo->prepare("DELETE FROM user_favorites WHERE user_id = ? AND affirmation_id = ?");
    $stmt->execute([$user_id, $affirmation_id]);
    header('Location: favorites.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites - Daily Affirmations</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg,rgb(54, 9, 26) 0%,rgb(48, 6, 27) 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            background: rgba(255, 255, 255, 0.9);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        
        .header h1 {
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .favorites-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .favorite-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
            position: relative;
        }
        
        .favorite-card:hover {
            transform: translateY(-5px);
        }
        
        .affirmation-text {
            font-size: 18px;
            line-height: 1.6;
            color: #333;
            margin-bottom: 15px;
            font-style: italic;
        }
        
        .favorite-date {
            font-size: 12px;
            color: #666;
            margin-bottom: 15px;
        }
        
        .card-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .remove-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
        }
        
        .remove-btn:hover {
            background: #c0392b;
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
        
        .no-favorites {
            text-align: center;
            background: rgba(255, 255, 255, 0.9);
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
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
            .favorites-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>❤️ My Favorite Affirmations</h1>
            <p>Your collection of inspiring thoughts (<?php echo count($favorites); ?> favorites)</p>
        </div>
        
        <?php if (empty($favorites)): ?>
            <div class="no-favorites">
                <h2>No favorites yet!</h2>
                <p>Start adding affirmations to your favorites from the homepage.</p>
            </div>
        <?php else: ?>
            <div class="favorites-grid">
                <?php foreach ($favorites as $favorite): ?>
                    <div class="favorite-card">
                        <div class="affirmation-text">
                            "<?php echo htmlspecialchars($favorite['text']); ?>"
                        </div>
                        <div class="favorite-date">
                            Added to favorites: <?php echo date('M j, Y', strtotime($favorite['favorited_at'])); ?>
                        </div>
                        <div class="card-actions">
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="remove_favorite">
                                <input type="hidden" name="affirmation_id" value="<?php echo $favorite['id']; ?>">
                                <button type="submit" class="remove-btn" onclick="return confirm('Remove from favorites?')">
                                    🗑️ Remove
                                </button>
                            </form>
                            <button class="share-btn" onclick="shareAffirmation('<?php echo addslashes($favorite['text']); ?>')">
                                📤 Share
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="back-link">
            <a href="index.php">← Back to Homepage</a>
        </div>
    </div>
    
    <script>
        
        function shareAffirmation(text) {
            const shareText = `"${text}" - Daily Affirmations`;
            const shareUrl = window.location.href;
            
            if (navigator.share) {
                navigator.share({
                    title: 'Daily Affirmations',
                    text: shareText,
                    url: shareUrl
                });
            } else {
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
