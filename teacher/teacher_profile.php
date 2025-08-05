<?php
require_once '../includes/session_check.php';
include '../config/connect.php';
include '../includes/header.php';

// Check if logged in and role is teacher
if (!isset($_SESSION['user_ic']) || $_SESSION['user_role'] !== 'teacher') {
    echo "Unauthorized access. Please <a href='../auth/login.php'>login again</a>.";
    exit;
}

$teacher_ic = $_SESSION['user_ic'];

// Get teacher's class id for notification count
$teacher_class_id = null;
$class_query = "SELECT class_id FROM class WHERE head_teacher = ?";
$stmt = $conn->prepare($class_query);
$stmt->bind_param("s", $teacher_ic);
$stmt->execute();
$class_result = $stmt->get_result();
if ($class_result && $class_result->num_rows > 0) {
    $class_row = $class_result->fetch_assoc();
    $teacher_class_id = $class_row['class_id'];
}

// Handle form submission for profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fname = $_POST['teacher_fname'];
    $uname = $_POST['teacher_uname'];
    $contact = $_POST['teacher_contact'];
    $email = $_POST['teacher_email'];
    $dob = $_POST['teacher_dob'];
    $doe = $_POST['teacher_doe'];
    $address = $_POST['teacher_address'];
    $imagePath = "";

    // Fetch current image
    $currentQuery = "SELECT teacher_pic FROM teacher WHERE teacher_ic = ?";
    $currentStmt = $conn->prepare($currentQuery);
    $currentStmt->bind_param("s", $teacher_ic);
    $currentStmt->execute();
    $currentResult = $currentStmt->get_result();
    $currentRow = $currentResult->fetch_assoc();

    if (!empty($_FILES['teacher_pic']['name'])) {
        $profilePic = $_FILES['teacher_pic'];
        $uploadDir = "../assets/img/uploads/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $imageFileType = strtolower(pathinfo($profilePic["name"], PATHINFO_EXTENSION));
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($imageFileType, $allowedTypes)) {
            $uniqueFileName = time() . '_' . $teacher_ic . '.' . $imageFileType;
            $targetFile = $uploadDir . $uniqueFileName;

            $check = getimagesize($profilePic["tmp_name"]);
            if ($check !== false && $profilePic["size"] <= 5000000) {
                if (move_uploaded_file($profilePic["tmp_name"], $targetFile)) {
                    $imagePath = "assets/img/uploads/" . $uniqueFileName;

                    if (!empty($currentRow['teacher_pic']) && strpos($currentRow['teacher_pic'], 'assets/img/uploads/') === 0) {
                        $oldFile = '../' . $currentRow['teacher_pic'];
                        if (file_exists($oldFile) && $oldFile !== '../assets/img/profile.jpg') {
                            unlink($oldFile);
                        }
                    }
                }
            }
        }
    }

    // Update query
    $updateQuery = "UPDATE teacher SET teacher_fname=?, teacher_uname=?, teacher_contact=?, teacher_email=?, teacher_dob=?, teacher_doe=?, teacher_address=?";
    if ($imagePath) $updateQuery .= ", teacher_pic=?";
    $updateQuery .= " WHERE teacher_ic=?";

   if ($stmt = $conn->prepare($updateQuery)) {
    if ($imagePath) {
        $stmt->bind_param("sssssssss", $fname, $uname, $contact, $email, $dob, $doe, $address, $imagePath, $teacher_ic);
    } else {
        $stmt->bind_param("ssssssss", $fname, $uname, $contact, $email, $dob, $doe, $address, $teacher_ic);
    }


        if ($stmt->execute()) {
            header("Location: teacher_profile.php?updated=1");
            exit;
        } else {
            echo "<p style='color:red;'>Error updating profile.</p>";
        }
    }
}

// Pending approval count
$pending_count = 0;
if ($teacher_class_id) {
    $pending_query = "SELECT COUNT(*) AS total_pending FROM cocu_activities ca JOIN student s ON ca.student_ic = s.student_ic WHERE ca.approval_status = 'pending' AND s.student_class = ?";
    $stmt = $conn->prepare($pending_query);
    $stmt->bind_param("s", $teacher_class_id);
    $stmt->execute();
    $pending_result = $stmt->get_result();
    $pending_data = $pending_result->fetch_assoc();
    $pending_count = $pending_data['total_pending'];
}

