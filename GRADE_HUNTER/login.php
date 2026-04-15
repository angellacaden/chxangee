<?php
session_start();
include "config/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // =========================
    // STUDENT CHECK
    // =========================
    $stmt = $conn->prepare("SELECT * FROM students WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();

        // NO HASH (as requested)
        if ($password == trim($user['password'])) {

            $_SESSION['id'] = $user['id'];
            $_SESSION['user'] = $user['name'];
            $_SESSION['role'] = 'student';
            $_SESSION['course'] = $user['course'];

            // ✅ IMPORTANT (IBALIK ITO)
        $_SESSION['profile_pic'] = !empty($user['profile_pic']) 
        ? $user['profile_pic'] 
        : 'default.jpg';

            header("Location: students/student_dashboard.php");
            exit;

        } else {
            $error = "Wrong password!";
        }

    } else {

        // =========================
        // ADMIN CHECK
        // =========================
        $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $admin = $result->fetch_assoc();

            // NO HASH
            if ($password == trim($admin['password'])) {

                $_SESSION['id'] = $admin['id'];
                $_SESSION['user'] = $admin['name'];
                $_SESSION['role'] = 'admin';
                $_SESSION['course'] = $admin['course'];
                $_SESSION['profile_pic'] = $admin['profile_pic']; // dynamic

                header("Location: admin/admin_dashboard.php");
                exit;

            } else {
                $error = "Wrong password!";
            }

        } else {
            $error = "User not found!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Login - OLSHCO</title>
<link rel="stylesheet" href="style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="auth-body">

<!-- HEADER -->
<header class="header">
    <div class="container header-content">
        <div class="branding">
            <img src="images/olshco_logo.jpg" class="logo" alt="OLSHCO Logo">
            <div>
                <h1>Our Lady of the Sacred Heart College of Guimba</h1>
                <p class="subtitle">Certificate of Grades Management System</p>
            </div>
        </div>
        <nav class="nav">
            <a href="index.php">Back</a>
        </nav>
    </div>
</header>

<div class="auth-wrapper">
    <div class="form-container">
        <h2>Login</h2>
        <?php if ($error != "") { echo '<div class="error-msg">'.$error.'</div>'; } ?>
        <form method="POST">
            <input type="email" name="email" placeholder="Email" required>
            <div class="password-field">
                <input type="password" name="password" placeholder="Password" required>
                <span class="eye-icon"><i class="fa-solid fa-eye"></i></span>
            </div>
            <button type="submit">Login</button>
        </form>
        <div class="form-footer">
            <p>No account? <a href="register.php">Register</a></p>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.password-field').forEach(field => {
    const input = field.querySelector('input');
    const wrapper = field.querySelector('.eye-icon');
    const icon = wrapper.querySelector('i');
    wrapper.addEventListener('click', () => {
        if(input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye','fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash','fa-eye');
        }
    });
});
</script>

</body>
</html>