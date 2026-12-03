
<?php
session_start();
require_once __DIR__ . '/connect_db.php';

// Require a logged-in user
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Check whether the user manages any organizations
$check = $conn->prepare("
    SELECT org_id
    FROM leader
    WHERE user_id = ?
");

$check->bind_param("s", $user_id);
$check->execute();
$organizations = $check->get_result();

if ($organizations->num_rows === 0) {
    http_response_code(403);
    exit("Access denied. Only organization leaders can view this page.");
}

// Handle approval and denial
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $request_id = filter_input(
        INPUT_POST, 'request_id', FILTER_VALIDATE_INT
    );

    $status = $_POST['status'] ?? '';

    if ($request_id && in_array($status, ['approved', 'denied'], true)) {

        $update = $conn->prepare("
            UPDATE subscription_requests
            SET status = ?
            WHERE request_id = ?
            AND org_id IN (
                SELECT org_id FROM leader WHERE user_id = ?
            )
        ");

        $update->bind_param("sis", $status, $request_id, $user_id);
        $update->execute();
        $update->close();
    }

    header("Location: leader_dashboard.php");
    exit();
}

// Only show requests for this leader's organizations
$stmt = $conn->prepare("
    SELECT request_id, student_id, org_id,
           request_timestamp, status
    FROM subscription_requests
    WHERE org_id IN (
        SELECT org_id FROM leader WHERE user_id = ?
    )
    ORDER BY request_timestamp DESC
");

$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leader Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="dashboard-page">

<!-- TOP NAVIGATION -->

<div class="nav-wrapper">
    <div class="nav-container">

        <div class="left-side-nav-container">
            <div class="logo">
                <img src="Hub monogram.svg" id="tech-hub-logo" alt="Hub logo">
            </div>

            <div class="title-and-university">
                <p>VSU Organization Hub</p>
                <p id="p-university-name">VIRGINIA STATE UNIVERSITY</p>
            </div>
        </div>

        <div class="middle-side-nav-container">
            <ul>
                <li><a href="home.html">Home</a></li>
                <li><a href="organizations.php">Organizations</a></li>
                <li><a href="my_requests.php">My Requests</a></li>
                <li><a href="leader_dashboard.php" class="active-tab">Leader Dashboard</a></li>
                <li><a href="create_event.php">Create Event</a></li>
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

<!-- MAIN DASHBOARD -->

<div class="dashboard-layout">

    <main class="dashboard-main">

        <p class="dashboard-breadcrumb">
            WORKSPACE / LEADER DASHBOARD
        </p>

        <h1>Leader Dashboard</h1>

        <p class="dashboard-description">
            Manage subscription requests for your organizations.
        </p>

        <div class="dashboard-access">
            <strong>Organization Management</strong>
            <span>Organization leader access</span>
        </div>

        <!-- SUBSCRIPTION REQUESTS -->

        <section class="requests-panel">

            <div class="requests-panel-header">
                <h2>Subscription Requests</h2>

                <p>
                    Review the students looking to join your organizations.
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
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($result->num_rows === 0): ?>

                            <tr>
                                <td colspan="6" class="empty-requests">
                                    No subscription requests found.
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

                                <td>

                                    <form method="POST" class="request-actions">

                                        <input type="hidden" name="request_id"
                                            value="<?= htmlspecialchars($row['request_id']) ?>">

                                        <?php if ($row['status'] !== 'approved'): ?>

                                            <button type="submit" name="status"
                                                value="approved" class="approve-btn">
                                                Approve
                                            </button>

                                        <?php endif; ?>

                                        <?php if ($row['status'] !== 'denied'): ?>

                                            <button type="submit" name="status"
                                                value="denied" class="deny-btn">
                                                Deny
                                            </button>

                                        <?php endif; ?>

                                    </form>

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
$check->close();
$conn->close();
?>
