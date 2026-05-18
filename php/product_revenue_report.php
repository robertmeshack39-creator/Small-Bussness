<?php
include "../auth.php";
include "../../config/db.php";

$sql = "SELECT p.name, SUM(s.total) AS revenue
        FROM sales s
        JOIN products p ON s.product_id = p.id
        GROUP BY s.product_id";

$result = mysqli_query($conn, $sql);

$products = [];
$revenue  = [];

while ($row = mysqli_fetch_assoc($result)) {
    $products[] = $row['name'];
    $revenue[]  = $row['revenue'];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Product Revenue Report</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body{
            background:#0f172a;
            color:#e5e7eb;
            padding:30px;
            font-family:Segoe UI, sans-serif;
        }
        h2{ color:#38bdf8; }
        .card{
            background:#1e293b;
            padding:20px;
            border-radius:12px;
        }
        .back-btn{
            background:#334155;
            color:white;
            padding:8px 14px;
            border-radius:8px;
            text-decoration:none;
        }
    </style>
</head>
<body>

<a href="../admin_dashboard.php" class="back-btn mb-3">⬅ Back</a>

<h2>💰 Product Revenue Report</h2>

<div class="card">
    <canvas id="revenueChart"></canvas>
</div>

<script>
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($products); ?>,
        datasets: [{
            label: 'Revenue',
            data: <?php echo json_encode($revenue); ?>,
            backgroundColor: '#3b82f6'
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true }
        }
    }
});
</script>

</body>
</html>