<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION["user"])) {
    header("Location: index.php");
    exit();
}

// Database connection
$conn = new mysqli("localhost", "root", "", "login_system");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle deletion via modal
if (isset($_POST['delete_student'])) {
    $id = intval($_POST['id']);
    $conn->query("DELETE FROM students WHERE id=$id");
}

// Handle updating student
if (isset($_POST['update_student'])) {
    $id = intval($_POST['id']);
    $name = $conn->real_escape_string($_POST['name']);
    $address = $conn->real_escape_string($_POST['address']);
    $age = intval($_POST['age']);
    $gender = $conn->real_escape_string($_POST['gender']);
    $course = $conn->real_escape_string($_POST['course']);
    $civil_status = $conn->real_escape_string($_POST['civil_status']);
    $username = $conn->real_escape_string($_POST['username']);

    $conn->query("UPDATE students SET 
        name='$name',
        address='$address',
        age=$age,
        gender='$gender',
        course='$course',
        civil_status='$civil_status',
        username='$username'
        WHERE id=$id");
}

// Fetch all students
$result = $conn->query("SELECT * FROM students ORDER BY id DESC");

// Fetch users
$result_users = $conn->query("SELECT username FROM users WHERE username != 'admin'");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student List | Library Portal</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  .wrapper {
    width: 90%;
    max-width: 1200px;   /* keeps it from stretching too wide */
    margin: 100px auto 40px auto; /* top:100px, bottom:40px, auto left/right to center */
    background: rgba(255,255,255,0.15);
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.25);
}


