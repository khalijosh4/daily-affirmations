<?php
session_start();
require_once '../config.php';

// Therapist login session check (optional security)
if (!isset($_SESSION['therapist_id'])) {
    header("Location: login.php");
    exit();
}

$sql = "
    SELECT 
        mh.user_id,
        mh.timestamp AS alert_time,
        u.username,
        u.email
    FROM mood_history mh
    JOIN users u ON mh.user_id = u.id
    ORDER BY mh.timestamp DESC
";

$stmt = $pdo->query($sql);
$alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Therapist Dashboard</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f7f9fb;
            margin: 0;
            padding: 0;
        }
        header {
            background-color: #343a40;
            color: #fff;
            padding: 20px 40px;
            text-align: center;
        }
        h1 {
            margin: 0;
            font-size: 28px;
        }
        .container {
            padding: 40px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 30px;
            background: #fff;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        th, td {
            padding: 15px;
            text-align: center;
            border-bottom: 1px solid #eee;
        }
        th {
            background-color: #007bff;
            color: white;
        }
        .btn {
            padding: 8px 15px;
            font-size: 14px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-view {
            background-color: #17a2b8;
            color: white;
        }
        .btn-resolve {
            background-color: #28a745;
            color: white;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 999;
            left: 0; top: 0;
            width: 100%; height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: #fff;
            margin: 10% auto;
            padding: 30px;
            width: 70%;
            border-radius: 8px;
            position: relative;
        }
        .close {
            color: #aaa;
            position: absolute;
            top: 10px; right: 20px;
            font-size: 24px;
            cursor: pointer;
        }
        .close:hover {
            color: black;
        }
    </style>
</head>
<body>

<header>
    <h1>🧠 Therapist Dashboard</h1>
</header>

<div class="container">
    <h3>Users Repeatedly Reporting  Moods</h3>
    <table border="1" cellpadding="10">
    <thead>
        <tr>
            <th>User Name</th>
            <th>Email</th>
            <th>Alert Time</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($alerts as $alert): ?>
            <tr>
                <td><?= htmlspecialchars($alert['username']) ?></td>
                <td><?= htmlspecialchars($alert['email']) ?></td>
                <td><?= date("F j, Y, g:i a", strtotime($alert['alert_time'])) ?></td>
                <td>
             <button class="btn btn-view" onclick="location.href='mood_history.php?user_id=<?= $alert['user_id'] ?>'">
    View Mood History
</button>


                    <button class="btn btn-resolve" onclick="resolveAlert(<?= $alert['user_id'] ?>)">Mark as Resolved</button>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</div>

<!-- Mood History Modal -->
<div id="moodModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <h3>User Mood History</h3>
        <ul id="moodList"></ul>
    </div>
</div>

<script>
    function viewHistory(userId) {
        fetch('get_mood_history.php?user_id=' + userId)
            .then(response => response.json())
            .then(data => {
                const list = document.getElementById('moodList');
                list.innerHTML = '';
                if (data.length === 0) {
                    list.innerHTML = '<li>No mood history found.</li>';
                } else {
                    data.forEach(item => {
                        const li = document.createElement('li');
                        li.textContent = `${item.mood} – ${new Date(item.timestamp).toLocaleString()}`;
                        list.appendChild(li);
                    });
                }
                document.getElementById('moodModal').style.display = 'block';
            });
    }

    function closeModal() {
        document.getElementById('moodModal').style.display = 'none';
    }

    function resolveAlert(alertId) {
        if (confirm('Are you sure you want to mark this alert as resolved?')) {
            fetch('resolve_alert.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'alert_id=' + alertId
            }).then(() => {
                location.reload();
            });
        }
    }
</script>

</body>
</html>
