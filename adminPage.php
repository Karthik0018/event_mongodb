<?php
include_once 'classes/db1.php';

// MongoDB connection setup (already in db1.php)
$db = getDB();

// Define valid sort columns and map them to MongoDB field paths
$valid_columns = [
    'event_title' => 'event_title',
    'participents' => 'participents',
    'event_price' => 'event_price',
    'student_coordinator.st_name' => 'student_coordinator.st_name',
    'staff_coordinator.name' => 'staff_coordinator.name',
    'event_info.date' => 'event_info.date',
    'event_info.time' => 'event_info.time',
    'event_info.location' => 'event_info.location'
];

// Get sort field from URL or default to event_title
$sort_by_param = isset($_GET['sort_by']) && array_key_exists($_GET['sort_by'], $valid_columns) ? $_GET['sort_by'] : 'event_title';
$sort_field = $valid_columns[$sort_by_param];

// Create sort options for MongoDB query
$sort_options = [$sort_field => 1];

// Execute MongoDB query with proper options
try {
    // Convert cursor to array immediately to avoid rewind issues
    $events = iterator_to_array($db->events->find([], ['sort' => $sort_options]));
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage();
    $events = [];
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>SCEM_adminPage</title>
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.4);
        }
        .modal-content {
            background-color: #fefefe;
            margin: 15% auto;
            padding: 20px;
            border: 1px solid #888;
            width: 80%;
            max-height: 70vh;
            overflow-y: auto;
        }
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-group {
            display: flex;
            gap: 5px;
        }
        .btn-action {
            width: 65px; /* Equal width for both buttons */
            text-align: center;
        }
        .participants-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .participants-table th, .participants-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        .participants-table th {
            background-color: #f2f2f2;
        }
        .loading-spinner {
            text-align: center;
            padding: 20px;
        }
        .error-message {
            color: red;
            padding: 15px;
            background-color: #ffeeee;
            border: 1px solid #ffcccc;
            border-radius: 5px;
        }
        .event-image-container {
            width: 100%;
            text-align: center;
            margin-bottom: 15px;
        }
        .event-feature-image {
            width: 100%;
            height: 100%;
            max-width: 2.5in;
            max-height: 4in;
            object-fit: contain;
        }
        .standard-back-btn {
            display: inline-block;
            margin-top: 15px;
            padding: 8px 15px;
            background-color: #f0f0f0;
            border: 1px solid #ddd;
            border-radius: 4px;
            color: #333;
            cursor: pointer;
            text-decoration: none;
        }
        .standard-back-btn:hover {
            background-color: #e0e0e0;
        }
    </style>
</head>

