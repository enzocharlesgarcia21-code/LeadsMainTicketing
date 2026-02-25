<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../config/database.php';

require '../vendor/phpmailer/src/PHPMailer.php';
require '../vendor/phpmailer/src/SMTP.php';
require '../vendor/phpmailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header("Location: employee_login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $user_id = $_SESSION['user_id'];
    $subject = $_POST['subject'];
    $category = $_POST['category'];
    $sub_category = $_POST['sub_category'];
    $priority = $_POST['priority'];
    $department = $_SESSION['department'];
    $assigned_department = $department;
    $description = !empty($_POST['description']) ? $_POST['description'] : NULL;

    $attachmentName = NULL;

    /* ================= FILE UPLOAD ================= */

    if(isset($_FILES['attachment']) && $_FILES['attachment']['error'] == 0) {

        $allowedTypes = ['jpg','jpeg','png','pdf','doc','docx'];
        $fileName = $_FILES['attachment']['name'];
        $fileTmp = $_FILES['attachment']['tmp_name'];
        $fileSize = $_FILES['attachment']['size'];

        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if(in_array($fileExt, $allowedTypes) && $fileSize <= 5 * 1024 * 1024) {

            $newFileName = time() . "_" . uniqid() . "." . $fileExt;
            $uploadPath = "../uploads/" . $newFileName;

            if(move_uploaded_file($fileTmp, $uploadPath)) {
                $attachmentName = $newFileName;
            }
        }
    }

    /* ================= INSERT INTO DATABASE ================= */

    $stmt = $conn->prepare("
        INSERT INTO employee_tickets
        (user_id, subject, category, sub_category, priority, department, assigned_department, description, attachment)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "issssssss",
        $user_id,
        $subject,
        $category,
        $sub_category,
        $priority,
        $department,
        $assigned_department,
        $description,
        $attachmentName
    );

    $stmt->execute();
    $stmt->close();

    /* ================= SEND EMAIL ================= */

    $mail = new PHPMailer(true);

    try {

        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'matthewpascua052203@gmail.com';
        $mail->Password = 'tmwtjqjvadsmgzje'; // your app password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        $mail->setFrom('matthewpascua052203@gmail.com', 'IT Helpdesk System');

        /* Add all admin emails */
        $admins = $conn->query("SELECT email FROM users WHERE role='admin'");
        while($admin = $admins->fetch_assoc()){
            $mail->addAddress($admin['email']);
        }

        /* Attach file if exists */
        if (!empty($attachmentName)) {
            $mail->addAttachment('../uploads/' . $attachmentName);
        }

        $mail->isHTML(true);
        $mail->Subject = "New Ticket Submitted - $subject";

        $mail->Body = "
            <div style='font-family:Segoe UI; padding:15px'>
                <h2 style='color:#2563EB'>New Ticket Submitted</h2>
                <hr>
                <p><strong>Employee:</strong> {$_SESSION['name']}</p>
                <p><strong>Email:</strong> {$_SESSION['email']}</p>
                <p><strong>Subject:</strong> $subject</p>
                <p><strong>Category:</strong> $category</p>
                <p><strong>Sub-Category:</strong> $sub_category</p>
                <p><strong>Priority:</strong> $priority</p>
                <p><strong>Department:</strong> $department</p>
                <p><strong>Description:</strong><br>" . ($description ?? 'None') . "</p>
                <p><strong>Attachment:</strong> " . ($attachmentName ? "Included in this email" : "None") . "</p>
                <hr>
                <p style='font-size:12px;color:#64748B'>
                    This is an automated message from IT Helpdesk System.
                </p>
            </div>
        ";

        $mail->send();

    } catch (Exception $e) {
        // Log error but continue
        // echo "Mailer Error: " . $mail->ErrorInfo;
    }

    /* ================= SUCCESS MESSAGE ================= */

    $_SESSION['success'] = "Ticket successfully submitted!";
    header("Location: my_tickets.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Ticket | Leads Agri Helpdesk</title>
    <link rel="stylesheet" href="../css/employee-dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- 2️⃣ TOP NAVIGATION BAR -->
    <?php include '../includes/employee_navbar.php'; ?>

    <div class="dashboard-container">
        <div class="content-wrapper">

            <!-- 4️⃣ REQUEST TICKET PAGE – REDESIGN -->
            <div class="page-header" style="text-align: center; margin-bottom: 40px;">
                <h1 class="page-title">Request Ticket</h1>
                <p class="page-subtitle">Please provide detailed information to help us resolve your issue as quickly as possible.</p>
            </div>

            <div class="form-card">
                <form method="POST" enctype="multipart/form-data">
                    
                    <!-- 🔹 Request Information -->
                    <h3 class="form-section-title">Request Information</h3>

                    <div class="form-row">
                        <div class="form-group half">
                            <label>Department</label>
                            <input type="text" class="form-control readonly" value="<?= htmlspecialchars($_SESSION['department']); ?>" readonly>
                        </div>
                        <div class="form-group half">
                            <label>Category</label>
                            <div class="select-wrapper">
                                <select name="category" id="category" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <option>Network Issue</option>
                                    <option>Hardware Issue</option>
                                    <option>Software Issue</option>
                                    <option>Email Problem</option>
                                    <option>Account Access</option>
                                </select>
                                <i class="fas fa-chevron-down select-icon"></i>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="sub_category">Sub-Category / Issue Type *</label>
                        <div class="select-wrapper">
                            <select name="sub_category" id="sub_category" class="form-control" required>
                                <option value="">Select sub-category</option>
                            </select>
                            <i class="fas fa-chevron-down select-icon"></i>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Subject</label>
                        <input type="text" name="subject" class="form-control" placeholder="Enter a brief title for the issue" required>
                    </div>

                    <!-- 🔹 Impact & Urgency -->
                    <h3 class="form-section-title">Impact & Urgency</h3>

                    <div class="form-group">
                        <label>Priority / Urgency</label>
                        <div class="select-wrapper">
                            <select name="priority" class="form-control" required>
                                <option value="">Select Priority</option>
                                <option>Low</option>
                                <option>Medium</option>
                                <option>High</option>
                                <option>Critical</option>
                            </select>
                            <i class="fas fa-chevron-down select-icon"></i>
                        </div>
                    </div>

                    <!-- 🔹 Ticket Details -->
                    <h3 class="form-section-title">Ticket Details</h3>

                    <div class="form-group">
                        <label>Detailed Description</label>
                        <textarea name="description" class="form-control" placeholder="Describe your issue in detail..."></textarea>
                    </div>

                    <div class="form-group">
                        <label>Attachment</label>
                        <div class="file-upload-wrapper">
                            <label for="attachment" class="file-label">
                                <i class="fas fa-cloud-upload-alt"></i> Choose File
                            </label>
                            <input type="file" name="attachment" id="attachment" class="file-input">
                            <span class="file-name">No file chosen</span>
                        </div>
                        <small class="form-text">Supported formats: JPG, PNG, PDF, DOCX (Max 5MB)</small>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn-submit">Submit Ticket</button>
                    </div>
                </form>
            </div>

        </div>
    </div>

    <script src="../js/employee-dashboard.js"></script>
</body>
</html>
