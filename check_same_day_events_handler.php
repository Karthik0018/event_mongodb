<?php
require_once 'classes/db1.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $events = json_decode($_POST['events'], true);
    
    if (!$events || empty($events)) {
        echo json_encode([]);
        exit;
    }
    
    $placeholders = str_repeat('?,', count($events) - 1) . '?';
    
    $query = "SELECT ei.Date, GROUP_CONCAT(e.event_title) as events
              FROM events e 
              JOIN event_info ei ON e.event_id = ei.event_id 
              WHERE e.event_id IN ($placeholders)
              GROUP BY ei.Date 
              HAVING COUNT(*) > 1";
              
    $stmt = $conn->prepare($query);
    
    // Create array of types for bind_param
    $types = str_repeat('i', count($events));
    $stmt->bind_param($types, ...$events);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $same_day_events = [];
    while ($row = $result->fetch_assoc()) {
        $same_day_events[$row['Date']] = explode(',', $row['events']);
    }
    
    echo json_encode($same_day_events);
} else {
    echo json_encode(['error' => 'Invalid request method']);
}
?>