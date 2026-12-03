
<?php
session_start();

// Require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

require_once 'display_organization.php';

$student_id = $_SESSION['user_id'];

// Get subscription statuses for the logged-in student
$subscriptions = [];

$stmt = $conn->prepare("
    SELECT org_id, status
    FROM subscription_requests
    WHERE student_id = ?
");

$stmt->bind_param("s", $student_id);
$stmt->execute();
$subscription_result = $stmt->get_result();

while ($subscription = $subscription_result->fetch_assoc()) {
    $subscriptions[$subscription['org_id']] = $subscription['status'];
}

$stmt->close();

// Get organizations managed by the logged-in user
$managed_organizations = [];

$stmt = $conn->prepare("
    SELECT org_id
    FROM leader
    WHERE user_id = ?
");

$stmt->bind_param("s", $student_id);
$stmt->execute();
$leader_result = $stmt->get_result();

while ($leader = $leader_result->fetch_assoc()) {
    $managed_organizations[$leader['org_id']] = true;
}

$stmt->close();

$is_leader = count($managed_organizations) > 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizations</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="dashboard-page">

<!-- NAVIGATION BAR -->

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

                <li>
                    <a href="organizations.php" class="active-tab">
                        Organizations
                    </a>
                </li>

                <li><a href="my_requests.php">My Requests</a></li>

                <?php if ($is_leader): ?>

                    <li>
                        <a href="leader_dashboard.php">
                            Leader Dashboard
                        </a>
                    </li>

                <?php endif; ?>

                <li><a href="events.php">Events</a></li>

                <li><a href="calendar.php">Calendar</a></li>

                <?php if ($is_leader): ?>

                    <li>
                        <a href="create_event.php">
                            Create Event
                        </a>
                    </li>

                <?php endif; ?>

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

<!-- STUDENT ORGANIZATIONS -->

<section class="organizations">

    <h1>Student Organizations</h1>

    <table class="organizations-table">

        <thead>
            <tr>
                <th>ID</th>
                <th>Type</th>
                <th>Description</th>
                <th>Advisor</th>
                <th>Contact</th>
                <th>Subscription</th>
            </tr>
        </thead>

        <tbody>

            <?php if ($result && $result->num_rows > 0): ?>

                <?php while ($row = $result->fetch_assoc()): ?>

                    <?php
                    $org_id = $row['id'];

                    $is_subscribed = isset($subscriptions[$org_id]);
                    $status = $subscriptions[$org_id] ?? null;

                    $is_managed = isset($managed_organizations[$org_id]);
                    ?>

                    <tr>

                        <td><?= htmlspecialchars($row['id']) ?></td>

                        <td><?= htmlspecialchars($row['type']) ?></td>

                        <td><?= htmlspecialchars($row['description']) ?></td>

                        <td><?= htmlspecialchars($row['advisor']) ?></td>

                        <td><?= htmlspecialchars($row['contact']) ?></td>

                        <td>

                            <?php if ($is_managed): ?>

                                <span>Your Organization</span>

                            <?php else: ?>

                                <form action="request_subscription.php" method="POST">

                                    <input type="hidden" name="org_id"
                                           value="<?= htmlspecialchars($org_id) ?>">

                                    <button
                                        type="submit"
                                        class="subscription-btn"
                                        style="<?= $is_subscribed
                                            ? 'background-color: #dc3545;'
                                            : '' ?>"
                                    >
                                        <?= $is_subscribed
                                            ? 'Unsubscribe'
                                            : 'Subscribe' ?>
                                    </button>

                                </form>

                                <?php if ($status === 'pending'): ?>

                                    <p style="color: orange;">
                                        Waiting for Approval
                                    </p>

                                <?php elseif ($status === 'approved'): ?>

                                    <p style="color: green;">
                                        Subscribed
                                    </p>

                                <?php elseif ($status === 'denied'): ?>

                                    <p style="color: red;">
                                        Denied
                                    </p>

                                <?php endif; ?>

                            <?php endif; ?>

                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="6">
                        No organizations found.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

</section>

</body>
</html>
