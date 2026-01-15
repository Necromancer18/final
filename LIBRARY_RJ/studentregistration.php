<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "login_system";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration | Library Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* GLOBAL */
        * { margin:0; padding:0; box-sizing:border-box; font-family: "Segoe UI", Arial, sans-serif; }
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #1e3c72, #2a5298);
            color: #fff;
        }

        /* NAVBAR */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
            box-shadow: 0 0 20px rgba(30,60,114,0.5);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .nav-logo { font-size: 20px; font-weight: 700; color: #ffffff; text-shadow: 0 0 5px rgba(30,60,114,0.7);}
        .nav-logo i { margin-right: 10px; color: #00d4ff; }
        .nav-links a { color: #fff; text-decoration: none; margin-left: 25px; font-weight: 500; transition: 0.3s; position: relative; }
        .nav-links a::after { content: ''; display: block; height: 2px; width: 0%; background: #00d4ff; transition: 0.3s; position: absolute; bottom: -5px; left: 0; }
        .nav-links a:hover::after { width: 100%; }
        .nav-links a.logout { color: #ff4c4c; }

        /* FORM WRAPPER */
        .wrapper {
            max-width: 900px;
            margin: 60px auto;
            background: rgba(255, 255, 255, 0.05);
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 0 25px rgba(30, 60, 114, 0.5);
            backdrop-filter: blur(10px);
            color: #ffffff;
        }

        .wrapper h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 28px;
            color: #fff;
            text-shadow: 0 0 10px rgba(0, 212, 255, 0.7);
        }

        /* Horizontal form fields */
        .wrapper form {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }

        .wrapper form .form-group {
            flex: 1 1 45%; /* two fields per row */
            display: flex;
            flex-direction: column;
        }

        .wrapper form label {
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 14px;
            color: #cce7ff;
        }

        .wrapper form input,
        .wrapper form select {
            padding: 12px 15px;
            border: none;
            border-radius: 8px;
            background: rgba(255, 255, 255, 0.1);
            color: black;
            font-size: 14px;
            transition: 0.3s;
        }

        .wrapper form input:focus,
        .wrapper form select:focus {
            outline: none;
            background: rgba(0, 212, 255, 0.15);
            box-shadow: 0 0 10px rgba(0, 212, 255, 0.5);
        }

        /* Submit button spans full width */
        .wrapper form .btn {
            width: 100%;
            padding: 15px;
            margin-top: 10px;
            background: #00d4ff;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            box-shadow: 0 5px 15px rgba(0, 212, 255, 0.5);
        }

        .wrapper form .btn:hover {
            background: #00bfff;
            box-shadow: 0 8px 20px rgba(0, 212, 255, 0.7);
            transform: translateY(-2px);
        }

        /* FOOTER */
        footer {
            text-align: center;
            margin: 40px 0 20px 0;
            color: #cce7ff;
            font-size: 14px;
        }

        /* POPUP ALERTS */
        .alert {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(0,212,255,0.9);
            padding: 15px 20px;
            border-radius: 8px;
            color: #fff;
            font-weight: bold;
            box-shadow: 0 0 20px rgba(0,212,255,0.7);
            animation: fadeInOut 3s forwards;
            z-index: 200;
        }
        @keyframes fadeInOut {
            0% { opacity: 0; transform: translateY(-20px);}
            10% { opacity: 1; transform: translateY(0);}
            90% { opacity: 1; transform: translateY(0);}
            100% { opacity: 0; transform: translateY(-20px);}
        }

        /* Responsive */
        @media (max-width: 768px) {
            .wrapper form .form-group { flex: 1 1 100%; }
            .nav-links a { margin-left: 15px; font-size: 14px; }
        }
    </style>
</head>

<body>

<!-- POPUP MESSAGE SYSTEM -->
<?php
if (isset($_GET['success'])) {
    echo "<div class='alert'>✔ Student Successfully Registered!</div>";
}
if (isset($_GET['exists'])) {
    echo "<div class='alert'>⚠ Student Already Exists in the System!</div>";
}
if (isset($_GET['error'])) {
    echo "<div class='alert'>❌ Error: Student Not Registered!</div>";
}
?>

<!-- NAVIGATION BAR -->
<nav class="navbar">
    <div class="nav-logo">
        <i class="fas fa-book"></i> SOUTHERN CITY COLLEGES
    </div>

    <div class="nav-links">
        <a href="dash.php">Dashboard</a>
        <a href="studentregistration.php">Student Register</a>
        <a href="student_list.php">Student List</a>
        <a href="book_register.php">Book Register</a>
        <a href="book_list.php">Book List</a>
        <a href="book_borrow.php">Book Borrow/return</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<!-- STUDENT REGISTRATION FORM -->
<div class="wrapper">
    <h2>STUDENT REGISTRATION</h2>

    <form method="POST" action="student_register_process.php">
        <div class="form-group">
            <label>ID NO:</label>
            <input type="text" name="id_no" required>
        </div>

        <div class="form-group">
            <label>NAME:</label>
            <input type="text" name="name" required>
        </div>

        <div class="form-group">
            <label>ADDRESS:</label>
            <input type="text" name="address" required>
        </div>

        <div class="form-group">
            <label>AGE:</label>
            <input type="number" name="age" required>
        </div>

        <div class="form-group">
            <label>GENDER:</label>
            <select name="gender" required>
                <option value="">--Select--</option>
                <option>Male</option>
                <option>Female</option>
                <option>Other</option>
            </select>
        </div>

        <div class="form-group">
            <label>COURSE:</label>
            <input type="text" name="course" required>
        </div>

        <div class="form-group">
            <label>CIVIL STATUS:</label>
            <select name="civil_status" required>
                <option value="">--Select--</option>
                <option>Single</option>
                <option>Married</option>
                <option>Widowed</option>
            </select>
        </div>

        <div class="form-group">
            <label>USERNAME:</label>
            <input type="text" name="username" required>
        </div>

        <div class="form-group">
            <label>PASSWORD:</label>
            <input type="password" name="password" required>
        </div>

        <button class="btn" type="submit">Register Student</button>
    </form>
</div>

<footer>
    © <?php echo date("Y"); ?> develop by RJ.
</footer>

</body>
</html>
