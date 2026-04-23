<?php
session_start();
require_once '../config.php'; // Should be PDO-based

if (isset($_GET['user_id']) && isset($_SESSION['therapist_id'])) {
    // Therapist is viewing a user's history
    $user_id = $_GET['user_id'];
} elseif (isset($_SESSION['user_id'])) {
    // Regular user viewing their own history
    $user_id = $_SESSION['user_id'];
} else {
    // Not logged in at all
    header('Location: login.php');
    exit;
}

// Validate user_id
if (!is_numeric($user_id)) {
    header('Location: therapist_dashboard.php');
    exit;
}

// Fetch mood history from DB
$stmt = $pdo->prepare("SELECT mood, timestamp FROM mood_history WHERE user_id = ? ORDER BY timestamp DESC");
$stmt->execute([$user_id]);
$moods = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Mood History</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            margin: 0; padding: 0;
            font-family: 'Segoe UI', sans-serif;
            background-color:rgb(115, 121, 145);
        }
        .container {
            max-width: 900px;
            margin: 40px auto;
            background: rgb(56, 107, 60);
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 14px;
            text-align: center;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #343a40;
            color: white;
        }
        tr:hover {
            background-color:rgb(99, 58, 58);
        }
        .mood {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            color: white;
            font-weight: bold;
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
        .Happy { background-color: #28a745; }
        .Sad { background-color: #6c757d; }
        .Angry { background-color: #dc3545; }
        .Calm { background-color: #17a2b8; }
        .Excited { background-color: #ffc107; color: #000; }
        .Anxious { background-color: #6610f2; }
        .Motivated { background-color: #20c997; }
        .Tired { background-color: #fd7e14; }
        .Neutral { background-color: #007bff; }
        .no-history {
            text-align: center;
            font-size: 18px;
            color: #888;
            margin-top: 30px;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>📈 Your Mood History</h2>

    <?php if (count($moods) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Mood</th>
                    <th>Timestamp</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($moods as $entry): ?>
                    <tr>
                        <td>
                            <span class="mood <?= htmlspecialchars($entry['mood']) ?>">
                                <?= htmlspecialchars($entry['mood']) ?>
                            </span>
                        </td>
                        <td><?= date("F j, Y, g:i a", strtotime($entry['timestamp'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="no-history">You haven't logged any moods yet.</div>
    <?php endif; ?>
</div>
  <div class="back-link">
            <a href="therapist_dashboard.php">← Back to therapist dashboard</a>
        </div>

</body>
</html>
