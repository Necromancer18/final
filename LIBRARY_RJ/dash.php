<?php
session_start();
if (!isset($_SESSION["user"])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "login_system");
if ($conn->connect_error) die("DB Error: " . $conn->connect_error);

// --- FETCH COUNTS ---

// Total Students
$res = $conn->query("SELECT COUNT(*) AS total_students FROM students");
$total_students = $res->fetch_assoc()['total_students'] ?? 0;

// Total Books
$res = $conn->query("SELECT SUM(quantity) AS total_books FROM books");
$total_books = $res->fetch_assoc()['total_books'] ?? 0;

// Total Borrowed Books (not returned)
$res = $conn->query("SELECT SUM(quantity) AS borrowed_books FROM borrow_transactions WHERE returned=0");
$borrowed_books = $res->fetch_assoc()['borrowed_books'] ?? 0;

// Total Returned Books
$res = $conn->query("SELECT SUM(quantity) AS returned_books FROM borrow_transactions WHERE returned=1");
$returned_books = $res->fetch_assoc()['returned_books'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Dashboard | Library System</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
* { margin:0; padding:0; box-sizing:border-box; font-family:"Segoe UI", Arial, sans-serif; }
body { min-height:100vh; background:linear-gradient(135deg,#1e3c72,#2a5298); color:#fff; overflow-x:hidden; }

.navbar { display:flex; justify-content:space-between; align-items:center; padding:15px 30px; background: rgba(255,255,255,0.1); backdrop-filter: blur(15px); box-shadow:0 4px 30px rgba(30,60,114,0.6); position: sticky; top:0; z-index:100; border-bottom:1px solid rgba(255,255,255,0.1); }
.nav-logo { font-size:22px; font-weight:700; color:#fff; text-shadow:0 0 10px rgba(30,60,114,0.8); }
.nav-logo i { margin-right:10px; color:#00d4ff; animation: pulse 2s infinite; }
@keyframes pulse { 0%,100% { opacity:1; } 50% { opacity:0.7; } }
.nav-links a { color:#fff; text-decoration:none; margin-left:25px; font-weight:500; position:relative; transition:0.3s; }
.nav-links a.logout { color:#ff6b6b; }
.nav-links a::after { content:''; display:block; height:2px; width:0%; background:#00d4ff; position:absolute; bottom:-5px; left:0; transition:0.3s ease; }
.nav-links a:hover::after { width:100%; }
.nav-links a:hover { transform:translateY(-2px); }

.wrapper { max-width:1200px; margin:80px auto 40px; padding:40px; }

h2 { text-align:center; font-weight:700; margin-bottom:50px; text-shadow:0 0 10px rgba(30,60,114,0.6); font-size:2.5rem; }

.dashboard {
  display:grid;
  grid-template-columns:repeat(auto-fit, minmax(250px, 1fr));
  gap:30px;
  margin-bottom:60px;
}
.card {
  background: rgba(255,255,255,0.1);
  padding:30px;
  border-radius:20px;
  text-align:center;
  box-shadow:0 8px 32px rgba(0,0,0,0.3);
  backdrop-filter:blur(10px);
  border:1px solid rgba(255,255,255,0.2);
  transition:0.4s ease;
  opacity:0;
  animation: fadeInUp 0.6s ease forwards;
}
.card:nth-child(1) { animation-delay:0.1s; }
.card:nth-child(2) { animation-delay:0.2s; }
.card:nth-child(3) { animation-delay:0.3s; }
.card:nth-child(4) { animation-delay:0.4s; }
@keyframes fadeInUp {
  from { opacity:0; transform:translateY(30px); }
  to { opacity:1; transform:translateY(0); }
}
.card:hover { transform:translateY(-10px); box-shadow:0 15px 40px rgba(0,0,0,0.4); background: rgba(255,255,255,0.15); }
.card h3 { margin-bottom:20px; color:#00d4ff; font-size:20px; font-weight:600; }
.card p { font-size:3rem; font-weight:800; margin:0; }
.card i { font-size:50px; margin-bottom:15px; display:block; color:#fff; opacity:0.8; }

.chart-container { background: rgba(255,255,255,0.1); padding:30px; border-radius:20px; box-shadow:0 8px 32px rgba(0,0,0,0.3); backdrop-filter:blur(10px); border:1px solid rgba(255,255,255,0.2); margin-bottom:40px; opacity:0; animation: fadeInUp 0.8s ease 0.5s forwards; }

footer { text-align:center; margin:40px 0 20px; color:#cce7ff; font-size:14px; }

@media(max-width:768px) {
  .dashboard { grid-template-columns:1fr; gap:20px; }
  .card { padding:25px; }
  .wrapper { padding:20px; margin-top:100px; }
  h2 { font-size:2rem; }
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
<h2>Library Dashboard</h2>

<div class="dashboard">
  <div class="card">
    <i class="fas fa-user-graduate"></i>
    <h3>Total Students</h3>
    <p><?= $total_students ?></p>
  </div>
  <div class="card">
    <i class="fas fa-book"></i>
    <h3>Total Books</h3>
    <p><?= $total_books ?></p>
  </div>
  <div class="card">
    <i class="fas fa-book-reader"></i>
    <h3>Books Borrowed</h3>
    <p><?= $borrowed_books ?></p>
  </div>
  <div class="card">
    <i class="fas fa-undo-alt"></i>
    <h3>Books Returned</h3>
    <p><?= $returned_books ?></p>
  </div>
</div>

<div class="chart-container">
  <canvas id="libraryChart"></canvas>
</div>

</div>

<footer>DEVELOPED BY: RJ. <?= date("Y") ?></footer>

<script>
const ctx = document.getElementById('libraryChart').getContext('2d');
const libraryChart = new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Total Students', 'Total Books', 'Books Borrowed', 'Books Returned'],
        datasets: [{
            label: 'Library Statistics',
            data: [<?= $total_students ?>, <?= $total_books ?>, <?= $borrowed_books ?>, <?= $returned_books ?>],
            backgroundColor: [
                'rgba(0, 212, 255, 0.6)',
                'rgba(0, 212, 255, 0.6)',
                'rgba(0, 212, 255, 0.6)',
                'rgba(0, 212, 255, 0.6)'
            ],
            borderColor: [
                'rgba(0, 212, 255, 1)',
                'rgba(0, 212, 255, 1)',
                'rgba(0, 212, 255, 1)',
                'rgba(0, 212, 255, 1)'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                labels: {
                    color: '#fff',
                    font: {
                        size: 14
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    color: '#fff'
                },
                grid: {
                    color: 'rgba(255, 255, 255, 0.1)'
                }
            },
            x: {
                ticks: {
                    color: '#fff'
                },
                grid: {
                    color: 'rgba(255, 255, 255, 0.1)'
                }
            }
        }
    }
});
</script>

</body>
</html>
