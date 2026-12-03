
<?php
session_start();
require_once __DIR__ . '/connect_db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// Find organizations managed by this user
$stmt = $conn->prepare("
    SELECT org_id FROM leader WHERE user_id = ?
");

$stmt->bind_param("s", $user_id);
$stmt->execute();
$organizations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

if (count($organizations) === 0) {
    http_response_code(403);
    exit("Only organization leaders can create events.");
}

// Handle event creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $org_id = $_POST['org_id'] ?? '';
    $location = trim($_POST['location'] ?? '');
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $date = $_POST['date'] ?? '';

    $allowed_orgs = array_map(
        'strval', array_column($organizations, 'org_id')
    );

    if (
        $name === '' || $location === '' ||
        $date === '' || $start_time === '' || $end_time === '' ||
        !in_array($org_id, $allowed_orgs, true)
    ) {
        $message = "Please complete all fields correctly.";

    } elseif ($end_time <= $start_time) {

        $message = "End time must be after start time.";

    } else {

        $insert = $conn->prepare("
            INSERT INTO events
            (name, org_id, location, start_time, end_time, date)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $insert->bind_param(
            "ssssss",
            $name, $org_id, $location,
            $start_time, $end_time, $date
        );

        if ($insert->execute()) {
            $message = "Event created successfully!";
        } else {
            $message = "Could not create event.";
        }

        $insert->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Event</title>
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
                <li><a href="leader_dashboard.php">Leader Dashboard</a></li>
                <li><a href="events.php">Events</a></li>
                <li><a href="create_event.php" class="active-tab">Create Event</a></li>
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
            WORKSPACE / CREATE EVENT
        </p>

        <h1>Create Event</h1>

        <p class="dashboard-description">
            Organize an upcoming event for your student organization.
        </p>

        <div class="dashboard-access">
            <strong>Organization Events</strong>
            <span>Organization leader access</span>
        </div>

        <!-- EVENT CREATION PANEL -->

        <section class="requests-panel event-form-panel">

            <div class="requests-panel-header">
                <h2>Event Information</h2>
                <p>Complete the fields below to create a new event.</p>
            </div>

            <?php if ($message !== ''): ?>

                <div class="event-message <?= $message === 'Event created successfully!' ? 'event-success' : 'event-error' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>

            <?php endif; ?>

            <form method="POST" class="event-form">

                <div class="event-form-group">
                    <label for="name">Event Name</label>
                    <input type="text" id="name" name="name"
                           placeholder="Enter event name" required>
                </div>

                <div class="event-form-group">
                    <label for="org_id">Organization</label>

                    <select id="org_id" name="org_id" required>

                        <?php foreach ($organizations as $org): ?>

                            <option value="<?= htmlspecialchars($org['org_id']) ?>">
                                Organization <?= htmlspecialchars($org['org_id']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="event-form-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location"
                           placeholder="Enter event location" required>
                </div>

                <div class="event-form-group">
                    <label for="date">Event Date</label>
                    <input type="date" id="date" name="date" required>
                </div>

                <div class="event-time-row">

                    <div class="event-form-group">
                        <label for="start_time">Start Time</label>
                        <input type="time" id="start_time"
                               name="start_time" required>
                    </div>

                    <div class="event-form-group">
                        <label for="end_time">End Time</label>
                        <input type="time" id="end_time"
                               name="end_time" required>
                    </div>

                </div>

                <div class="event-form-actions">

                    <button type="submit" class="create-event-btn">
                        Create Event
                    </button>

                    <a href="leader_dashboard.php" class="event-back-btn">
                        Back to Dashboard
                    </a>

                </div>

            </form>

        </section>

        

        

    </main>

</div>

</body>
</html>

<?php $conn->close(); ?>
