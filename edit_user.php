<?php
session_start();
include 'database.php';

// Security Check
if(!isset($_SESSION['auth']) || $_SESSION['role'] !== 'admin'){
    header("Location: login.php"); exit(0);
}

$id = $_GET['id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id = '$id'"));

if(isset($_POST['update_user_btn'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $role = $_POST['role'];

    $query = "UPDATE users SET name='$name', email='$email', phone='$phone', role='$role' WHERE id='$id'";
    if(mysqli_query($conn, $query)) {
        header("Location: admin_dashboard.php?msg=User Updated Successfully");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body { background: #020617; color: white; padding: 50px; }</style>
</head>
<body>
    <div class="container" style="max-width: 500px; background: #1e293b; padding: 30px; border-radius: 20px;">
        <h4>Edit User/Provider</h4>
        <form method="POST">
            <div class="mb-3">
                <label>Name</label>
                <input type="text" name="name" value="<?= $user['name'] ?>" class="form-control">
            </div>
            <div class="mb-3">
                <label>Email</label>
                <input type="email" name="email" value="<?= $user['email'] ?>" class="form-control">
            </div>
            <div class="mb-3">
                <label>Phone</label>
                <input type="text" name="phone" value="<?= $user['phone'] ?>" class="form-control">
            </div>
            <div class="mb-3">
                <label>Role</label>
                <select name="role" class="form-control">
                    <option value="user" <?= $user['role'] == 'user' ? 'selected' : '' ?>>User</option>
                    <option value="provider" <?= $user['role'] == 'provider' ? 'selected' : '' ?>>Provider</option>
                    <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            <button type="submit" name="update_user_btn" class="btn btn-primary w-100">Update Profile</button>
            <a href="admin_dashboard.php" class="btn btn-link w-100 text-white mt-2">Cancel</a>
        </form>
    </div>
</body>
</html>