<?php
// public/grades.php - Grade Analytics Dashboard
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include('../config/config.php');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// Fetch user's student_id
$stmt = $conn->prepare("SELECT student_id, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user_data = $user_result->fetch_assoc();
$student_id = $user_data['student_id'];

// Fetch profile photo
$stmt = $conn->prepare("SELECT profile_photo FROM student_profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profile_result = $stmt->get_result();
$profile_photo = 'default-avatar.png';
if ($profile_result->num_rows > 0) {
    $profile_data = $profile_result->fetch_assoc();
    $profile_photo = $profile_data['profile_photo'];
}

// Check if student has details
$stmt = $conn->prepare("SELECT * FROM student_details WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$details_result = $stmt->get_result();

if ($details_result->num_rows == 0) {
    header("Location: dashboard.php");
    exit();
}

$student_details = $details_result->fetch_assoc();

// Fetch current semester units with grades
$stmt = $conn->prepare("
    SELECT 
        u.id, u.unit_code, u.unit_name, u.credit_hours,
        su.grade, su.final_score, su.grade_point, su.status
    FROM student_units su
    INNER JOIN units u ON su.unit_id = u.id
    WHERE su.student_id = ? AND su.academic_year = ?
    ORDER BY u.unit_code
");
$stmt->bind_param("ss", $student_id, $student_details['academic_year']);
$stmt->execute();
$units_result = $stmt->get_result();

$current_units = [];
$total_credits = 0;
$total_grade_points = 0;
$completed_units = 0;

while ($unit = $units_result->fetch_assoc()) {
    $current_units[] = $unit;
    $total_credits += $unit['credit_hours'];
    
    if ($unit['grade_point']) {
        $total_grade_points += ($unit['grade_point'] * $unit['credit_hours']);
        $completed_units++;
    }
}

// Calculate current GPA
$current_gpa = $total_credits > 0 && $total_grade_points > 0 ? 
    round($total_grade_points / $total_credits, 2) : 0;

// Fetch cumulative GPA
$stmt = $conn->prepare("SELECT cumulative_gpa, total_credits FROM cumulative_gpa WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$cgpa_result = $stmt->get_result();
$cumulative_gpa = 0;
$cumulative_credits = 0;

if ($cgpa_result->num_rows > 0) {
    $cgpa_data = $cgpa_result->fetch_assoc();
    $cumulative_gpa = $cgpa_data['cumulative_gpa'];
    $cumulative_credits = $cgpa_data['total_credits'];
}

// Fetch semester GPA history
$stmt = $conn->prepare("
    SELECT academic_year, semester, gpa, total_credits 
    FROM semester_gpa 
    WHERE student_id = ? 
    ORDER BY academic_year, semester
");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$gpa_history = $stmt->get_result();

$semester_labels = [];
$semester_gpas = [];
while ($row = $gpa_history->fetch_assoc()) {
    $semester_labels[] = $row['academic_year'] . ' S' . $row['semester'];
    $semester_gpas[] = $row['gpa'];
}

// Fetch academic alerts
$stmt = $conn->prepare("
    SELECT * FROM academic_alerts 
    WHERE student_id = ? AND is_read = 0 
    ORDER BY severity DESC, created_at DESC 
    LIMIT 5
");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$alerts_result = $stmt->get_result();
$alerts = [];
while ($alert = $alerts_result->fetch_assoc()) {
    $alerts[] = $alert;
}

// Fetch grade predictions
$stmt = $conn->prepare("
    SELECT gp.*, u.unit_code, u.unit_name 
    FROM grade_predictions gp
    INNER JOIN units u ON gp.unit_id = u.id
    WHERE gp.student_id = ? AND gp.is_current = 1
    ORDER BY gp.risk_level DESC, u.unit_code
");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$predictions_result = $stmt->get_result();
$predictions = [];
while ($pred = $predictions_result->fetch_assoc()) {
    $predictions[] = $pred;
}

// Fetch study recommendations
$stmt = $conn->prepare("
    SELECT sr.*, u.unit_code, u.unit_name 
    FROM study_recommendations sr
    LEFT JOIN units u ON sr.unit_id = u.id
    WHERE sr.student_id = ? AND sr.is_completed = 0
    ORDER BY sr.priority DESC, sr.created_at DESC
    LIMIT 5
");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$recommendations_result = $stmt->get_result();
$recommendations = [];
while ($rec = $recommendations_result->fetch_assoc()) {
    $recommendations[] = $rec;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grade Analytics | Student Portal</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #6366f1;
            --primary-dark: #4f46e5;
            --secondary: #8b5cf6;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --dark: #1f2937;
            --light: #f9fafb;
            --gray: #6b7280;
            --border: #e5e7eb;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 0;
        }

        body::before {
            content: '';
            position: fixed;
            width: 100%;
            height: 100%;
            background-image: 
                radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
            animation: float 20s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
            position: relative;
            z-index: 1;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px 30px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .logo {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .header h1 {
            color: var(--dark);
            font-size: 24px;
            font-weight: 700;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 16px;
            background: var(--light);
            border-radius: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary);
        }

        .nav-links {
            display: flex;
            gap: 10px;
        }

        .nav-btn {
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn-dashboard {
            background: var(--light);
            color: var(--primary);
        }

        .btn-dashboard:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .btn-profile {
            background: var(--light);
            color: var(--gray);
        }

        .btn-profile:hover {
            background: var(--secondary);
            color: white;
            transform: translateY(-2px);
        }

        /* GPA Cards */
        .gpa-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .gpa-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.5s ease-out forwards;
            opacity: 0;
        }

        .gpa-card:nth-child(1) { animation-delay: 0.1s; }
        .gpa-card:nth-child(2) { animation-delay: 0.2s; }
        .gpa-card:nth-child(3) { animation-delay: 0.3s; }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .gpa-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 5px;
            height: 100%;
        }

        .gpa-card.current::before {
            background: linear-gradient(180deg, var(--primary), var(--secondary));
        }

        .gpa-card.cumulative::before {
            background: linear-gradient(180deg, var(--success), #059669);
        }

        .gpa-card.progress::before {
            background: linear-gradient(180deg, var(--warning), #d97706);
        }

        .gpa-label {
            color: var(--gray);
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
        }

        .gpa-value {
            font-size: 48px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
            margin-bottom: 10px;
        }

        .gpa-subtext {
            color: var(--gray);
            font-size: 13px;
        }

        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
            margin-bottom: 20px;
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
        }

        .card:nth-of-type(4) { animation-delay: 0.4s; }
        .card:nth-of-type(5) { animation-delay: 0.5s; }
        .card:nth-of-type(6) { animation-delay: 0.6s; }

        .card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--border);
        }

        .card-title {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }

        .card h2 {
            color: var(--dark);
            font-size: 20px;
            font-weight: 700;
        }

        /* Alerts */
        .alert-item {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 12px;
            display: flex;
            align-items: start;
            gap: 12px;
            transition: all 0.2s;
        }

        .alert-item:hover {
            transform: translateX(5px);
        }

        .alert-item.critical {
            background: #fee2e2;
            border-left: 4px solid var(--danger);
        }

        .alert-item.warning {
            background: #fef3c7;
            border-left: 4px solid var(--warning);
        }

        .alert-item.info {
            background: #dbeafe;
            border-left: 4px solid var(--info);
        }

        .alert-icon {
            font-size: 24px;
        }

        .alert-content h4 {
            color: var(--dark);
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .alert-content p {
            color: var(--gray);
            font-size: 13px;
        }

        /* Units Table */
        .units-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .units-table thead {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
        }

        .units-table th {
            padding: 16px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            color: white;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .units-table td {
            padding: 16px;
            border-bottom: 1px solid var(--border);
            color: var(--dark);
            font-size: 14px;
        }

        .units-table tbody tr:hover {
            background: var(--light);
        }

        .grade-badge {
            padding: 6px 12px;
            border-radius: 8px;
            font-weight: 700;
            display: inline-block;
        }

        .grade-A { background: #d1fae5; color: #065f46; }
        .grade-B { background: #dbeafe; color: #1e40af; }
        .grade-C { background: #fef3c7; color: #92400e; }
        .grade-D { background: #fee2e2; color: #991b1b; }

        .risk-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .risk-low { background: #d1fae5; color: #065f46; }
        .risk-medium { background: #fef3c7; color: #92400e; }
        .risk-high { background: #fee2e2; color: #991b1b; }

        .chart-container {
            position: relative;
            height: 300px;
            margin-top: 20px;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: var(--gray);
        }

        @media (max-width: 768px) {
            .gpa-grid {
                grid-template-columns: 1fr;
            }

            .header {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-left">
                <div class="logo">📊</div>
                <h1>Grade Analytics</h1>
            </div>
            <div class="user-info">
                <div class="user-profile">
                    <img src="<?php echo file_exists('uploads/profiles/' . $profile_photo) ? 'uploads/profiles/' . $profile_photo : 'uploads/profiles/default-avatar.png'; ?>" 
                         alt="Profile" 
                         class="user-avatar">
                    <span style="font-weight: 600; color: var(--dark); font-size: 14px;">
                        <?php echo htmlspecialchars($user_name); ?>
                    </span>
                </div>
                <div class="nav-links">
                    <a href="dashboard.php" class="nav-btn btn-dashboard">Dashboard</a>
                    <a href="profile.php" class="nav-btn btn-profile">Profile</a>
                </div>
            </div>
        </div>

        <!-- GPA Overview -->
        <div class="gpa-grid">
            <div class="gpa-card current">
                <div class="gpa-label">Current Semester GPA</div>
                <div class="gpa-value"><?php echo number_format($current_gpa, 2); ?></div>
                <div class="gpa-subtext"><?php echo $total_credits; ?> Credits • <?php echo $completed_units; ?> Graded Units</div>
            </div>

            <div class="gpa-card cumulative">
                <div class="gpa-label">Cumulative GPA</div>
                <div class="gpa-value" style="background: linear-gradient(135deg, var(--success), #059669); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    <?php echo number_format($cumulative_gpa, 2); ?>
                </div>
                <div class="gpa-subtext"><?php echo $cumulative_credits; ?> Total Credits Earned</div>
            </div>

            <div class="gpa-card progress">
                <div class="gpa-label">Degree Progress</div>
                <div class="gpa-value" style="background: linear-gradient(135deg, var(--warning), #d97706); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">
                    <?php echo round(($cumulative_credits / 120) * 100); ?>%
                </div>
                <div class="gpa-subtext"><?php echo 120 - $cumulative_credits; ?> Credits Remaining</div>
            </div>
        </div>

        <!-- Alerts -->
        <?php if (count($alerts) > 0): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <div class="card-icon">⚠️</div>
                    <h2>Academic Alerts</h2>
                </div>
                <span style="background: var(--danger); color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;">
                    <?php echo count($alerts); ?> New
                </span>
            </div>
            <?php foreach ($alerts as $alert): ?>
                <div class="alert-item <?php echo strtolower($alert['severity']); ?>">
                    <div class="alert-icon">
                        <?php 
                        echo $alert['severity'] == 'Critical' ? '🚨' : 
                             ($alert['severity'] == 'Warning' ? '⚠️' : 'ℹ️'); 
                        ?>
                    </div>
                    <div class="alert-content">
                        <h4><?php echo htmlspecialchars($alert['title']); ?></h4>
                        <p><?php echo htmlspecialchars($alert['message']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- GPA Trend Chart -->
        <?php if (count($semester_labels) > 0): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <div class="card-icon">📈</div>
                    <h2>GPA Trend</h2>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="gpaChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- Current Units -->
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <div class="card-icon">📚</div>
                    <h2>Current Semester Units</h2>
                </div>
            </div>
            <?php if (count($current_units) > 0): ?>
                <table class="units-table">
                    <thead>
                        <tr>
                            <th>Unit Code</th>
                            <th>Unit Name</th>
                            <th>Credits</th>
                            <th>Score</th>
                            <th>Grade</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($current_units as $unit): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($unit['unit_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($unit['unit_name']); ?></td>
                                <td><?php echo $unit['credit_hours']; ?></td>
                                <td><?php echo $unit['final_score'] ? number_format($unit['final_score'], 1) . '%' : '-'; ?></td>
                                <td>
                                    <?php if ($unit['grade']): ?>
                                        <span class="grade-badge grade-<?php echo substr($unit['grade'], 0, 1); ?>">
                                            <?php echo htmlspecialchars($unit['grade']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--gray);">Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-transform: capitalize;"><?php echo htmlspecialchars($unit['status']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">No units enrolled this semester</div>
            <?php endif; ?>
        </div>

        <!-- Grade Predictions -->
        <?php if (count($predictions) > 0): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <div class="card-icon">🔮</div>
                    <h2>AI Grade Predictions</h2>
                </div>
            </div>
            <table class="units-table">
                <thead>
                    <tr>
                        <th>Unit</th>
                        <th>Predicted Grade</th>
                        <th>Predicted Score</th>
                        <th>Confidence</th>
                        <th>Risk Level</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($predictions as $pred): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($pred['unit_code']); ?></strong><br>
                                <small style="color: var(--gray);"><?php echo htmlspecialchars($pred['unit_name']); ?></small>
                            </td>
                            <td>
                                <span class="grade-badge grade-<?php echo substr($pred['predicted_grade'], 0, 1); ?>">
                                    <?php echo htmlspecialchars($pred['predicted_grade']); ?>
                                </span>
                            </td>
                            <td><?php echo number_format($pred['predicted_score'], 1); ?>%</td>
                            <td><?php echo number_format($pred['confidence_level'], 0); ?>%</td>
                            <td>
                                <span class="risk-badge risk-<?php echo strtolower($pred['risk_level']); ?>">
                                    <?php echo $pred['risk_level']; ?> Risk
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Study Recommendations -->
        <?php if (count($recommendations) > 0): ?>
        <div class="card">
            <div class="card-header">
                <div class="card-title">
                    <div class="card-icon">💡</div>
                    <h2>AI Study Recommendations</h2>
                </div>
            </div>
            <?php foreach ($recommendations as $rec): ?>
                <div class="alert-item info">
                    <div class="alert-icon">
                        <?php 
                        echo $rec['priority'] == 'High' ? '🔴' : 
                             ($rec['priority'] == 'Medium' ? '🟡' : '🟢'); 
                        ?>
                    </div>
                    <div class="alert-content">
                        <h4>
                            <?php echo htmlspecialchars($rec['recommendation_type']); ?>
                            <?php if ($rec['unit_code']): ?>
                                - <?php echo htmlspecialchars($rec['unit_code']); ?>
                            <?php endif; ?>
                        </h4>
                        <p><?php echo htmlspecialchars($rec['recommendation']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <script>
        <?php if (count($semester_labels) > 0): ?>
        // GPA Trend Chart
        const ctx = document.getElementById('gpaChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($semester_labels); ?>,
                datasets: [{
                    label: 'Semester GPA',
                    data: <?php echo json_encode($semester_gpas); ?>,
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 6,
                    pointBackgroundColor: '#6366f1',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointHoverRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 5,
                        ticks: {
                            stepSize: 0.5
                        },
                        grid: {
                            color: 'rgba(0, 0, 0, 0.05)'
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>
</html>