<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "login_system";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$student_id   = $_POST['id_no'];
$name         = $_POST['name'];
$address      = $_POST['address'];
$age          = $_POST['age'];
$gender       = $_POST['gender'];
$course       = $_POST['course'];
$civil_status = $_POST['civil_status'];
$username     = $_POST['username'];
$password     = $_POST['password'];

// CHECK IF STUDENT EXISTS
$check = $conn->prepare("SELECT * FROM students WHERE student_id = ? OR username = ?");
$check->bind_param("ss", $student_id, $username);
$check->execute();
$result = $check->get_result();

if ($result->num_rows > 0) {
    header("Location: studentregistration.php?exists=1");
    exit();
}

// INSERT NEW STUDENT
$stmt = $conn->prepare("INSERT INTO students 
(student_id, name, address, age, gender, course, civil_status, username, password)
VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

$stmt->bind_param("sssisssss",
    $student_id, $name, $address, $age, $gender,
    $course, $civil_status, $username, $password
);

if ($stmt->execute()) {
    header("Location: studentregistration.php?success=1");
} else {
    header("Location: studentregistration.php?error=1");
}
exit();
?>
