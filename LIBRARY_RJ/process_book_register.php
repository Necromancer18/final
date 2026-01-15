<?php
session_start();

// Redirect if not logged in
if (!isset($_SESSION["user"])) {
    header("Location: index.php");
    exit();
}

// Database connection
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'login_system';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables
$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $book_id   = trim($_POST['book_id']);
    $title     = trim($_POST['title']);
    $author    = trim($_POST['author']);
    $publisher = trim($_POST['publisher']);
    $year      = trim($_POST['year']);
    $quantity  = trim($_POST['quantity']);

    // Validate required fields
    if (empty($book_id)) $errors[] = "Book ID is required";
    if (empty($title)) $errors[] = "Title is required";
    if (empty($author)) $errors[] = "Author is required";

    // Check if book_id already exists
    $stmt = $conn->prepare("SELECT id FROM books WHERE book_id = ?");
    $stmt->bind_param("s", $book_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $errors[] = "Book ID already exists";
    }
    $stmt->close();

    // If no errors, insert into database
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO books
            (book_id, title, author, publisher, year, quantity)
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi",
            $book_id, $title, $author, $publisher, $year, $quantity
        );

        if ($stmt->execute()) {
            // Redirect back to book_register.php with success message
            header("Location: book_register.php?success=1");
            exit();
        } else {
            $errors[] = "Database error: " . $stmt->error;
        }

        $stmt->close();
    }
}

$conn->close();

// If errors, redirect back with error messages in query string (optional)
if (!empty($errors)) {
    $error_str = urlencode(implode(', ', $errors));
    header("Location: book_register.php?error=$error_str");
    exit();
}
?>
