<?php
if (isset($_GET["logout"]) && $_GET["logout"] === "success") : ?>
    <script>
        alert("You have been logged out successfully.");
    </script>
<?php endif; 

session_start();
require "config.php"; // Database connection

$message = "";

/* -----------------------------
   HANDLE REGISTRATION
--------------------------------*/
if (isset($_POST["register"])) {
    $username = trim($_POST["reg_username"]);
    $password = trim($_POST["reg_password"]);

    if ($username && $password) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users (username, password) VALUES (:username, :password)";
        $stmt = $pdo->prepare($sql);

        try {
            $stmt->execute([
                ":username" => $username,
                ":password" => $hashedPassword
            ]);
            $message = "Registration successful! You can now log in.";
        } catch (PDOException $e) {
            $message = "Error: Username already exists.";
        }
    } else {
        $message = "Please fill in all fields.";
    }
}

/* -----------------------------
   HANDLE LOGIN
--------------------------------*/
if (isset($_POST["login"])) {
    $username = trim($_POST["login_username"]);
    $password = trim($_POST["login_password"]);

    $sql = "SELECT * FROM users WHERE username = :username";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([":username" => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user["password"])) {
        $_SESSION["user"] = $user["username"];
        header("Location: dash.php?login=success");
        exit();
    } else {
        $message = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login & Register</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: "Segoe UI", Arial, sans-serif; }

        body {
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: url('image/SCC.png');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .container {
            width: 380px;
            background: rgba(255,255,255,0.95);
            padding: 35px 30px;
            border-radius: 12px;
            box-shadow: 0 0 20px rgba(30, 60, 114, 0.6); /* Blue glow */
            animation: fadeIn 0.5s ease-in-out;
        }

        @keyframes fadeIn {
            from {opacity:0; transform:translateY(20px);}
            to   {opacity:1; transform:translateY(0);}
        }

        h2 { 
            text-align: center; 
            margin-bottom: 25px; 
            font-weight: 700; 
            color: #1e3c72; 
            text-shadow: 0 0 5px rgba(30,60,114,0.7); /* subtle title glow */
        }

        input {
            width: 100%; 
            padding: 12px; 
            margin-top: 12px;
            border: 1px solid #ccc; 
            border-radius: 8px; 
            font-size: 15px; 
            transition: 0.3s;
            box-shadow: 0 0 0 rgba(30,60,114,0);
        }
        input:focus {
            border-color: #1e3c72;
            outline: none;
            box-shadow: 0 0 8px rgba(30,60,114,0.8); /* glow on focus */
        }

        button {
  width: 100%;
  padding: 12px;
  margin-top: 20px;
  background: linear-gradient(135deg, #1e3c72, #2a5298);
  border: none;
  color: white; /* or #ffffff */
  font-size: 16px;
  border-radius: 8px;
  cursor: pointer;
  transition: 0.3s, box-shadow 0.3s;
}

        button:hover { 
            background: linear-gradient(135deg, #2a5298, #1e3c72);
            box-shadow: 0 0 15px rgba(30,60,114,0.7); /* button glow */
        }

        .message {
            text-align: center; 
            margin-bottom: 15px; 
            color: blue;
            font-size: 14px; 
            font-weight: bold;
        }

        .link {
            color: #1e3c72; 
            cursor: pointer; 
            text-decoration: none; 
            font-size: 14px;
        }
        .link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="container">
    <h2>ADMIN LOGIN</h2>

    <!-- MESSAGE AREA -->
    <?php if($message): ?>
        <div class="message"><?= $message ?></div>
    <?php endif; ?>

    <!-- LOGIN FORM -->
    <form method="POST">
        <input type="text" name="login_username" placeholder="Username" required>
        <input type="password" name="login_password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
    </form>
</div>

</body>
</html>
