<?php
$conn = new mysqli("localhost", "root", "", "trojanconnect_db");

if ($conn->connect_error) {
    die("Database connection failed.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $student_id = 1; // Temporary student ID
    $org_id = filter_input(INPUT_POST, "org_id", FILTER_VALIDATE_INT);

    if (!$org_id || $org_id < 1) {
        die("Invalid organization ID.");
    }

    $stmt = $conn->prepare(
        "INSERT INTO subscription_requests (student_id, org_id)
         VALUES (?, ?)"
    );

    $stmt->bind_param("ii", $student_id, $org_id);

    if ($stmt->execute()) {
        echo "Subscription request submitted successfully!";
    } else {
        echo "Unable to submit request.";
    }

    $stmt->close();
}

$conn->close();
?>