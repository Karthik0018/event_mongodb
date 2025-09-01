<?php
// viewEvent.php
require 'classes/db1.php';
session_start();

// Get MongoDB connection
$db = getDB();

$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    // Get event details with all related information using aggregation
    $result = $db->events->aggregate([
        [
            '$match' => ['event_id' => $event_id]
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
            '$project' => [
                'event_id' => 1,
                'event_title' => 1,
                'dept' => 1,
                'event_price' => 1,
                'participents' => 1,
                'img_link' => 1,
                'rules' => 1,
                'type_id' => 1,
                'Date' => '$event_info.Date',
                'time' => '$event_info.time',
                'location' => '$event_info.location',
                'st_name' => '$student_coordinator.st_name',
                'st_phone' => '$student_coordinator.st_phone',
                'name' => '$staff_coordinator.name',
                'phone' => '$staff_coordinator.phone'
            ]
        ]
    ]);

    // Convert to array (should only be one document)
    $event = current(iterator_to_array($result));

    if (!$event) {
        throw new Exception("Event not found");
    }

} catch (Exception $e) {
    die("Error loading event: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title><?php echo htmlspecialchars($event['event_title']); ?> - Details</title>
    <?php require 'utils/styles.php'; ?>
    <style>
        .rules p {
            margin-bottom: 0.5rem;
        }
        .img-fluid {
            max-width: 100%;
            height: auto;
            border-radius: 0.25rem;
        }
    </style>
</head>
<body>
    <?php require 'utils/header2.php'; ?>
    
    <div class="content">
        <div class="container">
            <div class="card">
                <div class="card-body">
                    <h3 class="card-title"><?php echo htmlspecialchars($event['event_title']); ?></h3>
                    <div class="row">
                        <div class="col-md-8">
                            <p>
                                <strong>Department:</strong> <?php echo htmlspecialchars($event['dept']); ?><br>
                                <strong>Date:</strong> <?php echo $event['Date']->toDateTime()->format('d-m-Y'); ?><br>
                                <strong>Time:</strong> <?php echo date('h:i A', strtotime($event['time'])); ?><br>
                                <strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?><br>
                                <strong>Entry Fee:</strong> ₹<?php echo htmlspecialchars($event['event_price'] ?? '0'); ?><br>
                                <strong>Current Participants:</strong> <?php echo htmlspecialchars($event['participents']); ?>
                            </p>
                            
                            <h4>Coordinators</h4>
                            <p>
                                <strong>Student Coordinator:</strong><br>
                                <?php echo htmlspecialchars($event['st_name']); ?> (<?php echo htmlspecialchars($event['st_phone']); ?>)<br>
                                <strong>Staff Coordinator:</strong><br>
                                <?php echo htmlspecialchars($event['name']); ?> (<?php echo htmlspecialchars($event['phone']); ?>)
                            </p>
                            
                            <?php if(!empty($event['rules'])) { ?>
                                <h4>Rules and Regulations</h4>
                                <div class="rules">
                                    <?php 
                                    $rules = explode("\n", $event['rules']);
                                    foreach($rules as $rule) {
                                        echo "<p>" . htmlspecialchars(trim($rule)) . "</p>";
                                    }
                                    ?>
                                </div>
                            <?php } ?>
                        </div>
                        
                        <?php if(!empty($event['img_link'])) { ?>
                            <div class="col-md-4">
                                <img src="<?php echo htmlspecialchars($event['img_link']); ?>" 
                                     class="img-fluid" alt="Event Image">
                            </div>
                        <?php } ?>
                    </div>
                    
                    <div class="mt-4">
                        <a href="register.php?event_id=<?php echo $event['event_id']; ?>&type_id=<?php echo $event['type_id']; ?>" 
                           class="btn btn-success">Register for this Event</a>
                        <a href="javascript:history.back()" class="btn btn-default">
                            <span class="glyphicon glyphicon-circle-arrow-left"></span> Back
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php require 'utils/footer.php'; ?>
</body>
</html>