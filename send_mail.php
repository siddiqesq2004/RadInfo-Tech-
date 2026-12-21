<?php
/**
 * Contact Form Processor
 * 1. Saves inquiry to MySQL database (u475241077_radinfotec)
 * 2. Sends notification email to info@radinfotec.com via Hostinger SMTP
 * 3. Sends confirmation email to client email via Hostinger SMTP
 */

header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/smtp_mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

// 1. Sanitize & Validate Inputs
$name = trim($_POST['name'] ?? '');
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$countryCode = trim($_POST['country_code'] ?? '+91');
$phone = trim($_POST['phone'] ?? '');
$service = trim($_POST['interest'] ?? '');
$messageText = trim($_POST['message'] ?? '');

// Ensure country code has '+' prefix
if (!empty($countryCode) && $countryCode[0] !== '+') {
    $countryCode = '+' . $countryCode;
}

// Clean phone digits
$cleanPhone = preg_replace('/[^0-9]/', '', $phone);

// Validate mandatory fields
if (empty($name)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter your Full Name.']);
    exit;
}
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a valid Email Address.']);
    exit;
}
if (empty($phone) || strlen($cleanPhone) < 6) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter a valid Phone Number with your country code.']);
    exit;
}
if (empty($service) || $service === 'Select a service') {
    echo json_encode(['status' => 'error', 'message' => 'Please select the service you are interested in.']);
    exit;
}
if (empty($messageText)) {
    echo json_encode(['status' => 'error', 'message' => 'Please enter your message.']);
    exit;
}

$fullPhone = $countryCode . ' ' . $phone;
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
$userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);

// Map service slugs to friendly titles
$serviceMap = [
    'internship'    => 'Internship Programs',
    'placement'     => 'Placement Training',
    'software'      => 'Software Development',
    'ai-training'   => 'AI / ML Training & Solutions',
    'erp'           => 'Enterprise ERP Solutions',
    'other'         => 'Other Inquiries'
];
$serviceName = $serviceMap[$service] ?? ucfirst($service);

