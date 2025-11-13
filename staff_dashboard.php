<?php 
session_start();

// ================== DATABASE CONNECTION ==================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "retail_management";

$conn = new mysqli($servername,$username,$password,$dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ================== CHECK LOGIN ==================
if (!isset($_SESSION['staff_id'])) {
    header("Location: staff_login.php");
    exit;
}

$staff_id = $_SESSION['staff_id'];

// ================== GET STAFF INFO & LOCATION ==================
$stmt = $conn->prepare("
    SELECT u.username, l.location_id, l.location_name
    FROM users u
    LEFT JOIN locations l ON u.location_id = l.location_id
    WHERE u.user_id = ? AND u.role = 'staff'
");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$stmt->bind_result($staff_name, $location_id, $location_name);
$stmt->fetch();
$stmt->close();

// ================== GET SALES DATA FOR LOCATION ==================
$sales_data = [];
$sales_labels = [];
if ($location_id) { // Only fetch sales if staff has a location
    $sql = "SELECT DATE_FORMAT(sale_date,'%Y-%m') AS month, SUM(total_amount) AS total 
            FROM sales WHERE location_id=? GROUP BY month ORDER BY month ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i",$location_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while($row=$result->fetch_assoc()){
        $sales_labels[] = $row['month'];
        $sales_data[] = (float)$row['total'];
    }
    $stmt->close();

    // ================== GET STOCK LEVELS FOR LOCATION ==================
    $stock = $conn->query("SELECT p.product_name, s.quantity 
                           FROM stock s 
                           JOIN products p ON s.product_id=p.product_id 
                           WHERE s.location_id=$location_id 
                           ORDER BY p.product_name ASC");
} else {
    $stock = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Dashboard</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:"Poppins",sans-serif;}
body{min-height:100vh;display:flex;flex-direction:column;align-items:center;background:#0a0f2c;color:white;position:relative;padding:70px 20px 60px;}
/* bubbles */
.bubble{position:absolute;bottom:-100px;background:rgba(255,165,0,0.4);border-radius:50%;animation:rise 10s infinite ease-in;}
@keyframes rise{0%{transform:translateY(0) scale(1);opacity:0.8}100%{transform:translateY(-110vh) scale(1.5);opacity:0}}
.bubble:nth-child(1){left:10%;width:30px;height:30px;animation-delay:0s;}
.bubble:nth-child(2){left:25%;width:50px;height:50px;animation-delay:2s;}
.bubble:nth-child(3){left:40%;width:25px;height:25px;animation-delay:4s;}
.bubble:nth-child(4){left:55%;width:60px;height:60px;animation-delay:1s;}
.bubble:nth-child(5){left:70%;width:40px;height:40px;animation-delay:3s;}
.bubble:nth-child(6){left:85%;width:20px;height:20px;animation-delay:5s;}
/* navigation */
.home-link{position:absolute;top:20px;left:20px;background:rgba(255,255,255,0.15);padding:8px 14px;border-radius:20px;color:white;text-decoration:none;font-weight:600;transition:0.3s;}
.home-link:hover{background:rgba(255,255,255,0.3);transform:scale(1.05);}
.products-btn{position:absolute;top:20px;right:20px;background:orange;padding:8px 16px;border-radius:20px;color:#001f3f;text-decoration:none;font-weight:600;transition:0.3s;box-shadow:0 2px 6px rgba(0,0,0,0.3);}
.products-btn:hover{background:#ffd700;transform:scale(1.05);}
.container{z-index:10;background:rgba(255,255,255,0.1);padding:25px;border-radius:20px;box-shadow:0 4px 12px rgba(255,165,0,0.3);width:90%;max-width:800px;margin-bottom:25px;text-align:center;}
h2{margin-bottom:15px;color:orange;}
canvas{background:rgba(0,31,63,0.3);border-radius:15px;padding:10px;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
th,td{padding:12px 10px;text-align:left;}
th{background-color:orange;color:#001f3f;border-radius:5px;}
tr:nth-child(even){background-color: rgba(255,255,255,0.08);}
tr:hover{background-color: rgba(255,255,255,0.15);}
footer{position:absolute;bottom:10px;width:100%;text-align:center;color:white;font-size:0.9rem;opacity:0.8;}
@media(max-width:600px){th,td{font-size:0.85rem;padding:8px;} .products-btn{top:15px;right:15px;padding:6px 12px;}}
</style>
</head>
<body>
  <!-- bubbles -->
  <div class="bubble"></div><div class="bubble"></div><div class="bubble"></div>
  <div class="bubble"></div><div class="bubble"></div><div class="bubble"></div>

  <a href="staff_login.php" class="home-link">← Home</a>

  <?php if($location_id): ?>
    <a href="products_staff.php" class="products-btn">Products</a>
  <?php endif; ?>

  <div class="container">
    <h2>Welcome, <?php echo htmlspecialchars($staff_name); ?><?php if($location_name) echo " (".htmlspecialchars($location_name).")"; ?></h2>
    <?php if($location_id): ?>
      <h3>Sales Trends (Monthly)</h3>
      <canvas id="salesChart"></canvas>
    <?php else: ?>
      <p style="color:orange;">No location assigned. Sales and stock info unavailable.</p>
    <?php endif; ?>
  </div>

  <?php if($location_id): ?>
  <div class="container">
    <h2>Stock Levels</h2>
    <table>
      <thead>
        <tr><th>Product</th><th>Quantity</th></tr>
      </thead>
      <tbody>
        <?php if($stock && $stock->num_rows>0): ?>
          <?php while($s=$stock->fetch_assoc()): ?>
            <tr>
              <td><?php echo htmlspecialchars($s['product_name']); ?></td>
              <td><?php echo $s['quantity']; ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="2">No stock found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>

  <footer>© <span id="year"></span> Powered By Antek Technologies </footer>

<script>
document.getElementById("year").textContent = new Date().getFullYear();
<?php if($location_id): ?>
const ctx = document.getElementById('salesChart').getContext('2d');
const salesChart = new Chart(ctx,{
  type:'bar',
  data:{
    labels: <?php echo json_encode($sales_labels); ?>,
    datasets:[{
      label:'Total Sales ($)',
      data: <?php echo json_encode($sales_data); ?>,
      backgroundColor:'rgba(255,165,0,0.8)',
      borderColor:'#ffcc66',
      borderWidth:1,
      borderRadius:8
    }]
  },
  options:{
    responsive:true,
    scales:{
      y:{beginAtZero:true,ticks:{color:'white'},grid:{color:'rgba(255,255,255,0.1)'}},
      x:{ticks:{color:'white'},grid:{color:'rgba(255,255,255,0.05)'}}
    },
    plugins:{legend:{labels:{color:'white'}}, tooltip:{backgroundColor:'#0a0f2c',titleColor:'orange',bodyColor:'white',borderColor:'orange',borderWidth:1}}
  }
});
<?php endif; ?>
</script>
</body>
</html>
<?php $conn->close(); ?>
