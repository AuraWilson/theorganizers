<?php
session_start();
require_once __DIR__ . '/connect_db.php';

$_SESSION['leader_id'] = '#T7';
if (!isset($_SESSION['leader_id'])) {
    http_response_code(403);
    exit('Access denied. Please log in as a leader.');
}

$leader_id = $_SESSION['leader_id'];

$sql = "
    SELECT sr.request_id,
           sr.student_id,
           sr.org_id,
           sr.request_timestamp
    FROM subscription_requests sr
    JOIN organization o ON sr.org_id = o.id
    WHERE o.leader_id = ?
    ORDER BY sr.request_timestamp DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $leader_id);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Leader Dashboard</title>
</head>
<body>
    <h1>Organization Subscription Requests</h1>

    <table border="1" cellpadding="10">
        <tr>
            <th>Request ID</th>
            <th>Student ID</th>
            <th>Organization ID</th>
            <th>Submitted</th>
        </tr>

        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['request_id']) ?></td>
                <td><?= htmlspecialchars($row['student_id']) ?></td>
                <td><?= htmlspecialchars($row['org_id']) ?></td>
                <td><?= htmlspecialchars($row['request_timestamp']) ?></td>
            </tr>
        <?php endwhile; ?>
    </table>
</body>
</html>