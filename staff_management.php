<?php
// ================== DATABASE CONNECTION ==================
$servername = "localhost";
$username = "root"; // change if different
$password = "";     // change if different
$dbname = "retail_management";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$message = "";

// ================== DELETE STAFF ==================
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id=? AND role='staff'");
    $stmt->bind_param("i", $delete_id);
    if ($stmt->execute()) $message = "<p class='success'>Staff deleted successfully.</p>";
    else $message = "<p class='error'>Could not delete staff.</p>";
    $stmt->close();
}

// ================== ADD OR UPDATE STAFF ==================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : 0;
    $name = trim($_POST['name']); // We'll store name in a separate column if needed; otherwise in username
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $location_id = intval($_POST['location_id']);

    if (!empty($name) && !empty($username) && !empty($password)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        if ($user_id > 0) {
            // Update
            $stmt = $conn->prepare("UPDATE users SET username=?, password=?, location_id=? WHERE user_id=? AND role='staff'");
            $stmt->bind_param("ssii", $username, $hashed_password, $location_id, $user_id);
            $action = "updated";
        } else {
            // Insert new staff
            $stmt = $conn->prepare("INSERT INTO users (username, password, role, location_id) VALUES (?, ?, 'staff', ?)");
            $stmt->bind_param("ssi", $username, $hashed_password, $location_id);
            $action = "added";
        }

        if ($stmt->execute()) $message = "<p class='success'>Staff $action successfully.</p>";
        else $message = "<p class='error'>Could not $action staff.</p>";
        $stmt->close();
    } else {
        $message = "<p class='error'>All fields are required.</p>";
    }
}

// ================== FETCH STAFF & LOCATIONS ==================
$staff = $conn->query("SELECT u.user_id, u.username, l.location_name 
                       FROM users u 
                       LEFT JOIN locations l ON u.location_id=l.location_id 
                       WHERE u.role='staff' 
                       ORDER BY u.user_id DESC");

$locations = $conn->query("SELECT * FROM locations ORDER BY location_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Management</title>
<style>
/* same CSS as before */
*{margin:0;padding:0;box-sizing:border-box;font-family:"Poppins",sans-serif;}
body{min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:flex-start;background:#0a0f2c;overflow:hidden;color:white;position:relative;padding:70px 20px 60px;}
.bubble{position:absolute;bottom:-100px;background: rgba(255,165,0,0.4);border-radius:50%;animation:rise 10s infinite ease-in;}
@keyframes rise{0%{transform:translateY(0) scale(1);opacity:0.8}100%{transform:translateY(-110vh) scale(1.5);opacity:0}}
.bubble:nth-child(1){left:10%;width:30px;height:30px;animation-delay:0s;}
.bubble:nth-child(2){left:25%;width:50px;height:50px;animation-delay:2s;}
.bubble:nth-child(3){left:40%;width:25px;height:25px;animation-delay:4s;}
.bubble:nth-child(4){left:55%;width:60px;height:60px;animation-delay:1s;}
.bubble:nth-child(5){left:70%;width:40px;height:40px;animation-delay:3s;}
.bubble:nth-child(6){left:85%;width:20px;height:20px;animation-delay:5s;}
.home-link{position:absolute;top:20px;left:20px;background:rgba(255,255,255,0.15);padding:8px 14px;border-radius:20px;color:white;text-decoration:none;font-weight:600;transition:0.3s;}
.home-link:hover{background:rgba(255,255,255,0.3);transform:scale(1.05);}
.container{z-index:10;background:rgba(255,255,255,0.1);padding:30px;border-radius:20px;box-shadow:0 4px 12px rgba(255,165,0,0.3);width:100%;max-width:900px;text-align:center;margin-bottom:30px;}
h2{margin-bottom:20px;color:orange;}
table{width:100%;border-collapse:collapse;margin-bottom:15px;}
th,td{padding:12px 10px;text-align:left;}
th{background-color:orange;color:#001f3f;border-radius:5px;}
tr:nth-child(even){background-color: rgba(255,255,255,0.08);}
tr:hover{background-color: rgba(255,255,255,0.15);}
.btn{padding:6px 12px;border-radius:6px;font-weight:600;text-decoration:none;margin-right:5px;transition:all 0.3s;}
.edit{background-color:#00bfff;color:white;}
.edit:hover{background-color:#33ccff;}
.delete{background-color:#ff4d4d;color:white;}
.delete:hover{background-color:#ff6666;}
.success{color:#00ff99;margin-bottom:15px;}
.error{color:#ff6666;margin-bottom:15px;}
form{display:flex; flex-wrap:wrap; gap:15px; justify-content:center;}
form input, form select{padding:10px;border:none;border-radius:8px;outline:none;font-size:1rem;}
form button{background-color:orange;color:#001f3f;font-weight:600;padding:10px;border:none;border-radius:8px;cursor:pointer;transition:all 0.3s;}
form button:hover{background-color:#ffb84d;transform:translateY(-3px);}
footer{position:absolute;bottom:10px;width:100%;text-align:center;color:white;font-size:0.9rem;opacity:0.8;}
@media(max-width:600px){th,td{font-size:0.85rem;padding:8px;}}
</style>
</head>
<body>
  <div class="bubble"></div><div class="bubble"></div><div class="bubble"></div>
  <div class="bubble"></div><div class="bubble"></div><div class="bubble"></div>

  <a href="dashboard.html" class="home-link">← Dashboard</a>

  <div class="container">
    <h2>Staff Management</h2>
    <?php echo $message; ?>

    <!-- Add Staff Form -->
    <form method="POST">
      <input type="hidden" name="user_id" value="">
      <input type="text" name="name" placeholder="Full Name" required>
      <input type="text" name="username" placeholder="Username" required>
      <input type="password" name="password" placeholder="Password" required>
      <select name="location_id" required>
        <option value="">Select Location</option>
        <?php while($l = $locations->fetch_assoc()): ?>
          <option value="<?php echo $l['location_id']; ?>"><?php echo htmlspecialchars($l['location_name']); ?></option>
        <?php endwhile; ?>
      </select>
      <button type="submit">Add Staff</button>
    </form>
  </div>

  <div class="container">
    <h2>All Staff</h2>
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Username</th><th>Location</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if($staff && $staff->num_rows>0): ?>
          <?php while($s=$staff->fetch_assoc()): ?>
            <tr>
              <td><?php echo $s['user_id']; ?></td>
              <td><?php echo htmlspecialchars($s['username']); ?></td>
              <td><?php echo htmlspecialchars($s['location_name']); ?></td>
              <td>
                <a href="?delete=<?php echo $s['user_id']; ?>" class="btn delete" onclick="return confirm('Are you sure?')">Delete</a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4">No staff found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <footer>© <span id="year"></span> Powered By Antek Technologies</footer>
  <script>document.getElementById("year").textContent=new Date().getFullYear();</script>
</body>
</html>
<?php $conn->close(); ?>