* { margin:0; padding:0; box-sizing:border-box; font-family: "Segoe UI", Arial, sans-serif; }
body { min-height:100vh; background: linear-gradient(135deg,#1e3c72,#2a5298); color:#fff; }

/* Navbar */
.navbar { display:flex; justify-content:space-between; align-items:center; padding:15px 30px; background: rgba(255,255,255,0.05); backdrop-filter: blur(10px); box-shadow:0 0 20px rgba(30,60,114,0.5); position:sticky; top:0; z-index:100; }
.nav-logo { font-size:20px; font-weight:700; color:#fff; text-shadow:0 0 5px rgba(30,60,114,0.7); }
.nav-logo i { margin-right:10px; color:#00d4ff; }
.nav-links a { color:#fff; text-decoration:none; margin-left:25px; font-weight:500; transition:0.3s; position:relative; }
.nav-links a::after { content:''; display:block; height:2px; width:0%; background:#00d4ff; transition:0.3s; position:absolute; bottom:-5px; left:0; }
.nav-links a:hover::after { width:100%; }
.nav-links a.logout { color:#ff4c4c; }

/* Wrapper */
.wrapper { margin-top:140px; width:90%; margin:auto; background:none; padding:30px; }

/* Heading */
h2 { text-align:center; font-size:32px; margin-bottom:20px; }

/* Student Cards */
.student-list { display: flex; flex-wrap: wrap; gap: 20px; justify-content: center; margin-top: 20px; }
.student-card { background: rgba(255,255,255,0.1); border-radius: 10px; padding: 20px; width: 300px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); transition: transform 0.3s, box-shadow 0.3s; }
.student-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.3); }
.student-card h3 { margin: 0 0 10px 0; color: #00d4ff; }
.student-card p { margin: 5px 0; color: #fff; }
.student-card .actions { margin-top: 15px; text-align: center; }

/* Buttons */
.edit-btn, .delete-btn { padding:8px 15px; border:none; border-radius:5px; cursor:pointer; font-size:14px; text-decoration:none; }
.edit-btn { background:#00d4ff; color:#1e3c72; }
.delete-btn { background:#ff4c4c; color:#fff; }
.edit-btn:hover { background:#00bfff; }
.delete-btn:hover { background:#ff1a1a; }

/* Modal styling */
.modal { display:none; position:fixed; z-index:500; padding-top:100px; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.7); }
.modal-content { background:rgba(255,255,255,0.15); margin:auto; padding:30px; border-radius:10px; width:50%; color:#fff; box-shadow:0 4px 20px rgba(0,0,0,0.25); }
.close { color:#fff; float:right; font-size:28px; font-weight:bold; cursor:pointer; }
.close:hover { color:#ff4c4c; }
.modal input, .modal select { width:100%; padding:8px; margin:8px 0; border-radius:5px; border:none; }
.modal .btn { background:#00d4ff; color:#1e3c72; padding:10px 20px; border:none; border-radius:5px; cursor:pointer; }
.modal .btn:hover { background:#00bfff; margin-right:10px; }

/* Search Bar */
.search-container { position:relative; margin-bottom:20px; text-align:center; }
#searchInput { width:100%; max-width:400px; padding:10px 40px 10px 15px; border-radius:25px; border:none; background:rgba(255,255,255,0.2); color:#fff; font-size:16px; outline:none; }
#searchInput::placeholder { color:#cce7ff; }
.search-icon { position:absolute; right:15px; top:50%; transform:translateY(-50%); color:#00d4ff; }

/* Responsive Cards */
@media (max-width: 768px) {
    .student-card { width: 100%; }
    .wrapper { padding:20px; }
}

/* Modal Enhancements */
.modal-content { background:rgba(255,255,255,0.15); margin:auto; padding:30px; border-radius:10px; width:90%; max-width:500px; color:#fff; box-shadow:0 4px 20px rgba(0,0,0,0.25); animation:modalFadeIn 0.3s; }
@keyframes modalFadeIn { from { opacity:0; transform:scale(0.9); } to { opacity:1; transform:scale(1); } }
.modal input, .modal select { width:100%; padding:10px; margin:10px 0; border-radius:5px; border:none; background:rgba(255,255,255,0.2); color:#fff; }
.modal input::placeholder, .modal select { color:#cce7ff; }
.modal .btn { background:#00d4ff; color:#1e3c72; padding:12px 20px; border:none; border-radius:5px; cursor:pointer; margin-right:10px; transition:0.3s; }
.modal .btn:hover { background:#00bfff; transform:scale(1.05); }
.modal .delete-btn { background:#ff4c4c; color:#fff; }
.modal .delete-btn:hover { background:#ff1a1a; }

/* Modern Table Styles */
table {
    width: 100%;
    max-width: 100%;
    margin: 20px auto;
    background: rgba(255,255,255,0.1);
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0,0,0,0.3);
    backdrop-filter: blur(10px);
    border-collapse: collapse;
}

th, td {
    padding: 15px 20px;
    text-align: left;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    color: black;
    font-weight: 500;
    transition: all 0.3s ease;
}

th {
    background: linear-gradient(135deg, #00d4ff, #0099cc);
    color: white;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    position: sticky;
    top: 0;
    z-index: 10;
}

tr:nth-child(even) {
    background: rgba(255,255,255,0.05);
}

tr:hover {
    background: rgba(255,255,255,0.15);
    transform: scale(1.01);
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
}

td:last-child {
    text-align: center;
}

.edit-btn {
    background: linear-gradient(135deg, #00d4ff, #0099cc);
    color: #1e3c72;
    border: none;
    padding: 8px 16px;
    border-radius: 25px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0,212,255,0.3);
}

.edit-btn:hover {
    background: linear-gradient(135deg, #0099cc, #0077aa);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(0,212,255,0.4);
}

/* Responsive Table */
@media (max-width: 768px) {
    table {
        font-size: 14px;
    }

    th, td {
        padding: 10px 15px;
    }

    .edit-btn {
        padding: 6px 12px;
        font-size: 12px;
    }
}

/* Footer */
footer { text-align:center; margin:40px 0 20px 0; color:#cce7ff; font-size:14px; }
</style>
</head>
<body>

<nav class="navbar">
    <div class="nav-logo"><i class="fas fa-book"></i> SOUTHERN CITY COLLEGES</div>
    <div class="nav-links">
        <a href="dash.php">Dashboard</a>
        <a href="studentregistration.php">Student Registration</a>
        <a href="student_list.php">Student List</a>
        <a href="book_register.php">Book Register</a>
        <a href="book_list.php">Book List</a>
        <a href="book_borrow.php">Book Borrow/return</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="wrapper">
<h2>Student List</h2>

<!-- Search Bar -->
<div class="search-container">
<input type="text" id="searchInput" placeholder="Search by Name..." onkeyup="filterTable()">
    <i class="fas fa-search search-icon"></i>
</div>

<div style="text-align: center; margin-top: 20px;">
<?php
if($result->num_rows>0){
    echo "<table style='margin: 0 auto; border-collapse: collapse; background: rgba(255,255,255,0.1); border-radius: 10px; overflow: hidden;'>";
    echo "<tr style='background: rgba(255,255,255,0.2);'><th style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #00d4ff;'>Name</th><th style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #00d4ff;'>Address</th><th style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #00d4ff;'>Age</th><th style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #00d4ff;'>Gender</th><th style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #00d4ff;'>Course</th><th style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #00d4ff;'>Civil Status</th><th style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #00d4ff;'>Username</th><th style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #00d4ff;'>Actions</th></tr>";
    while($row=$result->fetch_assoc()){
        echo "<tr data-name='".htmlspecialchars($row['name'])."'>";
        echo "<td style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #fff;'>".htmlspecialchars($row['name'])."</td>";
        echo "<td style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #fff;'>".htmlspecialchars($row['address'])."</td>";
        echo "<td style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #fff;'>".htmlspecialchars($row['age'])."</td>";
        echo "<td style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #fff;'>".htmlspecialchars($row['gender'])."</td>";
        echo "<td style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #fff;'>".htmlspecialchars($row['course'])."</td>";
        echo "<td style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #fff;'>".htmlspecialchars($row['civil_status'])."</td>";
        echo "<td style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #fff;'>".htmlspecialchars($row['username'])."</td>";
        echo "<td style='padding: 10px; border: 1px solid rgba(255,255,255,0.3); color: #fff;'><button class='edit-btn' onclick=\"openModal(
            '".htmlspecialchars($row['id'])."',
            '".htmlspecialchars($row['name'])."',
            '".htmlspecialchars($row['address'])."',
            '".htmlspecialchars($row['age'])."',
            '".htmlspecialchars($row['gender'])."',
            '".htmlspecialchars($row['course'])."',
            '".htmlspecialchars($row['civil_status'])."',
            '".htmlspecialchars($row['username'])."'
        )\">Edit/Delete</button></td>";
        echo "</tr>";
    }
    echo "</table>";
}else{
    echo "<p style='opacity:0.8;'>No students found</p>";
}
?>
</div>

<!-- Users Section -->
<div style="text-align: center; margin-top: 50px;">

</div>
</div>

<!-- Modal -->
<div id="editModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeModal()">&times;</span>
<h2>Edit/Delete Student</h2>
<form id="modalForm" method="POST">
<input type="hidden" name="id" id="modal_id">
<label>Name:</label><input type="text" name="name" id="modal_name" required>
<label>Address:</label><input type="text" name="address" id="modal_address" required>
<label>Age:</label><input type="number" name="age" id="modal_age" required>
<label>Gender:</label>
<select name="gender" id="modal_gender" required>
<option value="">--Select--</option>
<option>Male</option>
<option>Female</option>
<option>Other</option>
</select>
<label>Course:</label><input type="text" name="course" id="modal_course" required>
<label>Civil Status:</label>
<select name="civil_status" id="modal_civil_status" required>
<option value="">--Select--</option>
<option>Single</option>
<option>Married</option>
<option>Widowed</option>
</select>
<label>Username:</label><input type="text" name="username" id="modal_username" required>
<div style="margin-top:15px;">
<button type="submit" name="update_student" class="btn">Update</button>
<button type="submit" name="delete_student" class="btn delete-btn" onclick="return confirm('Are you sure you want to delete this student?')">Delete</button>
</div>
</form>
</div>
</div>

<script>
function openModal(id,name,address,age,gender,course,civil_status,username){
    document.getElementById('modal_id').value=id;
    document.getElementById('modal_name').value=name;
    document.getElementById('modal_address').value=address;
    document.getElementById('modal_age').value=age;
    document.getElementById('modal_gender').value=gender;
    document.getElementById('modal_course').value=course;
    document.getElementById('modal_civil_status').value=civil_status;
    document.getElementById('modal_username').value=username;
    document.getElementById('editModal').style.display='block';
}
function closeModal(){ document.getElementById('editModal').style.display='none'; }
window.onclick=function(event){ if(event.target==document.getElementById('editModal')) closeModal(); }

function filterTable() {
    var input, filter, table, tr, td, i, txtValue;
    input = document.getElementById("searchInput");
    filter = input.value.toUpperCase();
    table = document.querySelector("table");
    tr = table.getElementsByTagName("tr");

    for (i = 1; i < tr.length; i++) { // Start from 1 to skip header row
        td = tr[i].getElementsByTagName("td")[0]; // First column is Name
        if (td) {
            txtValue = td.textContent || td.innerText;
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }
}
</script>

<footer>
DEVELOP BY: RJ. <?= date("Y") ?>
</footer>

</body>
</html>
