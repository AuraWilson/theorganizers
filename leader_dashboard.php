
<?php
session_start();
require_once __DIR__ . '/connect_db.php';

// Tiana's demo leader ID
$_SESSION['leader_id'] = '#T7';

if (!isset($_SESSION['leader_id'])) {
    http_response_code(403);
    exit('Access denied. Please log in as a leader.');
}

// Handle Approve and Deny buttons
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = filter_input(INPUT_POST, 'request_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';

    if ($request_id && in_array($status, ['approved', 'denied'], true)) {
        $update = $conn->prepare("
            UPDATE subscription_requests
            SET status = ?
            WHERE request_id = ?
        ");

        $update->bind_param("si", $status, $request_id);
        $update->execute();
    }

    header("Location: leader_dashboard.php");
    exit();
}

// Get requests from all organizations
$sql = "
    SELECT request_id,
           student_id,
           org_id,
           request_timestamp,
           status
    FROM subscription_requests
    ORDER BY request_timestamp DESC
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Leader Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="nav-wrapper">
        <div class="nav-container">
            <div class="left-side-nav-container">
                <div class="logo">
                    <img src="Hub monogram.svg" id="tech-hub-logo" alt="">
                </div>
                <div class="title-and-university">
                    <p>VSU Organization Hub</p>
                    <p id="p-university-name">VIRGINIA STATE UNIVERSITY</p>
                </div>
            </div>

            <div class="middle-side-nav-container">
                <ul>
                    <li><a href="home.html">Home</a></li>
                    <li><a href="organizations.php">Organizations</a></li>
                    <li><a href="my_requests.php">My Requests</a></li>
                    <li><a href="leader_dashboard.php">Leader Dashboard</a></li>
                    <li><a href="#">Calendar</a></li>
                    <li><a href="#">Contact</a></li>
                </ul>
            </div>

            <div class="right-side-nav-container">
                <div class="concept">
                    <p>STUDENT PROJECT CONCEPT</p>
                </div>
                <div class="authorize-button">
                    <p>Log in</p>
                    <img src="log-in.svg" alt="">
                </div>
            </div>
        </div>
    </div>

    <h1>Organization Subscription Requests</h1>

    <table border="1" cellpadding="10">
        <tr>
            <th>Request ID</th>
            <th>Student ID</th>
            <th>Organization ID</th>
            <th>Submitted</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['request_id']) ?></td>
                <td><?= htmlspecialchars($row['student_id']) ?></td>
                <td><?= htmlspecialchars($row['org_id']) ?></td>
                <td><?= htmlspecialchars($row['request_timestamp']) ?></td>
                <td><?= htmlspecialchars($row['status']) ?></td>

                <td>
                    <form method="POST">
                        <input type="hidden" name="request_id"
                               value="<?= htmlspecialchars($row['request_id']) ?>">

                        <button type="submit" name="status"
                                value="approved">Approve</button>

                        <button type="submit" name="status"
                                value="denied">Deny</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    </table>

</body>
</html>
