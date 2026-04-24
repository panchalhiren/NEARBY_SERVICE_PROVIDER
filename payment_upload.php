<?php
include 'database.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($booking_id == 0) {
    die("<div style='color:white; background:#0f172a; height:100vh; display:flex; align-items:center; justify-content:center;'>Invalid booking ID</div>");
}

// Fetch booking and provider details using prepared statement
$stmt = $conn->prepare("SELECT b.service_price, b.status, p.name as provider_name, p.upi_id, p.phone as provider_phone 
        FROM bookings b 
        JOIN providers p ON b.provider_id = p.id 
        WHERE b.id = ? AND b.user_id = ?");
$stmt->bind_param("ii", $booking_id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) { 
    die("<div style='color:white; background:#0f172a; height:100vh; display:flex; align-items:center; justify-content:center; flex-direction:column;'><h3>Booking not found!</h3><a href='my_bookings.php' style='color:#38bdf8; margin-top:20px;'>Go to My Bookings</a></div>"); 
}

// Check if already paid
if(strtolower($data['status']) == 'paid') {
    header("Location: review.php?msg=already_paid");
    exit();
}

$upi = $data['upi_id']; 
$amount = $data['service_price']; 
$p_name = $data['provider_name'];
$p_phone = $data['provider_phone'];

// UPI Deep Link
$upi_link = "upi://pay?pa=" . $upi . "&pn=" . urlencode($p_name) . "&am=" . $amount . "&cu=INR&tn=" . urlencode("Payment for Booking #" . $booking_id);

// QR Generator API Link
$qr_api_url = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($upi_link);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - ₹<?= $amount ?> to <?= htmlspecialchars($p_name) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
            color: white; 
            font-family: 'Poppins', sans-serif;
            min-height: 100vh;
            padding: 20px;
        }
        
        .animated-bg {
            position: fixed;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: -1;
            overflow: hidden;
        }

        .glow-orb {
            position: absolute;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.2;
            animation: float 20s infinite ease-in-out;
        }

        .orb-1 { width: 300px; height: 300px; background: #10b981; top: -100px; right: -100px; }
        .orb-2 { width: 250px; height: 250px; background: #38bdf8; bottom: -50px; left: -50px; animation-delay: 5s; }

        @keyframes float {
            0%, 100% { transform: translate(0, 0); }
            50% { transform: translate(50px, -50px); }
        }
        
        .pay-container {
            max-width: 500px;
            margin: 0 auto;
        }
        
        .pay-card { 
            background: rgba(30, 41, 59, 0.8); 
            backdrop-filter: blur(20px);
            border-radius: 30px; 
            padding: 40px; 
            margin-top: 20px; 
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
        }
        
        .header-section {
            background: linear-gradient(135deg, #10b981, #059669);
            border-radius: 20px;
            padding: 25px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .amount-display {
            font-size: 3rem;
            font-weight: 800;
            color: white;
            text-shadow: 0 4px 10px rgba(0,0,0,0.3);
        }
        
        .provider-info { 
            background: rgba(56, 189, 248, 0.1); 
            border: 1px solid rgba(56, 189, 248, 0.3); 
            padding: 20px; 
            border-radius: 15px; 
            margin-bottom: 25px;
        }
        
        .qr-wrapper { 
            background: white; 
            padding: 20px; 
            border-radius: 20px; 
            display: inline-block;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            margin: 20px 0;
        }
        
        .qr-wrapper img {
            display: block;
            border-radius: 10px;
        }
        
        .payment-methods {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin: 20px 0;
        }
        
        .payment-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .upload-section {
            background: rgba(15, 23, 42, 0.6);
            border: 2px dashed rgba(56, 189, 248, 0.3);
            border-radius: 15px;
            padding: 25px;
            margin-top: 30px;
            transition: all 0.3s ease;
        }
        
        .upload-section:hover {
            border-color: rgba(56, 189, 248, 0.6);
            background: rgba(15, 23, 42, 0.8);
        }
        
        .form-control {
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: white;
            border-radius: 12px;
            padding: 12px;
        }
        
        .form-control:focus {
            background: rgba(15, 23, 42, 0.95);
            border-color: #38bdf8;
            color: white;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.1);
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #10b981, #059669);
            border: none;
            color: white;
            padding: 15px;
            border-radius: 12px;
            font-weight: 700;
            width: 100%;
            margin-top: 20px;
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);
            transition: all 0.3s ease;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 40px rgba(16, 185, 129, 0.4);
        }
        
        .btn-upi {
            background: linear-gradient(135deg, #6366f1, #4f46e5);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 12px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin: 15px 0;
            transition: all 0.3s ease;
        }
        
        .btn-upi:hover {
            transform: scale(1.05);
            color: white;
        }
        
        .info-badge {
            background: rgba(251, 191, 36, 0.1);
            border: 1px solid rgba(251, 191, 36, 0.3);
            color: #fbbf24;
            padding: 10px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            display: inline-block;
            margin: 15px 0;
        }
        
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin: 30px 0;
        }
        
        .step {
            flex: 1;
            text-align: center;
            position: relative;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: rgba(56, 189, 248, 0.2);
            border: 2px solid rgba(56, 189, 248, 0.5);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: 700;
            color: #38bdf8;
        }
        
        .step-label {
            font-size: 0.75rem;
            color: #94a3b8;
        }
        
        @media (max-width: 576px) {
            .pay-card { padding: 25px 20px; }
            .amount-display { font-size: 2rem; }
        }
    </style>
</head>
<body>

<!-- Animated Background -->
<div class="animated-bg">
    <div class="glow-orb orb-1"></div>
    <div class="glow-orb orb-2"></div>
</div>

<div class="pay-container">
    <!-- Header -->
    <div class="d-flex align-items-center mb-3">
        <a href="my_bookings.php" class="text-white me-3 fs-4" style="text-decoration: none;">
            <i class="bi bi-arrow-left-circle-fill"></i>
        </a>
        <div>
            <h5 class="mb-0 fw-bold">Complete Payment</h5>
            <small class="text-secondary">Booking #<?= $booking_id ?></small>
        </div>
    </div>

    <div class="pay-card text-center">
        <!-- Amount Display -->
        <div class="header-section">
            <p class="mb-2 small">Total Amount</p>
            <div class="amount-display">₹<?= $amount ?></div>
        </div>

        <!-- Provider Info -->
        <div class="provider-info text-start">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <p class="mb-1 text-white-50 small">Paying To</p>
                    <h6 class="fw-bold mb-0"><?= htmlspecialchars($p_name) ?></h6>
                </div>
                <a href="tel:<?= $p_phone ?>" class="btn btn-sm btn-outline-light rounded-pill">
                    <i class="bi bi-telephone me-1"></i>Call
                </a>
            </div>

        </div>

        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step">
                <div class="step-number">1</div>
                <div class="step-label">Scan QR</div>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-label">Pay Amount</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-label">Upload Proof</div>
            </div>
        </div>

        <!-- QR Code -->
        <div class="qr-wrapper">
            <img src="<?= $qr_api_url ?>" alt="Scan to Pay" width="300" height="300">
        </div>
        
        <!-- Payment Methods -->
        <div class="payment-methods">
            <div class="payment-icon" title="Google Pay">
                <i class="bi bi-google" style="color: #4285F4;"></i>
            </div>
            <div class="payment-icon" title="PhonePe">
                <i class="bi bi-phone" style="color: #5f259f;"></i>
            </div>
            <div class="payment-icon" title="Paytm">
                <i class="bi bi-wallet2" style="color: #00BAF2;"></i>
            </div>
            <div class="payment-icon" title="Any UPI App">
                <i class="bi bi-credit-card" style="color: #10b981;"></i>
            </div>
        </div>
        
        <p class="small text-secondary">Scan using any UPI app</p>

        <!-- UPI Button for Mobile -->
        <a href="<?= $upi_link ?>" class="btn-upi d-md-none">
            <i class="bi bi-phone me-2"></i>Pay via UPI App
        </a>

        <div class="info-badge">
            <i class="bi bi-shield-check me-2"></i>100% Secure Payment
        </div>

        <!-- Upload Section -->
        <div class="upload-section">
            <h6 class="fw-bold mb-3">
                <i class="bi bi-cloud-upload me-2 text-info"></i>Upload Payment Screenshot
            </h6>
            
            <form action="process_payment.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="booking_id" value="<?= $booking_id ?>">
                
                <div class="mb-3">
                    <label class="form-label small text-white-50 text-start d-block">
                        <i class="bi bi-image me-1"></i>Select Screenshot *
                    </label>
                    <input type="file" name="payment_ss" class="form-control" required accept="image/*">
                    <small class="text-secondary d-block mt-2">Max size: 5MB | Formats: JPG, PNG, GIF</small>
                </div>
                
                <button type="submit" name="submit_ss" class="btn-submit">
                    <i class="bi bi-check-circle me-2"></i>SUBMIT PAYMENT PROOF
                </button>
            </form>
        </div>

        <!-- Help Text -->
        <div class="mt-4">
            <p class="small text-secondary mb-2">
                <i class="bi bi-info-circle me-1"></i>After payment verification, your booking will be marked as complete
            </p>
        </div>
    </div>
</div>

</body>
</html>