<?php
session_start();
require_once 'connect_db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['user_id'] ?? '');
    $name = trim($_POST['user_name'] ?? '');
    $classification = trim($_POST['classification'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$id || !$name || !$classification || !$password) {
        $message = 'Fill out every field.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO student_user
             (user_id, user_name, classification, password_hash)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("ssss", $id, $name, $classification, $hash);

        try {
            $stmt->execute();
            header("Location: login.php");
            exit;
        } catch (mysqli_sql_exception $e) {
            $message = 'Registration failed. ID or username may already exist.';
        }
    }
}
?>

<h2>Register</h2>
<p><?= htmlspecialchars($message) ?></p>

<form method="POST">
    <input name="user_id" placeholder="Student ID" required><br>
    <input name="user_name" placeholder="Username" required><br>
    <input name="classification" placeholder="Classification" required><br>
    <input type="password" name="password" placeholder="Password" required><br>
    <button type="submit">Register</button>
</form>

<a href="login.php">Already registered? Login</a>