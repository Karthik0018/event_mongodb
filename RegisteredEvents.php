<?php
require_once 'utils/header3.php';
require_once 'utils/styles.php';
require_once 'classes/db1.php';

// Get MongoDB connection
$db = getDB();

// Validate and sanitize input
$usn = isset($_POST['usn']) ? trim($_POST['usn']) : '';

if (empty($usn)) {
    echo "<div class='content'><div class='container'><p>Please enter a valid USN.</p></div></div>";
    include 'utils/footer.php';
    exit;
}

try {
    // Get student details
    $student_data = $db->participent->findOne(['usn' => $usn]);

    // Get registered events with lookup
    $registered_events = $db->registered->aggregate([
        [
            '$match' => ['usn' => $usn]
        ],
        [
            '$lookup' => [
                'from' => 'events',
                'localField' => 'event_id',
                'foreignField' => 'event_id',
                'as' => 'event'
            ]
        ],
        [
            '$unwind' => '$event'
        ],
        [
            '$lookup' => [
                'from' => 'event_info',
                'localField' => 'event_id',
                'foreignField' => 'event_id',
                'as' => 'event_info'
            ]
        ],
        [
            '$unwind' => '$event_info'
        ],
        [
            '$lookup' => [
                'from' => 'staff_coordinator',
                'localField' => 'event_id',
                'foreignField' => 'event_id',
                'as' => 'staff_coordinator'
            ]
        ],
        [
            '$unwind' => '$staff_coordinator'
        ],
        [
            '$lookup' => [
                'from' => 'student_coordinator',
                'localField' => 'event_id',
                'foreignField' => 'event_id',
                'as' => 'student_coordinator'
            ]
        ],
        [
            '$unwind' => '$student_coordinator'
        ],
        [
            '$project' => [
                'event_title' => '$event.event_title',
                'st_name' => '$student_coordinator.st_name',
                'name' => '$staff_coordinator.name',
                'Date' => '$event_info.Date',
                'time' => '$event_info.time',
                'location' => '$event_info.location'
            ]
        ]
    ]);

    // Get not registered events
    $not_registered_events = $db->events->aggregate([
        [
            '$lookup' => [
                'from' => 'event_info',
                'localField' => 'event_id',
                'foreignField' => 'event_id',
                'as' => 'event_info'
            ]
        ],
        [
            '$unwind' => '$event_info'
        ],
        [
            '$lookup' => [
                'from' => 'staff_coordinator',
                'localField' => 'event_id',
                'foreignField' => 'event_id',
                'as' => 'staff_coordinator'
            ]
        ],
        [
            '$unwind' => '$staff_coordinator'
        ],
        [
            '$lookup' => [
                'from' => 'student_coordinator',
                'localField' => 'event_id',
                'foreignField' => 'event_id',
                'as' => 'student_coordinator'
            ]
        ],
        [
            '$unwind' => '$student_coordinator'
        ],
        [
            '$match' => [
                'event_id' => [
                    '$nin' => $db->registered->distinct('event_id', ['usn' => $usn])
                ]
            ]
        ],
        [
            '$project' => [
                'event_title' => 1,
                'st_name' => '$student_coordinator.st_name',
                'name' => '$staff_coordinator.name',
                'Date' => '$event_info.Date',
                'time' => '$event_info.time',
                'location' => '$event_info.location'
            ]
        ]
    ]);

    // Convert cursors to arrays for multiple iterations
    $registered_events = iterator_to_array($registered_events);
    $not_registered_events = iterator_to_array($not_registered_events);

} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    echo "<div class='alert alert-danger'>Database error. Please try again later.</div>";
    include 'utils/footer.php';
    exit;
}
?>

<div class="content">
    <div class="container">
        <?php if ($student_data): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h2>Student Details</h2>
                </div>
                <div class="card-body">
                    <table class="table">
                        <tr>
                            <th width="200">USN:</th>
                            <td><?php echo htmlspecialchars($student_data['usn']); ?></td>
                        </tr>
                        <tr>
                            <th>Name:</th>
                            <td><?php echo htmlspecialchars($student_data['name']); ?></td>
                        </tr>
                        <tr>
                            <th>Branch:</th>
                            <td><?php echo htmlspecialchars($student_data['branch']); ?></td>
                        </tr>
                        <tr>
                            <th>Semester:</th>
                            <td><?php echo htmlspecialchars($student_data['sem']); ?></td>
                        </tr>
                        <tr>
                            <th>Email:</th>
                            <td><?php echo htmlspecialchars($student_data['email']); ?></td>
                        </tr>
                        <tr>
                            <th>Phone:</th>
                            <td><?php echo htmlspecialchars($student_data['phone']); ?></td>
                        </tr>
                        <tr>
                            <th>College:</th>
                            <td><?php echo htmlspecialchars($student_data['college']); ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-danger">Student not found.</div>
        <?php endif; ?>

        <h2>Registered Events</h2>
        <?php if (!empty($registered_events)): ?> 
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Event Name</th>             
                        <th>Student Co-ordinator</th>
                        <th>Staff Co-ordinator</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Location</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($registered_events as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['event_title']); ?></td>
                            <td><?php echo htmlspecialchars($row['st_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo $row['Date']->toDateTime()->format('Y-m-d'); ?></td>
                            <td><?php echo htmlspecialchars($row['time']); ?></td>
                            <td><?php echo htmlspecialchars($row['location']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Not Yet Registered for any events</p>
        <?php endif; ?>
    </div>
</div>

<div class="content">
    <div class="container">
        <h2>Not Registered Events</h2>
        <?php if (!empty($not_registered_events)): ?> 
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Event Name</th>             
                        <th>Student Co-ordinator</th>
                        <th>Staff Co-ordinator</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Location</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($not_registered_events as $row): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['event_title']); ?></td>
                            <td><?php echo htmlspecialchars($row['st_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo $row['Date']->toDateTime()->format('Y-m-d'); ?></td>
                            <td><?php echo htmlspecialchars($row['time']); ?></td>
                            <td><?php echo htmlspecialchars($row['location']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No events available</p>
        <?php endif; ?>
        <div class="mt-4">
            <a class="btn btn-default" href="index.php">
                <span class="glyphicon glyphicon-circle-arrow-left"></span> HOME
            </a>
            <a class="btn btn-default" href="register.php">
                <span class="glyphicon glyphicon-circle-arrow-left"></span> Click here to register other events
            </a>
        </div>
    </div>
</div>

<?php 
include 'utils/footer.php';
?>