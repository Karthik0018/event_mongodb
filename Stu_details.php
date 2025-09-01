<?php
include_once 'classes/db1.php';

// Get MongoDB connection
$db = getDB();

try {
    // Get student details with their registered events using aggregation
    $students = $db->registered->aggregate([
        [
            '$lookup' => [
                'from' => 'participent',
                'localField' => 'usn',
                'foreignField' => 'usn',
                'as' => 'student'
            ]
        ],
        [
            '$unwind' => '$student'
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
            '$sort' => [
                'student.usn' => 1,
                'event.event_title' => 1
            ]
        ],
        [
            '$project' => [
                'usn' => '$student.usn',
                'name' => '$student.name',
                'branch' => '$student.branch',
                'sem' => '$student.sem',
                'email' => '$student.email',
                'phone' => '$student.phone',
                'college' => '$student.college',
                'event_title' => '$event.event_title'
            ]
        ]
    ]);

    // Convert cursor to array for easier handling
    $students = iterator_to_array($students);

} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>SCEM_adminPage</title>
    <?php require 'utils/styles.php'; ?> <!-- CSS links. File found in utils folder -->
</head>

<body>
    <?php include 'utils/adminHeader.php'; ?>
    <div class="content">
        <div class="container">
            <h1>STUDENT DETAILS</h1>
            <?php if (!empty($students)): ?>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>USN</th>
                            <th>Name</th>
                            <th>Branch</th>
                            <th>Sem</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>College</th>
                            <th>Event</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $currentUsn = null;
                        foreach ($students as $row):
                            ?>
                            <tr>
                                <?php if ($row["usn"] !== $currentUsn): ?>
                                    <td><?php echo htmlspecialchars($row["usn"], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row["name"], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row["branch"], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row["sem"], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row["email"], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row["phone"], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row["college"], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <?php $currentUsn = $row["usn"]; ?>
                                <?php else: ?>
                                    <td colspan="7"></td>
                                <?php endif; ?>
                                <td><?php echo htmlspecialchars($row["event_title"], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No student details found</p>
            <?php endif; ?>
        </div>
        <a class="btn btn-default" href="adminPage.php"><span class="glyphicon glyphicon-circle-arrow-left"></span> HOME</a>
        <a class="btn btn-default" href="Stu_cordinator.php"><span class="glyphicon glyphicon-circle-arrow-right"></span> Student Co-ordinator details</a>
        <a class="btn btn-default" href="Staff_cordinator.php"><span class="glyphicon glyphicon-circle-arrow-right"></span> Staff_cordinator details</a>
    </div>
    <br>
    <br>
    <?php include 'utils/footer.php'; ?>
</body>

</html>