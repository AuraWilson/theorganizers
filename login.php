<?php
session_start();
require_once 'connect_db.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['user_name'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        "SELECT user_id, password_hash
         FROM student_user WHERE user_name = ?"
    );
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if ($user && $user['password_hash'] &&
        password_verify($password, $user['password_hash'])) {

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];

        header("Location: organizations.php");
        exit;
    }

    $message = 'Invalid username or password.';
}
?>

<h2>Login</h2>
<p><?= htmlspecialchars($message) ?></p>

<form method="POST">
    <input name="user_name" placeholder="Username" required><br>
    <input type="password" name="password" placeholder="Password" required><br>
    <button type="submit">Login</button>
</form>

<a href="register.php">Create an account</a>