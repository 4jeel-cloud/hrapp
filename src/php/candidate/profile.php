<?php
require_once '../config.php';

// Check if user is logged in and is not an admin
checkCandidatePrivileges();

// Initialize variables
$profile = null;
$edit_mode = false;
$success_message = '';
$error_message = '';

// Check if the user wants to edit their profile
if (isset($_GET['edit']) && $_GET['edit'] == 'true') {
    $edit_mode = true;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        // Add missing columns if they don't exist
        $alter_queries = [
            "ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS age INT DEFAULT NULL",
            "ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS ug_cgpa DECIMAL(3,2) DEFAULT NULL",
            "ALTER TABLE user_profiles ADD COLUMN IF NOT EXISTS tenth_cgpa DECIMAL(3,2) DEFAULT NULL"
        ];
        
        foreach ($alter_queries as $query) {
            try {
                $conn->exec($query);
            } catch (PDOException $e) {
                // Log the error but continue
                error_log("Error adding column: " . $e->getMessage());
            }
        }
        
        // Get form data
        $full_name = sanitizeInput($_POST['full_name']);
        $age = (int)$_POST['age'];
        $qualification = sanitizeInput($_POST['qualification']);
        $ug_cgpa = (float)$_POST['ug_cgpa'];
        $tenth_cgpa = (float)$_POST['tenth_cgpa'];
        $location = sanitizeInput($_POST['location']);
        $phone = sanitizeInput($_POST['phone']);
        
        // Handle resume upload if provided
        $resume_path = null;
        if (isset($_FILES['resume']) && $_FILES['resume']['error'] == 0) {
            $upload_dir = "../../uploads/resumes/";
            
            // Create directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_name = $_SESSION['user_id'] . '_' . time() . '_' . basename($_FILES['resume']['name']);
            $target_file = $upload_dir . $file_name;
            
            // Only allow PDF files
            $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
            if ($file_type != "pdf") {
                throw new Exception("Only PDF files are allowed for resumes.");
            }
            
            // Upload the file
            if (move_uploaded_file($_FILES['resume']['tmp_name'], $target_file)) {
                $resume_path = $file_name;
            } else {
                throw new Exception("Failed to upload resume.");
            }
        }
        
        // Check if user already has a profile
        $stmt = $conn->prepare("SELECT * FROM user_profiles WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        $existing_profile = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing_profile) {
            // Update existing profile
            $query = "UPDATE user_profiles SET 
                      address = :location,
                      phone = :phone,
                      education = :qualification,
                      age = :age,
                      ug_cgpa = :ug_cgpa,
                      tenth_cgpa = :tenth_cgpa,
                      updated_at = NOW()";
            
            // Only update resume if a new one was uploaded
            if ($resume_path) {
                $query .= ", resume_path = :resume_path";
            }
            
            $query .= " WHERE user_id = :user_id";
            
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':location', $location);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':qualification', $qualification);
            $stmt->bindParam(':age', $age);
            $stmt->bindParam(':ug_cgpa', $ug_cgpa);
            $stmt->bindParam(':tenth_cgpa', $tenth_cgpa);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            
            if ($resume_path) {
                $stmt->bindParam(':resume_path', $resume_path);
            }
            
            // Also update the user's fullname
            $stmt2 = $conn->prepare("UPDATE users SET fullname = :fullname WHERE id = :user_id");
            $stmt2->bindParam(':fullname', $full_name);
            $stmt2->bindParam(':user_id', $_SESSION['user_id']);
            $stmt2->execute();
            
        } else {
            // Create new profile
            if (!$resume_path) {
                throw new Exception("Resume is required for initial profile creation.");
            }
            
            $stmt = $conn->prepare("INSERT INTO user_profiles 
                                  (user_id, address, phone, education, resume_path, age, ug_cgpa, tenth_cgpa) 
                                  VALUES 
                                  (:user_id, :location, :phone, :qualification, :resume_path, :age, :ug_cgpa, :tenth_cgpa)");
            
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':location', $location);
            $stmt->bindParam(':phone', $phone);
            $stmt->bindParam(':qualification', $qualification);
            $stmt->bindParam(':resume_path', $resume_path);
            $stmt->bindParam(':age', $age);
            $stmt->bindParam(':ug_cgpa', $ug_cgpa);
            $stmt->bindParam(':tenth_cgpa', $tenth_cgpa);
            
            // Also update the user's fullname
            $stmt2 = $conn->prepare("UPDATE users SET fullname = :fullname WHERE id = :user_id");
            $stmt2->bindParam(':fullname', $full_name);
            $stmt2->bindParam(':user_id', $_SESSION['user_id']);
            $stmt2->execute();
        }
        
        if ($stmt->execute()) {
            $success_message = "Profile updated successfully!";
            $edit_mode = false;
        } else {
            $error_message = "Failed to update profile.";
        }
        
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

