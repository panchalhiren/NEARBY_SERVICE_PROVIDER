<?php
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendOTPEmail($to_email, $otp, $user_name = 'User') {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USER;
        $mail->Password   = MAIL_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_USER, 'Nearby Services Finder');
        $mail->addAddress($to_email, $user_name);
        $mail->isHTML(true);

        // NO emoji in subject — prevents garbled text
        $mail->Subject = 'Your OTP Code - Nearby Services Finder';

        $year       = date('Y');
        $time       = date('h:i A');
        $date       = date('d M Y');
        $safe_name  = htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8');
        $safe_email = htmlspecialchars($to_email,   ENT_QUOTES, 'UTF-8');

        // Split OTP into individual digits for boxes
        $digits = str_split($otp);
        $otp_boxes = '';
        foreach ($digits as $d) {
            $otp_boxes .= '<td style="width:44px;height:52px;background-color:#f0f9ff;border:2px solid #3b82f6;border-radius:8px;text-align:center;vertical-align:middle;font-size:28px;font-weight:900;color:#1e3a8a;font-family:Courier New,monospace;">' . $d . '</td>
            <td style="width:6px;"></td>';
        }

        $mail->Body = '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:Arial,Helvetica,sans-serif;-webkit-font-smoothing:antialiased;">

<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f4f6f9;">
<tr><td align="center" style="padding:40px 16px;">
<table width="540" cellpadding="0" cellspacing="0" border="0" style="max-width:540px;width:100%;">

  <!-- LOGO ROW -->
  <tr>
    <td align="center" style="padding-bottom:24px;">
      <table cellpadding="0" cellspacing="0" border="0">
        <tr>
          <td style="background-color:#1e3a8a;border-radius:8px;padding:12px 28px;">
            <span style="color:#ffffff;font-size:17px;font-weight:800;letter-spacing:0.5px;font-family:Arial,sans-serif;">Nearby Services Finder</span>
          </td>
        </tr>
      </table>
    </td>
  </tr>

  <!-- CARD -->
  <tr>
    <td style="background-color:#ffffff;border-radius:12px;border:1px solid #e2e8f0;">

      <!-- BLUE TOP BAR -->
      <table width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
          <td style="background-color:#1e3a8a;border-radius:12px 12px 0 0;padding:32px 40px;text-align:center;">
            <p style="margin:0 0 10px;font-size:13px;font-weight:700;color:#93c5fd;text-transform:uppercase;letter-spacing:2px;">Security Alert</p>
            <h1 style="margin:0;color:#ffffff;font-size:24px;font-weight:800;font-family:Arial,sans-serif;">Password Reset Request</h1>
            <p style="margin:10px 0 0;color:#bfdbfe;font-size:14px;">We received a request to reset your account password</p>
          </td>
        </tr>
      </table>

      <!-- BODY -->
      <table width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
          <td style="padding:36px 40px;">

            <!-- GREETING -->
            <p style="margin:0 0 6px;font-size:16px;color:#1e293b;font-weight:700;font-family:Arial,sans-serif;">Hello, ' . $safe_name . '</p>
            <p style="margin:0 0 30px;font-size:14px;color:#64748b;line-height:1.7;font-family:Arial,sans-serif;">
              We received a request to reset the password for your account. Use the verification code below. This code will expire in <strong style="color:#dc2626;">3 minutes</strong>.
            </p>

            <!-- OTP DIGIT BOXES -->
            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:30px;">
              <tr>
                <td style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:28px 20px;text-align:center;">
                  <p style="margin:0 0 18px;font-size:12px;color:#94a3b8;text-transform:uppercase;letter-spacing:3px;font-weight:700;font-family:Arial,sans-serif;">Verification Code</p>
                  <table cellpadding="0" cellspacing="0" border="0" align="center">
                    <tr>' . $otp_boxes . '</tr>
                  </table>
                  <p style="margin:18px 0 0;font-size:13px;color:#dc2626;font-weight:700;font-family:Arial,sans-serif;">Valid for 3 minutes only</p>
                </td>
              </tr>
            </table>

            <!-- DIVIDER -->
            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px;">
              <tr><td style="border-top:1px solid #f1f5f9;font-size:0;">&nbsp;</td></tr>
            </table>

            <!-- REQUEST DETAILS -->
            <p style="margin:0 0 12px;font-size:12px;color:#94a3b8;text-transform:uppercase;letter-spacing:2px;font-weight:700;font-family:Arial,sans-serif;">Request Details</p>
            <table width="100%" cellpadding="8" cellspacing="0" border="0" style="background-color:#f8fafc;border-radius:8px;margin-bottom:24px;">
              <tr>
                <td style="font-size:13px;color:#64748b;font-family:Arial,sans-serif;border-bottom:1px solid #e2e8f0;">Date</td>
                <td style="font-size:13px;color:#1e293b;font-weight:600;text-align:right;font-family:Arial,sans-serif;border-bottom:1px solid #e2e8f0;">' . $date . '</td>
              </tr>
              <tr>
                <td style="font-size:13px;color:#64748b;font-family:Arial,sans-serif;border-bottom:1px solid #e2e8f0;">Time</td>
                <td style="font-size:13px;color:#1e293b;font-weight:600;text-align:right;font-family:Arial,sans-serif;border-bottom:1px solid #e2e8f0;">' . $time . ' (IST)</td>
              </tr>
              <tr>
                <td style="font-size:13px;color:#64748b;font-family:Arial,sans-serif;">Sent to</td>
                <td style="font-size:13px;color:#1e3a8a;font-weight:600;text-align:right;font-family:Arial,sans-serif;">' . $safe_email . '</td>
              </tr>
            </table>

            <!-- SECURITY NOTE -->
            <table width="100%" cellpadding="0" cellspacing="0" border="0">
              <tr>
                <td style="background-color:#fffbeb;border-left:3px solid #f59e0b;border-radius:0 6px 6px 0;padding:14px 16px;">
                  <p style="margin:0 0 6px;font-size:13px;color:#92400e;font-weight:700;font-family:Arial,sans-serif;">Security Notice</p>
                  <p style="margin:2px 0;font-size:13px;color:#78350f;font-family:Arial,sans-serif;">- Never share this code with anyone</p>
                  <p style="margin:2px 0;font-size:13px;color:#78350f;font-family:Arial,sans-serif;">- Our team will never ask for your OTP</p>
                  <p style="margin:2px 0;font-size:13px;color:#78350f;font-family:Arial,sans-serif;">- If you did not request this, ignore this email</p>
                </td>
              </tr>
            </table>

          </td>
        </tr>
      </table>

      <!-- FOOTER -->
      <table width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
          <td style="background-color:#f8fafc;border-top:1px solid #e2e8f0;border-radius:0 0 12px 12px;padding:20px 40px;text-align:center;">
            <p style="margin:0 0 4px;font-size:12px;color:#94a3b8;font-family:Arial,sans-serif;">This is an automated message. Please do not reply to this email.</p>
            <p style="margin:0;font-size:12px;color:#94a3b8;font-family:Arial,sans-serif;">
              <strong style="color:#1e3a8a;">Nearby Services Finder</strong> &nbsp;|&nbsp; College Project &nbsp;|&nbsp; &copy; ' . $year . '
            </p>
          </td>
        </tr>
      </table>

    </td>
  </tr>

  <!-- BOTTOM TEXT -->
  <tr>
    <td align="center" style="padding-top:16px;">
      <p style="margin:0;font-size:12px;color:#94a3b8;font-family:Arial,sans-serif;">If you did not request a password reset, no action is needed.</p>
    </td>
  </tr>

