<?php
/**
 * Sample Data Generator for Grade Prediction System
 * Run this once to populate sample grades for testing
 * Access: http://localhost/college_portal/public/generate_sample_data.php
 */

include('../config/config.php');

echo "<h1>Sample Data Generator for Grade Prediction</h1>";
echo "<pre>";

// Get the first student from users table
$stmt = $conn->query("SELECT student_id, full_name FROM users WHERE role = 'student' LIMIT 1");
$student = $stmt->fetch_assoc();

if (!$student) {
    die("No students found! Please register a student first.");
}

$student_id = $student['student_id'];
echo "Generating data for: {$student['full_name']} ({$student_id})\n\n";

// Function to calculate grade from score
function calculateGrade($score, $conn) {
    $stmt = $conn->prepare("SELECT grade, grade_point FROM grade_scale WHERE ? BETWEEN min_score AND max_score");
    $stmt->bind_param("d", $score);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return ['grade' => 'E', 'grade_point' => 0.00];
}

// 1. Generate assessment scores for enrolled units
echo "1. Generating assessment scores...\n";

// Get student's enrolled units
$stmt = $conn->prepare("SELECT unit_id FROM student_units WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

$enrolled_unit_ids = [];
while ($row = $result->fetch_assoc()) {
    $enrolled_unit_ids[] = $row['unit_id'];
}

if (count($enrolled_unit_ids) > 0) {
    foreach ($enrolled_unit_ids as $unit_id) {
        // Get assessments for this unit
        $stmt = $conn->prepare("SELECT id, assessment_name, total_marks FROM assessments WHERE unit_id = ?");
        $stmt->bind_param("i", $unit_id);
        $stmt->execute();
        $assessments = $stmt->get_result();
        
        while ($assessment = $assessments->fetch_assoc()) {
            // Generate random score (60-95% of total marks)
            $percentage = rand(60, 95) / 100;
            $score = round($assessment['total_marks'] * $percentage, 2);
            
            // Insert student assessment score
            $stmt = $conn->prepare("INSERT INTO student_assessments (student_id, assessment_id, score) VALUES (?, ?, ?) 
                                   ON DUPLICATE KEY UPDATE score = ?");
            $stmt->bind_param("sidd", $student_id, $assessment['id'], $score, $score);
            $stmt->execute();
            
            echo "  - {$assessment['assessment_name']}: {$score}/{$assessment['total_marks']}\n";
        }
    }
} else {
    echo "  No enrolled units found!\n";
}

// 2. Calculate and update final grades for units
echo "\n2. Calculating final grades...\n";

foreach ($enrolled_unit_ids as $unit_id) {
    // Get all assessments and their weights for this unit
    $stmt = $conn->prepare("
        SELECT a.id, a.total_marks, a.weight_percentage, sa.score
        FROM assessments a
        LEFT JOIN student_assessments sa ON a.id = sa.assessment_id AND sa.student_id = ?
        WHERE a.unit_id = ?
    ");
    $stmt->bind_param("si", $student_id, $unit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $weighted_score = 0;
    $unit_name = '';
    
    while ($row = $result->fetch_assoc()) {
        if ($row['score']) {
            $percentage = ($row['score'] / $row['total_marks']) * 100;
            $weighted_score += ($percentage * $row['weight_percentage'] / 100);
        }
    }
    
    // Get unit name
    $stmt = $conn->prepare("SELECT unit_code FROM units WHERE id = ?");
    $stmt->bind_param("i", $unit_id);
    $stmt->execute();
    $unit_result = $stmt->get_result();
    $unit_data = $unit_result->fetch_assoc();
    
    // Calculate grade
    $grade_info = calculateGrade($weighted_score, $conn);
    
    // Update student_units with final grade
    $stmt = $conn->prepare("UPDATE student_units SET final_score = ?, grade = ?, grade_point = ?, status = 'completed' WHERE student_id = ? AND unit_id = ?");
    $stmt->bind_param("dsdsi", $weighted_score, $grade_info['grade'], $grade_info['grade_point'], $student_id, $unit_id);
    $stmt->execute();
    
    echo "  - {$unit_data['unit_code']}: {$weighted_score}% = Grade {$grade_info['grade']} (GP: {$grade_info['grade_point']})\n";
}

// 3. Calculate semester GPA
echo "\n3. Calculating semester GPA...\n";

$stmt = $conn->prepare("
    SELECT SUM(u.credit_hours * su.grade_point) as total_points, SUM(u.credit_hours) as total_credits
    FROM student_units su
    INNER JOIN units u ON su.unit_id = u.id
    WHERE su.student_id = ? AND su.grade_point IS NOT NULL
");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
$gpa_data = $result->fetch_assoc();

if ($gpa_data['total_credits'] > 0) {
    $semester_gpa = round($gpa_data['total_points'] / $gpa_data['total_credits'], 2);
    
    // Get academic year and semester
    $stmt = $conn->prepare("SELECT academic_year, semester FROM student_details WHERE student_id = ?");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $details = $stmt->get_result()->fetch_assoc();
    
    // Insert semester GPA
    $stmt = $conn->prepare("INSERT INTO semester_gpa (student_id, academic_year, semester, gpa, total_credits) 
                           VALUES (?, ?, ?, ?, ?) 
                           ON DUPLICATE KEY UPDATE gpa = ?, total_credits = ?");
    $stmt->bind_param("ssiidid", 
        $student_id, 
        $details['academic_year'], 
        $details['semester'], 
        $semester_gpa, 
        $gpa_data['total_credits'],
        $semester_gpa,
        $gpa_data['total_credits']
    );
    $stmt->execute();
    
    echo "  Semester GPA: {$semester_gpa}\n";
    echo "  Total Credits: {$gpa_data['total_credits']}\n";
    
    // Update cumulative GPA
    $stmt = $conn->prepare("INSERT INTO cumulative_gpa (student_id, cumulative_gpa, total_credits) 
                           VALUES (?, ?, ?) 
                           ON DUPLICATE KEY UPDATE cumulative_gpa = ?, total_credits = ?");
    $stmt->bind_param("sdidi", 
        $student_id, 
        $semester_gpa, 
        $gpa_data['total_credits'],
        $semester_gpa,
        $gpa_data['total_credits']
    );
    $stmt->execute();
    
    echo "  Cumulative GPA: {$semester_gpa}\n";
}

// 4. Generate sample grade predictions
echo "\n4. Generating AI predictions (simulated)...\n";

foreach ($enrolled_unit_ids as $unit_id) {
    // Get current grade
    $stmt = $conn->prepare("SELECT final_score FROM student_units WHERE student_id = ? AND unit_id = ?");
    $stmt->bind_param("si", $student_id, $unit_id);
    $stmt->execute();
    $current = $stmt->get_result()->fetch_assoc();
    
    // Simulate prediction (slightly higher or lower)
    $predicted_score = $current['final_score'] + rand(-5, 5);
    $predicted_score = max(0, min(100, $predicted_score));
    
    $predicted_grade = calculateGrade($predicted_score, $conn);
    
    // Determine risk level
    $risk_level = 'Low';
    if ($predicted_score < 50) {
        $risk_level = 'High';
    } elseif ($predicted_score < 60) {
        $risk_level = 'Medium';
    }
    
    $confidence = rand(75, 95);
    $is_current = 1;
    
    // Get unit name
    $stmt = $conn->prepare("SELECT unit_code FROM units WHERE id = ?");
    $stmt->bind_param("i", $unit_id);
    $stmt->execute();
    $unit_data = $stmt->get_result()->fetch_assoc();
    
    // Insert prediction
    $stmt = $conn->prepare("INSERT INTO grade_predictions (student_id, unit_id, predicted_grade, predicted_score, confidence_level, risk_level, is_current) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE predicted_grade = ?, predicted_score = ?, confidence_level = ?, risk_level = ?, is_current = ?");
    $stmt->bind_param("sisddsisddsi", 
        $student_id, $unit_id, 
        $predicted_grade['grade'], $predicted_score, $confidence, $risk_level, $is_current,
        $predicted_grade['grade'], $predicted_score, $confidence, $risk_level, $is_current
    );
    $stmt->execute();
    
    echo "  - {$unit_data['unit_code']}: Predicted {$predicted_grade['grade']} ({$predicted_score}%) - {$risk_level} Risk - {$confidence}% confidence\n";
}

// 5. Generate academic alerts
echo "\n5. Generating academic alerts...\n";

// Check for low performance
$stmt = $conn->prepare("
    SELECT u.id, u.unit_code, u.unit_name, su.final_score
    FROM student_units su
    INNER JOIN units u ON su.unit_id = u.id
    WHERE su.student_id = ? AND su.final_score < 60
");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$low_units = $stmt->get_result();

while ($unit = $low_units->fetch_assoc()) {
    $severity = $unit['final_score'] < 50 ? 'Critical' : 'Warning';
    $alert_type = $unit['final_score'] < 50 ? 'Failing Risk' : 'Low Performance';
    
    $title = $severity == 'Critical' ? 
        "Failing Risk: {$unit['unit_code']}" : 
        "Low Performance: {$unit['unit_code']}";
    
    $message = "Your current score in {$unit['unit_name']} is {$unit['final_score']}%. " .
               ($severity == 'Critical' ? 
                "You are at risk of failing. Please seek help immediately." :
                "Consider attending extra tutorials to improve your grade.");
    
    $stmt = $conn->prepare("INSERT INTO academic_alerts (student_id, alert_type, severity, title, message, unit_id) 
                           VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssi", $student_id, $alert_type, $severity, $title, $message, $unit['id']);
    $stmt->execute();
    
    echo "  - {$severity}: {$title}\n";
}

// 6. Generate study recommendations
echo "\n6. Generating study recommendations...\n";

$recommendations = [
    ['type' => 'Study Time', 'text' => 'Allocate 2-3 hours daily for review and practice problems', 'priority' => 'High'],
    ['type' => 'Resources', 'text' => 'Review lecture notes and attempt past papers', 'priority' => 'High'],
    ['type' => 'Practice', 'text' => 'Complete at least 5 practice problems per topic', 'priority' => 'Medium'],
    ['type' => 'Revision', 'text' => 'Create summary notes for each chapter', 'priority' => 'Medium'],
];

foreach ($recommendations as $rec) {
    $stmt = $conn->prepare("INSERT INTO study_recommendations (student_id, recommendation_type, recommendation, priority) 
                           VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $student_id, $rec['type'], $rec['text'], $rec['priority']);
    $stmt->execute();
    
    echo "  - [{$rec['priority']}] {$rec['type']}: {$rec['text']}\n";
}

echo "\n✅ Sample data generated successfully!\n";
echo "\nYou can now visit the grades page:\n";
echo "http://localhost/college_portal/public/grades.php\n";
echo "\n</pre>";
?>

<style>
    body {
        font-family: 'Courier New', monospace;
        background: #1e1e1e;
        color: #00ff00;
        padding: 20px;
    }
    h1 {
        color: #00ff00;
        border-bottom: 2px solid #00ff00;
        padding-bottom: 10px;
    }
    pre {
        background: #2d2d2d;
        padding: 20px;
        border-radius: 8px;
        border: 1px solid #00ff00;
    }
</style>