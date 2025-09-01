<?php 
include_once 'classes/db1.php';

// Get MongoDB connection
$db = getDB();

// Retrieve the 'id' parameter from GET request 
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    // Fetch current staff coordinator details
    $coordinator = $db->staff_coordinator->findOne(['event_id' => $id]);

    if (!$coordinator) {
        die("Staff coordinator not found for event ID: $id");
    }

} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Event - Update Staff Coordinator</title>
    <?php require 'utils/styles.php'; ?>
</head>
<body>
<?php include 'utils/adminHeader.php'; ?>
    <div class="content">
        <div class="container">
            <div class="col-md-6 col-md-offset-3">
                <form method="POST">
                    <input type="hidden" name="event_id" value="<?php echo $id; ?>">
                    
                    <label>Staff Coordinator Name</label><br>
                    <input type="text" name="name" required class="form-control" 
                           value="<?php echo htmlspecialchars($coordinator['name']); ?>"><br><br>
                    
                    <label>Staff Coordinator Phone</label><br>
                    <input type="text" name="phone" required class="form-control" 
                           value="<?php echo htmlspecialchars($coordinator['phone']); ?>"><br><br>
                    
                    <button type="submit" name="update" class="btn btn-default">Update</button>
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
    $name = $_POST["name"];
    $phone = $_POST["phone"];
    
    try {
        // Update staff coordinator in MongoDB
        $result = $db->staff_coordinator->updateOne(
            ['event_id' => $event_id],
            ['$set' => [
                'name' => $name,
                'phone' => $phone
            ]]
        );

        if ($result->getModifiedCount() > 0) {
            echo "<script>
                    alert('Updated Successfully');
                    window.location.href = 'Staff_cordinator.php';
                  </script>";
        } else {
            echo "<script>
                    alert('No changes made or coordinator not found');
                    window.location.href = 'updateStaff.php?id=$event_id';
                  </script>";
        }

    } catch (Exception $e) {
        echo "<script>
                alert('Update failed: " . addslashes($e->getMessage()) . "');
                window.location.href = 'updateStaff.php?id=$event_id';
              </script>";
    }
}
?>