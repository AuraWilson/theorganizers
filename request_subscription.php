<?php
$conn = new mysqli("localhost", "root", "", "trojanconnect_db");

if ($conn->connect_error) {
    die("Database connection failed.");
}


$student_id = "#TC3289";
$org_id = trim($_POST["org_id"] ?? "");

if ($_SERVER["REQUEST_METHOD"] !== "POST" || $org_id === "") {
    die("Invalid request.");
}


$stmt = $conn->prepare(
    "SELECT request_id FROM subscription_requests
     WHERE student_id = ? AND org_id = ?"
);
$stmt->bind_param("ss", $student_id, $org_id);
$stmt->execute();
$stmt->store_result();

$subscribed = $stmt->num_rows > 0;
$stmt->close();

if ($subscribed) {
    
    $stmt = $conn->prepare(
        "DELETE FROM subscription_requests
         WHERE student_id = ? AND org_id = ?"
    );
} else {
    $stmt = $conn->prepare(
        "INSERT INTO subscription_requests (student_id, org_id)
         VALUES (?, ?)"
    );
}

$stmt->bind_param("ss", $student_id, $org_id);

if (!$stmt->execute()) {
    die("Unable to update subscription.");
}

$stmt->close();
$conn->close();

header("Location: organizations.php");
exit;
?>