<?php
session_start();
require_once 'connect_db.php';

// Make sure the student is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get the actual logged-in student
$student_id = $_SESSION['user_id'];
$org_id = trim($_POST['org_id'] ?? '');

// Only accept valid POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $org_id === '') {
    http_response_code(400);
    exit("Invalid request.");
}

// Check whether this student manages the organization
$stmt = $conn->prepare("
    SELECT org_id
    FROM leader
    WHERE user_id = ? AND org_id = ?
");

$stmt->bind_param("ss", $student_id, $org_id);
$stmt->execute();
$stmt->store_result();

$is_leader_of_org = $stmt->num_rows > 0;
$stmt->close();

// Leaders cannot subscribe to their own organizations
if ($is_leader_of_org) {
    http_response_code(403);
    exit("You cannot subscribe to an organization you manage.");
}

// Check if the student is already subscribed
$stmt = $conn->prepare("
    SELECT request_id
    FROM subscription_requests
    WHERE student_id = ? AND org_id = ?
");

$stmt->bind_param("ss", $student_id, $org_id);
$stmt->execute();
$stmt->store_result();

$is_subscribed = $stmt->num_rows > 0;
$stmt->close();

// Toggle Subscribe / Unsubscribe
if ($is_subscribed) {

    // Unsubscribe
    $stmt = $conn->prepare("
        DELETE FROM subscription_requests
        WHERE student_id = ? AND org_id = ?
    ");

} else {

    // Subscribe
    $stmt = $conn->prepare("
        INSERT INTO subscription_requests (student_id, org_id)
        VALUES (?, ?)
    ");
}

$stmt->bind_param("ss", $student_id, $org_id);

if (!$stmt->execute()) {
    exit("Unable to update subscription.");
}

$stmt->close();
$conn->close();

header("Location: organizations.php");
exit();
?>