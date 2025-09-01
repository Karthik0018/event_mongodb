<?php
// get_event_details.php - Fetches detailed event information and registered participants

include_once 'classes/db1.php';

header('Content-Type: application/json');

if (!isset($_GET['event_id']) || empty($_GET['event_id'])) {
    echo json_encode(['error' => 'Event ID is required']);
    exit;
}

$event_id = (int)$_GET['event_id'];

try {
    $db = getDB();
    
    // Get the event details
    $event = $db->events->findOne(['event_id' => $event_id]);
    
    if (!$event) {
        echo json_encode(['error' => 'Event not found']);
        exit;
    }
    
    // Get registered students for this event
    // Method 1: If using registered_participants in events collection (embedded approach)
    $students = [];
    if (isset($event['registered_participants']) && is_array($event['registered_participants'])) {
        $students = $event['registered_participants'];
    } else {
        // Method 2: If using separate registered collection (normalized approach)
        $registrations = $db->registered->find(['event_id' => $event_id]);
        
        foreach ($registrations as $registration) {
            if (isset($registration['usn'])) {
                $student = $db->participent->findOne(['usn' => $registration['usn']]);
                if ($student) {
                    $students[] = [
                        'usn' => $student['usn'],
                        'name' => $student['name'],
                        'branch' => $student['branch'],
                        'sem' => $student['sem'],
                        'email' => $student['email'],
                        'phone' => $student['phone'],
                        'college' => $student['college'] ?? 'SCEM'
                    ];
                }
            }
        }
    }
    
    // Convert MongoDB\BSON\UTCDateTime to ISO string for proper JSON serialization
    if (isset($event['event_info']['date']) && $event['event_info']['date'] instanceof MongoDB\BSON\UTCDateTime) {
        $event['event_info']['date'] = [
            '$date' => $event['event_info']['date']->toDateTime()->format('c')
        ];
    }
    
    echo json_encode([
        'event' => $event,
        'students' => $students
    ]);
    
} catch (Exception $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>