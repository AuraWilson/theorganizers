<?php
session_start();
require_once __DIR__ . '/connect_db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit("Invalid request.");
}

$user_id = $_SESSION['user_id'];
$event_id = (int)($_POST['event_id'] ?? 0);

// Check whether the event exists
$stmt = $conn->prepare("
    SELECT org_id FROM events WHERE event_id = ?
");

$stmt->bind_param("i", $event_id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$event) {
    exit("Event not found.");
}

// Prevent leaders from RSVPing to their own organization's events
$stmt = $conn->prepare("
    SELECT org_id FROM leader
    WHERE user_id = ? AND org_id = ?
");

$stmt->bind_param("ss", $user_id, $event['org_id']);
$stmt->execute();

if ($stmt->get_result()->num_rows > 0) {
    exit("You cannot RSVP to your own organization's event.");
}

$stmt->close();

// Verify that the user has an approved subscription
$stmt = $conn->prepare("
    SELECT org_id FROM subscription_requests
    WHERE student_id = ?
    AND org_id = ?
    AND status = 'approved'
");

$stmt->bind_param("ss", $user_id, $event['org_id']);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    http_response_code(403);
    exit("You must have an approved subscription to RSVP to this event.");
}

$stmt->close();

// Insert RSVP
$stmt = $conn->prepare("
    INSERT IGNORE INTO event_rsvp (event_id, user_id)
    VALUES (?, ?)
");

$stmt->bind_param("is", $event_id, $user_id);
$stmt->execute();
$stmt->close();

header("Location: events.php");
exit();
?>