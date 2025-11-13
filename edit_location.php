<?php
// ================== DATABASE CONNECTION ==================
$servername = "localhost";
$username = "root";     // change if different
$password = "";         // change if different
$dbname = "retail_management";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

$message = "";
$location_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// ================== FETCH LOCATION DATA ==================
if ($location_id > 0) {
  $stmt = $conn->prepare("SELECT * FROM locations WHERE location_id = ?");
  $stmt->bind_param("i", $location_id);
  $stmt->execute();
  $result = $stmt->get_result();
  $location = $result->fetch_assoc();
  $stmt->close();
} else {
  $location = null;
}

// ================== UPDATE HANDLER ==================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $new_name = trim($_POST["location_name"]);
  $new_address = trim($_POST["address"]);

  if (!empty($new_name)) {
    $stmt = $conn->prepare("UPDATE locations SET location_name = ?, address = ? WHERE location_id = ?");
    $stmt->bind_param("ssi", $new_name, $new_address, $location_id);

    if ($stmt->execute()) {
      $message = "<p class='success'>Location updated successfully!</p>";
      // Refresh data
      $location['location_name'] = $new_name;
      $location['address'] = $new_address;
    } else {
      $message = "<p class='error'>Update failed: " . htmlspecialchars($stmt->error) . "</p>";
    }
    $stmt->close();
  } else {
    $message = "<p class='error'>Location name cannot be empty.</p>";
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Edit Location</title>
  <style>
    /* ======= RESET ======= */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Poppins", sans-serif;
    }

    body {
      height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      background: #0a0f2c;
      overflow: hidden;
      color: white;
      flex-direction: column;
      position: relative;
    }

    /* ======= BUBBLE ANIMATION ======= */
    .bubble {
      position: absolute;
      bottom: -100px;
      background: rgba(255, 165, 0, 0.4);
      border-radius: 50%;
      animation: rise 10s infinite ease-in;
    }

    @keyframes rise {
      0% { transform: translateY(0) scale(1); opacity: 0.8; }
      100% { transform: translateY(-110vh) scale(1.5); opacity: 0; }
    }

    .bubble:nth-child(1) { left: 10%; width: 30px; height: 30px; animation-delay: 0s; }
    .bubble:nth-child(2) { left: 25%; width: 50px; height: 50px; animation-delay: 2s; }
    .bubble:nth-child(3) { left: 40%; width: 25px; height: 25px; animation-delay: 4s; }
    .bubble:nth-child(4) { left: 55%; width: 60px; height: 60px; animation-delay: 1s; }
    .bubble:nth-child(5) { left: 70%; width: 40px; height: 40px; animation-delay: 3s; }
    .bubble:nth-child(6) { left: 85%; width: 20px; height: 20px; animation-delay: 5s; }

    /* ======= CARD CONTAINER ======= */
    .container {
      z-index: 10;
      background: rgba(255, 255, 255, 0.1);
      padding: 30px;
      border-radius: 20px;
      box-shadow: 0 4px 10px rgba(255, 165, 0, 0.4);
      width: 90%;
      max-width: 400px;
      text-align: center;
    }

    h2 {
      margin-bottom: 20px;
      font-size: 1.5rem;
      color: orange;
    }

    form {
      display: flex;
      flex-direction: column;
      gap: 15px;
    }

    input[type="text"] {
      padding: 10px;
      border: none;
      border-radius: 8px;
      font-size: 1rem;
      outline: none;
    }

    button {
      background-color: orange;
      color: #001f3f;
      font-weight: 600;
      padding: 10px;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      transition: all 0.3s;
    }

    button:hover {
      background-color: #ffb84d;
      transform: translateY(-3px);
    }

    .success {
      color: #00ff99;
      margin-top: 10px;
    }

    .error {
      color: #ff6666;
      margin-top: 10px;
    }

    .home-link {
      position: absolute;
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

    footer {
      position: absolute;
      bottom: 10px;
      text-align: center;
      color: white;
      font-size: 0.9rem;
      opacity: 0.8;
      width: 100%;
    }

    @media (max-width: 500px) {
      h2 { font-size: 1.3rem; }
    }
  </style>
</head>
<body>
  <!-- Bubbles -->
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>

  <!-- Home link -->
  <a href="view_locations.php" class="home-link">← Back to Locations</a>

  <!-- Edit location form -->
  <div class="container">
    <h2>Edit Location</h2>

    <?php 
    if ($location):
      echo $message; 
    ?>
      <form method="POST">
        <input type="text" name="location_name" placeholder="Location Name" required 
               value="<?php echo htmlspecialchars($location['location_name']); ?>" />
        <input type="text" name="address" placeholder="Address (optional)" 
               value="<?php echo htmlspecialchars($location['address']); ?>" />
        <button type="submit">Save Changes</button>
      </form>
    <?php else: ?>
      <p class="error"> Location not found.</p>
    <?php endif; ?>
  </div>

  <footer>© <span id="year"></span> Powered By Antek Technologies </footer>

  <script>
    document.getElementById("year").textContent = new Date().getFullYear();
  </script>
</body>
</html>
<?php $conn->close(); ?>
