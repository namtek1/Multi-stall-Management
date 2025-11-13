<?php
session_start();

// ================== DATABASE CONNECTION ==================
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "retail_management";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// ================== ACCESS CONTROL ==================
//if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    //header("Location: staff_login.php");
    //exit;
//}

// ================== LOCATIONS ==================
$locations = $conn->query("SELECT * FROM locations ORDER BY location_name ASC");
$location_tabs = [];
while ($row = $locations->fetch_assoc()) $location_tabs[] = $row;
$active_location_id = isset($_GET['location_id']) ? intval($_GET['location_id']) : ($location_tabs[0]['location_id'] ?? 0);

// ================== DATE FILTER ==================
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : "";
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : "";

// Build date filter SQL
$date_filter = "";
$params = [$active_location_id];
$types = "i";

if ($from_date && $to_date) {
    $date_filter = " AND s.sale_date BETWEEN ? AND ?";
    $params[] = $from_date;
    $params[] = $to_date;
    $types .= "ss";
} elseif ($from_date) {
    $date_filter = " AND s.sale_date >= ?";
    $params[] = $from_date;
    $types .= "s";
} elseif ($to_date) {
    $date_filter = " AND s.sale_date <= ?";
    $params[] = $to_date;
    $types .= "s";
}

// ================== PER-LOCATION SUMMARY CHART ==================
$summary_sql = "
SELECT 
  l.location_name, 
  SUM(si.quantity * si.unit_price) AS total_sales
FROM sale_items si
JOIN sales s ON si.sale_id = s.sale_id
JOIN locations l ON s.location_id = l.location_id
GROUP BY l.location_id
ORDER BY total_sales DESC;
";
$summary_res = $conn->query($summary_sql);
$summary_labels = [];
$summary_totals = [];
while ($r = $summary_res->fetch_assoc()) {
    $summary_labels[] = $r['location_name'];
    $summary_totals[] = $r['total_sales'];
}

// ================== FETCH SALES DATA FOR ACTIVE LOCATION ==================
$query = "
SELECT 
  l.location_name,
  p.product_name,
  SUM(si.quantity) AS total_quantity,
  SUM(si.quantity * si.unit_price) AS total_sales
FROM sale_items si
JOIN sales s ON si.sale_id = s.sale_id
JOIN products p ON si.product_id = p.product_id
JOIN locations l ON s.location_id = l.location_id
WHERE s.location_id = ?
$date_filter
GROUP BY p.product_id, l.location_name
ORDER BY total_sales DESC
";


$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$sales_data = [];
$total_sales_sum = 0;
$total_qty_sum = 0;

while ($row = $result->fetch_assoc()) {
    $sales_data[] = $row;
    $total_sales_sum += $row['total_sales'];
    $total_qty_sum += $row['total_quantity'];
}

$stmt->close();

