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

// ================== FETCH SALES DATA PER LOCATION ==================
$sql = "
  SELECT l.location_name, 
         IFNULL(SUM(s.total_amount), 0) AS total_sales
  FROM locations l
  LEFT JOIN sales s ON l.location_id = s.location_id
  GROUP BY l.location_id
  ORDER BY total_sales DESC;
";

$result = $conn->query($sql);

$locations = [];
$sales = [];

if ($result && $result->num_rows > 0) {
  while ($row = $result->fetch_assoc()) {
    $locations[] = $row['location_name'];
    $sales[] = (float)$row['total_sales'];
  }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sales Trends</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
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
      overflow: hidden;
      color: white;
      position: relative;
      text-align: center;
      padding: 70px 20px;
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

    /* ======= CHART CONTAINER ======= */
    .chart-container {
      z-index: 10;
      width: 90%;
      max-width: 700px;
      background: rgba(255,255,255,0.1);
      border-radius: 20px;
      padding: 20px;
      box-shadow: 0 4px 12px rgba(255,165,0,0.3);
    }

    h2 {
      margin-bottom: 15px;
      color: orange;
    }

    footer {
      position: absolute;
      bottom: 10px;
      width: 100%;
      text-align: center;
      color: white;
      font-size: 0.9rem;
      opacity: 0.8;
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

  <a href="dashboard.html" class="home-link">← Dashboard</a>

  <div class="chart-container">
    <h2>Sales Trends by Location</h2>
    <canvas id="salesChart"></canvas>
  </div>

  <footer>© <span id="year"></span> Powered By Antek Technologies </footer>

  <script>
    // Auto-renewing footer
    document.getElementById("year").textContent = new Date().getFullYear();

    // ======= CHART.JS CONFIGURATION =======
    const ctx = document.getElementById('salesChart').getContext('2d');
    const salesChart = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?php echo json_encode($locations); ?>,
        datasets: [{
          label: 'Total Sales (in $)',
          data: <?php echo json_encode($sales); ?>,
          backgroundColor: 'rgba(255, 165, 0, 0.8)',
          borderColor: '#ffcc66',
          borderWidth: 1,
          borderRadius: 8
        }]
      },
      options: {
        responsive: true,
        scales: {
          y: {
            beginAtZero: true,
            ticks: { color: 'white' },
            grid: { color: 'rgba(255,255,255,0.1)' }
          },
          x: {
            ticks: { color: 'white' },
            grid: { color: 'rgba(255,255,255,0.05)' }
          }
        },
        plugins: {
          legend: { labels: { color: 'white' } },
          tooltip: {
            backgroundColor: '#0a0f2c',
            titleColor: 'orange',
            bodyColor: 'white',
            borderColor: 'orange',
            borderWidth: 1
          }
        }
      }
    });
  </script>
</body>
</html>