// Fetch teacher profile
$query = "SELECT t.*, c.class_name FROM teacher t LEFT JOIN class c ON c.head_teacher = t.teacher_ic WHERE t.teacher_ic = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $teacher_ic);
$stmt->execute();
$result = $stmt->get_result();

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
} else {
    echo "Tiada Rekod.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil Guru - SRIAAWP ActivHub</title>
    <link rel="stylesheet" href="../assets/css/profile.css">
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../assets/img/favicon.ico">
</head>

<body>
    <header>
        <div class="logo-section">
            <img src="../assets/img/logo.png" alt="Logo">
            <div class="logo-text">
                <span>SRIAAWP ActivHub</span>
                <?php include '../includes/navlinks.php'; ?>
            </div>
        </div>
        <div class="icon-section">
            <div class="user-section">
                <span class="admin-text"><?php echo strtoupper(htmlspecialchars($row['teacher_fname'])); ?></span><br>
                <span class="welcome-text">Selamat Kembali!</span>
            </div>
            <?php include '../includes/notifications_panel.php'; ?>
        </div>
    </header>

    <div class="container">
        <h1 class="profile-title">PROFIL GURU</h1>
        <?php if (isset($_GET['updated'])): ?>
            <p style='color:green;'>Profile updated successfully!</p>
        <?php endif; ?>
        <main class="profile-container">
            <form method="POST" enctype="multipart/form-data">
                <section class="left-card">
                    <div class="profile-header">
                        <div class="pic-container">
                            <?php
                            $profile_pic_path = '../assets/img/profile.jpg';
                            if (!empty($row['teacher_pic'])) {
                                $pic_path = $row['teacher_pic'];
                                $profile_pic_path = '../' . (strpos($pic_path, 'assets/') === 0 ? $pic_path : 'assets/img/uploads/' . basename($pic_path));
                                if (!file_exists(__DIR__ . '/' . $profile_pic_path)) {
                                    $profile_pic_path = '../assets/img/profile.jpg';
                                }
                            }
                            ?>
                            <img src="<?php echo htmlspecialchars($profile_pic_path); ?>" alt="Profile Image" class="profile-pic">
                            <div class="upload-btn">
                                <input type="file" name="teacher_pic" id="teacher_pic" accept="image/*">
                            </div>
                        </div>
                    </div>

                    <div class="info-group">
                        <label>NAMA PENUH:</label>
                        <input type="text" name="teacher_fname" value="<?php echo htmlspecialchars($row['teacher_fname']); ?>" required>

                        <label class="no-asterisk">NOMBOR IC:</label>
                        <input type="text" name="teacher_ic" value="<?php echo htmlspecialchars($row['teacher_ic']); ?>" readonly>

                        <label>USERNAME / NAMA PENGGUNA:</label>
                        <input type="text" name="teacher_uname" value="<?php echo htmlspecialchars($row['teacher_uname']); ?>" required>

                        <label>NOMBOR TELEFON:</label>
                        <input type="text" name="teacher_contact" value="<?php echo htmlspecialchars($row['teacher_contact']); ?>" required>

                        <label>EMEL:</label>
                        <input type="email" name="teacher_email" value="<?php echo htmlspecialchars($row['teacher_email']); ?>" required>

                        <label>TARIKH LAHIR:</label>
                        <input type="date" name="teacher_dob" value="<?php echo htmlspecialchars($row['teacher_dob']); ?>" required>

                        <label>TARIKH MASUK KERJA:</label>
                        <input type="date" name="teacher_doe" value="<?php echo htmlspecialchars($row['teacher_doe']); ?>" required>

                        <label>ALAMAT:</label>
                        <textarea name="teacher_address" required><?php echo htmlspecialchars($row['teacher_address']); ?></textarea>
                    </div>

                    <div class="class-info">
                        <br>
                        <hr>
                        <h3 class="no-asterisk">GURU KELAS:</h3>
                        <input type="text" value="<?php echo !empty($row['class_name']) ? strtoupper(htmlspecialchars($row['class_name'])) : 'TIADA KELAS DIPILIH'; ?>" readonly>
                        <br>
                        <hr>
                        <div class="action-buttons">
                            <button class="yellow" type="submit">SIMPAN</button>
                            <input type="button" class="yellow" onClick="location.href='teacher_dashboard.php';" value="DASHBOARD">
                        </div>
                    </div>
                </section>
            </form>
        </main>
    </div>
</body>

</html>