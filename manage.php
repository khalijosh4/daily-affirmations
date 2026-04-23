<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$message = '';

// Handle adding new affirmation
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'add_affirmation') {
    $new_affirmation = trim($_POST['affirmation_text']);
    $category = trim($_POST['category']) ?: 'general';

    if (empty($new_affirmation)) {
        $message = 'Please enter an affirmation text';
    } else {
        $stmt = $pdo->prepare("INSERT INTO affirmations (text, category, created_by) VALUES (?, ?, ?)");
        if ($stmt->execute([$new_affirmation, $category, $user_id])) {
            $message = 'Affirmation added successfully!';
        } else {
            $message = 'Failed to add affirmation';
        }
    }
}

// Handle deleting affirmation (only for affirmations created by current user)
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'delete_affirmation') {
    $affirmation_id = $_POST['affirmation_id'];

    // Check if user created this affirmation
    $stmt = $pdo->prepare("SELECT created_by FROM affirmations WHERE id = ?");
    $stmt->execute([$affirmation_id]);
    $created_by = $stmt->fetchColumn();

    if ($created_by == $user_id) {
        $stmt = $pdo->prepare("DELETE FROM affirmations WHERE id = ? AND created_by = ?");
        if ($stmt->execute([$affirmation_id, $user_id])) {
            $message = 'Affirmation deleted successfully!';
        } else {
            $message = 'Failed to delete affirmation';
        }
    } else {
        $message = 'You can only delete affirmations you created';
    }
}

