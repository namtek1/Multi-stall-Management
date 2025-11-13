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

// ================== DELETE HANDLER ==================
$message = "";
if (isset($_GET['delete'])) {
  $delete_id = intval($_GET['delete']);
  $stmt = $conn->prepare("DELETE FROM locations WHERE location_id = ?");
  $stmt->bind_param("i", $delete_id);
  if ($stmt->execute()) {
    $message = "<p class='success'>Location deleted successfully.</p>";
  } else {
    $message = "<p class='error'> Could not delete location.</p>";
  }
  $stmt->close();
}

// ================== FETCH ALL LOCATIONS ==================
$sql = "SELECT * FROM locations ORDER BY location_id DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>View All Locations</title>
  <style>
    /* ======= RESET ======= */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Poppins", sans-serif;
    }

    body {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      background: #0a0f2c;
      overflow-x: hidden;
      color: white;
      position: relative;
      padding: 80px 20px 60px;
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

    /* ======= NAVIGATION ======= */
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

    /* ======= MAIN CONTAINER ======= */
    .container {
      z-index: 10;
      background: rgba(255, 255, 255, 0.1);
      padding: 20px;
      border-radius: 20px;
      width: 100%;
      max-width: 800px;
      text-align: center;
      box-shadow: 0 4px 10px rgba(255, 165, 0, 0.3);
      overflow-x: auto;
    }

    h2 {
      margin-bottom: 20px;
      color: orange;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 15px;
    }

    th, td {
      padding: 12px 10px;
      text-align: left;
    }

    th {
      background-color: orange;
      color: #001f3f;
      border-radius: 5px;
    }

    tr:nth-child(even) {
      background-color: rgba(255,255,255,0.08);
    }

    tr:hover {
      background-color: rgba(255,255,255,0.15);
    }

    a.btn {
      padding: 6px 12px;
      border-radius: 6px;
      font-weight: 600;
      text-decoration: none;
      margin-right: 5px;
      transition: all 0.3s;
    }

    .edit {
      background-color: #00bfff;
      color: white;
    }

    .edit:hover {
      background-color: #33ccff;
    }

    .delete {
      background-color: #ff4d4d;
      color: white;
    }

    .delete:hover {
      background-color: #ff6666;
    }

    .success {
      color: #00ff99;
      margin-bottom: 15px;
    }

    .error {
      color: #ff6666;
      margin-bottom: 15px;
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

    @media (max-width: 600px) {
      table th, table td {
        font-size: 0.9rem;
        padding: 8px;
      }
    }
  </style>
</head>
<body>
  <!-- Background bubbles -->
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>
  <div class="bubble"></div>

  <a href="dashboard.html" class="home-link">← Dashboard</a>

  <div class="container">
    <h2>All Locations</h2>
    <?php echo $message; ?>

    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Location Name</th>
          <th>Address</th>
          <th>Created At</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($result && $result->num_rows > 0): ?>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td><?php echo htmlspecialchars($row['location_id']); ?></td>
              <td><?php echo htmlspecialchars($row['location_name']); ?></td>
              <td><?php echo htmlspecialchars($row['address']); ?></td>
              <td><?php echo htmlspecialchars($row['created_at']); ?></td>
              <td>
                <a href="edit_location.php?id=<?php echo $row['location_id']; ?>" class="btn edit">Edit</a>
                <a href="?delete=<?php echo $row['location_id']; ?>" class="btn delete" onclick="return confirm('Are you sure you want to delete this location?');">Delete</a>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="5">No locations found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>

    <a href="add_location.php" class="btn edit">+ Add New Location</a>
  </div>

  <footer>© <span id="year"></span>Powered By Antek Technologies</footer>

  <script>
    document.getElementById("year").textContent = new Date().getFullYear();
  </script>
</body>
</html>
<?php $conn->close(); ?>
