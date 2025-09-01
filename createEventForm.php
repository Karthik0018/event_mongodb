<?php
session_start();
include_once 'classes/db1.php';

// Get MongoDB connection
$db = getDB();

// Fetch all staff coordinators with distinct names and phones
$staff_coordinators = iterator_to_array($db->staff_coordinator->aggregate([
    ['$group' => [
        '_id' => '$phone',
        'name' => ['$first' => '$name'],
        'phone' => ['$first' => '$phone']
    ]],
    ['$sort' => ['name' => 1]]
]));

// Fetch all student coordinators with distinct names and phones
$student_coordinators = iterator_to_array($db->student_coordinator->aggregate([
    ['$group' => [
        '_id' => '$st_phone',
        'st_name' => ['$first' => '$st_name'],
        'st_phone' => ['$first' => '$st_phone']
    ]],
    ['$sort' => ['st_name' => 1]]
]));

// Get available event IDs
$existing_event_ids = $db->events->distinct('event_id');
$available_event_ids = [];
for ($i = 1, $j = 1; $j <= 20; $i++) {
    if (!in_array($i, $existing_event_ids)) {
        $available_event_ids[] = $i;
        $j++;
    }
}

// Get event types
// Insert default event types if they don't exist
$defaultEventTypes = [
    ['type_id' => 1, 'type_title' => 'Technical Events'],
    ['type_id' => 2, 'type_title' => 'Gaming Events'],
    ['type_id' => 3, 'type_title' => 'On Stage Events'],
    ['type_id' => 4, 'type_title' => 'Off Stage Events'],
    ['type_id' => 5, 'type_title' => 'IoT WorkShop'],
    ['type_id' => 6, 'type_title' => 'Coding Workshop'],
    ['type_id' => 7, 'type_title' => 'Sports Event']
];

try {
    // Check if event_types collection is empty
    if ($db->event_types->countDocuments() === 0) {
        // Insert all default event types
        $db->event_types->insertMany($defaultEventTypes);
    } else {
        // Check and insert any missing event types
        foreach ($defaultEventTypes as $type) {
            $exists = $db->event_types->countDocuments(['type_id' => $type['type_id']]);
            if (!$exists) {
                $db->event_types->insertOne($type);
            }
        }
    }
} catch (Exception $e) {
    // Log error but don't stop execution
    error_log("Error initializing event types: " . $e->getMessage());
}

$event_types = iterator_to_array($db->event_types->find([], ['sort' => ['type_title' => 1]]));
?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Sahyadri Event Management</title>
    <?php require 'utils/styles.php'; ?>
    <style>
        .form-control::placeholder {
            color: #ccc;
            font-style: italic;
        }
        .form-group {
            margin-bottom: 15px;
            max-width: 600px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
        }
        .form-group textarea {
            width: 100%;
            height: 400px;
            padding: 10px;
            font-size: 14px;
            line-height: 1.5;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
            resize: vertical;
        }
    </style>
