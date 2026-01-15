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

// Handle deletion
if (isset($_POST['delete_selected'])) {
    if (!empty($_POST['delete_ids'])) {
        $ids = $_POST['delete_ids'];
        $ids = array_map('intval', $ids); // sanitize
        $ids_list = implode(',', $ids);

        $conn->query("DELETE FROM books WHERE id IN ($ids_list)");
    }
}



// Handle updating book
if (isset($_POST['update_book'])) {
    $id = intval($_POST['id']);
    $book_id = $conn->real_escape_string($_POST['book_id']);
    $title = $conn->real_escape_string($_POST['title']);
    $author = $conn->real_escape_string($_POST['author']);
    $publisher = $conn->real_escape_string($_POST['publisher']);
    $year = intval($_POST['year']);
    $category = $conn->real_escape_string($_POST['category']);
    $quantity = intval($_POST['quantity']);

    $conn->query("UPDATE books SET
        book_id='$book_id',
        title='$title',
        author='$author',
        publisher='$publisher',
        year=$year,
        quantity=$quantity
        WHERE id=$id");
}

// Fetch all books
$result = $conn->query("SELECT * FROM books ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Book List | Library Portal</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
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

/* Search Bar */
.search-container { position:relative; margin-bottom:20px; text-align:center; }
#searchInput { width:100%; max-width:400px; padding:10px 40px 10px 15px; border-radius:25px; border:none; background:rgba(255,255,255,0.2); color:#fff; font-size:16px; outline:none; }
#searchInput::placeholder { color:#cce7ff; }
.search-icon { position:absolute; right:15px; top:50%; transform:translateY(-50%); color:#00d4ff; }

/* Table */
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
    color: #fff;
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

/* Buttons */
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
.delete-btn { background:#ff4c4c; color:#fff; padding:12px 20px; border:none; border-radius:5px; cursor:pointer; transition:0.3s; }
.delete-btn:hover { background:#ff1a1a; }

/* Status */
.status-available { color: #00d4ff; font-weight: bold; }
.status-unavailable { color: #ff4c4c; font-weight: bold; }

/* Modal styling */
.modal { display:none; position:fixed; z-index:500; padding-top:100px; left:0; top:0; width:100%; height:100%; overflow:auto; background-color:rgba(0,0,0,0.7); }
.modal-content { background:rgba(255,255,255,0.15); margin:auto; padding:30px; border-radius:10px; width:90%; max-width:500px; color:#fff; box-shadow:0 4px 20px rgba(0,0,0,0.25); animation:modalFadeIn 0.3s; }
@keyframes modalFadeIn { from { opacity:0; transform:scale(0.9); } to { opacity:1; transform:scale(1); } }
.close { color:#fff; float:right; font-size:28px; font-weight:bold; cursor:pointer; }
.close:hover { color:#ff4c4c; }
.modal input, .modal select { width:100%; padding:10px; margin:10px 0; border-radius:5px; border:none; background:rgba(255,255,255,0.2); color:#fff; }
.modal input::placeholder, .modal select { color:#cce7ff; }
.modal .btn { background:#00d4ff; color:#1e3c72; padding:12px 20px; border:none; border-radius:5px; cursor:pointer; margin-right:10px; transition:0.3s; }
.modal .btn:hover { background:#00bfff; transform:scale(1.05); }
.modal .delete-btn { background:#ff4c4c; color:#fff; }
.modal .delete-btn:hover { background:#ff1a1a; }

/* Responsive */
@media (max-width: 768px) {
    table { font-size:14px; }
    th, td { padding:10px 15px; }
    .edit-btn { padding:6px 12px; font-size:12px; }
    .wrapper { padding:20px; }
}

/* Footer */
footer { text-align:center; margin:40px 0 20px 0; color:#cce7ff; font-size:14px; }
</style>
</head>
<body>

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
        <a href="book_borrow.php">Book Borrow/return</a>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</nav>

<div class="wrapper">
<?php if (isset($_SESSION['message'])): ?>
    <div id="message" style="background:#00d4ff; color:#1e3c72; padding:10px; border-radius:5px; margin-bottom:20px; text-align:center; font-weight:bold;">
        <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
    </div>
<?php endif; ?>
<h2>Book List</h2>

<!-- Search Bar -->
<div class="search-container">
    <input type="text" id="searchInput" placeholder="Search by Title, Author, or Book ID..." onkeyup="filterTable()">
    <i class="fas fa-search search-icon"></i>
</div>

<form method="POST" onsubmit="return confirm('Are you sure you want to delete selected books?');">
    <button type="submit" name="delete_selected" class="delete-btn">Delete Selected</button>

    <div style="text-align: center; margin-top: 20px;">
    <table>
        <thead>
            <tr>
                <th><input type="checkbox" id="select_all" onclick="toggleAll(this)"></th>
                <th>#</th>
                <th>Book ID</th>
                <th>Title</th>
                <th>Author</th>
                <th>Publisher</th>
                <th>Year</th>
                <th>Quantity</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php
        if ($result->num_rows > 0) {
            $i = 1;
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td><input type='checkbox' name='delete_ids[]' value='".htmlspecialchars($row['id'])."'></td>";
                echo "<td>".$i++."</td>";
                echo "<td title='".htmlspecialchars($row['book_id'])."'>".htmlspecialchars($row['book_id'])."</td>";
                echo "<td>".htmlspecialchars($row['title'])."</td>";
                echo "<td>".htmlspecialchars($row['author'])."</td>";
                echo "<td>".htmlspecialchars($row['publisher'])."</td>";
                echo "<td>".htmlspecialchars($row['year'])."</td>";
                echo "<td>".htmlspecialchars($row['quantity'])."</td>";
                $status = $row['quantity'] <= 0 ? 'Out of Stock' : 'Available';
                $statusClass = $row['quantity'] <= 0 ? 'status-unavailable' : 'status-available';
                echo "<td class='$statusClass'>$status</td>";
                echo "<td>
                    <button class='edit-btn' onclick=\"openModal(
                        '".htmlspecialchars($row['id'])."',
                        '".htmlspecialchars($row['book_id'])."',
                        '".htmlspecialchars($row['title'])."',
                        '".htmlspecialchars($row['author'])."',
                        '".htmlspecialchars($row['publisher'])."',
                        '".htmlspecialchars($row['year'])."',
                        '".htmlspecialchars($row['quantity'])."',
                        '".htmlspecialchars($row['category'])."',
                        '$status'
                    )\">Edit</button>
                </td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='10' style='text-align:center; opacity:0.7;'>No books found</td></tr>";
        }
        ?>
        </tbody>
    </table>
    </div>
</form>
</div>

<!-- Modal -->
<div id="editModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeModal()">&times;</span>
<h2>Edit Book</h2>
<form id="modalForm" method="POST">
<input type="hidden" name="id" id="modal_id">
<label>Book ID:</label><input type="text" name="book_id" id="modal_book_id" required>
<label>Title:</label><input type="text" name="title" id="modal_title" required>
<label>Author:</label><input type="text" name="author" id="modal_author" required>
<label>Publisher:</label><input type="text" name="publisher" id="modal_publisher" required>
<label>Year:</label><input type="number" name="year" id="modal_year" required>
<label>Quantity:</label><input type="number" name="quantity" id="modal_quantity" required>
<label>Status:</label><input type="text" name="status" id="modal_status" readonly style="background:rgba(255,255,255,0.1); cursor:not-allowed;">
<div style="margin-top:15px;">
<button type="submit" name="update_book" class="btn">Update</button>
</div>
</form>
</div>
</div>

<script>
function toggleAll(source) {
    let checkboxes = document.getElementsByName('delete_ids[]');
    for(let i=0; i<checkboxes.length; i++) {
        checkboxes[i].checked = source.checked;
    }
}

function openModal(id, book_id, title, author, publisher, year, quantity, category, status) {
    document.getElementById('modal_id').value = id;
    document.getElementById('modal_book_id').value = book_id;
    document.getElementById('modal_title').value = title;
    document.getElementById('modal_author').value = author;
    document.getElementById('modal_publisher').value = publisher;
    document.getElementById('modal_year').value = year;
    document.getElementById('modal_quantity').value = quantity;
    document.getElementById('modal_status').value = status;
    document.getElementById('editModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('editModal').style.display = 'none';
}



function filterTable() {
    var input, filter, table, tr, td, i, txtValue;
    input = document.getElementById("searchInput");
    filter = input.value.toUpperCase();
    table = document.querySelector("table");
    tr = table.getElementsByTagName("tr");

    for (i = 1; i < tr.length; i++) { // Start from 1 to skip header row
        let found = false;
        // Check Title (td[3]), Author (td[4]), Book ID (td[2])
        for (let j = 2; j <= 4; j++) {
            td = tr[i].getElementsByTagName("td")[j];
            if (td) {
                txtValue = td.textContent || td.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }
        if (found) {
            tr[i].style.display = "";
        } else {
            tr[i].style.display = "none";
        }
    }
}
</script>

<footer>
DEVELOP BY: RJ. <?= date("Y") ?>
</footer>

</body>
</html>