// Get all affirmations for management
$stmt = $pdo->prepare("
    SELECT a.*, u.username as creator_name 
    FROM affirmations a 
    LEFT JOIN users u ON a.created_by = u.id 
    ORDER BY a.created_at DESC
");
$stmt->execute();
$all_affirmations = $stmt->fetchAll();

// Get user's own affirmations
$stmt = $pdo->prepare("SELECT * FROM affirmations WHERE created_by = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$user_affirmations = $stmt->fetchAll();

// Get categories
$stmt = $pdo->query("SELECT DISTINCT category FROM affirmations ORDER BY category");
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Affirmations - Daily Affirmations</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, rgb(36, 12, 41) 0%, rgb(36, 8, 63) 100%);
            min-height: 100vh;
            padding: 20px;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .reminder-grid {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            background: rgba(40, 107, 82, 0.9);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .header h1 {
            color: #667eea;
            margin-bottom: 10px;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .tab-btn {
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .tab-btn.active {
            background: rgba(255, 255, 255, 0.9);
            color: #667eea;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .manage-section {
            background: rgba(167, 134, 96, 0.95);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .manage-section h2 {
            color: #333;
            margin-bottom: 20px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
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

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 16px;
            transition: border-color 0.3s;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .btn {
            padding: 12px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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

        .btn-danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
        }

        .affirmations-list {
            max-height: 600px;
            overflow-y: auto;
        }

        .affirmation-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
            transition: all 0.3s;
        }

        .affirmation-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .affirmation-item.user-created {
            border-left-color: #27ae60;
            background: #f0fff4;
        }

        .affirmation-text {
            font-style: italic;
            margin-bottom: 10px;
            color: #333;
            font-size: 16px;
            line-height: 1.5;
        }

        .affirmation-meta {
            font-size: 12px;
            color: #666;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .meta-left {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .category-tag {
            background: #667eea;
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .creator-tag {
            background: #27ae60;
            color: white;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }

        .message {
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
            font-weight: 600;
        }

        .message.success {
            background: rgba(39, 174, 96, 0.1);
            color: #27ae60;
            border: 1px solid rgba(39, 174, 96, 0.3);
        }

        .message.error {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
            border: 1px solid rgba(231, 76, 60, 0.3);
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
            border-radius: 15px;
            text-align: center;
            border: 2px solid rgba(102, 126, 234, 0.2);
        }

        .reminder-container {
            display: flex;
            height: inherit;
            width: inherit;
            align-items: center;
            justify-content: center;
            flex-direction: column;
        }

        .reminder-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .reminder-card {
            background: rgba(102, 126, 234, 0.1);
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            border: 2px solid rgba(102, 126, 234, 0.2);
        }


        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
            font-weight: 600;
        }

        .back-link {
            text-align: center;
            margin-top: 30px;
        }

        .back-link a {
            color: white;
            text-decoration: none;
            background: rgba(255, 255, 255, 0.2);
            padding: 15px 30px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-block;
        }

        .back-link a:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .search-box {
            margin-bottom: 20px;
        }

        .search-box input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 25px;
            font-size: 16px;
            background: white;
        }

        .filter-tags {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-tag {
            padding: 6px 12px;
            background: rgba(102, 126, 234, 0.1);
            border: 1px solid rgba(102, 126, 234, 0.3);
            border-radius: 15px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }

        .filter-tag.active {
            background: #667eea;
            color: white;
        }

        .status {
            padding: 1rem;
            border-radius: 10px;
            margin: 1rem 0;
            font-weight: 500;
        }

        .status.success {
            background: rgba(76, 175, 80, 0.3);
            border: 1px solid rgba(76, 175, 80, 0.5);
        }

        .status.error {
            background: rgba(244, 67, 54, 0.3);
            border: 1px solid rgba(244, 67, 54, 0.5);
        }

        .status.warning {
            background: rgba(255, 193, 7, 0.3);
            border: 1px solid rgba(255, 193, 7, 0.5);
        }

        button {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 25px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 0.5rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }

        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .schedule {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            margin: 1rem 0;
            text-align: left;
        }

        .schedule h3 {
            margin-bottom: 1rem;
            text-align: center;
        }

        .time-slot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .time-slot:last-child {
            border-bottom: none;
        }

        .time-input {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 5px;
            padding: 0.3rem;
            color: white;
            width: 80px;
        }

        .time-input:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.6);
        }

        .test-section {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }
        

        @media (max-width: 768px) {
            .tabs {
                flex-direction: column;
                align-items: center;
            }

            .affirmation-meta {
                flex-direction: column;
                align-items: flex-start;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>⚙️ Manage Affirmations</h1>
            <p>Create, view, and organize your positive affirmations</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo (strpos($message, 'successfully') !== false) ? 'success' : 'error'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Navigation Tabs -->
        <div class="tabs">
            <button class="tab-btn active" onclick="showTab('add-tab')">➕ Add New</button>
            <button class="tab-btn" onclick="showTab('my-tab')">📝 My Affirmations</button>
            <button class="tab-btn" onclick="showTab('all-tab')">📚 All Affirmations</button>
            <button class="tab-btn" onclick="showTab('stats-tab')">📊 Statistics</button>
            <button class="tab-btn" onclick="showTab('tab-reminder')">🕐 Set Reminder</button>

        </div>

        
        <div id="tab-reminder" class="tab-content">
            <div class="reminder-container">
                 <div class="reminder-grid">
                        <h2> Set Reminder</h2>
                        <p style="color: blue;" >Get positive affirmations delivered to your device three times daily</p>

                        <div id="status" class="status"></div>

                        <div class="schedule">
                            <h3>🕐 Notification Schedule</h3>
                            <div class="time-slot">
                                <span>Morning:</span>
                                <input type="time" id="morning-time" class="time-input" value="08:00">
                            </div>
                            <div class="time-slot">
                                <span>Afternoon:</span>
                                <input type="time" id="afternoon-time" class="time-input" value="14:00">
                            </div>
                            <div class="time-slot">
                                <span>Evening:</span>
                                <input type="time" id="evening-time" class="time-input" value="20:00">
                            </div>
                        </div>

                        <button id="enable-btn" onclick="enableNotifications()">
                            🔔 Enable Notifications
                        </button>

                        <button id="disable-btn" onclick="disableNotifications()" style="display: none;">
                            🔕 Disable Notifications
                        </button>

                        <div class="test-section">
                            <button onclick="testNotification()">
                                🧪 Test Notification
                            </button>
                        </div>
                    </div>

            </div>
                                   </div>

        <!-- Add New Affirmation Tab -->
        <div id="add-tab" class="tab-content active">
            <div class="manage-section">
                <h2>➕ Create New Affirmation</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="add_affirmation">

                    <div class="form-group">
                        <label for="affirmation_text">Affirmation Text</label>
                        <textarea id="affirmation_text" name="affirmation_text"
                            placeholder="Enter a positive, empowering affirmation..." required></textarea>
                        <small style="color: #666;">Tip: Start with "I am", "I have", or "I choose" for powerful
                            affirmations</small>
                    </div>

                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="general">General</option>
                            <option value="motivation">Motivation</option>
                            <option value="self-love">Self-Love</option>
                            <option value="success">Success</option>
                            <option value="health">Health</option>
                            <option value="relationships">Relationships</option>
                            <option value="abundance">Abundance</option>
                            <option value="peace">Peace</option>
                        </select>
                    </div>

                    <button type="submit" class="btn">Create Affirmation</button>
                </form>
            </div>
        </div>

        <!-- My Affirmations Tab -->
        <div id="my-tab" class="tab-content">
            <div class="manage-section">
                <h2>📝 My Affirmations (<?php echo count($user_affirmations); ?>)</h2>

                <?php if (empty($user_affirmations)): ?>
                    <div style="text-align: center; padding: 40px; color: #666;">
                        <h3>No affirmations created yet</h3>
                        <p>Click on "Add New" tab to create your first affirmation!</p>
                    </div>
                <?php else: ?>
                    <div class="affirmations-list">
                        <?php foreach ($user_affirmations as $affirmation): ?>
                            <div class="affirmation-item user-created">
                                <div class="affirmation-text">
                                    "<?php echo htmlspecialchars($affirmation['text']); ?>"
                                </div>
                                <div class="affirmation-meta">
                                    <div class="meta-left">
                                        <span>Created:
                                            <?php echo date('M j, Y', strtotime($affirmation['created_at'])); ?></span>
                                        <span class="category-tag"><?php echo ucfirst($affirmation['category']); ?></span>
                                        <span class="creator-tag">Your Creation</span>
                                    </div>
                                    <form method="POST" style="display: inline;"
                                        onsubmit="return confirm('Are you sure you want to delete this affirmation?')">
                                        <input type="hidden" name="action" value="delete_affirmation">
                                        <input type="hidden" name="affirmation_id" value="<?php echo $affirmation['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-small">
                                            🗑️ Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- All Affirmations Tab -->
        <div id="all-tab" class="tab-content">
            <div class="manage-section">
                <h2>📚 All Affirmations Library (<?php echo count($all_affirmations); ?> total)</h2>

                <!-- Search and Filter -->
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="🔍 Search affirmations..."
                        onkeyup="filterAffirmations()">
                </div>

                <div class="filter-tags">
                    <span class="filter-tag active" onclick="filterByCategory('all')">All</span>
                    <?php foreach ($categories as $category): ?>
                        <span class="filter-tag" onclick="filterByCategory('<?php echo $category; ?>')">
                            <?php echo ucfirst($category); ?>
                        </span>
                    <?php endforeach; ?>
                </div>

                <div class="affirmations-list" id="affirmationsList">
                    <?php foreach ($all_affirmations as $affirmation): ?>
                        <div class="affirmation-item <?php echo $affirmation['created_by'] == $user_id ? 'user-created' : ''; ?>"
                            data-category="<?php echo $affirmation['category']; ?>"
                            data-text="<?php echo strtolower($affirmation['text']); ?>">
                            <div class="affirmation-text">
                                "<?php echo htmlspecialchars($affirmation['text']); ?>"
                            </div>
                            <div class="affirmation-meta">
                                <div class="meta-left">
                                    <span>Added: <?php echo date('M j, Y', strtotime($affirmation['created_at'])); ?></span>
                                    <span class="category-tag"><?php echo ucfirst($affirmation['category']); ?></span>
                                    <?php if ($affirmation['creator_name']): ?>
                                        <span class="creator-tag">
                                            By: <?php echo htmlspecialchars($affirmation['creator_name']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="creator-tag">System</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>


        <!-- Statistics Tab -->
        <div id="stats-tab" class="tab-content">
            <div class="manage-section">
                <h2>📊 Affirmations Statistics</h2>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($all_affirmations); ?></div>
                        <div class="stat-label">Total Affirmations</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($user_affirmations); ?></div>
                        <div class="stat-label">Your Contributions</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($categories); ?></div>
                        <div class="stat-label">Categories</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">
                            <?php
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_favorites WHERE user_id = ?");
                            $stmt->execute([$user_id]);
                            echo $stmt->fetchColumn();
                            ?>
                        </div>
                        <div class="stat-label">Your Favorites</div>
                    </div>
                </div>

                



                <!-- Category Breakdown -->
                <h3 style="margin: 30px 0 20px 0; color: #333;">Affirmations by Category</h3>
                <div style="display: grid; gap: 10px;">
                    <?php
                    $stmt = $pdo->query("SELECT category, COUNT(*) as count FROM affirmations GROUP BY category ORDER BY count DESC");
                    $category_stats = $stmt->fetchAll();

                    foreach ($category_stats as $stat):
                        ?>
                        <div
                            style="display: flex; justify-content: space-between; align-items: center; padding: 10px; background: #f8f9fa; border-radius: 8px;">
                            <span style="font-weight: 600; color: #333;"><?php echo ucfirst($stat['category']); ?></span>
                            <span
                                style="background: #667eea; color: white; padding: 4px 12px; border-radius: 12px; font-size: 12px;">
                                <?php echo $stat['count']; ?> affirmations
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="back-link">
            <a href="index.php">← Back to Homepage</a>
        </div>
    </div>

    <script>
        // REMINDERS

const affirmations = [
            "I am worthy of love and respect",
            "I choose to focus on what I can control",
            "I am growing stronger every day",
            "I believe in my ability to succeed",
            "I am grateful for this moment",
            "I nourish my body with healthy choices",
            "I am capable of amazing things",
            "Through positive thinking, i creaate a life filled with purpose and light",
            "I am exactly where I need to be",
            "I embrace positivity in both challenges and    victories",
            "I am resilient and can handle challenges",
            "I attract abundance into my life",
            "I am proud of my progress",
            "I choose to see the good in every situation",
            "I am creating a life I love",
            "Happiness naturally flows through my daily experience",
            "I embrace new opportunities with confidence",
            "I am the author of my own story",
            "I choose happiness and inner peace",
            "I am surrounded by love and support"
        ];let notificationSchedule = {
    morning: "08:00",
    afternoon: "14:00",
    evening: "20:00"
};

// Improved browser support detection
function isNotificationSupported() {
    // Basic Notification API support
    const hasNotificationAPI = 'Notification' in window;
    
    // Check for browser-specific quirks
    const userAgent = navigator.userAgent;
    const isOperaMini = /Opera Mini/i.test(userAgent);
    const isIOS = /iPhone|iPad|iPod/i.test(userAgent);
    const isFirefox = /Firefox/i.test(userAgent);
    
    // Opera Mini doesn't support notifications
    if (isOperaMini) return false;
    
    // iOS requires special handling
    if (isIOS) {
        // iOS only supports notifications for PWAs added to home screen
        return window.navigator.standalone || window.matchMedia('(display-mode: standalone)').matches;
    }
    
    // Firefox on Android has limited support
    if (isFirefox && /Android/i.test(userAgent)) {
        return hasNotificationAPI;
    }
    
    // Default case for most modern browsers
    return hasNotificationAPI;
}

// Update status display
function updateStatus(message, type = 'success') {
    const status = document.getElementById('status');
    status.textContent = message;
    status.className = `status ${type}`;
}

// Get random affirmation
function getRandomAffirmation() {
    return affirmations[Math.floor(Math.random() * affirmations.length)];
}

// Show notification with better browser compatibility
function showNotification(title, body) {
    if (Notification.permission !== 'granted') return;

    try {
        // Try modern notification with options
        new Notification(title, {
            body: body,
            icon: 'data:image/svg+xml;base64,' + btoa('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="40" fill="#667eea"/><text x="50" y="65" text-anchor="middle" fill="white" font-size="30">✨</text></svg>'),
            tag: 'affirmation-' + Date.now()
        });
    } catch (e) {
        try {
            // Fallback to basic notification
            new Notification(title, { body: body });
        } catch (e) {
            // Final fallback - show alert if notifications fail
            alert(`${title}\n${body}`);
        }
    }
}

// Schedule daily notifications with improved reliability
function scheduleDailyNotifications() {
    // Clear existing intervals
    if (window.notificationIntervals) {
        window.notificationIntervals.forEach(clearInterval);
        window.notificationIntervals.forEach(clearTimeout);
    }
    window.notificationIntervals = [];

    const times = [
        notificationSchedule.morning,
        notificationSchedule.afternoon,
        notificationSchedule.evening
    ];

    times.forEach(time => {
        const [hours, minutes] = time.split(':').map(Number);
        
        function scheduleNext() {
            const now = new Date();
            const target = new Date();
            target.setHours(hours, minutes, 0, 0);
            
            // If time has passed today, schedule for tomorrow
            if (target <= now) {
                target.setDate(target.getDate() + 1);
            }
            
            const timeout = target.getTime() - now.getTime();
            
            const timer = setTimeout(() => {
                showNotification('Daily Affirmation ✨', getRandomAffirmation());
                scheduleNext(); // Schedule the next occurrence
            }, timeout);
            
            window.notificationIntervals.push(timer);
        }
        
        scheduleNext();
    });

    // Set up a safety check every minute
    const interval = setInterval(() => {
        const now = new Date();
        const currentTime = now.getHours().toString().padStart(2, '0') + ':' + 
                          now.getMinutes().toString().padStart(2, '0');
        
        if (times.includes(currentTime) && now.getSeconds() < 5) {
            showNotification('Daily Affirmation ✨', getRandomAffirmation());
        }
    }, 60000);
    
    window.notificationIntervals.push(interval);
}

// Enable notifications with better browser support
async function enableNotifications() {
    if (!isNotificationSupported()) {
        updateStatus('❌ Notifications not supported in your browser', 'error');
        
        // Special message for Opera Mini users
        if (/Opera Mini/i.test(navigator.userAgent)) {
            updateStatus('❌ Opera Mini doesn\'t support notifications. Try Chrome or Firefox.', 'error');
        }
        // Special message for iOS users
        else if (/iPhone|iPad|iPod/i.test(navigator.userAgent)) {
            updateStatus('ℹ️ On iOS, add this to your home screen for notifications', 'info');
        }
        return;
    }

    try {
        updateStatus('🔄 Requesting notification permission...', 'warning');
        
        // Handle different browser implementations
        let permission;
        if (typeof Notification.requestPermission === 'function') {
            permission = await Notification.requestPermission();
        } else if (typeof Notification.requestPermission === 'object') {
            // Older Safari versions
            permission = await new Promise(resolve => {
                Notification.requestPermission(resolve);
            });
        } else {
            throw new Error('Browser does not support notification permissions');
        }
        
        if (permission === 'granted') {
            // Test notification immediately
            try {
                showNotification('✅ Notifications Enabled', 'You will receive daily affirmations');
            } catch (testError) {
                console.error('Test notification failed:', testError);
                updateStatus('❌ Notifications blocked by browser', 'error');
                return;
            }
            
            // Update schedule from inputs
            notificationSchedule.morning = document.getElementById('morning-time').value;
            notificationSchedule.afternoon = document.getElementById('afternoon-time').value;
            notificationSchedule.evening = document.getElementById('evening-time').value;
            
            // Schedule notifications
            scheduleDailyNotifications();
            
            // Update UI
            updateStatus('✅ Notifications enabled!', 'success');
            document.getElementById('enable-btn').style.display = 'none';
            document.getElementById('disable-btn').style.display = 'inline-block';
            
            // Save state
            localStorage.setItem('affirmationsEnabled', 'true');
            localStorage.setItem('affirmationSchedule', JSON.stringify(notificationSchedule));
            
        } else if (permission === 'denied') {
            updateStatus('❌ Notifications blocked in browser settings', 'error');
            
            // Help users find the setting to enable notifications
            if (/Chrome/i.test(navigator.userAgent)) {
                updateStatus('❌ In Chrome: Settings > Site Settings > Notifications', 'error');
            } else if (/Firefox/i.test(navigator.userAgent)) {
                updateStatus('❌ In Firefox: Options > Privacy & Security > Notifications', 'error');
            }
        } else {
            updateStatus('⚠️ Permission request was dismissed', 'warning');
        }
    } catch (error) {
        console.error('Error enabling notifications:', error);
        updateStatus('❌ Error: ' + error.message, 'error');
    }
}

// Disable notifications
function disableNotifications() {
    // Clear intervals
    if (window.notificationIntervals) {
        window.notificationIntervals.forEach(clearInterval);
        window.notificationIntervals.forEach(clearTimeout);
        window.notificationIntervals = [];
    }
    
    // Update UI
    updateStatus('🔕 Notifications disabled', 'warning');
    document.getElementById('enable-btn').style.display = 'inline-block';
    document.getElementById('disable-btn').style.display = 'none';
    
    // Clear saved state
    localStorage.removeItem('affirmationsEnabled');
}

// Test notification
function testNotification() {
    if (Notification.permission === 'granted') {
        showNotification('Test Affirmation ✨', getRandomAffirmation());
        updateStatus('Test notification sent!', 'success');
    } else {
        updateStatus('Please enable notifications first', 'warning');
    }
}

// Initialize app with browser detection
function initApp() {
    // Check if notifications were previously enabled
    const wasEnabled = localStorage.getItem('affirmationsEnabled') === 'true';
    const savedSchedule = localStorage.getItem('affirmationSchedule');
    
    if (savedSchedule) {
        notificationSchedule = JSON.parse(savedSchedule);
        document.getElementById('morning-time').value = notificationSchedule.morning;
        document.getElementById('afternoon-time').value = notificationSchedule.afternoon;
        document.getElementById('evening-time').value = notificationSchedule.evening;
    }
    
    // Check browser support
    if (!isNotificationSupported()) {
        updateStatus('❌ Notifications not available in your browser', 'error');
        document.getElementById('enable-btn').disabled = true;
        return;
    }
    
    if (wasEnabled && Notification.permission === 'granted') {
        scheduleDailyNotifications();
        updateStatus('✅ Notifications are active', 'success');
        document.getElementById('enable-btn').style.display = 'none';
        document.getElementById('disable-btn').style.display = 'inline-block';
    } else {
        updateStatus('Click "Enable Notifications" to start', 'info');
    }
    
    // Special instructions for iOS
    if (/iPhone|iPad|iPod/i.test(navigator.userAgent) && !window.navigator.standalone) {
        updateStatus('ℹ️ For iOS: Add to home screen for notifications', 'info');
    }
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', initApp);

// Update schedule when time inputs change
document.getElementById('morning-time').addEventListener('change', function() {
    notificationSchedule.morning = this.value;
    if (localStorage.getItem('affirmationsEnabled') === 'true') {
        localStorage.setItem('affirmationSchedule', JSON.stringify(notificationSchedule));
        scheduleDailyNotifications();
    }
});

document.getElementById('afternoon-time').addEventListener('change', function() {
    notificationSchedule.afternoon = this.value;
    if (localStorage.getItem('affirmationsEnabled') === 'true') {
        localStorage.setItem('affirmationSchedule', JSON.stringify(notificationSchedule));
        scheduleDailyNotifications();
    }
});

document.getElementById('evening-time').addEventListener('change', function() {
    notificationSchedule.evening = this.value;
    if (localStorage.getItem('affirmationsEnabled') === 'true') {
        localStorage.setItem('affirmationSchedule', JSON.stringify(notificationSchedule));
        scheduleDailyNotifications();
    }
});

        // MANAGE.PHP 
         function showTab(tabId) {
            // Hide all tab contents
            const tabContents = document.querySelectorAll('.tab-content');
            tabContents.forEach(content => content.classList.remove('active'));
            
            // Remove active class from all tab buttons
            const tabBtns = document.querySelectorAll('.tab-btn');
            tabBtns.forEach(btn => btn.classList.remove('active'));
            
            // Show selected tab content
            document.getElementById(tabId).classList.add('active');
            if (tabId == 'tab-reminder') { 
                tabId.style.display = 'block';
            }
            
            // Add active class to clicked tab button
            event.target.classList.add('active');
        }
        
        function filterByCategory(category) {
            const items = document.querySelectorAll('#affirmationsList .affirmation-item');
            const filterTags = document.querySelectorAll('.filter-tag');
            
            // Update active filter tag
            filterTags.forEach(tag => tag.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filter items
            items.forEach(item => {
                if (category === 'all' || item.dataset.category === category) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        function filterAffirmations() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const items = document.querySelectorAll('#affirmationsList .affirmation-item');
            
            items.forEach(item => {
                const text = item.dataset.text;
                if (text.includes(searchTerm)) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        }
        
        // Auto-resize textarea
        document.getElementById('affirmation_text').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
    </script>
</body>

</html>