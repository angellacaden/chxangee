<?php
include "config/db.php";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($conn->real_escape_string($_POST['name']));
    $school_id = trim($conn->real_escape_string($_POST['school_id']));
    $email = trim($conn->real_escape_string($_POST['email']));
    $password = trim($_POST['password']); // plain text
    $course = trim($conn->real_escape_string($_POST['course']));

    $check = $conn->query("SELECT * FROM students WHERE email='$email'");
    if ($check->num_rows > 0) {
        $error = "Email already registered!";
    } else {
        $sql = "INSERT INTO students (name, school_id, email, password, course)
                VALUES ('$name','$school_id','$email','$password','$course')";
        if ($conn->query($sql)) {
            header("Location: login.php?success=1");
            exit;
        } else {
            $error = "Registration failed!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Register - OLSHCO</title>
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
        <h2>Student Registration</h2>
        <?php if ($error != "") { echo '<div class="error-msg">'.$error.'</div>'; } ?>

        <form method="POST">
            <input type="text" name="name" placeholder="Full Name" required>
            <input type="text" name="school_id" placeholder="School ID" required>
            <input type="email" name="email" placeholder="Email" required>
            <div class="password-field">
                <input type="password" name="password" placeholder="Password" required>
                <span class="eye-icon"><i class="fa-solid fa-eye"></i></span>
            </div>
            <select name="course" required>
                <option value="">Select Course</option>
                <option>BSIT</option>
                <option>BSED</option>
                <option>BSHM</option>
                <option>BSOD</option>
                <option>BSCRIM</option>
            </select>
            <button type="submit">Register</button>
        </form>
        <p>Already have an account? <a href="login.php">Login</a></p>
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