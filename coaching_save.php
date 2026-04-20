<?php
// ============================================
// coaching_save.php
// Handles all form submissions for coaching landing page
// Sends email to admin and WhatsApp notification
// Updated to handle all 4+ form types including lead magnet
// ============================================

header('Content-Type: application/json');

// Configuration
define('ADMIN_EMAIL', 'info@innovativeais.com');
define('WHATSAPP_NUMBER', '917464099059');
define('SITE_NAME', 'SmartCoach AI');
define('COMPANY_NAME', 'Innovative AI Solutions');

// Get POST data
$first_name = trim($_POST['first_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$institute = trim($_POST['institute'] ?? '');
$message = trim($_POST['message'] ?? '');
$demo_date = trim($_POST['demo_date'] ?? '');
$demo_time = trim($_POST['demo_time'] ?? '');
$action = $_POST['action'] ?? 'general';

// Validation
$errors = [];

if (empty($first_name)) {
    $errors[] = "Name is required";
}
if (empty($email)) {
    $errors[] = "Email is required";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email format";
}
if (empty($phone) && $action !== 'lead_magnet') {
    $errors[] = "Phone number is required";
}

if (!empty($errors)) {
    echo json_encode([
        'success' => false, 
        'message' => implode(', ', $errors)
    ]);
    exit;
}

// ================= SAVE TO DATABASE =================
$host = "localhost";
$user = "u258020214_newuser";
$pass = "Abhi@7464";
$db   = "u258020214_newdb";

$conn = new mysqli($host, $user, $pass, $db);

if (!$conn->connect_error) {
    // Create table if it doesn't exist
    $conn->query("CREATE TABLE IF NOT EXISTS coaching_leads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(100),
        email VARCHAR(150),
        phone VARCHAR(20),
        institute VARCHAR(200),
        message TEXT,
        demo_date VARCHAR(20),
        demo_time VARCHAR(20),
        action_type VARCHAR(50),
        ip_address VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $stmt = $conn->prepare("INSERT INTO coaching_leads 
        (first_name, email, phone, institute, message, demo_date, demo_time, action_type, ip_address) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    if ($stmt) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $stmt->bind_param("sssssssss",
            $first_name, $email, $phone, $institute,
            $message, $demo_date, $demo_time, $action, $ip
        );
        $stmt->execute();
        $stmt->close();
    }
    $conn->close();
}
// DB errors are silently ignored — form still works even if DB fails

// Format action type for display
$action_display = ucfirst(str_replace('_', ' ', $action));
$action_display = str_replace('Quick demo', 'Demo Request', $action_display);
$action_display = str_replace('Callback request', 'Callback Request', $action_display);
$action_display = str_replace('Consultation', 'Consultation Request', $action_display);
$action_display = str_replace('Book demo', 'Demo Booking', $action_display);
$action_display = str_replace('Lead magnet', 'Free Guide Download', $action_display);

// ================= SEND EMAIL TO ADMIN =================
$admin_subject = "🎯 New Coaching Lead: $first_name - $action_display";

$admin_message = "
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; background: #f9fafb; border-radius: 12px; overflow: hidden; }
        .header { background: linear-gradient(135deg, #2563eb 0%, #1e3a8a 100%); color: white; padding: 24px; text-align: center; }
        .content { padding: 24px; background: white; }
        .field { margin: 16px 0; padding: 12px; background: #f3f4f6; border-radius: 8px; }
        .label { font-weight: bold; color: #1f2937; display: inline-block; min-width: 100px; }
        .value { color: #374151; }
        .footer { background: #f3f4f6; padding: 16px; text-align: center; font-size: 12px; color: #6b7280; }
        .badge { display: inline-block; background: #10b981; color: white; padding: 4px 12px; border-radius: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>✨ New Lead from Coaching Page</h2>
            <p>" . date('F j, Y \a\t g:i A') . "</p>
        </div>
        <div class='content'>
            <div class='field'>
                <span class='label'>👤 Name:</span>
                <span class='value'>$first_name</span>
            </div>
            <div class='field'>
                <span class='label'>📧 Email:</span>
                <span class='value'>$email</span>
            </div>
            " . ($phone ? "<div class='field'><span class='label'>📞 Phone:</span><span class='value'>$phone</span></div>" : "") . "
            <div class='field'>
                <span class='label'>🏫 Institute:</span>
                <span class='value'>" . ($institute ?: 'Not specified') . "</span>
            </div>
            <div class='field'>
                <span class='label'>📋 Request Type:</span>
                <span class='value'><span class='badge'>$action_display</span></span>
            </div>
            " . ($demo_date ? "<div class='field'><span class='label'>📅 Preferred Date:</span><span class='value'>$demo_date</span></div>" : "") . "
            " . ($demo_time ? "<div class='field'><span class='label'>⏰ Preferred Time:</span><span class='value'>$demo_time</span></div>" : "") . "
            " . ($message ? "<div class='field'><span class='label'>💬 Message:</span><br><span class='value'>" . nl2br(htmlspecialchars($message)) . "</span></div>" : "") . "
            <div class='field'>
                <span class='label'>🌐 Source:</span>
                <span class='value'>innovativeais.com/coaching/</span>
            </div>
            <div class='field'>
                <span class='label'>🖥️ IP Address:</span>
                <span class='value'>" . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown') . "</span>
            </div>
        </div>
        <div class='footer'>
            <p>This lead came from the coaching business automation landing page.</p>
            <p>Respond within 2 hours for best conversion.</p>
        </div>
    </div>
</body>
</html>
";

$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-type:text/html;charset=UTF-8\r\n";
$headers .= "From: " . COMPANY_NAME . " <noreply@innovativeais.com>\r\n";
$headers .= "Reply-To: $email\r\n";

@mail(ADMIN_EMAIL, $admin_subject, $admin_message, $headers);

// ================= SEND AUTO-REPLY TO CUSTOMER =================
$reply_subject = ($action === 'lead_magnet') 
    ? "📖 Your Free Guide Download - " . SITE_NAME 
    : "✓ We received your inquiry - " . SITE_NAME;

$reply_message = "
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; }
        .container { max-width: 550px; margin: 0 auto; background: #f9fafb; border-radius: 12px; overflow: hidden; }
        .header { background: #10b981; color: white; padding: 24px; text-align: center; }
        .content { padding: 24px; background: white; }
        .highlight { background: #e0f2fe; padding: 16px; border-radius: 8px; margin: 16px 0; }
        .btn { display: inline-block; background: #2563eb; color: white; padding: 10px 24px; text-decoration: none; border-radius: 30px; margin-top: 16px; }
        .footer { background: #f3f4f6; padding: 16px; text-align: center; font-size: 12px; color: #6b7280; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <h2>" . ($action === 'lead_magnet' ? '📖 Download Your Free Guide!' : '✨ Thank You, ' . $first_name . '!') . "</h2>
        </div>
        <div class='content'>
            " . ($action === 'lead_magnet' ? "
            <p>Thank you for downloading <strong>'The Ultimate Guide to Coaching Business Growth'</strong>!</p>
            <div class='highlight'>
                <strong>🔗 Your download link:</strong><br>
                <a href='https://innovativeais.com/coaching-guide.pdf' style='color: #2563eb;'>Click here to download your guide</a>
            </div>
            <p>We've also sent this link to your email address: <strong>$email</strong></p>
            <p>Want to see how SmartCoach AI can help you implement these strategies?</p>
            <a href='https://innovativeais.com/coaching/#demoModal' class='btn'>🎯 Book a Free Demo →</a>
            " : "
            <p>We have successfully received your inquiry about automating your coaching business.</p>
            <div class='highlight'>
                <strong>📋 Your Request Summary:</strong><br>
                Name: $first_name<br>
                " . ($phone ? "Phone: $phone<br>" : "") . "
                Request: $action_display
            </div>
            <p>Our team will contact you within <strong>2 hours</strong> during business hours (10 AM - 7 PM IST).</p>
            <p>In the meantime, you can:</p>
            <ul>
                <li>📞 Call us directly at <strong>+91 74640 99059</strong></li>
                <li>💬 Chat with us on WhatsApp (same number)</li>
                <li>📧 Email us at info@innovativeais.com</li>
            </ul>
            " . ($action === 'lead_magnet' ? "" : "<a href='https://innovativeais.com/coaching-guide.pdf' class='btn'>📖 Download Free Growth Guide →</a>") . "
            ")}
            <p>Best Regards,<br>
            <strong>" . COMPANY_NAME . " Team</strong></p>
            <hr>
            <small>This is an automated response. Please do not reply directly to this email.</small>
        </div>
        <div class='footer'>
            <p>© " . date('Y') . " " . COMPANY_NAME . " | All Rights Reserved</p>
        </div>
    </div>
</body>
</html>
";

$reply_headers = "MIME-Version: 1.0\r\n";
$reply_headers .= "Content-type:text/html;charset=UTF-8\r\n";
$reply_headers .= "From: " . COMPANY_NAME . " <support@innovativeais.com>\r\n";

@mail($email, $reply_subject, $reply_message, $reply_headers);

// ================= WHATSAPP REDIRECT URL (skip for lead magnet) =================
if ($action === 'lead_magnet') {
    // For lead magnet, just return success without WhatsApp redirect
    echo json_encode([
        'success' => true,
        'message' => "Thank you $first_name! Check your email for the download link.",
        'redirect' => null
    ]);
} else {
    $whatsapp_message = urlencode(
        "🔥 *New Coaching Lead!*\n\n" .
        "*👤 Name:* $first_name\n" .
        "*📧 Email:* $email\n" .
        "*📞 Phone:* $phone\n" .
        "*🏫 Institute:* " . ($institute ?: 'N/A') . "\n" .
        "*📋 Request:* $action_display\n" .
        "*🔗 Source:* innovativeais.com/coaching/\n" .
        "*⏰ Time:* " . date('d-m-Y H:i:s') . "\n\n" .
        "_Respond quickly for best conversion rate!_"
    );
    
    $whatsapp_url = "https://wa.me/" . WHATSAPP_NUMBER . "?text=" . $whatsapp_message;
    
    echo json_encode([
        'success' => true,
        'message' => "Thank you $first_name! We'll contact you within 2 hours.",
        'redirect' => $whatsapp_url
    ]);
}
exit;
?>