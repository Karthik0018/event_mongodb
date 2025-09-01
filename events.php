<?php
// events.php
require 'classes/db1.php';
session_start();

// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Get type_id from the URL, default to 0 if not provided
$type_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$current_date = new MongoDB\BSON\UTCDateTime(strtotime(date('Y-m-d')) * 1000);

// Get MongoDB connection
$db = getDB();

// Validate type_id
if ($type_id === 0) {
    die('Invalid type_id. Ensure the ID is passed in the URL as ?id=type_id.');
}

try {
    // Fetch events using aggregation pipeline
    $pipeline = [
        [
            '$match' => [
                'type_id' => $type_id
            ]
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
            '$match' => [
                'event_info.Date' => ['$gte' => $current_date]
            ]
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
                'from' => 'event_types',
                'localField' => 'type_id',
                'foreignField' => 'type_id',
                'as' => 'event_type'
            ]
        ],
        [
            '$unwind' => '$event_type'
        ],
        [
            '$project' => [
                'event_id' => 1,
                'event_title' => 1,
                'event_price' => 1,
                'participents' => 1,
                'img_link' => 1,
                'rules' => 1,
                'dept' => 1,
                'type_id' => 1,
                'Date' => '$event_info.Date',
                'time' => '$event_info.time',
                'location' => '$event_info.location',
                'st_name' => '$student_coordinator.st_name',
                'st_phone' => '$student_coordinator.st_phone',
                'staff_name' => '$staff_coordinator.name',
                'staff_phone' => '$staff_coordinator.phone',
                'type_title' => '$event_type.type_title'
            ]
        ]
    ];

    $events = $db->events->aggregate($pipeline)->toArray();

    // Get event type title
    $type_title = 'Events';
    if (!empty($events)) {
        $type_title = $events[0]['type_title'] ?? 'Events';
    } else {
        // If no events found, get type title separately
        $type = $db->event_types->findOne(['type_id' => $type_id]);
        $type_title = $type['type_title'] ?? 'Events';
    }

} catch (Exception $e) {
    die('Database error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Events - <?php echo htmlspecialchars($type_title ?? ''); ?></title>
    <?php require 'utils/styles.php'; ?>
    <style>
        .content {
            margin: 20px;
            padding: 20px;
        }
        .card {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            margin-bottom: 30px;
            padding: 20px;
            display: flex;
            background: #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .card-image {
            width: 400px;
            flex-shrink: 0;
            margin-right: 30px;
        }
        .card-image img {
            width: 100%;
            border-radius: 6px;
        }
        .card-body {
            flex: 1;
        }
        .card-title {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 24px;
        }
        .event-details {
            margin-bottom: 20px;
        }
        .event-details p {
            margin: 8px 0;
            color: #555;
        }
        .event-rules {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            margin: 15px 0;
        }
        .event-rules h5 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-weight:bold;
        }
        .coordinator-info {
            display: flex;
            gap: 30px;
            margin: 15px 0;
        }
        .coordinator-block {
            flex: 1;
        }
        .btn-register {
            background: #28a745;
            color: white;
            padding: 10px 25px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-top: 15px;
            transition: background 0.3s;
        }
        .btn-register:hover {
            background: #218838;
            color: white;
            text-decoration: none;
        }
        .btn-back {
            margin-top: 20px;
            display: inline-block;
        }
    </style>
</head>
<body>
    <?php require 'utils/header2.php'; ?>

    <div class="content">
        <div class="container">
            <h2><?php echo htmlspecialchars($type_title ?? ''); ?></h2>
            <?php if (!empty($events)): ?>
                <?php foreach ($events as $event): 
                    $formatted_date = $event['Date'] ? $event['Date']->toDateTime()->format('d-m-Y') : '';
                    $formatted_time = $event['time'] ? date('h:i A', strtotime($event['time'])) : '';
                ?>
                    <div class="card">
                        <div class="card-image">
                            <img src="<?php echo htmlspecialchars($event['img_link'] ?? 'placeholder.jpg'); ?>" 
                                 alt="Event Image">
                        </div>
                        <div class="card-body">
                            <h3 class="card-title"><?php echo htmlspecialchars($event['event_title'] ?? ''); ?></h3>
                            
                            <div class="event-details">
                                <p><strong>Department:</strong> <?php echo htmlspecialchars($event['dept'] ?? ''); ?></p>
                                <p><strong>Date:</strong> <?php echo $formatted_date; ?></p>
                                <p><strong>Time:</strong> <?php echo $formatted_time; ?></p>
                                <p><strong>Location:</strong> <?php echo htmlspecialchars($event['location'] ?? ''); ?></p>
                                <p><strong>Winning Price:</strong> ₹<?php echo htmlspecialchars($event['event_price'] ?? '0'); ?></p>
                            </div>

                            <div class="event-rules">
                                <h5>Event Rules & Guidelines</h5>
                                <div><?php echo nl2br(htmlspecialchars($event['rules'] ?? '')); ?></div>
                            </div>

                            <div class="coordinator-info">
                                <div class="coordinator-block">
                                    <h5>Student Coordinator</h5>
                                    <p><?php echo htmlspecialchars($event['st_name'] ?? ''); ?></p>
                                    <p>Phone: <?php echo htmlspecialchars($event['st_phone'] ?? ''); ?></p>
                                </div>
                                <div class="coordinator-block">
                                    <h5>Staff Coordinator</h5>
                                    <p><?php echo htmlspecialchars($event['staff_name'] ?? ''); ?></p>
                                    <p>Phone: <?php echo htmlspecialchars($event['staff_phone'] ?? ''); ?></p>
                                </div>
                            </div>
                            
                            <a href="register.php?event_id=<?php echo isset($event['event_id']) ? (int)$event['event_id'] : 0; ?>&type_id=<?php echo isset($event['type_id']) ? (int)$event['type_id'] : 0; ?>" 
                               class="btn-register">Register Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No events found for this type.</p>
            <?php endif; ?>

            <a href="index.php" class="btn btn-default btn-back">
                <span class="glyphicon glyphicon-circle-arrow-left"></span> Back
            </a>
        </div>
    </div>

    <?php require 'utils/footer.php'; ?>
</body>
</html>