<body>
    <?php include 'utils/adminHeader.php' ?>

    <div class="content">
        <div class="container">
            <h1>EVENT DETAILS</h1>
            <?php if (!empty($events)) { ?>
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th><a href="?sort_by=event_title">Event Name</a></th>
                            <th><a href="?sort_by=participents">No. of Participants</a></th>
                            <th><a href="?sort_by=event_price">Price</a></th>
                            <th><a href="?sort_by=student_coordinator.st_name">Student Co-ordinator</a></th>
                            <th><a href="?sort_by=staff_coordinator.name">Staff Co-ordinator</a></th>
                            <th><a href="?sort_by=event_info.date">Date</a></th>
                            <th><a href="?sort_by=event_info.time">Time</a></th>
                            <th><a href="?sort_by=event_info.location">Location</a></th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events as $row) { 
                            // Safely handle date conversion
                            $formatted_date = "";
                            if (isset($row['event_info']['date']) && $row['event_info']['date'] instanceof MongoDB\BSON\UTCDateTime) {
                                $formatted_date = $row['event_info']['date']->toDateTime()->format('d-m-Y');
                            }
                            
                            // Safely handle time formatting
                            $formatted_time = "";
                            if (isset($row['event_info']['time'])) {
                                $formatted_time = date('h:i A', strtotime($row['event_info']['time']));
                            }
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['event_title'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['participents'] ?? 0); ?></td>
                                <td><?php echo isset($row['event_price']) ? htmlspecialchars($row['event_price']) : 'N/A'; ?></td>
                                <td><?php echo htmlspecialchars($row['student_coordinator']['st_name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($row['staff_coordinator']['name'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($formatted_date); ?></td>
                                <td><?php echo htmlspecialchars($formatted_time); ?></td>
                                <td><?php echo htmlspecialchars($row['event_info']['location'] ?? ''); ?></td>
                                <td class="btn-group">
                                    <button onclick="viewEventDetails(<?php echo $row['event_id']; ?>)" class="btn btn-info btn-sm btn-action">View</button>
                                    <a class="btn btn-danger btn-sm btn-action" href="deleteEvent.php?id=<?php echo $row['event_id']; ?>">Delete</a>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } else { ?>
                <p>No events found.</p>
            <?php } ?>
            <br><br>
            <a class="btn btn-default" href="createEventForm.php">Create Event</a>
            <br><br><br><br>
        </div>
        <a class="btn btn-default" href="Stu_details.php">
            <span class="glyphicon glyphicon-circle-arrow-right"></span> Student details
        </a>
        <a class="btn btn-default" href="Stu_cordinator.php">
            <span class="glyphicon glyphicon-circle-arrow-right"></span> Student Co-ordinator details
        </a>
        <a class="btn btn-default" href="Staff_cordinator.php">
            <span class="glyphicon glyphicon-circle-arrow-right"></span> Staff Co-ordinator details
        </a>
    </div>

    <div id="eventModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <div id="eventDetailsContent"></div>
        </div>
    </div>

    <?php require 'utils/footer.php'; ?>

    <script>
    function viewEventDetails(eventId) {
    const modal = document.getElementById('eventModal');
    const contentDiv = document.getElementById('eventDetailsContent');
    
    // Add loading animation
    contentDiv.innerHTML = `
        <div class="loading-container">
            <div class="loading-spinner"></div>
            <p>Loading event details...</p>
        </div>
    `;
    modal.style.display = "block";
    
    // Add modal open animation
    modal.classList.add('fade-in');
    
    fetch(`get_event_details.php?event_id=${eventId}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.error) {
                throw new Error(data.error);
            }
            
            const event = data.event;
            const students = data.students || [];
            
            // Format date
            let dateStr = 'Not specified';
            if (event.event_info && event.event_info.date) {
                try {
                    const eventDate = new Date(event.event_info.date.$date);
                    dateStr = eventDate.toLocaleDateString('en-US', {
                        weekday: 'long',
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                    });
                } catch (e) {
                    console.error('Date parsing error:', e);
                }
            }
            
            // Build HTML with improved design
            let html = `
                <div class="modal-content-wrapper">
                    <div class="modal-header">
                        <h2>${event.event_title || 'Untitled Event'}</h2>
                        <!-- Removed back button from here -->
                    </div>
                    
                    <div class="event-image-container">
                        <img src="${event.img_link || 'placeholder.jpg'}" alt="${event.event_title}" 
                             class="event-feature-image" onerror="this.src='placeholder.jpg'">
                    </div>
                    
                    <div class="event-details-grid">
                        <div class="event-info-card">
                            <div class="card-header">
                                <i class="fas fa-info-circle"></i>
                                <h3>Event Information</h3>
                            </div>
                            <div class="info-grid">
                                <div class="info-item">
                                    <span class="info-label">Type:</span>
                                    <span class="info-value">${event.type_title || 'N/A'}</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Date:</span>
                                    <span class="info-value">${dateStr}</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Time:</span>
                                    <span class="info-value">${event.event_info?.time || 'Not specified'}</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Location:</span>
                                    <span class="info-value">${event.event_info?.location || 'Not specified'}</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Price:</span>
                                    <span class="info-value">₹${event.event_price || '0'}</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Department:</span>
                                    <span class="info-value">${event.dept || 'Not specified'}</span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Participants:</span>
                                    <span class="info-value">${event.participents || 0}</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="event-coordinators-card">
                            <div class="card-header">
                                <i class="fas fa-users"></i>
                                <h3>Coordinators</h3>
                            </div>
                            <div class="coordinator-info">
                                <div class="coordinator">
                                    <h4>Student Coordinator</h4>
                                    <div class="coordinator-details">
                                        <i class="fas fa-user-graduate"></i>
                                        <span>${event.student_coordinator ? 
                                            `${event.student_coordinator.st_name}` : 
                                            'Not assigned'}</span>
                                    </div>
                                    ${event.student_coordinator ? 
                                        `<div class="coordinator-contact">
                                            <i class="fas fa-phone"></i>
                                            <a href="tel:${event.student_coordinator.st_phone}">${event.student_coordinator.st_phone}</a>
                                        </div>` : 
                                        ''}
                                </div>
                                <div class="coordinator">
                                    <h4>Staff Coordinator</h4>
                                    <div class="coordinator-details">
                                        <i class="fas fa-chalkboard-teacher"></i>
                                        <span>${event.staff_coordinator ? 
                                            `${event.staff_coordinator.name}` : 
                                            'Not assigned'}</span>
                                    </div>
                                    ${event.staff_coordinator ? 
                                        `<div class="coordinator-contact">
                                            <i class="fas fa-phone"></i>
                                            <a href="tel:${event.staff_coordinator.phone}">${event.staff_coordinator.phone}</a>
                                        </div>` : 
                                        ''}
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="event-rules-card">
                        <div class="card-header">
                            <i class="fas fa-gavel"></i>
                            <h3>Rules & Guidelines</h3>
                        </div>
                        <div class="rules-content">${event.rules || 'No rules specified'}</div>
                    </div>
                    
                    <div class="participants-card">
                        <div class="card-header">
                            <i class="fas fa-user-friends"></i>
                            <h3>Registered Participants <span class="badge">${students.length}</span></h3>
                        </div>
                        
                        <div class="search-filter-container">
                            <div class="search-box">
                                <i class="fas fa-search"></i>
                                <input type="text" id="participantSearch" placeholder="Search participants..." 
                                       onkeyup="filterParticipants()">
                            </div>
                            <div class="export-actions">
                                <button class="export-btn" onclick="exportParticipants('csv')">
                                    <i class="fas fa-file-csv"></i> Export CSV
                                </button>
                                <button class="export-btn" onclick="exportParticipants('pdf')">
                                    <i class="fas fa-file-pdf"></i> Export PDF
                                </button>
                            </div>
                        </div>
                        
                        ${students.length > 0 ? `
                            <div class="table-responsive">
                                <table class="participants-table" id="participantsTable">
                                    <thead>
                                        <tr>
                                            <th onclick="sortTable(0)">USN <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable(1)">Name <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable(2)">Branch <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable(3)">Sem <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable(4)">Email <i class="fas fa-sort"></i></th>
                                            <th onclick="sortTable(5)">Phone <i class="fas fa-sort"></i></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${students.map(student => `
                                            <tr>
                                                <td>${student.usn || '-'}</td>
                                                <td>${student.name || '-'}</td>
                                                <td>${student.branch || '-'}</td>
                                                <td>${student.sem || '-'}</td>
                                                <td>
                                                    ${student.email ? 
                                                        `<a href="mailto:${student.email}">${student.email}</a>` : 
                                                        '-'}
                                                </td>
                                                <td>
                                                    ${student.phone ? 
                                                        `<a href="tel:${student.phone}">${student.phone}</a>` : 
                                                        '-'}
                                                </td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        ` : '<p class="no-participants">No participants registered yet.</p>'}
                    </div>
                    
                    <div class="modal-footer">
                        <div class="action-buttons">
                            <button class="btn-print" onclick="printEventDetails()">
                                <i class="fas fa-print"></i> Print
                            </button>
                            <!-- Added standard back button here -->
                            <button class="standard-back-btn" onclick="closeModal()">
                                <i class="fas fa-arrow-left"></i> Back
                            </button>
                        </div>
                    </div>
                </div>
            `;
            
            contentDiv.innerHTML = html;
        })
        .catch(error => {
            contentDiv.innerHTML = `
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Error Loading Event Details</h3>
                    <p>${error.message}</p>
                    <button onclick="closeModal()" class="standard-back-btn">
                        <i class="fas fa-arrow-left"></i> Back
                    </button>
                </div>`;
            console.error('Error:', error);
        });
}

// Close the modal with animation
function closeModal() {
    const modal = document.getElementById('eventModal');
    modal.classList.add('fade-out');
    
    setTimeout(() => {
        modal.style.display = "none";
        modal.classList.remove('fade-out');
        modal.classList.remove('fade-in');
    }, 300);
}

// Filter participants
function filterParticipants() {
    const input = document.getElementById('participantSearch');
    const filter = input.value.toUpperCase();
    const table = document.getElementById('participantsTable');
    const tr = table.getElementsByTagName('tr');
    
    for (let i = 1; i < tr.length; i++) { // Start from 1 to skip header row
        let visible = false;
        const tds = tr[i].getElementsByTagName('td');
        
        for (let j = 0; j < tds.length; j++) {
            const cell = tds[j];
            if (cell) {
                const txtValue = cell.textContent || cell.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    visible = true;
                    break;
                }
            }
        }
        
        tr[i].style.display = visible ? '' : 'none';
    }
}

// Sort table
function sortTable(n) {
    const table = document.getElementById('participantsTable');
    let switching = true;
    let dir = 'asc';
    let switchCount = 0;
    
    // Get the header row and update the sort icon
    const headers = table.getElementsByTagName('th');
    for (let i = 0; i < headers.length; i++) {
        if (i === n) {
            // Toggle the sort direction
            if (headers[i].classList.contains('asc')) {
                headers[i].classList.remove('asc');
                headers[i].classList.add('desc');
                dir = 'desc';
            } else {
                headers[i].classList.remove('desc');
                headers[i].classList.add('asc');
                dir = 'asc';
            }
        } else {
            headers[i].classList.remove('asc', 'desc');
        }
    }
    
    while (switching) {
        switching = false;
        const rows = table.rows;
        
        for (let i = 1; i < (rows.length - 1); i++) {
            let shouldSwitch = false;
            const x = rows[i].getElementsByTagName('td')[n];
            const y = rows[i + 1].getElementsByTagName('td')[n];
            
            if (dir === 'asc') {
                if (x.innerHTML.toLowerCase() > y.innerHTML.toLowerCase()) {
                    shouldSwitch = true;
                    break;
                }
            } else if (dir === 'desc') {
                if (x.innerHTML.toLowerCase() < y.innerHTML.toLowerCase()) {
                    shouldSwitch = true;
                    break;
                }
            }
            
            if (shouldSwitch) {
                rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
                switching = true;
                switchCount++;
            }
        }
        
        if (switchCount === 0 && dir === 'asc') {
            dir = 'desc';
            switching = true;
        }
    }
}


// Print event details
function printEventDetails() {
    const eventTitle = document.querySelector('.modal-header h2').innerText;
    const eventDetails = document.querySelector('.modal-content-wrapper').cloneNode(true);
    
    // Remove buttons and search areas for printing
    const buttonsToRemove = eventDetails.querySelectorAll('.action-buttons, .search-filter-container, .close-btn');
    buttonsToRemove.forEach(button => button.remove());
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
        <head>
            <title>Event Details: ${eventTitle}</title>
            <link rel="stylesheet" href="styles.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
            <style>
                body { font-family: Arial, sans-serif; padding: 20px; }
                .modal-content-wrapper { max-width: 1000px; margin: 0 auto; }
                .event-feature-image { 
                    max-width: 2.5in; 
                    max-height: 4in; 
                    width: 100%; 
                    height: 100%;
                    object-fit: contain; 
                }
                @media print {
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="no-print" style="text-align: right; margin-bottom: 20px;">
                <button onclick="window.print()" style="padding: 8px 16px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">
                    <i class="fas fa-print"></i> Print
                </button>
            </div>
            <h1 style="text-align: center; margin-bottom: 30px;">Event Details: ${eventTitle}</h1>
            ${eventDetails.outerHTML}
        </body>
        </html>
    `);
    printWindow.document.close();
}

// Export participants list
function exportParticipants(format) {
    const eventTitle = document.querySelector('.modal-header h2').innerText;
    const table = document.getElementById('participantsTable');
    
    if (!table) {
        alert('No participants data available for export');
        return;
    }
    
    if (format === 'csv') {
        // Export as CSV
        let csv = [];
        
        // Get headers
        const headers = [];
        const headerCells = table.querySelectorAll('thead th');
        headerCells.forEach(header => {
            // Remove the sort icon from header text
            const headerText = header.innerText.replace(/[▲▼]|\s+$/g, '').trim();
            headers.push(`"${headerText}"`);
        });
        csv.push(headers.join(','));
        
        // Get visible rows data
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            if (row.style.display !== 'none') {
                const rowData = [];
                const cells = row.querySelectorAll('td');
                cells.forEach(cell => {
                    rowData.push(`"${cell.innerText.trim()}"`);
                });
                csv.push(rowData.join(','));
            }
        });
        
        // Create and download CSV file
        const csvContent = csv.join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', `${eventTitle}_Participants.csv`);
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    } else if (format === 'pdf') {
        // Export as PDF - you may need to include a PDF library like jsPDF
        // For now, just print which can be saved as PDF
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <html>
            <head>
                <title>${eventTitle} - Participants List</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                    th { background-color: #f2f2f2; }
                    h1, h2 { text-align: center; }
                    .no-print { display: none; }
                    @media print {
                        .no-print { display: none; }
                        body { padding: 0; margin: 0; }
                    }
                </style>
            </head>
            <body>
                <div class="no-print" style="text-align: right; margin-bottom: 20px;">
                    <button onclick="window.print(); setTimeout(() => window.close(), 500);" 
                            style="padding: 8px 16px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">
                        Print/Save as PDF
                    </button>
                </div>
                <h1>${eventTitle}</h1>
                <h2>Participants List</h2>
                <table>${table.outerHTML}</table>
            </body>
            </html>
        `);
        printWindow.document.close();
    }
}

    function closeModal() {
        document.getElementById('eventModal').style.display = "none";
    }

    // Close modal when clicking the X
    document.querySelector('.close').addEventListener('click', closeModal);
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        if (event.target == document.getElementById('eventModal')) {
            closeModal();
        }
    });
    </script>
</body>
</html>