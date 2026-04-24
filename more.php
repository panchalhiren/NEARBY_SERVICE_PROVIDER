<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
<title>More</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
.more-item {
  padding: 15px;
  border-bottom: 1px solid #eee;
}
.more-item a {
  text-decoration: none;
  color: #333;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.more-item i {
  width: 25px;
}
</style>
</head>

<body>

<nav class="navbar navbar-dark bg-primary">
  <span class="navbar-brand mx-auto">More</span>
</nav>

<div class="container mt-3">

  <div class="more-item"><a href="user_dashboard.php"><span><i class="fa fa-user"></i> My Profile</span><i class="fa fa-angle-right"></i></a></div>
  <div class="more-item"><a href="#"><span><i class="fa fa-heart"></i> Saved Services</span><i class="fa fa-angle-right"></i></a></div>
  <div class="more-item"><a href="#"><span><i class="fa fa-list"></i> My Bookings</span><i class="fa fa-angle-right"></i></a></div>
  <div class="more-item"><a href="#"><span><i class="fa fa-map-marker-alt"></i> Saved Locations</span><i class="fa fa-angle-right"></i></a></div>

  <hr>

  <div class="more-item"><a href="#"><span><i class="fa fa-headset"></i> Help & Support</span><i class="fa fa-angle-right"></i></a></div>
  <div class="more-item"><a href="provider_register.php"><span><i class="fa fa-briefcase"></i> Become a Service Provider</span><i class="fa fa-angle-right"></i></a></div>
  <div class="more-item"><a href="about.php"><span><i class="fa fa-info-circle"></i> About Us</span><i class="fa fa-angle-right"></i></a></div>
  <div class="more-item"><a href="privacy.php"><span><i class="fa fa-shield-alt"></i> Privacy Policy</span><i class="fa fa-angle-right"></i></a></div>
  <div class="more-item"><a href="terms.php"><span><i class="fa fa-file-contract"></i> Terms & Conditions</span><i class="fa fa-angle-right"></i></a></div>

  <hr>

  <div class="more-item text-danger">
    <a href="logout.php" class="text-danger">
      <span><i class="fa fa-sign-out-alt"></i> Logout</span>
    </a>
  </div>

</div>

</body>
</html>