</table>
</td></tr>
</table>

</body>
</html>';

        $mail->AltBody = "Hello $user_name,\n\nYour OTP for Nearby Services Finder is: $otp\n\nValid for 3 minutes only. Do not share this with anyone.\n\nDate: $date | Time: $time\n\nNearby Services Finder - College Project";

        $mail->send();
        return true;

    } catch (Exception $e) {
        $log_dir = __DIR__ . '/logs';
        if (!file_exists($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        file_put_contents($log_dir . '/email_errors.log', date('Y-m-d H:i:s') . " - Error: {$mail->ErrorInfo}\n", FILE_APPEND);
        return false;
    }
}

function generateOTP() {
    return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}

function saveOTP($conn, $email, $otp, $user_type = 'user') {
    $stmt = $conn->prepare("DELETE FROM password_reset_otp WHERE email = ? AND user_type = ?");
    $stmt->bind_param("ss", $email, $user_type);
    $stmt->execute();

    $stmt = $conn->prepare("INSERT INTO password_reset_otp (email, otp, user_type, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 3 MINUTE))");
    $stmt->bind_param("sss", $email, $otp, $user_type);
    return $stmt->execute();
}

function verifyOTP($conn, $email, $otp, $user_type = 'user') {
    $stmt = $conn->prepare("SELECT * FROM password_reset_otp WHERE email = ? AND otp = ? AND user_type = ? AND is_used = 0 AND expires_at > CURRENT_TIMESTAMP ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("sss", $email, $otp, $user_type);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $stmt = $conn->prepare("UPDATE password_reset_otp SET is_used = 1 WHERE email = ? AND otp = ?");
        $stmt->bind_param("ss", $email, $otp);
        $stmt->execute();
        return true;
    }
    return false;
}
?>