// ================== DATA FOR PRODUCT CHART ==================
$chart_labels = array_column($sales_data, 'product_name');
$chart_totals = array_column($sales_data, 'total_sales');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sales Report - Admin</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body {
  font-family:"Poppins",sans-serif;
  background:#0a0f2c;
  color:white;
  padding:30px;
}
.container {
  background:rgba(255,255,255,0.1);
  padding:20px;
  border-radius:15px;
  max-width:1200px;
  margin:auto;
}
h2 { color:orange; margin-bottom:15px; text-align: center;}
h3 { color:#ffd966; margin-top:30px; text-align: center;}
.tabs { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px; }
.tab {
  padding:8px 16px;
  border-radius:8px;
  background:rgba(255,255,255,0.15);
  color:white;
  text-decoration:none;
  transition:0.3s;
}
.tab.active { background:orange; color:#001f3f; font-weight:bold; }
.tab:hover { background:rgba(255,255,255,0.3); }
form.filter-form {
  display:flex; gap:10px; flex-wrap:wrap;
  margin-bottom:20px; align-items:center;
}
form.filter-form input, form.filter-form button {
  padding:8px 10px; border:none; border-radius:8px;
}
input[type="date"] {
  background:rgba(255,255,255,0.15);
  color:white; outline:none;
}
button {
  background:orange; color:#001f3f; font-weight:600;
  cursor:pointer; transition:0.3s;
}
button:hover { background:#ffb84d; transform:scale(1.05); }
table { width:100%; border-collapse:collapse; margin-top:20px; }
th,td { padding:10px; text-align:left; border-bottom:1px solid rgba(255,255,255,0.2); }
tfoot td { font-weight:bold; color:gold; }
canvas { background:rgba(0,0,0,0.2); border-radius:15px; margin-top:30px; padding:10px; }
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
.home-link:hover { background: rgba(255,255,255,0.3); transform: scale(1.05); }
@media(max-width:800px){table, th, td{font-size:0.85rem;}}
</style>
</head>
<body>

<a href="dashboard.html" class="home-link">← Dashboard</a>

<div class="container">
    <h2><b>Sales Report</b></h2>

<!-- ================= TOTAL SALES OVERVIEW CHART ================= -->
 <br><br>   <h3><b>Total Sales per Location</b></h3>
<canvas id="locationChart"></canvas>

<!-- ================= LOCATION TABS ================= -->
 <br><br>   <h3><b>Sales Breakdown by Product</b></h3>
<div class="tabs">
<?php foreach($location_tabs as $loc): ?>
    <a href="?location_id=<?php echo $loc['location_id']; ?>&from_date=<?php echo urlencode($from_date); ?>&to_date=<?php echo urlencode($to_date); ?>" 
       class="tab <?php echo ($active_location_id == $loc['location_id']) ? 'active' : ''; ?>">
       <?php echo htmlspecialchars($loc['location_name']); ?>
    </a>
<?php endforeach; ?>
</div>

<!-- ================= DATE FILTER ================= -->
<form method="GET" class="filter-form">
  <input type="hidden" name="location_id" value="<?php echo $active_location_id; ?>">
  <label>From:</label>
  <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
  <label>To:</label>
  <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
  <button type="submit">Filter</button>
  <a href="?location_id=<?php echo $active_location_id; ?>" style="color:orange;text-decoration:none;font-weight:bold;">Reset</a>
</form>

<!-- ================= PRODUCT SALES TABLE ================= -->
<table>
<thead>
<tr>
  <th>Product</th>
  <th>Quantity Sold</th>
  <th>Total Sales ($)</th>
</tr>
</thead>
<tbody>
<?php if(!empty($sales_data)): ?>
  <?php foreach($sales_data as $row): ?>
  <tr>
    <td><?php echo htmlspecialchars($row['product_name']); ?></td>
    <td><?php echo $row['total_quantity']; ?></td>
    <td><?php echo number_format($row['total_sales'], 2); ?></td>
  </tr>
  <?php endforeach; ?>
<?php else: ?>
  <tr><td colspan="3" style="text-align:center;opacity:0.8;">No sales data found for this range/location.</td></tr>
<?php endif; ?>
</tbody>
<tfoot>
<tr>
  <td>Total</td>
  <td><?php echo $total_qty_sum; ?></td>
  <td>$<?php echo number_format($total_sales_sum, 2); ?></td>
</tr>
</tfoot>
</table>

<!-- ================= PRODUCT CHART ================= -->
<canvas id="salesChart"></canvas>

</div>

<script>
/* --- Chart 1: Total Sales per Location --- */
const ctx1 = document.getElementById('locationChart').getContext('2d');
new Chart(ctx1, {
  type: 'bar',
  data: {
    labels: <?php echo json_encode($summary_labels); ?>,
    datasets: [{
      label: 'Total Sales ($)',
      data: <?php echo json_encode($summary_totals); ?>,
      backgroundColor: 'rgba(255,165,0,0.8)',
      borderColor: '#ffcc66',
      borderWidth: 1,
      borderRadius: 6
    }]
  },
  options: {
    plugins: { legend: { labels: { color: 'white' } } },
    scales: {
      y: { beginAtZero: true, ticks: { color: 'white' }, grid: { color: 'rgba(255,255,255,0.1)' } },
      x: { ticks: { color: 'white' }, grid: { color: 'rgba(255,255,255,0.05)' } }
    }
  }
});

/* --- Chart 2: Sales by Product (Selected Location) --- */
const ctx2 = document.getElementById('salesChart').getContext('2d');
new Chart(ctx2, {
  type: 'bar',
  data: {
    labels: <?php echo json_encode($chart_labels); ?>,
    datasets: [{
      label: 'Total Sales ($)',
      data: <?php echo json_encode($chart_totals); ?>,
      backgroundColor: 'rgba(0,200,255,0.8)',
      borderColor: '#66ffff',
      borderWidth: 1,
      borderRadius: 6
    }]
  },
  options: {
    plugins: { legend: { labels: { color: 'white' } } },
    scales: {
      y: { beginAtZero: true, ticks: { color: 'white' }, grid: { color: 'rgba(255,255,255,0.1)' } },
      x: { ticks: { color: 'white' }, grid: { color: 'rgba(255,255,255,0.05)' } }
    }
  }
});
</script>

</body>
</html>
<?php $conn->close(); ?>
