<?php
// public/dashboard.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Include database connection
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
$email = $user_data['email'];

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

// Check if student details exist (admin has entered data)
$stmt = $conn->prepare("SELECT * FROM student_details WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$details_result = $stmt->get_result();

$has_details = false;
$student_details = null;

if ($details_result->num_rows > 0) {
    $has_details = true;
    $student_details = $details_result->fetch_assoc();
    
    // Fetch enrolled units
    $stmt = $conn->prepare("
        SELECT u.unit_code, u.unit_name, u.credit_hours, u.semester, su.status, su.grade
        FROM student_units su
        INNER JOIN units u ON su.unit_id = u.id
        WHERE su.student_id = ? AND su.academic_year = ?
        ORDER BY u.semester, u.unit_code
    ");
    $stmt->bind_param("ss", $student_id, $student_details['academic_year']);
    $stmt->execute();
    $units_result = $stmt->get_result();
    
    // Calculate total credits
    $total_credits = 0;
    $enrolled_units = [];
    while ($unit = $units_result->fetch_assoc()) {
        $enrolled_units[] = $unit;
        $total_credits += $unit['credit_hours'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | Student Portal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --dark: #1f2937;
            --light: #f9fafb;
            --gray: #6b7280;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: white;
            padding: 20px 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #333;
            font-size: 24px;
        }

        .header .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .card h2 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 20px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #555;
        }

        .info-value {
            color: #333;
        }

        .units-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .units-table th,
        .units-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        .units-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #555;
        }

        .units-table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-enrolled {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .alert {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }

        .alert h3 {
            margin-bottom: 10px;
        }

        /* Chatbot Styles */
        .chatbot-button {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s;
            z-index: 999;
        }

        .chatbot-button:hover {
            transform: scale(1.1);
        }

        .chatbot-button svg {
            width: 30px;
            height: 30px;
            fill: white;
        }

        .chatbot-widget {
            position: fixed;
            bottom: 100px;
            right: 30px;
            width: 380px;
            height: 550px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
            display: none;
            flex-direction: column;
            z-index: 1000;
            overflow: hidden;
        }

        .chatbot-widget.active {
            display: flex;
        }

        .chatbot-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chatbot-header h3 {
            font-size: 18px;
        }

        .close-chat {
            background: none;
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            padding: 0;
            width: 30px;
            height: 30px;
        }

        .chat-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background: #f8f9fa;
        }

        .message {
            margin-bottom: 15px;
            display: flex;
            gap: 10px;
        }

        .message.bot {
            justify-content: flex-start;
        }

        .message.user {
            justify-content: flex-end;
        }

        .message-content {
            max-width: 70%;
            padding: 12px 16px;
            border-radius: 15px;
            line-height: 1.4;
        }

        .message.bot .message-content {
            background: white;
            color: #333;
            border-bottom-left-radius: 5px;
        }

        .message.user .message-content {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom-right-radius: 5px;
        }

        .chat-input-area {
            padding: 15px;
            background: white;
            border-top: 1px solid #eee;
            display: flex;
            gap: 10px;
        }

        .chat-input {
            flex: 1;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 25px;
            outline: none;
            font-size: 14px;
        }

        .chat-input:focus {
            border-color: #667eea;
        }

        .send-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            transition: transform 0.2s;
        }

        .send-btn:hover {
            transform: scale(1.05);
        }

        .typing-indicator {
            display: none;
            padding: 12px 16px;
            background: white;
            border-radius: 15px;
            border-bottom-left-radius: 5px;
            max-width: 70px;
        }

        .typing-indicator.active {
            display: block;
        }

        .typing-indicator span {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #667eea;
            border-radius: 50%;
            margin: 0 2px;
            animation: typing 1.4s infinite;
        }

        .typing-indicator span:nth-child(2) {
            animation-delay: 0.2s;
        }

        .typing-indicator span:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes typing {
            0%, 60%, 100% {
                transform: translateY(0);
            }
            30% {
                transform: translateY(-10px);
            }
        }

        @media (max-width: 768px) {
            .chatbot-widget {
                width: calc(100vw - 20px);
                right: 10px;
                bottom: 90px;
                height: 500px;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include('../includes/sidebar.php'); ?>
    
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>📚 Student Portal Dashboard</h1>
            <div class="user-info">
                <span>Welcome, <strong><?php echo htmlspecialchars($user_name); ?></strong></span>
            </div>
        </div>

        <?php if (!$has_details): ?>
            <!-- Alert if no details found -->
            <div class="alert">
                <h3>⚠️ Account Setup Required</h3>
                <p>Your academic details have not been entered into the system yet.</p>
                <p>Please contact the administration office to complete your registration.</p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
                <p><strong>Student ID:</strong> <?php echo htmlspecialchars($student_id); ?></p>
            </div>
        <?php else: ?>
            <!-- Dashboard Content -->
            <div class="dashboard-grid">
                <!-- Personal Information Card -->
                <div class="card">
                    <h2>👤 Personal Information</h2>
                    <div class="info-row">
                        <span class="info-label">Full Name:</span>
                        <span class="info-value"><?php echo htmlspecialchars($user_name); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Student ID:</span>
                        <span class="info-value"><?php echo htmlspecialchars($student_id); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($email); ?></span>
                    </div>
                </div>

                <!-- Academic Information Card -->
                <div class="card">
                    <h2>🎓 Academic Information</h2>
                    <div class="info-row">
                        <span class="info-label">Course:</span>
                        <span class="info-value"><?php echo htmlspecialchars($student_details['course']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Year of Study:</span>
                        <span class="info-value">Year <?php echo $student_details['year_of_study']; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Current Semester:</span>
                        <span class="info-value">Semester <?php echo $student_details['semester']; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Academic Year:</span>
                        <span class="info-value"><?php echo htmlspecialchars($student_details['academic_year']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Status:</span>
                        <span class="info-value" style="text-transform: capitalize;">
                            <?php echo htmlspecialchars($student_details['status']); ?>
                        </span>
                    </div>
                </div>

                <!-- Credits Summary Card -->
                <div class="card">
                    <h2>📊 Credits Summary</h2>
                    <div class="info-row">
                        <span class="info-label">Total Enrolled Units:</span>
                        <span class="info-value"><?php echo count($enrolled_units); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Total Credit Hours:</span>
                        <span class="info-value"><?php echo $total_credits; ?></span>
                    </div>
                </div>
            </div>

            <!-- Enrolled Units Card -->
            <div class="card">
                <h2>📚 Enrolled Units</h2>
                <?php if (count($enrolled_units) > 0): ?>
                    <table class="units-table">
                        <thead>
                            <tr>
                                <th>Unit Code</th>
                                <th>Unit Name</th>
                                <th>Credits</th>
                                <th>Semester</th>
                                <th>Status</th>
                                <th>Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($enrolled_units as $unit): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($unit['unit_code']); ?></td>
                                    <td><?php echo htmlspecialchars($unit['unit_name']); ?></td>
                                    <td><?php echo $unit['credit_hours']; ?></td>
                                    <td>Sem <?php echo $unit['semester']; ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $unit['status']; ?>">
                                            <?php echo ucfirst($unit['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $unit['grade'] ? htmlspecialchars($unit['grade']) : '-'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="text-align: center; color: #666; padding: 20px;">No units enrolled yet.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Chatbot Button -->
    <button class="chatbot-button" id="chatbotBtn">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
            <path d="M12 2C6.48 2 2 6.48 2 12c0 1.54.36 3 .97 4.29L2 22l5.71-.97C9 21.64 10.46 22 12 22c5.52 0 10-4.48 10-10S17.52 2 12 2zm0 18c-1.38 0-2.68-.31-3.84-.86l-.28-.14-2.85.48.48-2.85-.14-.28C4.31 14.68 4 13.38 4 12c0-4.41 3.59-8 8-8s8 3.59 8 8-3.59 8-8 8z"/>
            <circle cx="9" cy="12" r="1.5"/>
            <circle cx="15" cy="12" r="1.5"/>
        </svg>
    </button>

    <!-- Chatbot Widget -->
    <div class="chatbot-widget" id="chatbotWidget">
        <div class="chatbot-header">
            <h3>💬 Student Assistant</h3>
            <button class="close-chat" id="closeChat">&times;</button>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div class="message bot">
                <div class="message-content">
                    Hello! I'm your student assistant. How can I help you today?
                </div>
            </div>
        </div>
        <div class="chat-input-area">
            <input type="text" class="chat-input" id="chatInput" placeholder="Type your message...">
            <button class="send-btn" id="sendBtn">Send</button>
        </div>
    </div>

    <script>
        // Chatbot functionality
        const chatbotBtn = document.getElementById('chatbotBtn');
        const chatbotWidget = document.getElementById('chatbotWidget');
        const closeChat = document.getElementById('closeChat');
        const chatMessages = document.getElementById('chatMessages');
        const chatInput = document.getElementById('chatInput');
        const sendBtn = document.getElementById('sendBtn');

        // Toggle chatbot
        chatbotBtn.addEventListener('click', () => {
            chatbotWidget.classList.add('active');
            chatInput.focus();
        });

        closeChat.addEventListener('click', () => {
            chatbotWidget.classList.remove('active');
        });

        // Send message function
        function sendMessage() {
            const message = chatInput.value.trim();
            if (message === '') return;

            // Add user message
            addMessage(message, 'user');
            chatInput.value = '';

            // Show typing indicator
            showTypingIndicator();

            // Send to API
            fetch('chatbot_api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ message: message })
            })
            .then(response => response.json())
            .then(data => {
                hideTypingIndicator();
                if (data.error) {
                    addMessage('Sorry, I encountered an error: ' + data.error, 'bot');
                } else {
                    addMessage(data.response, 'bot');
                }
            })
            .catch(error => {
                hideTypingIndicator();
                addMessage('Sorry, I could not connect to the server.', 'bot');
                console.error('Error:', error);
            });
        }

        // Add message to chat
        function addMessage(text, sender) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${sender}`;
            
            const contentDiv = document.createElement('div');
            contentDiv.className = 'message-content';
            contentDiv.textContent = text;
            
            messageDiv.appendChild(contentDiv);
            chatMessages.appendChild(messageDiv);
            
            // Scroll to bottom
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Typing indicator
        function showTypingIndicator() {
            const typingDiv = document.createElement('div');
            typingDiv.className = 'message bot';
            typingDiv.id = 'typingIndicator';
            
            const indicator = document.createElement('div');
            indicator.className = 'typing-indicator active';
            indicator.innerHTML = '<span></span><span></span><span></span>';
            
            typingDiv.appendChild(indicator);
            chatMessages.appendChild(typingDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function hideTypingIndicator() {
            const indicator = document.getElementById('typingIndicator');
            if (indicator) {
                indicator.remove();
            }
        }

        // Event listeners
        sendBtn.addEventListener('click', sendMessage);
        chatInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                sendMessage();
            }
        });
    </script>
</body>
</html>