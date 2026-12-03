
<?php
session_start();
require_once __DIR__ . '/connect_db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get organizations managed by the user
$stmt = $conn->prepare("
    SELECT org_id FROM leader WHERE user_id = ?
");

$stmt->bind_param("s", $user_id);
$stmt->execute();

$leader_orgs = array_column(
    $stmt->get_result()->fetch_all(MYSQLI_ASSOC),
    'org_id'
);

$stmt->close();

// Get events available to the logged-in user
$stmt = $conn->prepare("
    SELECT events.*,
    EXISTS (
        SELECT 1 FROM event_rsvp
        WHERE event_rsvp.event_id = events.event_id
        AND event_rsvp.user_id = ?
    ) AS has_rsvp

    FROM events

    WHERE (
        EXISTS (
            SELECT 1 FROM subscription_requests
            WHERE subscription_requests.org_id = events.org_id
            AND subscription_requests.student_id = ?
            AND subscription_requests.status = 'approved'
        )
        OR EXISTS (
            SELECT 1 FROM leader
            WHERE leader.org_id = events.org_id
            AND leader.user_id = ?
        )
    )

    ORDER BY date, start_time
");

$stmt->bind_param("sss", $user_id, $user_id, $user_id);
$stmt->execute();
$events = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organization Events</title>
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
                <li><a href="my_requests.php">My Requests</a></li>

                <?php if (!empty($leader_orgs)): ?>
                    <li><a href="leader_dashboard.php">Leader Dashboard</a></li>
                <?php endif; ?>

                <li><a href="events.php" class="active-tab">Events</a></li>

                <?php if (!empty($leader_orgs)): ?>
                    <li><a href="create_event.php">Create Event</a></li>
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

<!-- MAIN WORKSPACE -->

<div class="dashboard-layout">

    <main class="dashboard-main">

        <p class="dashboard-breadcrumb">
            WORKSPACE / EVENTS
        </p>

        <h1>Organization Events</h1>

        <p class="dashboard-description">
            Discover events, connect with your organizations,
            and get involved on campus.
        </p>

        <div class="dashboard-access">

            <strong>Campus Events</strong>

            <?php if (!empty($leader_orgs)): ?>

                <a href="create_event.php" class="create-event-link">
                    + Create New Event
                </a>

            <?php else: ?>

                <span>Student workspace</span>

            <?php endif; ?>

        </div>

        <!-- EVENTS PANEL -->

        <section class="requests-panel">

            <div class="requests-panel-header">

                <h2>Available Events</h2>

                <p>
                    View and RSVP to events hosted by your organizations.
                </p>

            </div>

            <div class="requests-table-wrapper">

                <table class="dashboard-table events-table">

                    <thead>
                        <tr>
                            <th>Event Name</th>
                            <th>Organization</th>
                            <th>Location</th>
                            <th>Date</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>RSVP</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($events->num_rows === 0): ?>

                            <tr>
                                <td colspan="7" class="empty-requests">
                                    No events are available to you.
                                    <p class="empty-events-description">
                                        You must have an approved organization
                                        subscription to view and RSVP to its events.
                                    </p>
                                </td>
                            </tr>

                        <?php endif; ?>

                        <?php while ($event = $events->fetch_assoc()): ?>

                            <tr>

                                <td class="event-name">
                                    <?= htmlspecialchars($event['name']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($event['org_id']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($event['location']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($event['date']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($event['start_time']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($event['end_time']) ?>
                                </td>

                                <td>

                                    <?php if (in_array($event['org_id'], $leader_orgs)): ?>

                                        <span class="event-owner-label">
                                            Your Organization
                                        </span>

                                        <p class="event-owner-note">
                                            Cannot RSVP to your own event.
                                        </p>

                                    <?php elseif ($event['has_rsvp']): ?>

                                        <span class="request-status status-approved">
                                            RSVP Confirmed
                                        </span>

                                    <?php else: ?>

                                        <form action="rsvp_event.php" method="POST">

                                            <input type="hidden" name="event_id"
                                                value="<?= (int)$event['event_id'] ?>">

                                            <button type="submit" class="rsvp-btn">
                                                RSVP
                                            </button>

                                        </form>

                                    <?php endif; ?>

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
