<?php
require 'classes/db1.php';

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // Check if confirmation was given
    if (isset($_GET['confirm']) && $_GET['confirm'] === 'yes') {
        try {
            // Get MongoDB connection
            $db = getDB();
            
            // MongoDB transactions require a replica set
            // If you're not using a replica set, we need to perform operations individually
            
            // Delete from events collection
            $eventsResult = $db->events->deleteOne(['event_id' => $id]);
            
            // Delete from event_info collection
            $eventInfoResult = $db->event_info->deleteOne(['event_id' => $id]);
            
            // Delete from staff_coordinator collection
            $staffCoordResult = $db->staff_coordinator->deleteOne(['event_id' => $id]);
            
            // Delete from student_coordinator collection
            $studentCoordResult = $db->student_coordinator->deleteOne(['event_id' => $id]);
            
            // Delete from registered collection
            $registeredResult = $db->registered->deleteMany(['event_id' => $id]);
            
            // Check if at least one document was deleted
            if ($eventsResult->getDeletedCount() > 0 || 
                $eventInfoResult->getDeletedCount() > 0 || 
                $staffCoordResult->getDeletedCount() > 0 || 
                $studentCoordResult->getDeletedCount() > 0 || 
                $registeredResult->getDeletedCount() > 0) {
                
                echo "<script>
                    alert('Event Deleted Successfully');
                    window.location.href='adminPage.php';
                    </script>";
            } else {
                echo "<script>
                    alert('Event not found or already deleted');
                    window.location.href='adminPage.php';
                    </script>";
            }
            
        } catch (Exception $e) {
            // Log the error for debugging
            error_log("Error deleting event: " . $e->getMessage());
            
            // User-friendly error message
            echo "<script>
                alert('Error deleting event: " . addslashes($e->getMessage()) . "');
                window.location.href='adminPage.php';
                </script>";
        }
    } else {
        // Display confirmation dialog
        echo "<script>
            if (confirm('Do you want to delete this event?')) {
                window.location.href='deleteEvent.php?id=" . $id . "&confirm=yes';
            } else {
                window.location.href='adminPage.php';
            }
            </script>";
    }
} else {
    echo "<script>
        alert('No event ID specified.');
        window.location.href='adminPage.php';
        </script>";
}
?>