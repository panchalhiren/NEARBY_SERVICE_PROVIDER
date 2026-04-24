<?php
require_once 'config.php';
require_once 'database.php';
session_start();

// Define escape function if not already defined
if (!function_exists('escape')) {
    function escape($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
}

if (!isset($_SESSION['user_id']) && !isset($_SESSION['provider_id'])) {
    header('location:login.php');
    exit;
}

$db_id = isset($_GET['db_id']) ? (int)$_GET['db_id'] : 0;
$place_id = isset($_GET['place_id']) ? trim($_GET['place_id']) : '';
$shop_name = isset($_GET['shop_name']) ? trim($_GET['shop_name']) : 'Service Provider';
$base_price = 499;

if ($db_id > 0) {
    $stmt = $conn->prepare("SELECT service_price, name FROM providers WHERE id = ?");
    $stmt->bind_param("i", $db_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        if (!empty($row['service_price'])) {
            $base_price = (int)$row['service_price'];
        }
        if (!empty($row['name'])) {
            $shop_name = htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8');
        }
    }
    $stmt->close();
}

$tax = 50;
$total = $base_price + $tax;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Booking Details</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); 
            color: white; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }
        .orb { position: fixed; border-radius: 50%; filter: blur(80px); opacity: 0.2; animation: float 20s infinite; z-index: 0; }
        .orb1 { width: 350px; height: 350px; background: #38bdf8; top: -100px; right: -100px; }
        .orb2 { width: 300px; height: 300px; background: #a855f7; bottom: -100px; left: -100px; animation-delay: 7s; }
        @keyframes float { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(30px, -30px); } }
        
        .content-wrapper { position: relative; z-index: 10; }
        .header { padding: 20px; display: flex; align-items: center; gap: 15px; }
        .header a { color: white; font-size: 24px; text-decoration: none; }
        .header h5 { margin: 0; font-weight: 700; font-size: 20px; }
        
        .booking-card { 
            background: rgba(255, 255, 255, 0.05); 
            backdrop-filter: blur(20px); 
            border-radius: 25px; 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            padding: 25px; 
            margin: 0 15px 80px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .provider-badge { 
            background: rgba(56, 189, 248, 0.1); 
            border: 1px solid rgba(56, 189, 248, 0.3); 
            border-radius: 15px; 
            padding: 15px; 
            margin-bottom: 25px;
            text-align: center;
        }
        .provider-badge .name { font-size: 18px; font-weight: 700; color: #38bdf8; }
        .provider-badge .label { font-size: 11px; color: #94a3b8; text-transform: uppercase; letter-spacing: 1px; }
        
        .section-label { 
            font-size: 11px; 
            font-weight: 700; 
            color: #94a3b8; 
            letter-spacing: 1px; 
            margin-bottom: 10px; 
            display: block; 
            text-transform: uppercase;
        }
        
        .custom-input { 
            background: rgba(255, 255, 255, 0.05); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            border-radius: 15px; 
            color: white; 
            padding: 14px; 
            width: 100%; 
            margin-bottom: 18px; 
            font-size: 15px; 
            transition: all 0.3s;
        }
        .custom-input:focus { 
            border-color: #38bdf8; 
            outline: none; 
            background: rgba(255, 255, 255, 0.08); 
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.1);
        }
        .custom-input::placeholder { color: #64748b; }
        input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(1); cursor: pointer; }
        
        .time-slot-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 20px; }
        .time-slot { 
            background: rgba(255, 255, 255, 0.05); 
            border: 1px solid rgba(255, 255, 255, 0.1); 
            border-radius: 12px; 
            padding: 14px 8px; 
            text-align: center; 
            font-size: 12px; 
            font-weight: 600;
            cursor: pointer; 
            transition: all 0.2s;
        }
        .time-slot:hover:not(.booked) { background: rgba(56, 189, 248, 0.1); border-color: #38bdf8; }
        .time-slot.booked { 
            background: rgba(239, 68, 68, 0.1); 
            border-color: rgba(239, 68, 68, 0.3); 
            color: #ef4444; 
            cursor: not-allowed; 
            opacity: 0.6;
        }
        .time-slot.active { 
            background: linear-gradient(135deg, #38bdf8, #3b82f6); 
            border-color: #38bdf8; 
            font-weight: 700; 
            box-shadow: 0 5px 15px rgba(56, 189, 248, 0.4); 
            color: white;
        }
        .time-slot small { display: block; font-size: 10px; margin-top: 3px; opacity: 0.8; }
        
        .price-box { 
            background: rgba(0, 0, 0, 0.3); 
            border-radius: 18px; 
            padding: 18px; 
            margin-bottom: 20px;
            border: 1px solid rgba(255, 255, 255, 0.05);
        }
        .price-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; color: #94a3b8; }
        .price-total { 
            display: flex; 
            justify-content: space-between; 
            font-weight: 700; 
            font-size: 18px; 
            padding-top: 12px; 
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        .price-total .amount { color: #38bdf8; font-size: 22px; }
        
        .btn-confirm { 
            background: linear-gradient(135deg, #38bdf8, #3b82f6); 
            border: none; 
            border-radius: 15px; 
            padding: 16px; 
            width: 100%; 
            color: white; 
            font-weight: 700; 
            font-size: 16px;
            box-shadow: 0 10px 30px rgba(56, 189, 248, 0.3); 
            transition: all 0.3s;
            cursor: pointer;
        }
        .btn-confirm:hover { transform: translateY(-2px); box-shadow: 0 15px 40px rgba(56, 189, 248, 0.4); }
        .btn-confirm:active { transform: translateY(0); }
    </style>
</head>
<body>
<div class="orb orb1"></div>
<div class="orb orb2"></div>

<div class="content-wrapper">
    <div class="header">
        <a href="javascript:history.back()"><i class="bi bi-arrow-left"></i></a>
        <h5>Booking Details</h5>
    </div>

    <div class="booking-card">
        <div class="provider-badge">
            <div class="label">Service Provider</div>
            <div class="name"><?php echo escape($shop_name); ?></div>
        </div>

        <form action="process_booking.php" method="POST" id="bookingForm">
            <input type="hidden" name="db_id" id="db_id" value="<?php echo (int)$db_id; ?>">
            <input type="hidden" name="place_id" value="<?php echo escape($place_id); ?>">
            <input type="hidden" name="shop_name" value="<?php echo escape($shop_name); ?>">
            <input type="hidden" name="total_price" value="<?php echo (int)$total; ?>">

            <span class="section-label">Your Information</span>
            <input type="text" name="user_name" class="custom-input" placeholder="Full Name" required minlength="3">
            <input type="tel" name="user_phone" class="custom-input" placeholder="Phone Number" required pattern="[0-9]{10}" maxlength="10">

            <span class="section-label">Service Address</span>
            <textarea name="user_address" class="custom-input" rows="3" placeholder="Flat No, Building, Area, Landmark..." required minlength="10"></textarea>

            <span class="section-label">Schedule Date</span>
            <input type="date" name="booking_date" id="booking_date" class="custom-input" required min="<?php echo date('Y-m-d'); ?>">

            <span class="section-label">Select Time Slot</span>
            <div class="time-slot-grid" id="slots_container">
                <div class="text-center py-3" style="grid-column: span 3; color: #64748b; font-size: 13px;">Select a date to see available slots</div>
            </div>
            <input type="hidden" name="selected_time" id="selected_time" required>

            <div class="price-box">
                <div class="price-row">
                    <span>Base Price</span>
                    <span>₹<?php echo $base_price; ?></span>
                </div>
                <div class="price-row">
                    <span>Visiting Charges</span>
                    <span>₹<?php echo $tax; ?></span>
                </div>
                <div class="price-total">
                    <span>Total Amount</span>
                    <span class="amount">₹<?php echo $total; ?></span>
                </div>
            </div>

            <button type="submit" name="confirm_booking_btn" class="btn-confirm">
                <i class="bi bi-check-circle me-2"></i>Confirm Booking
            </button>
        </form>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        const allSlots = ["09:00 AM", "11:00 AM", "01:00 PM", "03:00 PM", "05:00 PM", "07:00 PM", "09:00 PM", "10:00 PM", "11:00 PM"];

        function isPastTime(slot, selectedDate) {
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            var bookingDate = new Date(selectedDate);
            bookingDate.setHours(0, 0, 0, 0);
            
            if (bookingDate.getTime() > today.getTime()) return false;
            
            var now = new Date();
            var [time, period] = slot.split(' ');
            var [hours, minutes] = time.split(':').map(Number);
            if (period === 'PM' && hours !== 12) hours += 12;
            if (period === 'AM' && hours === 12) hours = 0;
            
            var slotTime = new Date();
            slotTime.setHours(hours, minutes, 0, 0);
            
            return slotTime <= now;
        }

        $('#booking_date').on('change', function() {
            var date = $(this).val();
            var dbId = $('#db_id').val();

            if(date) {
                $.ajax({
                    url: 'check_slots.php',
                    type: 'POST',
                    data: {date: date, db_id: dbId},
                    success: function(response) {
                        var bookedSlots = JSON.parse(response);
                        var html = '';

                        allSlots.forEach(function(slot) {
                            var isBooked = bookedSlots.includes(slot);
                            var isPast = isPastTime(slot, date);
                            var statusClass = (isBooked || isPast) ? 'booked' : '';
                            var label = isBooked ? '<br><small>Full</small>' : (isPast ? '<br><small>Past</small>' : '');
                            html += `<div class="time-slot ${statusClass}" data-slot="${slot}">${slot}${label}</div>`;
                        });

                        $('#slots_container').html(html);
                        $('#selected_time').val(''); 
                    }
                });
            }
        });

        $(document).on('click', '.time-slot', function() {
            if ($(this).hasClass('booked')) return;
            $('.time-slot').removeClass('active');
            $(this).addClass('active');
            $('#selected_time').val($(this).data('slot'));
        });
    });
</script>

</body>
</html>