// Get user data
try {
    // Get basic user info
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = :user_id");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get profile data if exists
    $stmt = $conn->prepare("SELECT * FROM user_profiles WHERE user_id = :user_id");
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $error_message = "Database error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - HR Management System</title>
    <link rel="stylesheet" href="../../css/candidate-style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css?family=Manrope:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Additional styles for profile page */
        .profile-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.8rem;
            margin-bottom: 2rem;
        }
        
        .profile-form .form-group {
            margin-bottom: 1.5rem;
            position: relative;
        }
        
        .profile-form label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--textDim);
            font-size: 0.85rem;
        }
        
        .profile-form input, 
        .profile-form textarea,
        .profile-form select {
            width: 100%;
            background-color: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 0.8rem 1rem;
            border-radius: 8px;
            color: var(--text);
            font-family: 'Manrope', sans-serif;
            font-size: 0.9rem;
            box-sizing: border-box;
        }
        
        .profile-form input:focus,
        .profile-form textarea:focus,
        .profile-form select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(46, 213, 115, 0.1);
        }
        
        .profile-form textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
            margin-bottom: 2rem;
        }
        
        .form-actions {
            grid-column: 1 / -1;
            display: flex;
            justify-content: flex-end;
            gap: 1.5rem;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            clear: both;
        }
        
        button.btn {
            min-width: 120px;
            height: auto;
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            background-color: var(--primaryBg);
            color: var(--primaryFg);
            border: none;
            font-family: 'Manrope', sans-serif;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            box-shadow: 0px -2px 8px 0px var(--primaryHi) inset;
            transition: all 0.2s;
            position: relative;
            transform: none;
            display: inline-block;
            text-align: center;
            clip-path: none;
        }
        
        button.btn:hover {
            transform: translateY(2px);
        }
        
        .btn-secondary {
            min-width: 120px;
            background-color: transparent;
            border: 1px solid var(--primaryFg);
            color: var(--primaryFg);
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-family: 'Manrope', sans-serif;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s;
            display: inline-block;
            text-align: center;
        }
        
        .btn-secondary:hover {
            background-color: rgba(46, 213, 115, 0.1);
        }
        
        /* Other existing styles */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        
        .alert-success {
            background-color: rgba(46, 213, 115, 0.1);
            border: 1px solid rgba(46, 213, 115, 0.3);
            color: var(--primary);
        }
        
        .alert-error {
            background-color: rgba(255, 71, 87, 0.1);
            border: 1px solid rgba(255, 71, 87, 0.3);
            color: #ff4757;
        }
        
        .profile-view {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
        }
        
        .profile-sidebar {
            background-color: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
            height: fit-content;
        }
        
        .profile-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2.5rem;
            color: var(--primary);
        }
        
        .profile-name {
            text-align: center;
            font-size: 1.4rem;
            margin-bottom: 0.5rem;
        }
        
        .profile-email {
            text-align: center;
            color: var(--textDim);
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }
        
        .profile-actions {
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }
        
        .profile-actions a {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem;
            border-radius: 8px;
            color: var(--text);
            text-decoration: none;
            transition: all 0.2s;
            font-size: 0.9rem;
        }
        
        .profile-actions a:hover {
            background-color: rgba(255, 255, 255, 0.05);
        }
        
        .profile-actions a i {
            width: 20px;
            text-align: center;
            color: var(--primary);
        }
        
        .profile-main {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .profile-section {
            background-color: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        
        .profile-section-title {
            color: var(--primary);
            font-size: 1.1rem;
            margin-bottom: 1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .profile-section-title i {
            width: 20px;
            text-align: center;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .info-item {
            margin-bottom: 0.8rem;
        }
        
        .info-label {
            color: var(--textDim);
            font-size: 0.8rem;
            margin-bottom: 0.3rem;
        }
        
        .info-value {
            font-size: 0.95rem;
        }
        
        .info-text {
            font-size: 0.95rem;
            line-height: 1.5;
        }
        
        .file-preview {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.8rem;
            background-color: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            margin-top: 0.5rem;
        }
        
        .file-preview i {
            color: #ff4757;
            font-size: 1.2rem;
        }
        
        .file-preview .file-name {
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-size: 0.85rem;
        }
        
        .file-preview a {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.85rem;
        }
        
        .resume-upload {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .resume-upload input[type="file"] {
            display: none;
        }
        
        .upload-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1rem;
            background-color: rgba(255, 255, 255, 0.05);
            border: 1px dashed rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            color: var(--text);
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.9rem;
        }
        
        .upload-btn:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-color: var(--primary);
        }
        
        .upload-btn i {
            color: var(--primary);
        }
        
        .file-name-display {
            font-size: 0.85rem;
            color: var(--textDim);
            margin-top: 0.5rem;
        }
        
        .form-select {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2360E3A3' viewBox='0 0 16 16'%3E%3Cpath d='M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 16px 12px;
            padding-right: 2.5rem;
        }
        
        .form-select option {
            background-color: #121212;
            color: var(--text);
        }
        
        /* Added responsive styles for smaller screens */
        @media screen and (max-width: 768px) {
            .profile-form {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .profile-view {
                grid-template-columns: 1fr;
            }
            
            .dashboard-content {
                padding: 1.5rem;
            }
            
            .form-actions {
                flex-direction: column;
                gap: 0.8rem;
            }
            
            .btn, .btn-secondary {
                width: 100%;
                text-align: center;
            }
        }
    </style>
    
    <?php
    // Include navbar styles
    define('INCLUDED', true);
    include_once('../includes/navbar_styles.php');
    ?>
</head>
<body>
    <?php
    // Include navbar
    include_once('../includes/navbar.php');
    ?>

    <!-- Grid background -->
    <div class="grid">
        <svg class="grid-svg" xmlns="http://www.w3.org/2000/svg" width="982" height="786" viewBox="0 0 982 786" fill="none">
            <path fill-rule="evenodd" clip-rule="evenodd" d="M490 401V537H348.5V401H490ZM490 785.5V676H348.5V785.5H347.5V676H206V785.5H205V676H63.5V785.5H62.5V676H0V675H62.5V538H0V537H62.5V401H0V400H62.5V258H0V257H62.5V116H0V115H62.5V0H63.5V115L205 115V0H206V115L347.5 115V0H348.5V115H490V0H491V115L627.5 115V0H628.5V115H765V0H766V115L902.5 115V0H903.5V115H982V116H903.5V257H982V258H903.5V400H982V401H903.5V537H982V538H903.5V675H982V676H903.5V785.5H902.5V676H766V785.5H765V676H628.5V785.5H627.5V676H491V785.5H490ZM902.5 675V538H766V675H902.5ZM902.5 537V401H766V537H902.5ZM902.5 400V258H766V400H902.5ZM902.5 257V116L766 116V257H902.5ZM627.5 675H491V538H627.5V675ZM765 675H628.5V538H765V675ZM348.5 675H490V538H348.5V675ZM347.5 538V675H206V538H347.5ZM205 538V675H63.5V538H205ZM765 537V401H628.5V537H765ZM765 400V258H628.5V400H765ZM765 257V116H628.5V257H765ZM347.5 401V537H206V401H347.5ZM205 401V537H63.5V401H205ZM627.5 401V537H491V401H627.5ZM627.5 116L491 116V257H627.5V116ZM627.5 258H491V400H627.5V258ZM63.5 257V116L205 116V257H63.5ZM63.5 400V258H205V400H63.5ZM206 116V257H347.5V116L206 116ZM348.5 116V257H490V116H348.5ZM206 400V258H347.5V400H206ZM348.5 258V400H490V258H348.5Z" fill="url(#paint0_radial_1_8)" />
            <defs>
                <radialGradient id="paint0_radial_1_8" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(491 392.75) rotate(90) scale(513.25 679.989)">
                    <stop stop-color="white" stop-opacity="0.2" />
                    <stop offset="1" stop-color="#000" stop-opacity="0" />
                </radialGradient>
            </defs>
        </svg>
        <div class="blur"></div>
    </div>

    <!-- Decorative elements -->
    <svg class="top-right" width="219" height="147" viewBox="0 0 219 147" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect opacity="0.18" x="10.4252" y="75.8326" width="7.50168" height="7.50168" transform="rotate(110.283 10.4252 75.8326)" fill="#686868" stroke="white" stroke-width="1.22683" />
        <rect opacity="0.18" x="180.869" y="138.825" width="7.50168" height="7.50168" transform="rotate(110.283 180.869 138.825)" fill="#686868" stroke="white" stroke-width="1.22683" />
        <rect x="69.4713" y="-91.84" width="180.485" height="180.485" transform="rotate(20.2832 69.4713 -91.84)" stroke="white" stroke-opacity="0.1" stroke-width="1.22683" />
    </svg>

    <svg class="bottom-left" width="232" height="191" viewBox="0 0 232 191" fill="none" xmlns="http://www.w3.org/2000/svg">
        <circle cx="50.5685" cy="172.432" r="112.068" stroke="white" stroke-opacity="0.09" />
        <g opacity="0.1">
            <path d="M26.4932 5.20547L228.856 172.432" stroke="#D9D9D9" />
            <rect x="22.4384" y="0.5" width="6.15753" height="6.15753" fill="#686868" stroke="white" />
            <rect x="224.801" y="169.027" width="6.15753" height="6.15753" fill="#686868" stroke="white" />
            <circle cx="121.819" cy="83.613" r="1.7774" fill="#323232" stroke="white" />
        </g>
    </svg>

    <!-- Dashboard content section -->
    <section class="dashboard-content">
        <h1>Your Profile</h1>
        
        <?php if ($success_message): ?>
        <div class="alert alert-success">
            <?php echo $success_message; ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
        <div class="alert alert-error">
            <?php echo $error_message; ?>
        </div>
        <?php endif; ?>
        
        <?php if (!$profile || $edit_mode): ?>
            <!-- Profile Form (Create/Edit Mode) -->
            <div class="card">
                <h2 class="card-title"><?php echo $profile ? 'Edit Profile' : 'Create Profile'; ?></h2>
                
                <form method="POST" action="profile.php" enctype="multipart/form-data" class="profile-form">
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" value="<?php echo $user['fullname'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="age">Age</label>
                        <input type="text" id="age" name="age" pattern="[0-9]*" inputmode="numeric" min="18" max="100" value="<?php echo $profile['age'] ?? '25'; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="qualification">Qualification</label>
                        <select id="qualification" name="qualification" required class="form-select">
                            <option value="" disabled <?php echo (!$profile || !$profile['education']) ? 'selected' : ''; ?>>Select your highest qualification</option>
                            <option value="10th" <?php echo ($profile && $profile['education'] == '10th') ? 'selected' : ''; ?>>10th (Secondary Education)</option>
                            <option value="12th" <?php echo ($profile && $profile['education'] == '12th') ? 'selected' : ''; ?>>12th (Higher Secondary)</option>
                            <option value="Diploma" <?php echo ($profile && $profile['education'] == 'Diploma') ? 'selected' : ''; ?>>Diploma</option>
                            <option value="Bachelor's Degree" <?php echo ($profile && $profile['education'] == "Bachelor's Degree") ? 'selected' : ''; ?>>Bachelor's Degree (UG)</option>
                            <option value="Master's Degree" <?php echo ($profile && $profile['education'] == "Master's Degree") ? 'selected' : ''; ?>>Master's Degree (PG)</option>
                            <option value="PhD" <?php echo ($profile && $profile['education'] == 'PhD') ? 'selected' : ''; ?>>PhD/Doctorate</option>
                            <option value="Other" <?php echo ($profile && $profile['education'] && !in_array($profile['education'], ['10th', '12th', 'Diploma', "Bachelor's Degree", "Master's Degree", 'PhD'])) ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="ug_cgpa">UG CGPA</label>
                        <input type="text" id="ug_cgpa" name="ug_cgpa" pattern="[0-9]*\.?[0-9]*" inputmode="decimal" min="0" max="10" step="0.01" value="<?php echo $profile['ug_cgpa'] ?? '0'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="tenth_cgpa">10th CGPA</label>
                        <input type="text" id="tenth_cgpa" name="tenth_cgpa" pattern="[0-9]*\.?[0-9]*" inputmode="decimal" min="0" max="10" step="0.01" value="<?php echo $profile['tenth_cgpa'] ?? '0'; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="location">Location</label>
                        <input type="text" id="location" name="location" value="<?php echo $profile['address'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input type="text" id="phone" name="phone" value="<?php echo $profile['phone'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group full-width">
                        <label for="resume">Resume (PDF only)</label>
                        <div class="resume-upload">
                            <label for="resume" class="upload-btn">
                                <i class="fas fa-upload"></i>
                                <span>Upload Resume</span>
                            </label>
                            <input type="file" id="resume" name="resume" accept=".pdf">
                            <div class="file-name-display" id="file-name-display">
                                <?php echo $profile && $profile['resume_path'] ? 'Current: ' . basename($profile['resume_path']) : 'No file chosen'; ?>
                            </div>
                        </div>
                        <?php if (!$profile): ?>
                        <div class="info-text" style="color: var(--textDim); font-size: 0.8rem; margin-top: 0.5rem;">
                            Resume is required for initial profile creation.
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-actions">
                        <?php if ($profile): ?>
                        <a href="profile.php" class="btn-secondary">Cancel</a>
                        <?php else: ?>
                        <a href="dashboard.php" class="btn-secondary">Cancel</a>
                        <?php endif; ?>
                        <button type="submit" class="btn">Save Profile</button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <!-- Profile View Mode -->
            <div class="profile-view">
                <div class="profile-sidebar">
                    <div class="profile-photo">
                        <i class="fas fa-user"></i>
                    </div>
                    <h2 class="profile-name"><?php echo $user['fullname']; ?></h2>
                    <div class="profile-email"><?php echo $user['email']; ?></div>
                    
                    <div class="profile-actions">
                        <a href="profile.php?edit=true">
                            <i class="fas fa-edit"></i>
                            <span>Edit Profile</span>
                        </a>
                        <?php if ($profile['resume_path']): ?>
                        <a href="resume_checker.php">
                            <i class="fas fa-file-pdf"></i>
                            <span>Check Resume</span>
                        </a>
                        <?php endif; ?>
                        <a href="dashboard.php">
                            <i class="fas fa-th-large"></i>
                            <span>Dashboard</span>
                        </a>
                        <a href="browse_jobs.php">
                            <i class="fas fa-search"></i>
                            <span>Browse Jobs</span>
                        </a>
                    </div>
                </div>
                
                <div class="profile-main">
                    <div class="profile-section">
                        <h3 class="profile-section-title">
                            <i class="fas fa-user"></i>
                            Personal Information
                        </h3>
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-label">Age</div>
                                <div class="info-value"><?php echo $profile['age'] ?? 'Not specified'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Phone</div>
                                <div class="info-value"><?php echo $profile['phone'] ?? 'Not specified'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Location</div>
                                <div class="info-value"><?php echo $profile['address'] ?? 'Not specified'; ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="profile-section">
                        <h3 class="profile-section-title">
                            <i class="fas fa-graduation-cap"></i>
                            Education
                        </h3>
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-label">Qualification</div>
                                <div class="info-value"><?php echo $profile['education'] ?? 'Not specified'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">UG CGPA</div>
                                <div class="info-value"><?php echo $profile['ug_cgpa'] ?? 'Not specified'; ?></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">10th CGPA</div>
                                <div class="info-value"><?php echo $profile['tenth_cgpa'] ?? 'Not specified'; ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="profile-section">
                        <h3 class="profile-section-title">
                            <i class="fas fa-file-pdf"></i>
                            Resume
                        </h3>
                        <?php if ($profile['resume_path']): ?>
                        <div class="file-preview">
                            <i class="fas fa-file-pdf"></i>
                            <div class="file-name"><?php echo basename($profile['resume_path']); ?></div>
                            <a href="../admin/download_resume.php?path=<?php echo urlencode($profile['resume_path']); ?>" class="download-link">
                                <i class="fas fa-download"></i> Download Resume
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="info-text">No resume uploaded.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <script>
        // Add smooth scrolling behavior
        document.addEventListener('DOMContentLoaded', function() {
            const menuItems = document.querySelectorAll('.menu');
            
            menuItems.forEach(item => {
                item.addEventListener('click', function() {
                    const text = this.textContent.toLowerCase();
                    
                    switch(text) {
                        case 'dashboard':
                            window.location.href = 'dashboard.php';
                            break;
                        case 'browse jobs':
                            window.location.href = 'browse_jobs.php';
                            break;
                        case 'applications':
                            window.location.href = 'my_applications.php';
                            break;
                        case 'profile':
                            window.location.href = 'profile.php';
                            break;
                    }
                });
            });
            
            // File input display
            const resumeInput = document.getElementById('resume');
            const fileNameDisplay = document.getElementById('file-name-display');
            
            if (resumeInput && fileNameDisplay) {
                resumeInput.addEventListener('change', function() {
                    if (this.files.length > 0) {
                        fileNameDisplay.textContent = 'Selected: ' + this.files[0].name;
                    } else {
                        fileNameDisplay.textContent = 'No file chosen';
                    }
                });
            }
        });
    </script>
</body>
</html> 