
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="dashboard-page">

<!-- TOP NAVIGATION -->

<div class="nav-wrapper">
    <div class="nav-container">

        <div class="left-side-nav-container">
            <div class="logo">
                <img src="Hub monogram.svg"
                     id="tech-hub-logo" alt="Hub logo">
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
                <li><a href="my_requests.php" class="active-tab">My Requests</a></li>
                <li><a href="leader_dashboard.php">Leader Dashboard</a></li>
                <li><a href="events.php">Events</a></li>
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

<!-- MAIN WORKSPACE -->

<div class="dashboard-layout">

    <main class="dashboard-main">

        <p class="dashboard-breadcrumb">
            WORKSPACE / MY REQUESTS
        </p>

        <h1>My Requests</h1>

        <p class="dashboard-description">
            View and track your organization subscription requests.
        </p>

        <div class="dashboard-access">
            <strong>My Subscriptions</strong>
            <span>Student workspace</span>
        </div>

        <!-- SUBSCRIPTION REQUESTS -->

        <section class="requests-panel">

            <div class="requests-panel-header">

                <h2>My Subscription Requests</h2>

                <p>
                    Check the status of your requests to join student organizations.
                </p>

            </div>

            <div class="requests-table-wrapper">

                <table class="dashboard-table">

                    <thead>
                        <tr>
                            <th>Request ID</th>
                            <th>Student ID</th>
                            <th>Organization ID</th>
                            <th>Submitted</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($result->num_rows === 0): ?>

                            <tr>
                                <td colspan="5" class="empty-requests">
                                    You have not submitted any subscription requests.
                                </td>
                            </tr>

                        <?php endif; ?>

                        <?php while ($row = $result->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($row['request_id']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['student_id']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['org_id']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['request_timestamp']) ?>
                                </td>

                                <td>
                                    <span class="request-status status-<?= htmlspecialchars($row['status']) ?>">
                                        <?= htmlspecialchars(ucfirst($row['status'])) ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        </section>

       

        

    </main>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
