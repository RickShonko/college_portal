<?php
/**
 * Chatbot API Endpoint
 * Receives messages from the frontend and returns chatbot responses
 * Calls Python script to get predictions from the trained model
 */

session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

// Get the message from POST request
$data = json_decode(file_get_contents('php://input'), true);
$message = isset($data['message']) ? trim($data['message']) : '';

if (empty($message)) {
    echo json_encode(['error' => 'No message provided']);
    exit();
}

// Sanitize the message
$message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');

// Path to Python script (adjust this to your actual path)
// For XAMPP on Windows, use 'py' launcher
// For Linux/Mac: python3
$pythonPath = 'py'; // Changed from 'python' to 'py' for Windows
$scriptPath = __DIR__ . '/../chatbot/chatbot_predict.py'; // Adjust path as needed

// Escape message for command line
$escapedMessage = escapeshellarg($message);

// Build command
$command = "$pythonPath \"$scriptPath\" $escapedMessage 2>&1";

// Execute Python script
$output = shell_exec($command);

// Parse JSON response from Python
$pythonResponse = json_decode($output, true);

if ($pythonResponse === null) {
    // If Python script failed, return error with debug info
    echo json_encode([
        'error' => 'Failed to get response from chatbot',
        'debug_output' => $output,
        'debug_command' => $command,
        'debug_script_exists' => file_exists($scriptPath) ? 'yes' : 'no'
    ]);
    exit();
}

// Check if there was an error from Python
if (isset($pythonResponse['error'])) {
    echo json_encode([
        'error' => $pythonResponse['error']
    ]);
    exit();
}

// Get user information for personalized responses
include('../config/config.php');

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT full_name, student_id FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Store chat message in database (optional - for history)
try {
    $stmt = $conn->prepare("INSERT INTO chat_messages (user_id, message, response) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $user_id, $message, $pythonResponse['response']);
    $stmt->execute();
} catch (Exception $e) {
    // Continue even if logging fails
}

// Personalize response if needed
$response = $pythonResponse['response'];

// You can add logic here to fetch dynamic data from database
// For example, if user asks about their units, fetch from database
if (strpos(strtolower($message), 'my units') !== false || 
    strpos(strtolower($message), 'my courses') !== false) {
    
    // Fetch student's units
    $stmt = $conn->prepare("
        SELECT u.unit_code, u.unit_name, u.credit_hours 
        FROM student_units su
        INNER JOIN units u ON su.unit_id = u.id
        WHERE su.student_id = ?
    ");
    $stmt->bind_param("s", $user['student_id']);
    $stmt->execute();
    $units_result = $stmt->get_result();
    
    if ($units_result->num_rows > 0) {
        $units_list = [];
        while ($unit = $units_result->fetch_assoc()) {
            $units_list[] = $unit['unit_code'] . " - " . $unit['unit_name'] . " (" . $unit['credit_hours'] . " credits)";
        }
        
        $response .= "\n\nYour enrolled units:\n" . implode("\n", $units_list);
    }
}

// Return response
echo json_encode([
    'response' => $response,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>