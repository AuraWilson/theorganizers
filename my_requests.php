<?php
session_start();
require_once 'connect_db.php';

// Make sure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get the currently logged-in user's ID
$student_id = $_SESSION['user_id'];

// Get only this student's subscription requests
$stmt = $conn->prepare("
    SELECT request_id, student_id, org_id,
           request_timestamp, status
    FROM subscription_requests
    WHERE student_id = ?
    ORDER BY request_timestamp DESC
");

$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Requests</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="nav-wrapper">
        <div class="nav-container">
            <div class="left-side-nav-container">
                <div class="logo">
                    <img src="Hub monogram.svg"
                         id="tech-hub-logo" alt="">
                </div>

                <div class="title-and-university">
                    <p>VSU Organization Hub</p>
                    <p id="p-university-name">
                        VIRGINIA STATE UNIVERSITY
                    </p>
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
                    <a href="logout.php">Log out</a>
                    <img src="log-in.svg" alt="">
                </div>
            </div>
        </div>
    </div>

    <h1>My Subscription Requests</h1>

    <table border="1" cellpadding="10">
        <tr>
            <th>Request ID</th>
            <th>Student ID</th>
            <th>Organization ID</th>
            <th>Submitted</th>
            <th>Status</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['request_id']) ?></td>
                <td><?= htmlspecialchars($row['student_id']) ?></td>
                <td><?= htmlspecialchars($row['org_id']) ?></td>
                <td><?= htmlspecialchars($row['request_timestamp']) ?></td>
                <td><?= htmlspecialchars($row['status']) ?></td>
            </tr>
        <?php endwhile; ?>
    </table>

</body>
</html>