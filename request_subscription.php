<?php
$conn = new mysqli("localhost", "root", "", "trojanconnect_db");

if ($conn->connect_error) {
    die("Database connection failed.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    die("Invalid request method.");
}

$student_id = 1;
$org_id = trim($_POST["org_id"] ?? "");

if ($org_id === "") {
    die("Invalid organization ID.");
}

// Verify the organization exists
$check = $conn->prepare(
    "SELECT id FROM organization WHERE id = ?"
);
$check->bind_param("s", $org_id);
$check->execute();
$check->store_result();

if ($check->num_rows === 0) {
    die("Organization not found.");
}
$check->close();

// Insert the subscription request
$stmt = $conn->prepare(
    "INSERT INTO subscription_requests
    (student_id, org_id)
    VALUES (?, ?)"
);

$stmt->bind_param("is", $student_id, $org_id);

if ($stmt->execute()) {
    echo "Subscription request submitted successfully!";
} else {
    echo "Unable to submit request.";
}

$stmt->close();
$conn->close();
?>