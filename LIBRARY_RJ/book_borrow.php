<?php
session_start();
if (!isset($_SESSION["user"])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost","root","","login_system");
if ($conn->connect_error) die("DB Error: " . $conn->connect_error);

$search = isset($_GET['search']) ? $_GET['search'] : '';

// --- HANDLE BORROW ---
if (isset($_POST['borrow'])) {
    $student_id  = $_POST['student_id'];
    $book_id     = $_POST['book_id'];
    $quantity    = (int)$_POST['quantity'];
    $borrow_date = $_POST['borrow_date'];
    $return_date = $_POST['return_date'];
    $errors = [];

    $stmt = $conn->prepare("SELECT * FROM students WHERE student_id=?");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    if (!$student) $errors[] = "Invalid Student ID.";

    $stmt = $conn->prepare("SELECT * FROM books WHERE book_id=?");
    $stmt->bind_param("s", $book_id);
    $stmt->execute();
    $book = $stmt->get_result()->fetch_assoc();
    if (!$book) {
        $errors[] = "Invalid Book ID.";
    } elseif ($quantity > $book['quantity']) {
        $errors[] = "Requested quantity exceeds available books ({$book['quantity']}).";
    }

    if ($return_date < $borrow_date) $errors[] = "Return date cannot be earlier than borrow date.";

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO borrow_transactions (student_id, book_id, quantity, borrow_date, return_date, returned) VALUES (?, ?, ?, ?, ?, 0)");
        $stmt->bind_param("ssiss", $student_id, $book_id, $quantity, $borrow_date, $return_date);
        $stmt->execute();

        $stmt = $conn->prepare("UPDATE books SET quantity = quantity - ? WHERE book_id = ?");
        $stmt->bind_param("is", $quantity, $book_id);
        $stmt->execute();

        $success_message = "Book borrowed successfully!";
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// --- HANDLE RETURN ---
if (isset($_POST['return_book'])) {
    $student_input = $_POST['return_student_id'];
    $book_id    = $_POST['book_id_hidden'];
    $condition  = $_POST['condition'];
    $errors = [];

    // Determine student_id: if numeric, use as is; else, check if it's name (id) format or find by name
    if (is_numeric($student_input)) {
        $student_id = $student_input;
    } elseif (preg_match('/\(([^)]+)\)/', $student_input, $matches)) {
        $student_id = $matches[1]; // Extract ID from (id)
    } else {
        $stmt = $conn->prepare("SELECT student_id FROM students WHERE name=?");
        $stmt->bind_param("s", $student_input);
        $stmt->execute();
        $student = $stmt->get_result()->fetch_assoc();
        $student_id = $student ? $student['student_id'] : null;
    }

    if (!$student_id) $errors[] = "Invalid student ID or name.";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT * FROM borrow_transactions WHERE student_id=? AND book_id=? AND returned=0 ORDER BY id DESC LIMIT 1");
        $stmt->bind_param("ss", $student_id, $book_id);
        $stmt->execute();
        $borrow = $stmt->get_result()->fetch_assoc();

        if (!$borrow) $errors[] = "No outstanding borrow found for this student and book.";
    }

    if (empty($errors)) {
        if ($condition == "Good") {
            $stmt = $conn->prepare("UPDATE books SET quantity = quantity + ? WHERE book_id=?");
            $stmt->bind_param("is", $borrow['quantity'], $book_id);
            $stmt->execute();
        }

        $stmt = $conn->prepare("UPDATE borrow_transactions SET returned=1, condition_returned=?, actual_return_date=CURDATE() WHERE id=?");
        $stmt->bind_param("si", $condition, $borrow['id']);
        $stmt->execute();

        $success_message = "Book successfully returned!";
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// --- HANDLE DELETE TRANSACTION ---
if(isset($_POST['delete_id'])){
    $delete_id = (int)$_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM borrow_transactions WHERE id=?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    $success_message = "Transaction deleted successfully!";
}

// --- AJAX RESPONSES ---
if (isset($_GET['get_student'])) {
    $stmt = $conn->prepare("SELECT * FROM students WHERE student_id=?");
    $stmt->bind_param("s", $_GET['get_student']);
    $stmt->execute();
    echo json_encode($stmt->get_result()->fetch_assoc());
    exit;
}

if (isset($_GET['get_borrowed_books'])) {
    $student_id = $_GET['get_borrowed_books'];
    $res = $conn->prepare("SELECT bt.book_id, b.title FROM borrow_transactions bt JOIN books b ON bt.book_id = b.book_id WHERE bt.student_id=? AND bt.returned=0");
    $res->bind_param("s", $student_id);
    $res->execute();
    echo json_encode($res->get_result()->fetch_all(MYSQLI_ASSOC));
    exit;
}

if (isset($_GET['get_book'])) {
    $stmt = $conn->prepare("SELECT * FROM books WHERE book_id=?");
    $stmt->bind_param("s", $_GET['get_book']);
    $stmt->execute();
    echo json_encode($stmt->get_result()->fetch_assoc());
    exit;
}

if (isset($_GET['search_students'])) {
    $query = $_GET['search_students'];
    $stmt = $conn->prepare("SELECT student_id, name FROM students WHERE student_id LIKE ? OR name LIKE ? LIMIT 10");
    $search = "%$query%";
    $stmt->bind_param("ss", $search, $search);
    $stmt->execute();
    echo json_encode($stmt->get_result()->fetch_all(MYSQLI_ASSOC));
    exit;
}

if (isset($_GET['get_student_by_name'])) {
    $stmt = $conn->prepare("SELECT student_id FROM students WHERE name=?");
    $stmt->bind_param("s", $_GET['get_student_by_name']);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    echo json_encode($student ? $student['student_id'] : null);
    exit;
}

// --- FETCH HISTORY ---
$query = "SELECT bt.*, s.name, b.title FROM borrow_transactions bt JOIN students s ON bt.student_id = s.student_id JOIN books b ON bt.book_id = b.book_id";
$conditions = [];
$params = [];
$types = "";

if (!empty($search)) {
    $conditions[] = "(s.name LIKE ? OR b.title LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$query .= " ORDER BY bt.id DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $history = $stmt->get_result();
} else {
    $history = $conn->query($query);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Library | Borrow & Return</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root {
  --primary-bg: linear-gradient(135deg, #1e3c72, #2a5298);
  --secondary-bg: rgba(255, 255, 255, 0.05);
  --accent-color: #00d4ff;
  --success-color: #28a745;
  --error-color: #dc3545;
  --warning-color: #ffc107;
  --text-color: #fff;
  --text-muted: rgba(255, 255, 255, 0.7);
  --border-color: rgba(255, 255, 255, 0.25);
  --shadow: 0 0 25px rgba(30, 60, 114, 0.5);
  --blur: blur(10px);
  --transition: all 0.3s ease;
}

* { margin: 0; padding: 0; box-sizing: border-box; font-family: "Segoe UI", Arial, sans-serif; }
body { min-height: 100vh; background: var(--primary-bg); color: var(--text-color); }

.navbar { display: flex; justify-content: space-between; align-items: center; padding: 15px 30px; background: var(--secondary-bg); backdrop-filter: var(--blur); box-shadow: var(--shadow); position: sticky; top: 0; z-index: 100; }
.nav-logo { font-size: 20px; font-weight: 700; color: var(--text-color); text-shadow: 0 0 5px rgba(30, 60, 114, 0.7); }
.nav-logo i { margin-right: 10px; color: var(--accent-color); }
.nav-links a { color: var(--text-color); text-decoration: none; margin-left: 25px; font-weight: 500; position: relative; transition: var(--transition); }
.nav-links a.logout { color: var(--error-color); }
.nav-links a::after { content: ''; display: block; height: 2px; width: 0%; background: var(--accent-color); position: absolute; bottom: -5px; left: 0; transition: var(--transition); }
.nav-links a:hover::after { width: 100%; }

.wrapper { max-width: 1200px; margin: 60px auto; background: var(--secondary-bg); padding: 32px; border-radius: 15px; box-shadow: var(--shadow); backdrop-filter: var(--blur); }

h2 { text-align: center; font-weight: 600; margin-bottom: 20px; text-shadow: 0 0 5px rgba(30, 60, 114, 0.5); }
h3 { margin: 24px 0 10px; padding-bottom: 6px; border-bottom: 1px solid var(--border-color); font-weight: 500; }

.form-card { background: rgba(0, 0, 0, 0.1); border-radius: 10px; padding: 20px; margin-bottom: 30px; border: 1px solid var(--border-color); }
.form-card h3 { margin-top: 0; border-bottom: none; }

form { display: flex; flex-direction: column; gap: 16px; }

.form-group { display: flex; flex-direction: column; position: relative; }
.form-group label { margin-bottom: 6px; font-size: 14px; font-weight: 500; opacity: 0.85; display: flex; align-items: center; }
.form-group label i { margin-right: 8px; color: var(--accent-color); }
.form-group input, .form-group select { padding: 12px 14px; border-radius: 6px; border: 1px solid var(--border-color); background: rgba(0, 0, 0, 0.25); color: var(--text-color); transition: var(--transition); }
.form-group input:focus, .form-group select:focus { outline: none; border-color: var(--accent-color); box-shadow: 0 0 10px rgba(0, 212, 255, 0.3); }
input[readonly] { background: rgba(0, 0, 0, 0.35); opacity: 0.8; }

button { padding: 14px; background: linear-gradient(135deg, var(--success-color), #218838); border: none; border-radius: 8px; color: var(--text-color); font-size: 16px; font-weight: 600; cursor: pointer; transition: var(--transition); margin-top: 12px; box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3); }
button:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4); }

.table-container { overflow-x: auto; margin-top: 20px; border-radius: 10px; box-shadow: var(--shadow); }
table { width: 100%; border-collapse: collapse; color: var(--text-color); background: rgba(0, 0, 0, 0.1); border-radius: 10px; overflow: hidden; }
th { background: rgba(0, 0, 0, 0.3); padding: 15px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
td { padding: 15px; border-bottom: 1px solid var(--border-color); text-align: center; }
tr:nth-child(even) { background: rgba(255, 255, 255, 0.02); }
tr:hover { background: rgba(255, 255, 255, 0.05); transition: var(--transition); }

.status-returned { color: var(--success-color); font-weight: bold; display: flex; align-items: center; justify-content: center; }
.status-returned::before { content: '✓'; margin-right: 5px; }
.status-not-returned { color: var(--error-color); font-weight: bold; display: flex; align-items: center; justify-content: center; }
.status-not-returned::before { content: '⚠'; margin-right: 5px; }

.delete-btn { background: linear-gradient(135deg, var(--error-color), #c82333); border: none; border-radius: 6px; color: var(--text-color); padding: 8px 12px; cursor: pointer; transition: var(--transition); display: flex; align-items: center; justify-content: center; margin: 0 auto; }
.delete-btn:hover { transform: scale(1.05); box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3); }
.delete-btn i { font-size: 14px; }

.message { padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px; animation: fadeIn 0.5s ease; }
.message.success { background: rgba(40, 167, 69, 0.8); border-left: 4px solid var(--success-color); }
.message.error { background: rgba(220, 53, 69, 0.8); border-left: 4px solid var(--error-color); }

@keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

footer { text-align: center; margin: 40px 0 20px; color: var(--text-muted); font-size: 14px; }

@media (max-width: 768px) {
  .wrapper { margin: 20px; padding: 20px; }
  .navbar { padding: 10px 15px; flex-direction: column; gap: 10px; }
  .nav-links { margin-top: 10px; }
  .nav-links a { margin-left: 15px; }
  .form-group { flex-direction: column; }
  th, td { padding: 10px 5px; font-size: 14px; }
  .table-container { font-size: 12px; }
}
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
<a href="book_borrow.php">Book Borrow/Return</a>
<a href="logout.php" class="logout">Logout</a>
</div>
</nav>

<div class="wrapper">
<h2>Borrow & Return Books</h2>

<?php if(isset($success_message)): ?>
<div class="message success"><?= htmlspecialchars($success_message) ?></div>
<?php endif; ?>
<?php if(isset($error_message)): ?>
<div class="message error"><?= htmlspecialchars($error_message) ?></div>
<?php endif; ?>

<!-- Borrow Form -->
<div class="form-card">
<form method="POST">
<h3><i class="fas fa-book-open"></i> Borrow Book</h3>

<div class="form-group">
<label><i class="fas fa-id-card"></i> Student ID</label>
<input list="students" name="student_id" id="student_id" required>
<datalist id="students">
<?php $s = $conn->query("SELECT student_id FROM students"); while($r=$s->fetch_assoc()) echo "<option value='{$r['student_id']}'>"; ?>
</datalist>
</div>

<div class="form-group">
<label><i class="fas fa-user"></i> Name</label>
<input type="text" id="student_name" readonly>
</div>

<div class="form-group">
<label><i class="fas fa-hashtag"></i> Book ID</label>
<input list="books" name="book_id" id="book_id" required>
<datalist id="books">
<?php $b = $conn->query("SELECT book_id FROM books"); while($r=$b->fetch_assoc()) echo "<option value='{$r['book_id']}'>"; ?>
</datalist>
</div>

<div class="form-group">
<label><i class="fas fa-book"></i> Title</label>
<input type="text" id="book_title" readonly>
</div>

<div class="form-group">
<label><i class="fas fa-sort-numeric-up"></i> Quantity</label>
<input type="number" name="quantity" min="1" required>
</div>

<div class="form-group">
<label><i class="fas fa-calendar-plus"></i> Borrow Date</label>
<input type="date" name="borrow_date" required>
</div>

<div class="form-group">
<label><i class="fas fa-calendar-check"></i> Return Date</label>
<input type="date" name="return_date" required>
</div>

<button type="submit" name="borrow"><i class="fas fa-hand-holding"></i> Borrow Book</button>
</form>
</div>

<!-- Return Form -->
<div class="form-card">
<form method="POST">
<h3><i class="fas fa-undo"></i> Return Book</h3>

<div class="form-group">
<label><i class="fas fa-id-card"></i> Student ID or Name</label>
<input list="return_students" name="return_student_id" id="return_student_id" placeholder="Search by ID or Name" required>
<datalist id="return_students"></datalist>
</div>

<div class="form-group">
<label><i class="fas fa-book"></i> Book (ID or Name)</label>
<input list="return_books" name="book_input" id="book_input" placeholder="Enter Book ID or Title" required>
<datalist id="return_books"></datalist>
</div>

<div class="form-group">
<label><i class="fas fa-tools"></i> Condition</label>
<select name="condition" required>
<option value="Good">Good</option>
<option value="Damaged">Damaged</option>
</select>
</div>

<input type="hidden" name="book_id_hidden" id="return_book_id_hidden">
<button type="submit" name="return_book"><i class="fas fa-reply"></i> Return Book</button>
</form>
</div>

<!-- Borrow/Return History -->
<h3><i class="fas fa-history"></i> Borrow/Return History</h3>
<form method="GET" style="margin-bottom: 20px;">
<div class="form-group" style="max-width: 300px;">
<label><i class="fas fa-search"></i> Search by Student Name or Book Title</label>
<input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Enter name or title">
<button type="submit" style="padding: 10px 15px; margin-top: 5px;"><i class="fas fa-search"></i> Search</button>
</div>
</form>
<div class="table-container">
<table>
<tr>
<th>#</th>
<th>Student</th>
<th>Book</th>
<th>Qty</th>
<th>Borrow Date</th>
<th>Return Date</th>
<th>Status</th>
<th>Late Return</th>
<th>Penalty</th>
<th>Delete</th>
</tr>

<?php $i=1; while($row=$history->fetch_assoc()):
$status = isset($row['returned']) ? $row['returned'] : 0;
$late = '-';
$penalty = '-';
if($status==1){
    $status_text = '<span class="status-returned">Returned</span>';
    $return_date_used = $row['actual_return_date'] ? $row['actual_return_date'] : date("Y-m-d");
    if(strtotime($return_date_used) > strtotime($row['return_date'])){
        $late_days = round((strtotime($return_date_used)-strtotime($row['return_date']))/86400);
        $late = $late_days.' days';
        $penalty = ($late_days * 20).' PHP';
    }
} else { $status_text = '<span class="status-not-returned">Not Returned</span>'; }
?>
<tr>
<td><?= $i++ ?></td>
<td><?= htmlspecialchars($row['name']) ?></td>
<td><?= htmlspecialchars($row['title']) ?></td>
<td><?= $row['quantity'] ?></td>
<td><?= $row['borrow_date'] ?></td>
<td><?= $row['return_date'] ?></td>
<td><?= $status_text ?></td>
<td><?= $late ?></td>
<td><?= $penalty ?></td>
<td>
<form method="POST" style="margin:0;" onsubmit="return confirmDelete()">
<input type="hidden" name="delete_id" value="<?= $row['id'] ?>">
<button type="submit" class="delete-btn"><i class="fas fa-trash"></i></button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>
</div>
</div>

<footer>DEVELOP BY: RJ. <?= date("Y") ?></footer>

<script>
function confirmDelete() {
    return confirm('Are you sure you want to delete this transaction? This action cannot be undone.');
}

document.getElementById('student_id').addEventListener('change', function(){
    fetch('?get_student=' + this.value)
    .then(res => res.json())
    .then(d => { document.getElementById('student_name').value = d.name || ''; });
});

document.getElementById('book_id').addEventListener('change', function(){
    fetch('?get_book=' + this.value)
    .then(res => res.json())
    .then(d => { document.getElementById('book_title').value = d.title || ''; });
});

document.getElementById('return_student_id').addEventListener('input', function(){
    const query = this.value;
    if (query.length > 1) {
        fetch('?search_students=' + encodeURIComponent(query))
        .then(res => res.json())
        .then(data => {
            const datalist = document.getElementById('return_students');
            datalist.innerHTML = '';
            data.forEach(s => {
                let option = document.createElement('option');
                option.value = s.student_id;
                option.textContent = s.name + ' (' + s.student_id + ')';
                datalist.appendChild(option);
            });
        });
    }
});

document.getElementById('return_student_id').addEventListener('change', function(){
    const datalist = document.getElementById('return_books');
    fetch('?get_borrowed_books=' + this.value)
    .then(res => res.json())
    .then(data => {
        datalist.innerHTML = '';
        data.forEach(b => {
            let option1 = document.createElement('option');
            option1.value = b.book_id;
            option1.textContent = b.title;
            datalist.appendChild(option1);
            let option2 = document.createElement('option');
            option2.value = b.title;
            option2.textContent = b.book_id;
            datalist.appendChild(option2);
        });
    });
});

document.getElementById('book_input').addEventListener('change', function(){
    const student_input = document.getElementById('return_student_id').value;
    const input_val = this.value;
    let student_id = student_input;

    // Resolve student_id similar to above
    if (!isNaN(student_input) && student_input.trim() !== '') {
        // It's numeric, use as is
    } else if (student_input.includes('(') && student_input.includes(')')) {
        const match = student_input.match(/\(([^)]+)\)/);
        if (match) {
            student_id = match[1];
        }
    } else {
        fetch('?get_student_by_name=' + encodeURIComponent(student_input))
        .then(res => res.json())
        .then(id => {
            if (id) {
                student_id = id;
                fetchAndMatchBook(student_id, input_val);
            }
        });
        return;
    }

    fetchAndMatchBook(student_id, input_val);
});

function fetchAndMatchBook(student_id, input_val) {
    fetch('?get_borrowed_books=' + student_id)
    .then(res => res.json())
    .then(data => {
        let matched = data.find(b => b.book_id === input_val || b.title === input_val);
        document.getElementById('return_book_id_hidden').value = matched ? matched.book_id : '';
    });
}
</script>
</body>
</html>