// 2. Save into Database
$inquiryId = null;
$pdo = getDBConnection();
if ($pdo) {
    try {
        $stmt = $pdo->prepare("INSERT INTO inquiries 
            (full_name, email, country_code, phone, service, message, ip_address, user_agent) 
            VALUES (:name, :email, :country_code, :phone, :service, :message, :ip, :ua)");
        
        $stmt->execute([
            ':name'         => $name,
            ':email'        => $email,
            ':country_code' => $countryCode,
            ':phone'        => $phone,
            ':service'      => $serviceName,
            ':message'      => $messageText,
            ':ip'           => $ipAddress,
            ':ua'           => $userAgent
        ]);
        $inquiryId = $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Failed to insert inquiry: " . $e->getMessage());
    }
}

// 3. Send Notification to Admin (info@radinfotec.com)
$mailer = new HostingerSMTP();
$adminEmail = 'info@radinfotec.com';
$adminSubject = "New Client Inquiry [#{$inquiryId}]: {$name} - {$serviceName}";

$adminBody = '
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #0B0B10; color: #E5E5EB; margin: 0; padding: 24px; }
    .card { background: #13131A; border: 1px solid rgba(255,255,255,0.08); border-radius: 12px; max-width: 600px; margin: 0 auto; overflow: hidden; }
    .header { background: #1A1A24; padding: 20px 24px; border-bottom: 1px solid rgba(255,255,255,0.08); }
    .header h2 { margin: 0; font-size: 18px; color: #FFFFFF; font-weight: 600; }
    .header p { margin: 4px 0 0; color: #A0A0B0; font-size: 13px; }
    .content { padding: 24px; }
    .field { margin-bottom: 16px; }
    .label { font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #8A8A99; margin-bottom: 4px; }
    .value { font-size: 15px; color: #FFFFFF; font-weight: 500; }
    .message-box { background: #0A0A0E; border: 1px solid rgba(255,255,255,0.06); padding: 16px; border-radius: 8px; margin-top: 6px; white-space: pre-wrap; font-size: 14px; line-height: 1.6; color: #E0E0E6; }
    .footer { padding: 16px 24px; background: #0F0F14; border-top: 1px solid rgba(255,255,255,0.06); font-size: 12px; color: #707080; text-align: center; }
    .btn { display: inline-block; background: #E4294B; color: #FFFFFF !important; text-decoration: none; padding: 10px 18px; border-radius: 6px; font-size: 13px; font-weight: 600; margin-top: 8px; }
    .badge { display: inline-block; background: rgba(228,41,75,0.15); color: #F04E6A; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
  </style>
</head>
<body>
  <div class="card">
    <div class="header">
      <h2>New Client Inquiry Received</h2>
      <p>Submitted via radinfotec.com contact form on ' . date('d M Y, h:i A') . '</p>
    </div>
    <div class="content">
      <div class="field">
        <div class="label">Client Name</div>
        <div class="value">' . htmlspecialchars($name) . '</div>
      </div>
      <div class="field">
        <div class="label">Email Address</div>
        <div class="value"><a href="mailto:' . htmlspecialchars($email) . '" style="color:#F04E6A; text-decoration:none;">' . htmlspecialchars($email) . '</a></div>
      </div>
      <div class="field">
        <div class="label">Phone Number</div>
        <div class="value"><a href="tel:' . htmlspecialchars($fullPhone) . '" style="color:#FFFFFF; text-decoration:none;">' . htmlspecialchars($fullPhone) . '</a></div>
      </div>
      <div class="field">
        <div class="label">Service Required</div>
        <div class="value"><span class="badge">' . htmlspecialchars($serviceName) . '</span></div>
      </div>
      <div class="field">
        <div class="label">Inquiry Message</div>
        <div class="message-box">' . nl2br(htmlspecialchars($messageText)) . '</div>
      </div>
      <div style="margin-top: 24px;">
        <a href="mailto:' . htmlspecialchars($email) . '?subject=Re:%20Inquiry%20regarding%20' . urlencode($serviceName) . '&body=Hi%20' . urlencode($name) . '," class="btn">Reply Directly via Email &rarr;</a>
        <a href="https://radinfotec.com/admin" class="btn" style="background:#22222E; margin-left:8px;">Open Admin Dashboard</a>
      </div>
    </div>
    <div class="footer">
      Radinfo Tech Client Relationship Management &bull; Coimbatore, India
    </div>
  </div>
</body>
</html>';

$adminSent = $mailer->send($adminEmail, $adminSubject, $adminBody, $email, 'Radinfo Tech Inquiries');

// 4. Send Confirmation Email to Client
$clientSubject = "Thank You for Contacting Radinfo Tech";
$clientBody = '
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <style>
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background: #F8F9FA; color: #2B2F38; margin: 0; padding: 24px; }
    .card { background: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 12px; max-width: 580px; margin: 0 auto; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.04); }
    .header { background: #0B0B10; padding: 28px 32px; text-align: center; }
    .header img { max-height: 42px; margin-bottom: 12px; }
    .header h1 { margin: 0; font-size: 20px; color: #FFFFFF; font-weight: 600; }
    .content { padding: 32px; line-height: 1.6; font-size: 15px; }
    .greeting { font-size: 17px; font-weight: 600; color: #111827; margin-bottom: 12px; }
    .summary-box { background: #F3F4F6; border-radius: 8px; padding: 16px 20px; margin: 20px 0; }
    .summary-row { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 14px; }
    .summary-row:last-child { margin-bottom: 0; }
    .summary-label { color: #6B7280; }
    .summary-val { font-weight: 600; color: #111827; text-align: right; }
    .footer { padding: 20px 32px; background: #F9FAFB; border-top: 1px solid #E5E7EB; font-size: 12px; color: #6B7280; text-align: center; line-height: 1.5; }
    .footer a { color: #E4294B; text-decoration: none; }
  </style>
</head>
<body>
  <div class="card">
    <div class="header">
      <h1>Radinfo Tech</h1>
      <p style="color:#A1A1AA; font-size:13px; margin:4px 0 0;">Engineering & Technology Solutions</p>
    </div>
    <div class="content">
      <div class="greeting">Hello ' . htmlspecialchars($name) . ',</div>
      <p>Thank you for reaching out to <strong>Radinfo Tech</strong>. We have received your inquiry regarding <strong>' . htmlspecialchars($serviceName) . '</strong>.</p>
      <p>Our team is reviewing your requirements and one of our specialists will get back to you within 24 business hours.</p>
      
      <div class="summary-box">
        <div style="font-size:12px; font-weight:700; color:#4B5563; text-transform:uppercase; letter-spacing:0.05em; margin-bottom:10px;">Inquiry Summary</div>
        <p style="margin: 0 0 6px; font-size: 14px;"><strong>Service:</strong> ' . htmlspecialchars($serviceName) . '</p>
        <p style="margin: 0 0 6px; font-size: 14px;"><strong>Contact Phone:</strong> ' . htmlspecialchars($fullPhone) . '</p>
        <p style="margin: 0; font-size: 14px;"><strong>Your Message:</strong> "' . htmlspecialchars($messageText) . '"</p>
      </div>

      <p style="margin-bottom:0;">If you have any urgent queries, feel free to call us directly at <a href="tel:+917604957084" style="color:#E4294B; font-weight:600; text-decoration:none;">+91 76049 57084</a> or reply to this email.</p>
    </div>
    <div class="footer">
      Radinfo Tech &bull; Coimbatore, Tamil Nadu, India<br>
      <a href="https://radinfotec.com">radinfotec.com</a> &bull; <a href="mailto:info@radinfotec.com">info@radinfotec.com</a>
    </div>
  </div>
</body>
</html>';

$clientSent = $mailer->send($email, $clientSubject, $clientBody, 'info@radinfotec.com', 'Radinfo Tech');

// 5. Success Response
echo json_encode([
    'status'  => 'success',
    'message' => 'Thank you! Your message has been sent successfully. We have also sent a confirmation email to ' . htmlspecialchars($email) . '.'
]);
?>