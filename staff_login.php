<?php
session_start();

// ================== DATABASE CONNECTION ==================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "retail_management";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

// ================== PROCESS LOGIN ==================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if ($username && $password) {
        $stmt = $conn->prepare("SELECT user_id, password FROM users WHERE username=? AND role='staff'");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows === 1) {
            $stmt->bind_result($user_id, $hashed_password);
            $stmt->fetch();

            if (password_verify($password, $hashed_password)) {
                $_SESSION['staff_id'] = $user_id;
                header("Location: staff_dashboard.php");
                exit;
            } else {
                $message = "Invalid password!";
            }
        } else {
            $message = "Invalid username!";
        }
        $stmt->close();
    } else {
        $message = "Please enter username and password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Login</title>
<style>
body { font-family:"Poppins",sans-serif; background:#0a0f2c; color:white; display:flex; justify-content:center; align-items:center; min-height:100vh; position:relative; }
.container { background: rgba(255,255,255,0.1); padding:30px; border-radius:15px; text-align:center; width: 90%; max-width: 350px; }
h2 { color: orange; margin-bottom:20px; }
input { width: 100%; padding:10px; margin:10px 0; border-radius:8px; border:none; }
button { padding:10px 20px; border:none; border-radius:8px; background:orange; color:#001f3f; font-weight:bold; cursor:pointer; }
button:hover { background:#ffd700; }
.message { color: #ff6666; margin-bottom: 15px; }

/* Top-left Home link */
.home-link {
    position: fixed;
    top: 20px;
    left: 20px;
    background: rgba(255,255,255,0.15);
    padding: 8px 14px;
    border-radius: 20px;
    color: white;
    text-decoration: none;
    font-weight: 600;
    transition: 0.3s;
}
.home-link:hover {
    background: rgba(255,255,255,0.3);
    transform: scale(1.05);
}
</style>
</head>
<body>

<!-- Home link top-left -->
<a href="index.html" class="home-link">← Home</a>

<div class="container">
    <h2>Staff Login</h2>
    <?php if($message) echo "<div class='message'>".htmlspecialchars($message)."</div>"; ?>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
</div>
</body>
</html>
<?php $conn->close(); ?>