</head>
<body>
    <?php require 'utils/adminHeader.php'; ?>
    <form method="POST">
        <div class="w3-container">
            <div class="content">
                <div class="container">
                    <div class="col-md-6 col-md-offset-3">
                        <h1>CREATE EVENT</h1>
                        <hr>
                        
                        <label>Event ID:</label><br>
                        <select name="event_id" required class="form-control">
                            <option value="" disabled selected>Select Available Event ID</option>
                            <?php foreach ($available_event_ids as $id): ?>
                                <option value="<?php echo $id; ?>"><?php echo $id; ?></option>
                            <?php endforeach; ?>
                        </select><br><br>

                        <label>Event Name:</label><br>
                        <input type="text" name="event_title" required class="form-control" placeholder="Enter Event Name"><br><br>

                        <label for="dept">Organized by:</label><br>
                        <input type="text" id="dept" name="dept" required class="form-control" placeholder="Enter Department" oninput="this.value = this.value.toUpperCase()"><br><br>

                        <label>Event Price:</label><br>
                        <input type="radio" name="price_option" value="null" checked> Workshop
                        <input type="radio" name="price_option" value="number"> Winning Price <br>
                        <input type="number" name="event_price" class="form-control" placeholder="Enter Event Price" min="0" disabled><br>

                        <label>Upload Path to Image:</label><br>
                        <input type="text" name="img_link" required class="form-control" placeholder="Enter Image Path"><br><br>

                        <label>Type_ID:</label><br>
                        <select name="type_id" required class="form-control">
                            <option value="" disabled selected>Select Event Type</option>
                            <?php foreach ($event_types as $type): ?>
                                <option value="<?php echo $type['type_id']; ?>"><?php echo $type['type_title']; ?></option>
                            <?php endforeach; ?>
                        </select><br><br>

                        <label>Event Date:</label><br>
                        <input type="date" name="Date" required class="form-control"><br><br>

                        <label>Event Time:</label><br>
                        <input type="time" name="time" required class="form-control"><br><br>

                        <label>Event Location:</label><br>
                        <input type="text" name="location" required class="form-control" placeholder="Enter Location"><br><br>

                        <label>Staff Co-ordinator:</label><br>
                        <select name="staff_selection" id="staff_selection" required class="form-control">
                            <option value="" disabled selected>Select Staff Coordinator</option>
                            <option value="new">Add New Staff Coordinator</option>
                            <?php foreach ($staff_coordinators as $staff): ?>
                                <option value="<?php echo htmlspecialchars($staff['phone']); ?>"><?php echo htmlspecialchars($staff['name']); ?></option>
                            <?php endforeach; ?>
                        </select><br>

                        <div id="new_staff_fields" style="display: none;">
                            <label>Staff Co-ordinator Name:</label><br>
                            <input type="text" name="sname" id="sname" class="form-control" placeholder="Enter Staff Co-ordinator Name"><br><br>
                        </div>

                        <label>Staff Co-ordinator Phone number:</label><br>
                        <input type="text" name="phone" id="staff_phone" class="form-control" placeholder="Enter 10 digit Phone number" maxlength="10"><br><br>

                        <label>Student Co-ordinator:</label><br>
                        <select name="student_selection" id="student_selection" required class="form-control">
                            <option value="" disabled selected>Select Student Coordinator</option>
                            <option value="new">Add New Student Coordinator</option>
                            <?php foreach ($student_coordinators as $student): ?>
                                <option value="<?php echo htmlspecialchars($student['st_phone']); ?>"><?php echo htmlspecialchars($student['st_name']); ?></option>
                            <?php endforeach; ?>
                        </select><br>

                        <div id="new_student_fields" style="display: none;">
                            <label>Student Co-ordinator Name:</label><br>
                            <input type="text" name="st_name" id="st_name" class="form-control" placeholder="Enter Student Co-ordinator Name"><br><br>
                        </div>

                        <label>Student Co-ordinator Phone number:</label><br>
                        <input type="text" name="st_phone" id="student_phone" class="form-control" placeholder="Enter 10 digit Phone number" maxlength="10"><br><br>

                        <div class="form-group">
                            <label for="rules">Rules and Regulations:</label>
                            <textarea id="rules" name="rules" required class="form-control" placeholder="Enter rules and regulations here..."></textarea>
                        </div>

                        <button type="submit" name="update" class="btn btn-default pull-right">Create Event <span class="glyphicon glyphicon-send"></span></button>
                        <a class="btn btn-default navbar-btn" href="adminPage.php"><span class="glyphicon glyphicon-circle-arrow-left"></span> Back</a>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
        document.querySelectorAll('input[name="price_option"]').forEach(option => {
            option.addEventListener('change', function() {
                const priceInput = document.querySelector('input[name="event_price"]');
                if (this.value === 'number') {
                    priceInput.disabled = false;
                    priceInput.required = true;
                } else {
                    priceInput.disabled = true;
                    priceInput.required = false;
                    priceInput.value = '';
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Staff coordinator handling
            const staffSelect = document.getElementById('staff_selection');
            const staffNameField = document.getElementById('sname');
            const staffPhoneField = document.getElementById('staff_phone');
            const newStaffFields = document.getElementById('new_staff_fields');

            staffSelect.addEventListener('change', function() {
                if (this.value === 'new') {
                    newStaffFields.style.display = 'block';
                    staffNameField.required = true;
                    staffPhoneField.value = '';
                    staffPhoneField.readOnly = false;
                } else {
                    newStaffFields.style.display = 'none';
                    staffNameField.required = false;
                    staffPhoneField.value = this.value;
                    staffPhoneField.readOnly = true;
                }
            });

            // Student coordinator handling
            const studentSelect = document.getElementById('student_selection');
            const studentNameField = document.getElementById('st_name');
            const studentPhoneField = document.getElementById('student_phone');
            const newStudentFields = document.getElementById('new_student_fields');

            studentSelect.addEventListener('change', function() {
                if (this.value === 'new') {
                    newStudentFields.style.display = 'block';
                    studentNameField.required = true;
                    studentPhoneField.value = '';
                    studentPhoneField.readOnly = false;
                } else {
                    newStudentFields.style.display = 'none';
                    studentNameField.required = false;
                    studentPhoneField.value = this.value;
                    studentPhoneField.readOnly = true;
                }
            });
        });
    </script>

    <?php require 'utils/footer.php'; ?>
</body>
</html>

<?php
if (isset($_POST["update"])) {
    $event_id = (int)$_POST["event_id"];
    $event_title = $_POST["event_title"];
    $dept = $_POST["dept"];
    $img_link = $_POST["img_link"];
    $type_id = (int)$_POST["type_id"];
    $rules = $_POST["rules"];
    
    // Handle staff coordinator data
    if ($_POST['staff_selection'] === 'new') {
        $staff_name = $_POST['sname'];
        $staff_phone = $_POST['phone'];
    } else {
        $staff_phone = $_POST['staff_selection'];
        // Find existing staff coordinator
        $existingStaff = $db->staff_coordinator->findOne(['phone' => $staff_phone]);
        $staff_name = $existingStaff ? $existingStaff['name'] : '';
    }
    
    // Handle student coordinator data
    if ($_POST['student_selection'] === 'new') {
        $student_name = $_POST['st_name'];
        $student_phone = $_POST['st_phone'];
    } else {
        $student_phone = $_POST['student_selection'];
        // Find existing student coordinator
        $existingStudent = $db->student_coordinator->findOne(['st_phone' => $student_phone]);
        $student_name = $existingStudent ? $existingStudent['st_name'] : '';
    }
    
    // Format date and time
    $raw_date = $_POST["Date"];
    $raw_time = $_POST["time"];
    $date_obj = new DateTime($raw_date);
    $formatted_date = new MongoDB\BSON\UTCDateTime($date_obj->getTimestamp() * 1000);
    $formatted_time = date('H:i:s', strtotime($raw_time));
    $location = $_POST["location"];
    
    // Handle event price
    $event_price = null;
    if ($_POST["price_option"] === "number" && !empty($_POST["event_price"])) {
        $event_price = (int)$_POST["event_price"];
    }

    // Validate phone numbers
    if (!preg_match('/^[0-9]{10}$/', $staff_phone) || !preg_match('/^[0-9]{10}$/', $student_phone)) {
        echo "<script>
              alert('Please enter valid 10-digit phone numbers.');
              </script>";
        exit();
    }

    // Get type_title based on type_id
    $type_info = $db->event_types->findOne(['type_id' => $type_id]);
    $type_title = $type_info ? $type_info['type_title'] : '';

    if (!empty($event_id) && !empty($event_title) && !empty($img_link) && !empty($type_id)) {
        try {
            // 1. Check if event_id already exists
            $existing_event = $db->events->countDocuments(['event_id' => $event_id]);
            
            if ($existing_event > 0) {
                echo "<script>
                      alert('This event ID already exists. Please choose a different ID.');
                      </script>";
                exit();
            }

            // 2. Create the event document with embedded structure (as shown in your schema)
            $event_document = [
                'event_id' => $event_id,
                'event_title' => $event_title,
                'event_price' => $event_price,
                'img_link' => $img_link,
                'type_id' => $type_id,
                'type_title' => $type_title,
                'rules' => $rules,
                'dept' => $dept,
                'participents' => 0,
                
                // Embedded event info
                'event_info' => [
                    'date' => $formatted_date,
                    'time' => $formatted_time,
                    'location' => $location
                ],
                
                // Embedded coordinators
                'staff_coordinator' => [
                    'name' => $staff_name,
                    'phone' => $staff_phone
                ],
                'student_coordinator' => [
                    'st_name' => $student_name,
                    'st_phone' => $student_phone
                ],
                
                // Empty array for registered participants
                'registered_participants' => []
            ];
            
            // Insert the event document
            $result = $db->events->insertOne($event_document);
            
            // Also insert into separate collections for backward compatibility
            if ($_POST['staff_selection'] === 'new' || !$db->staff_coordinator->findOne(['phone' => $staff_phone, 'event_id' => $event_id])) {
                $db->staff_coordinator->insertOne([
                    'name' => $staff_name,
                    'phone' => $staff_phone,
                    'event_id' => $event_id
                ]);
            }
            
            if ($_POST['student_selection'] === 'new' || !$db->student_coordinator->findOne(['st_phone' => $student_phone, 'event_id' => $event_id])) {
                $db->student_coordinator->insertOne([
                    'st_name' => $student_name,
                    'st_phone' => $student_phone,
                    'event_id' => $event_id
                ]);
            }
            
            $db->event_info->insertOne([
                'event_id' => $event_id,
                'Date' => $formatted_date,
                'time' => $formatted_time,
                'location' => $location
            ]);
            
            if ($result->getInsertedCount() > 0) {
                echo "<script>
                      alert('Event Created Successfully!');
                      window.location.href='adminPage.php';
                      </script>";
            } else {
                throw new Exception("Failed to insert event document");
            }

        } catch (MongoDB\Driver\Exception\BulkWriteException $e) {
            $error_message = "Event creation failed: ";
            
            // Check for duplicate key error
            if (strpos($e->getMessage(), 'duplicate key') !== false) {
                $error_message = "This event ID already exists. Please choose a different ID.";
            } else {
                $error_message .= $e->getMessage();
            }
            
            echo "<script>
                  alert('" . addslashes($error_message) . "');
                  </script>";
        } catch (Exception $e) {
            echo "<script>
                  alert('Event creation failed: " . addslashes($e->getMessage()) . "');
                  </script>";
        }
    } else {
        echo "<script>
              alert('All fields are required');
              </script>";
    }
}
?>