<?php
include_once 'classes/db1.php';
// Get MongoDB connection
$db = getDB();
try {
    // Get student coordinators with event details using aggregation
    $cursor = $db->student_coordinator->aggregate([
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
            '$project' => [
                'st_name' => 1,
                'st_phone' => 1,
                'event_title' => '$event.event_title',
                'event_id' => 1
            ]
        ],
        [
            '$sort' => [
                'st_name' => 1, // Sort by name first
                'event_title' => 1 // Then sort by event title
            ]
        ]
    ]);

    // Convert cursor to array
    $studentEvents = iterator_to_array($cursor);
    
    // Group students by name and phone
    $groupedStudents = [];
    foreach ($studentEvents as $row) {
        $studentKey = $row['st_name'] . '|' . $row['st_phone']; // Create a unique key for each student coordinator
        
        if (!isset($groupedStudents[$studentKey])) {
            $groupedStudents[$studentKey] = [
                'name' => $row['st_name'],
                'phone' => $row['st_phone'],
                'events' => []
            ];
        }
        
        $groupedStudents[$studentKey]['events'][] = [
            'event_title' => $row['event_title'],
            'event_id' => $row['event_id']
        ];
    }
    
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>SCEM_adminPage</title>
    <?php require 'utils/styles.php'; ?><!--css links. file found in utils folder-->
    <style>
        /* Custom CSS for grouped events display */
        .student-row {
            background-color: #f8f9fa;
            border-top: 2px solid #dee2e6;
        }
        
        .event-row {
            background-color: #ffffff;
        }
        
        .event-row td {
            border-top: 1px dashed #dee2e6 !important;
            padding-left: 30px !important;
        }
        
        .event-row:first-of-type td {
            border-top: 1px solid #dee2e6 !important;
        }
        
        .event-row:last-of-type {
            border-bottom: 1px solid #dee2e6;
        }
        
        .student-name {
            font-weight: bold;
            font-size: 16px;
        }
        
        .student-phone {
            color: #6c757d;
        }
        
        .event-icon {
            margin-right: 8px;
            color: #6c757d;
        }
        
        .event-title {
            font-weight: 500;
        }
        
        .table-hover > tbody > tr.student-row:hover {
            background-color: #e9ecef;
        }
        
        .table-hover > tbody > tr.event-row:hover {
            background-color: #f1f3f5;
        }
        
        .student-count {
            background-color: #fd7e14;
            color: white;
            padding: 2px 8px;
            border-radius: 50%;
            margin-left: 8px;
            font-size: 14px;
        }
        
        .event-count {
            background-color: #28a745;
            color: white;
            padding: 2px 6px;
            border-radius: 50%;
            margin-left: 8px;
            font-size: 12px;
        }
        
        .navigation-buttons {
            margin-top: 20px;
            margin-bottom: 20px;
        }
        
        .navigation-buttons .btn {
            margin-right: 10px;
        }
    </style>
</head>

<body>
    <?php include 'utils/adminHeader.php'; ?>
    <div class="content">
        <div class="container">
            <div class="page-header">
                <h1>STUDENT CO-ORDINATOR DETAILS <span class="student-count"><?php echo count($groupedStudents); ?></span></h1>
            </div>
            
            <?php if (!empty($groupedStudents)): ?>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th width="25%">Student Coordinator</th>
                            <th width="15%">Phone</th>
                            <th width="45%">Event</th>
                            <th width="15%">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($groupedStudents as $studentInfo): ?>
                            <!-- Student information row -->
                            <tr class="student-row">
                                <td>
                                    <span class="student-name">
                                        <i class="glyphicon glyphicon-education"></i> 
                                        <?php echo htmlspecialchars($studentInfo["name"]); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="student-phone">
                                        <i class="glyphicon glyphicon-phone"></i>
                                        <?php echo htmlspecialchars($studentInfo["phone"]); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong>Coordinating Events</strong>
                                    <span class="event-count"><?php echo count($studentInfo["events"]); ?></span>
                                </td>
                                <td>
                                    <!-- If you want a single update button for the student, you could put it here -->
                                </td>
                            </tr>
                            
                            <!-- Event rows for this student -->
                            <?php foreach ($studentInfo["events"] as $event): ?>
                                <tr class="event-row">
                                    <td></td>
                                    <td></td>
                                    <td>
                                        <span class="event-title">
                                            <i class="glyphicon glyphicon-calendar event-icon"></i>
                                            <?php echo htmlspecialchars($event["event_title"]); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="updateStudent.php?id=<?php echo $event['event_id']; ?>" class="btn btn-primary btn-sm">
                                            <i class="glyphicon glyphicon-edit"></i> Update
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="glyphicon glyphicon-info-sign"></i> No Student coordinator details found
                </div>
            <?php endif; ?>
            
            <div class="navigation-buttons">
                <a class="btn btn-primary" href="adminPage.php">
                    <span class="glyphicon glyphicon-home"></span> HOME
                </a>
                <a class="btn btn-info" href="Stu_details.php">
                    <span class="glyphicon glyphicon-education"></span> Student Details
                </a>
                <a class="btn btn-success" href="Staff_cordinator.php">
                    <span class="glyphicon glyphicon-user"></span> Staff Co-ordinator Details
                </a>
            </div>
        </div>
    </div>
    <?php include 'utils/footer.php'; ?>
</body>
</html>