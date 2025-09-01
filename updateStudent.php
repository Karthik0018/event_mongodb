<?php 
include_once 'classes/db1.php';

// Get MongoDB connection
$db = getDB();

// Retrieve and validate the 'id' parameter from GET request 
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    // Fetch current student coordinator details
    $coordinator = $db->student_coordinator->findOne(['event_id' => $id]);

    if (!$coordinator) {
        die("Student coordinator not found for event ID: $id");
    }

} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Event - Update Student Coordinator</title>
    <?php require 'utils/styles.php'; ?>
</head>
<body>
<?php include 'utils/adminHeader.php'; ?>
    <div class="content">
        <div class="container">
            <div class="col-md-6 col-md-offset-3">
                <form method="POST">
                    <input type="hidden" name="event_id" value="<?php echo $id; ?>">
                    
                    <label>Student Coordinator Name</label><br>
                    <input type="text" name="st_name" required class="form-control" 
                           value="<?php echo htmlspecialchars($coordinator['st_name']); ?>"><br><br>
                    
                    <label>Student Coordinator Phone</label><br>
                    <input type="text" name="st_phone" required class="form-control" 
                           pattern="[0-9]{10}" title="Please enter a 10-digit phone number"
                           value="<?php echo htmlspecialchars($coordinator['st_phone']); ?>"><br><br>
                    
                    <button type="submit" name="update" class="btn btn-default">Update</button>
                    <a href="Stu_cordinator.php" class="btn btn-default">Cancel</a>
                </form>
            </div>
        </div>
    </div>
    <?php require 'utils/footer.php'; ?>
</body>
</html>

<?php
if (isset($_POST["update"])) {
    $event_id = (int)$_POST["event_id"];
    $name = $_POST["st_name"];
    $phone = $_POST["st_phone"];
    
    try {
        // Update student coordinator in MongoDB
        $result = $db->student_coordinator->updateOne(
            ['event_id' => $event_id],
            ['$set' => [
                'st_name' => $name,
                'st_phone' => $phone
            ]]
        );

        if ($result->getModifiedCount() > 0) {
            echo "<script>
                    alert('Updated Successfully');
                    window.location.href = 'Stu_cordinator.php';
                  </script>";
        } else {
            echo "<script>
                    alert('No changes made or coordinator not found');
                    window.location.href = 'updateStudent.php?id=$event_id';
                  </script>";
        }

    } catch (Exception $e) {
        echo "<script>
                alert('Update failed: " . addslashes($e->getMessage()) . "');
                window.location.href = 'updateStudent.php?id=$event_id';
              </script>";
    }
}
?>