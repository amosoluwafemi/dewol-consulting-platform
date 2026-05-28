<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    header("Location: " . SITE_URL . "/auth/login.php");
    exit();
}

// Fetch chart data
// Monthly water orders (last 6 months)
$water_monthly = $conn->query("
    SELECT DATE_FORMAT(created_at, '%b %Y') as month,
           COUNT(*) as total,
           SUM(total_amount) as revenue
    FROM water_orders
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY created_at ASC
");

// Monthly homes reservations
$homes_monthly = $conn->query("
    SELECT DATE_FORMAT(created_at, '%b %Y') as month,
           COUNT(*) as total,
           SUM(total_amount) as revenue
    FROM homes_reservations
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY created_at ASC
");

// Monthly fanzone bookings
$fanzone_monthly = $conn->query("
    SELECT DATE_FORMAT(created_at, '%b %Y') as month,
           COUNT(*) as total
    FROM fanzone_bookings
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY created_at ASC
");

// Order status breakdown
$water_status = $conn->query("
    SELECT order_status, COUNT(*) as total
    FROM water_orders
    GROUP BY order_status
");

// Revenue by subsidiary
$homes_revenue    = $conn->query("SELECT SUM(total_amount) as rev FROM homes_reservations WHERE payment_status='confirmed'")->fetch_assoc()['rev'] ?? 0;
$water_revenue    = $conn->query("SELECT SUM(total_amount) as rev FROM water_orders WHERE payment_status='confirmed'")->fetch_assoc()['rev'] ?? 0;
$fanzone_revenue  = $conn->query("SELECT SUM(total_amount) as rev FROM fanzone_orders WHERE payment_status='confirmed'")->fetch_assoc()['rev'] ?? 0;

// Build arrays for charts
$water_labels   = [];
$water_totals   = [];
$water_revenues = [];

while ($r = $water_monthly->fetch_assoc()) {
    $water_labels[]   = $r['month'];
    $water_totals[]   = $r['total'];
    $water_revenues[] = $r['revenue'];
}

$homes_labels   = [];
$homes_totals   = [];
while ($r = $homes_monthly->fetch_assoc()) {
    $homes_labels[] = $r['month'];
    $homes_totals[] = $r['total'];
}

$status_labels = [];
$status_totals = [];
while ($r = $water_status->fetch_assoc()) {
    $status_labels[] = ucfirst($r['order_status']);
    $status_totals[] = $r['total'];
}

$page_title = 'Dashboard Charts';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <!-- Load Chart.js -->
                <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

                <section class="dashboard-section">
                    <div class="container">

                        <div class="dashboard-header">
                            <div>
                                <h2><i class="fas fa-chart-bar"></i> Dashboard Charts & Analytics</h2>
                                <p>Visual overview of all subsidiaries — last 6 months.</p>
                            </div>
                            <a href="<?= SITE_URL ?>/admin/" class="btn btn-outline">
                                <i class="fas fa-arrow-left"></i> Back to Admin
                            </a>
                        </div>

                        <!-- Revenue Summary Cards -->
                        <div class="dashboard-stats" style="margin-bottom:30px;">
                            <div class="dash-stat">
                                <i class="fas fa-home"></i>
                                <div>
                                    <h3>₦<?= number_format($homes_revenue, 0) ?></h3>
                                    <p>Homes Revenue</p>
                                </div>
                            </div>
                            <div class="dash-stat">
                                <i class="fas fa-tint"></i>
                                <div>
                                    <h3>₦<?= number_format($water_revenue, 0) ?></h3>
                                    <p>Water Revenue</p>
                                </div>
                            </div>
                            <div class="dash-stat">
                                <i class="fas fa-utensils"></i>
                                <div>
                                    <h3>₦<?= number_format($fanzone_revenue, 0) ?></h3>
                                    <p>Fanzone Revenue</p>
                                </div>
                            </div>
                            <div class="dash-stat">
                                <i class="fas fa-coins"></i>
                                <div>
                                    <h3>₦<?= number_format($homes_revenue + $water_revenue + $fanzone_revenue, 0) ?></h3>
                                    <p>Total Revenue</p>
                                </div>
                            </div>
                        </div>

                        <!-- Charts Grid -->
                        <div class="charts-grid">

                            <!-- Water Orders Chart -->
                            <div class="dash-card">
                                <h3><i class="fas fa-tint"></i> Water Orders — Last 6 Months</h3>
                                <canvas id="waterChart" height="120"></canvas>
                            </div>

                            <!-- Homes Reservations Chart -->
                            <div class="dash-card">
                                <h3><i class="fas fa-home"></i> Homes Reservations — Last 6 Months</h3>
                                <canvas id="homesChart" height="120"></canvas>
                            </div>

                            <!-- Water Order Status Pie -->
                            <div class="dash-card">
                                <h3><i class="fas fa-chart-pie"></i> Water Order Status Breakdown</h3>
                                <div style="max-width:300px; margin:0 auto;">
                                    <canvas id="statusChart" height="200"></canvas>
                                </div>
                            </div>

                            <!-- Revenue by Subsidiary -->
                            <div class="dash-card">
                                <h3><i class="fas fa-coins"></i> Revenue by Subsidiary</h3>
                                <canvas id="revenueChart" height="120"></canvas>
                            </div>

                        </div>

                    </div>
                </section>

                <script>
                    // ===== CHART COLORS =====
                    const green = '#1a7a1a';
                    const orange = '#ff6a00';
                    const blue = '#17a2b8';
                    const red = '#dc3545';
                    const yellow = '#ffc107';
                    const purple = '#6f42c1';

                    // ===== WATER ORDERS BAR CHART =====
                    new Chart(document.getElementById('waterChart'), {
                        type: 'bar',
                        data: {
                            labels: <?= json_encode($water_labels) ?>,
                            datasets: [{
                                label: 'Orders',
                                data: <?= json_encode($water_totals) ?>,
                                backgroundColor: green,
                                borderRadius: 8,
                                borderSkipped: false
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            }
                        }
                    });

                    // ===== HOMES RESERVATIONS LINE CHART =====
                    new Chart(document.getElementById('homesChart'), {
                        type: 'line',
                        data: {
                            labels: <?= json_encode($homes_labels) ?>,
                            datasets: [{
                                label: 'Reservations',
                                data: <?= json_encode($homes_totals) ?>,
                                borderColor: orange,
                                backgroundColor: 'rgba(255,106,0,0.1)',
                                borderWidth: 3,
                                pointBackgroundColor: orange,
                                pointRadius: 6,
                                fill: true,
                                tension: 0.4
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    display: false
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        stepSize: 1
                                    }
                                }
                            }
                        }
                    });

                    // ===== ORDER STATUS PIE CHART =====
                    new Chart(document.getElementById('statusChart'), {
                        type: 'doughnut',
                        data: {
                            labels: <?= json_encode($status_labels) ?>,
                            datasets: [{
                                data: <?= json_encode($status_totals) ?>,
                                backgroundColor: [yellow, blue, green, red],
                                borderWidth: 3,
                                borderColor: '#ffffff'
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 20,
                                        font: {
                                            size: 13
                                        }
                                    }
                                }
                            },
                            cutout: '65%'
                        }
                    });

                    // ===== REVENUE BY SUBSIDIARY BAR CHART =====
                    new Chart(document.getElementById('revenueChart'), {
                        type: 'bar',
                        data: {
                            labels: ['D-Wol Homes', 'Table Water', 'Fanzone'],
                            datasets: [{
                                label: 'Revenue (₦)',
                                data: [
                                    <?= $homes_revenue ?>,
                                    <?= $water_revenue ?>,
                                    <?= $fanzone_revenue ?>
                                ],
                                backgroundColor: [green, blue, orange],
                                borderRadius: 8,
                                borderSkipped: false
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            return '₦' + context.raw.toLocaleString();
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: function(value) {
                                            return '₦' + value.toLocaleString();
                                        }
                                    }
                                }
                            }
                        }
                    });
                </script>

                <?php include '../includes/footer.php'; ?>
            </div><!-- end dashboard-main -->
    </div><!-- end dashboard-layout -->