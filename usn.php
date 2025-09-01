<?php
session_start();
include_once 'classes/db1.php';
?>

<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01 Transitional//EN">
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Sahyadri Event Management</title>
    <?php require 'utils/styles.php'; ?>
    
    <style>
        .content {
            min-height: calc(100vh - 120px); /* Adjust based on header/footer height */
        }
        .form-control::placeholder {
            color: #ccc;
            font-style: italic;
        }
        .login-container {
            background-color: #f8f9fa;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .usn-input {
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <?php require 'utils/header3.php'; ?>
    
    <div class="content">
        <div class="container">
            <div class="col-md-6 col-md-offset-3">
                <div class="login-container">
                    <h3 class="text-center">Student Login</h3>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger">
                            <?php 
                            echo $_SESSION['error'];
                            unset($_SESSION['error']);
                            ?>
                        </div>
                    <?php endif; ?>
                    
                    <form action="RegisteredEvents.php" method="POST" class="form-horizontal">
                        <div class="form-group">
                            <label for="usn">Student USN:</label>
                            <input type="text" id="usn" name="usn" class="form-control usn-input" 
                                   placeholder="Enter USN (e.g., 4SF20CS001)" required
                                   pattern="[0-9A-Za-z]{10,12}" title="Please enter a valid USN">
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <span class="glyphicon glyphicon-log-in"></span> Login
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center">
                        <a href="index.php" class="btn btn-default">
                            <span class="glyphicon glyphicon-home"></span> Return Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php require 'utils/footer.php'; ?>

    <script>
        // Auto-format USN input to uppercase
        document.getElementById('usn').addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
        
        // Focus on USN field when page loads
        window.onload = function() {
            document.getElementById('usn').focus();
        };
    </script>
</body>
</html>