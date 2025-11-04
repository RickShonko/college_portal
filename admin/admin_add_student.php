<?php
// admin/admin_add_student.php
// This is a sample admin interface for adding student academic details
session_start();

// Check if user is admin (you should implement proper admin authentication)
// For now, this is a basic example
include('../config/config.php');

$message = "";
$error = "";

// Fetch all students without details
$students_query = "SELECT u.id, u.student_id, u.full_name, u.email 
                   FROM users u 
                   LEFT JOIN student_details sd ON u.student_id = sd.student_id 
                   WHERE u.role = 'student' AND sd.id IS NULL";
$students_result = $conn->query($students_query);

// Fetch all available units
$units_query = "SELECT * FROM units ORDER BY year_level, semester, unit_code";
$units_result = $conn->query($units_query);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_details'])) {
    $student_id = $_POST['student_id'];
    $user_id = $_POST['user_id'];
    $course = $_POST['course'];
    $year_of_study = $_POST['year_of_study'];
    $semester = $_POST['semester'];
    $academic_year = $_POST['academic_year'];
    
    // Insert student details
    $stmt = $conn->prepare("INSERT INTO student_details (user_id, student_id, course, year_of_study, semester, academic_year) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ississ", $user_id, $student_id, $course, $year_of_study, $semester, $academic_year);
    
    if ($stmt->execute()) {
        // Add enrolled units
        if (isset($_POST['units']) && is_array($_POST['units'])) {
            $stmt = $conn->prepare("INSERT INTO student_units (student_id, unit_id, semester, academic_year) VALUES (?, ?, ?, ?)");
            
            foreach ($_POST['units'] as $unit_id) {
                $stmt->bind_param("siis", $student_id, $unit_id, $semester, $academic_year);
                $stmt->execute();
            }
        }
        
        $message = "Student details added successfully!";
        // Refresh the page
        header("Refresh:2");
    } else {
        $error = "Error adding student details: " . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Add Student Details</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        h1 {
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }

        input[type="text"],
        input[type="number"],
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .units-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 10px;
            max-height: 300px;
            overflow-y: auto;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background: #f8f9fa;
        }

        .unit-checkbox {
            display: flex;
            align-items: center;
            padding: 8px;
            background: white;
            border-radius: 5px;
        }

        .unit-checkbox input {
            margin-right: 10px;
        }

        .unit-info {
            flex: 1;
        }

        .unit-code {
            font-weight: 600;
            color: #667eea;
        }

        .unit-name {
            font-size: 13px;
            color: #666;
        }

        .unit-meta {
            font-size: 11px;
            color: #999;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            width: 100%;
            margin-top: 20px;
        }

        .btn:hover {
            opacity: 0.9;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .students-list {
            margin-top: 30px;
        }

        .students-list h2 {
            color: #667eea;
            margin-bottom: 15px;
        }

        .students-list ul {
            list-style: none;
        }

        .students-list li {
            padding: 10px;
            background: #f8f9fa;
            margin-bottom: 5px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Admin Panel - Add Student Details</h1>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="student_select">Select Student *</label>
                <select name="student_id" id="student_select" required onchange="updateUserId()">
                    <option value="">-- Select a student --</option>
                    <?php while ($student = $students_result->fetch_assoc()): ?>
                        <option value="<?php echo $student['student_id']; ?>" 
                                data-userid="<?php echo $student['id']; ?>">
                            <?php echo htmlspecialchars($student['student_id']) . " - " . 
                                       htmlspecialchars($student['full_name']) . " (" . 
                                       htmlspecialchars($student['email']) . ")"; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <input type="hidden" name="user_id" id="user_id">
            </div>

            <div class="form-group">
                <label for="course">Course/Program *</label>
                <input type="text" name="course" id="course" 
                       placeholder="e.g., Bachelor of Computer Science" required>
            </div>

            <div class="form-group">
                <label for="year_of_study">Year of Study *</label>
                <select name="year_of_study" id="year_of_study" required>
                    <option value="">-- Select year --</option>
                    <option value="1">Year 1</option>
                    <option value="2">Year 2</option>
                    <option value="3">Year 3</option>
                    <option value="4">Year 4</option>
                </select>
            </div>

            <div class="form-group">
                <label for="semester">Current Semester *</label>
                <select name="semester" id="semester" required>
                    <option value="">-- Select semester --</option>
                    <option value="1">Semester 1</option>
                    <option value="2">Semester 2</option>
                </select>
            </div>

            <div class="form-group">
                <label for="academic_year">Academic Year *</label>
                <input type="text" name="academic_year" id="academic_year" 
                       placeholder="e.g., 2024/2025" required>
            </div>

            <div class="form-group">
                <label>Select Enrolled Units</label>
                <div class="units-grid">
                    <?php 
                    $units_result->data_seek(0); // Reset pointer
                    while ($unit = $units_result->fetch_assoc()): 
                    ?>
                        <div class="unit-checkbox">
                            <input type="checkbox" name="units[]" value="<?php echo $unit['id']; ?>" 
                                   id="unit_<?php echo $unit['id']; ?>">
                            <label for="unit_<?php echo $unit['id']; ?>" class="unit-info">
                                <div class="unit-code"><?php echo htmlspecialchars($unit['unit_code']); ?></div>
                                <div class="unit-name"><?php echo htmlspecialchars($unit['unit_name']); ?></div>
                                <div class="unit-meta">
                                    <?php echo $unit['credit_hours']; ?> Credits | 
                                    Year <?php echo $unit['year_level']; ?> | 
                                    Sem <?php echo $unit['semester']; ?>
                                </div>
                            </label>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>

            <button type="submit" name="add_details" class="btn">Add Student Details</button>
        </form>

        <div class="students-list">
            <h2>Students Awaiting Details</h2>
            <?php 
            $students_result->data_seek(0); // Reset pointer
            if ($students_result->num_rows > 0): 
            ?>
                <ul>
                    <?php while ($student = $students_result->fetch_assoc()): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($student['student_id']); ?></strong> - 
                            <?php echo htmlspecialchars($student['full_name']); ?> 
                            (<?php echo htmlspecialchars($student['email']); ?>)
                        </li>
                    <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p>All registered students have their details added! 🎉</p>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function updateUserId() {
            const select = document.getElementById('student_select');
            const selectedOption = select.options[select.selectedIndex];
            const userId = selectedOption.getAttribute('data-userid');
            document.getElementById('user_id').value = userId || '';
        }
    </script>
</body>
</html>