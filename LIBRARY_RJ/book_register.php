<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION["user"])) {
    header("Location: index.php");
    exit();
}

$username = $_SESSION["user"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book Register | Library Portal</title>

<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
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
    max-width: 600px;
    margin: 80px auto 50px;
    background: rgba(255,255,255,0.05);
    backdrop-filter: blur(10px);
    padding: 30px 40px;
    border-radius: 15px;
    box-shadow: 0 0 25px rgba(30,60,114,0.5);
}

.wrapper h2 {
    text-align: center;
    font-size: 32px;
    margin-bottom: 30px;
    color: #00d4ff;
    text-shadow: 0 0 10px rgba(30,60,114,0.7);
}

label {
    font-size: 16px;
    font-weight: 600;
    display: block;
    margin-bottom: 5px;
    color: #fff;
}

input, select {
    width: 100%;
    padding: 12px 15px;
    margin-bottom: 20px;
    border-radius: 10px;
    border: none;
    outline: none;
    background: rgba(255,255,255,0.1);
    color: white;
    font-size: 16px;
}

input::placeholder {
    color: rgba(255,255,255,0.7);
}

select {
    color: #fff;
}

/* BUTTON */
.btn {
    width: 100%;
    background: linear-gradient(135deg, #1e3c72, #2a5298);
    color: #fff;
    padding: 15px;
    font-size: 18px;
    border-radius: 30px;
    border: none;
    cursor: pointer;
    font-weight: bold;
    transition: 0.3s, box-shadow 0.3s;
    box-shadow: 0 0 15px rgba(30,60,114,0.5);
}

.btn:hover {
    background: linear-gradient(135deg, #2a5298, #1e3c72);
    box-shadow: 0 0 25px rgba(0,212,255,0.7);
}

/* ERROR MESSAGES */
.errors {
    background: rgba(255,0,0,0.25);
    padding: 10px;
    border-radius: 8px;
    margin-bottom: 15px;
    color: #fff;
    font-weight: bold;
}

/* FOOTER */
footer {
    text-align: center;
    margin-top: 50px;
    color: white;
    font-weight: bold;
}

/* MODAL */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(30, 60, 114, 0.8);
    backdrop-filter: blur(5px);
}

.modal-content {
    background: linear-gradient(135deg, #1e3c72, #2a5298);
    margin: 15% auto;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 0 25px rgba(0, 212, 255, 0.5);
    width: 90%;
    max-width: 400px;
    text-align: center;
    color: #fff;
    animation: modalFadeIn 0.5s ease;
}

@keyframes modalFadeIn {
    from { opacity: 0; transform: scale(0.8); }
    to { opacity: 1; transform: scale(1); }
}

.modal-content h3 {
    font-size: 24px;
    margin-bottom: 15px;
    color: #00d4ff;
}

.modal-content p {
    font-size: 16px;
    margin-bottom: 20px;
}

.modal-btn {
    background: #00d4ff;
    color: #1e3c72;
    padding: 10px 20px;
    border: none;
    border-radius: 25px;
    cursor: pointer;
    font-weight: bold;
    transition: 0.3s;
}

.modal-btn:hover {
    background: #fff;
    color: #2a5298;
}
</style>
</head>
<body>

<!-- NAVIGATION BAR -->
<nav class="navbar">
    <div class="nav-left">
        <div class="nav-logo"><i class="fas fa-book"></i> SOUTHERN CITY COLLEGES</div>
    </div>
    <div class="nav-links">
        <a href="dash.php">Dashboard</a>
        <a href="studentregistration.php">Student Registration</a>
        <a href="student_list.php">Student List</a>
        <a href="book_register.php">Book Register</a>
        <a href="book_list.php">Book List</a>
        <a href="book_borrow.php">Book Borrow/Return</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<!-- FORM WRAPPER -->
<div class="wrapper">
    <h2>Register New Book</h2>
    <form method="POST" action="process_book_register.php">
        <label>Book ID</label>
        <input type="text" name="book_id" placeholder="Enter Book ID" required>

        <label>Title</label>
        <input type="text" name="title" placeholder="Enter Book Title" required>

        <label>Author</label>
        <input type="text" name="author" placeholder="Enter Author Name" required>

        <label>Publisher</label>
        <input type="text" name="publisher" placeholder="Enter Publisher">

        <label>Year</label>
        <input type="number" name="year" min="1900" max="<?= date('Y') ?>" placeholder="e.g. 2023">

        <label>Quantity</label>
        <input type="number" name="quantity" min="1" value="1">

        <button class="btn" type="submit"><i class="fas fa-plus-circle"></i> Register Book</button>
    </form>
</div>

<footer>
    Developed by RJ. <?= date("Y") ?>
</footer>

<!-- SUCCESS MODAL -->
<div id="successModal" class="modal">
    <div class="modal-content">
        <h3><i class="fas fa-check-circle"></i> Success!</h3>
        <p>Book registered successfully!</p>
        <button class="modal-btn" onclick="closeModal()">OK</button>
    </div>
</div>

<script>
function showModal() {
    document.getElementById('successModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('successModal').style.display = 'none';
}

window.onload = function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('success')) {
        showModal();
    } else if (urlParams.has('error')) {
        const errorMsg = decodeURIComponent(urlParams.get('error'));
        alert('Error: ' + errorMsg);
    }
};
</script>

</body>
</html>
