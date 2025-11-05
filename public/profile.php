<?php
// public/profile.php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

include('../config/config.php');

$user_id = $_SESSION['user_id'];
$message = "";
$error = "";

// Fetch user's basic info
$stmt = $conn->prepare("SELECT student_id, full_name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();

// Fetch or create profile
$stmt = $conn->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$profile_result = $stmt->get_result();

if ($profile_result->num_rows > 0) {
    $profile = $profile_result->fetch_assoc();
} else {
    // Create default profile
    $stmt = $conn->prepare("INSERT INTO student_profiles (user_id, student_id) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $user['student_id']);
    $stmt->execute();
    
    // Fetch the newly created profile
    $stmt = $conn->prepare("SELECT * FROM student_profiles WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $profile_result = $stmt->get_result();
    $profile = $profile_result->fetch_assoc();
}

// Fetch emergency contacts
$stmt = $conn->prepare("SELECT * FROM emergency_contacts WHERE user_id = ? ORDER BY is_primary DESC, id ASC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$contacts_result = $stmt->get_result();
$emergency_contacts = [];
while ($contact = $contacts_result->fetch_assoc()) {
    $emergency_contacts[] = $contact;
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $country = trim($_POST['country']);
    $dob = $_POST['date_of_birth'];
    $gender = $_POST['gender'];
    $biography = trim($_POST['biography']);
    $interests = trim($_POST['interests']);
    $hobbies = trim($_POST['hobbies']);
    $academic_goals = trim($_POST['academic_goals']);
    $career_aspirations = trim($_POST['career_aspirations']);
    $linkedin = trim($_POST['linkedin_url']);
    $github = trim($_POST['github_url']);
    $twitter = trim($_POST['twitter_url']);
    
    // Handle profile photo upload
    $profile_photo = $profile['profile_photo'];
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_photo']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            $new_filename = $user['student_id'] . '_' . time() . '.' . $filetype;
            $upload_path = 'uploads/profiles/' . $new_filename;
            
            // Create directory if it doesn't exist
            if (!file_exists('uploads/profiles/')) {
                mkdir('uploads/profiles/', 0777, true);
            }
            
            if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                // Delete old photo if not default
                if ($profile['profile_photo'] != 'default-avatar.png' && file_exists('uploads/profiles/' . $profile['profile_photo'])) {
                    unlink('uploads/profiles/' . $profile['profile_photo']);
                }
                $profile_photo = $new_filename;
            }
        } else {
            $error = "Invalid file type. Only JPG, JPEG, PNG, and GIF allowed.";
        }
    }
    
    if (empty($error)) {
        $stmt = $conn->prepare("UPDATE student_profiles SET 
            profile_photo = ?, phone = ?, address = ?, city = ?, country = ?,
            date_of_birth = ?, gender = ?, biography = ?, interests = ?, hobbies = ?,
            academic_goals = ?, career_aspirations = ?, linkedin_url = ?, github_url = ?, twitter_url = ?
            WHERE user_id = ?");
        
        $stmt->bind_param("sssssssssssssssi", 
            $profile_photo, $phone, $address, $city, $country,
            $dob, $gender, $biography, $interests, $hobbies,
            $academic_goals, $career_aspirations, $linkedin, $github, $twitter,
            $user_id
        );
        
        if ($stmt->execute()) {
            $message = "Profile updated successfully!";
            // Refresh profile data
            header("Refresh:0");
        } else {
            $error = "Error updating profile.";
        }
    }
}

// Handle emergency contact add/update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_emergency_contact'])) {
    $contact_name = trim($_POST['contact_name']);
    $relationship = trim($_POST['relationship']);
    $contact_phone = trim($_POST['contact_phone']);
    $alt_phone = trim($_POST['alternative_phone']);
    $contact_email = trim($_POST['contact_email']);
    $contact_address = trim($_POST['contact_address']);
    $is_primary = isset($_POST['is_primary']) ? 1 : 0;
    
    if (!empty($contact_name) && !empty($relationship) && !empty($contact_phone)) {
        // If setting as primary, unset other primary contacts
        if ($is_primary) {
            $stmt = $conn->prepare("UPDATE emergency_contacts SET is_primary = 0 WHERE user_id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
        }
        
        $stmt = $conn->prepare("INSERT INTO emergency_contacts 
            (user_id, contact_name, relationship, phone, alternative_phone, email, address, is_primary) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->bind_param("issssssi", 
            $user_id, $contact_name, $relationship, $contact_phone, 
            $alt_phone, $contact_email, $contact_address, $is_primary
        );
        
        if ($stmt->execute()) {
            $message = "Emergency contact added successfully!";
            header("Refresh:0");
        } else {
            $error = "Error adding emergency contact.";
        }
    } else {
        $error = "Please fill in required fields for emergency contact.";
    }
}

// Handle emergency contact delete
if (isset($_GET['delete_contact'])) {
    $contact_id = intval($_GET['delete_contact']);
    $stmt = $conn->prepare("DELETE FROM emergency_contacts WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $contact_id, $user_id);
    if ($stmt->execute()) {
        $message = "Emergency contact deleted.";
        header("Location: profile.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Student Portal</title>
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
            max-width: 1200px;
            margin: 0 auto;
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

        .nav-links {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .nav-links a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 5px;
            transition: background 0.3s;
        }

        .nav-links a:hover {
            background: #f0f0f0;
        }

        .logout-btn {
            background: #dc3545;
            color: white !important;
        }

        .logout-btn:hover {
            background: #c82333 !important;
        }

        .profile-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 20px;
        }

        .profile-sidebar {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            text-align: center;
            height: fit-content;
        }

        .profile-photo-container {
            position: relative;
            width: 200px;
            height: 200px;
            margin: 0 auto 20px;
        }

        .profile-photo {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid #667eea;
        }

        .photo-upload-btn {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: #667eea;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: none;
            cursor: pointer;
            font-size: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .photo-upload-btn:hover {
            background: #5568d3;
        }

        .student-info h2 {
            color: #333;
            margin-bottom: 10px;
            font-size: 22px;
        }

        .student-info p {
            color: #666;
            margin-bottom: 5px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .card h2 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 20px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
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
            transition: transform 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
        }

        .btn-danger {
            background: #dc3545;
            padding: 6px 12px;
            font-size: 14px;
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

        .emergency-contact-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: start;
        }

        .contact-info h4 {
            color: #333;
            margin-bottom: 5px;
        }

        .contact-info p {
            color: #666;
            font-size: 14px;
            margin-bottom: 3px;
        }

        .primary-badge {
            background: #28a745;
            color: white;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 12px;
            font-weight: 600;
            margin-left: 10px;
        }

        #photoInput {
            display: none;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #eee;
        }

        .tab {
            padding: 12px 24px;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 16px;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .tab.active {
            color: #667eea;
            border-bottom-color: #667eea;
            font-weight: 600;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        @media (max-width: 768px) {
            .profile-container {
                grid-template-columns: 1fr;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>👤 My Profile</h1>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">Profile</a>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="profile-container">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <form method="POST" enctype="multipart/form-data" id="photoForm">
                    <div class="profile-photo-container">
                        <img src="<?php echo file_exists('uploads/profiles/' . $profile['profile_photo']) ? 'uploads/profiles/' . $profile['profile_photo'] : 'uploads/profiles/default-avatar.png'; ?>" 
                             alt="Profile Photo" 
                             class="profile-photo" 
                             id="profilePhotoPreview">
                        <button type="button" class="photo-upload-btn" onclick="document.getElementById('photoInput').click()">
                            📷
                        </button>
                        <input type="file" name="profile_photo" id="photoInput" accept="image/*" onchange="previewAndSubmit()">
                    </div>
                </form>

                <div class="student-info">
                    <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p><strong>Student ID:</strong> <?php echo htmlspecialchars($user['student_id']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                </div>
            </div>

            <!-- Main Content -->
            <div class="profile-main">
                <!-- Tabs -->
                <div class="tabs">
                    <button class="tab active" onclick="showTab('personal')">Personal Information</button>
                    <button class="tab" onclick="showTab('academic')">Academic & Career</button>
                    <button class="tab" onclick="showTab('emergency')">Emergency Contacts</button>
                </div>

                <!-- Personal Information Tab -->
                <div id="personal" class="tab-content active">
                    <div class="card">
                        <h2>📋 Personal Information</h2>
                        <form method="POST">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="phone">Phone Number</label>
                                    <input type="tel" name="phone" id="phone" value="<?php echo htmlspecialchars($profile['phone'] ?? ''); ?>" placeholder="+254 712 345 678">
                                </div>

                                <div class="form-group">
                                    <label for="date_of_birth">Date of Birth</label>
                                    <input type="date" name="date_of_birth" id="date_of_birth" value="<?php echo htmlspecialchars($profile['date_of_birth'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label for="gender">Gender</label>
                                    <select name="gender" id="gender">
                                        <option value="">Select...</option>
                                        <option value="Male" <?php echo ($profile['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo ($profile['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="Other" <?php echo ($profile['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                                        <option value="Prefer not to say" <?php echo ($profile['gender'] ?? '') == 'Prefer not to say' ? 'selected' : ''; ?>>Prefer not to say</option>
                                    </select>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="address">Address</label>
                                <textarea name="address" id="address" placeholder="Street address"><?php echo htmlspecialchars($profile['address'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="city">City</label>
                                    <input type="text" name="city" id="city" value="<?php echo htmlspecialchars($profile['city'] ?? ''); ?>" placeholder="Nairobi">
                                </div>

                                <div class="form-group">
                                    <label for="country">Country</label>
                                    <input type="text" name="country" id="country" value="<?php echo htmlspecialchars($profile['country'] ?? 'Kenya'); ?>" placeholder="Kenya">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="biography">Biography</label>
                                <textarea name="biography" id="biography" placeholder="Tell us about yourself..."><?php echo htmlspecialchars($profile['biography'] ?? ''); ?></textarea>
                            </div>

                            <button type="submit" name="update_profile" class="btn">Save Changes</button>
                        </form>
                    </div>
                </div>

                <!-- Academic & Career Tab -->
                <div id="academic" class="tab-content">
                    <div class="card">
                        <h2>🎓 Academic & Career Goals</h2>
                        <form method="POST">
                            <div class="form-group">
                                <label for="interests">Interests & Passions</label>
                                <textarea name="interests" id="interests" placeholder="What subjects or topics are you passionate about?"><?php echo htmlspecialchars($profile['interests'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="hobbies">Hobbies & Activities</label>
                                <textarea name="hobbies" id="hobbies" placeholder="What do you enjoy doing in your free time?"><?php echo htmlspecialchars($profile['hobbies'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="academic_goals">Academic Goals</label>
                                <textarea name="academic_goals" id="academic_goals" placeholder="What are your academic aspirations?"><?php echo htmlspecialchars($profile['academic_goals'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="career_aspirations">Career Aspirations</label>
                                <textarea name="career_aspirations" id="career_aspirations" placeholder="What career path are you pursuing?"><?php echo htmlspecialchars($profile['career_aspirations'] ?? ''); ?></textarea>
                            </div>

                            <h3 style="margin-top: 30px; margin-bottom: 15px; color: #667eea;">🔗 Social Links</h3>

                            <div class="form-group">
                                <label for="linkedin_url">LinkedIn Profile</label>
                                <input type="url" name="linkedin_url" id="linkedin_url" value="<?php echo htmlspecialchars($profile['linkedin_url'] ?? ''); ?>" placeholder="https://linkedin.com/in/yourprofile">
                            </div>

                            <div class="form-group">
                                <label for="github_url">GitHub Profile</label>
                                <input type="url" name="github_url" id="github_url" value="<?php echo htmlspecialchars($profile['github_url'] ?? ''); ?>" placeholder="https://github.com/yourusername">
                            </div>

                            <div class="form-group">
                                <label for="twitter_url">Twitter/X Profile</label>
                                <input type="url" name="twitter_url" id="twitter_url" value="<?php echo htmlspecialchars($profile['twitter_url'] ?? ''); ?>" placeholder="https://twitter.com/yourusername">
                            </div>

                            <button type="submit" name="update_profile" class="btn">Save Changes</button>
                        </form>
                    </div>
                </div>

                <!-- Emergency Contacts Tab -->
                <div id="emergency" class="tab-content">
                    <div class="card">
                        <h2>🚨 Emergency Contacts</h2>

                        <!-- Existing Contacts -->
                        <?php if (count($emergency_contacts) > 0): ?>
                            <?php foreach ($emergency_contacts as $contact): ?>
                                <div class="emergency-contact-item">
                                    <div class="contact-info">
                                        <h4>
                                            <?php echo htmlspecialchars($contact['contact_name']); ?>
                                            <?php if ($contact['is_primary']): ?>
                                                <span class="primary-badge">PRIMARY</span>
                                            <?php endif; ?>
                                        </h4>
                                        <p><strong>Relationship:</strong> <?php echo htmlspecialchars($contact['relationship']); ?></p>
                                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($contact['phone']); ?></p>
                                        <?php if ($contact['alternative_phone']): ?>
                                            <p><strong>Alt Phone:</strong> <?php echo htmlspecialchars($contact['alternative_phone']); ?></p>
                                        <?php endif; ?>
                                        <?php if ($contact['email']): ?>
                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($contact['email']); ?></p>
                                        <?php endif; ?>
                                        <?php if ($contact['address']): ?>
                                            <p><strong>Address:</strong> <?php echo htmlspecialchars($contact['address']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <a href="?delete_contact=<?php echo $contact['id']; ?>" 
                                       class="btn btn-danger" 
                                       onclick="return confirm('Delete this contact?')">Delete</a>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="text-align: center; color: #666; padding: 20px;">No emergency contacts added yet.</p>
                        <?php endif; ?>

                        <!-- Add New Contact Form -->
                        <h3 style="margin-top: 30px; margin-bottom: 15px; color: #667eea;">Add New Emergency Contact</h3>
                        <form method="POST">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="contact_name">Full Name *</label>
                                    <input type="text" name="contact_name" id="contact_name" required>
                                </div>

                                <div class="form-group">
                                    <label for="relationship">Relationship *</label>
                                    <input type="text" name="relationship" id="relationship" placeholder="Mother, Father, Guardian, etc." required>
                                </div>

                                <div class="form-group">
                                    <label for="contact_phone">Phone Number *</label>
                                    <input type="tel" name="contact_phone" id="contact_phone" required>
                                </div>

                                <div class="form-group">
                                    <label for="alternative_phone">Alternative Phone</label>
                                    <input type="tel" name="alternative_phone" id="alternative_phone">
                                </div>

                                <div class="form-group">
                                    <label for="contact_email">Email</label>
                                    <input type="email" name="contact_email" id="contact_email">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="contact_address">Address</label>
                                <textarea name="contact_address" id="contact_address"></textarea>
                            </div>

                            <div class="form-group">
                                <label style="display: flex; align-items: center; gap: 10px;">
                                    <input type="checkbox" name="is_primary" value="1">
                                    Set as primary emergency contact
                                </label>
                            </div>

                            <button type="submit" name="add_emergency_contact" class="btn">Add Emergency Contact</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(btn => {
                btn.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }

        // Profile photo preview and auto-submit
        function previewAndSubmit() {
            const input = document.getElementById('photoInput');
            const preview = document.getElementById('profilePhotoPreview');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                };
                
                reader.readAsDataURL(input.files[0]);
                
                // Auto-submit the form
                setTimeout(() => {
                    document.getElementById('photoForm').submit();
                }, 500);
            }
        }
    </script>
</body>
</html>