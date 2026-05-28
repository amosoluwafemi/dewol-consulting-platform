<?php
require_once '../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only fanzone manager or superadmin
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] !== 'superadmin' &&
        ($_SESSION['role'] !== 'manager' || $_SESSION['subsidiary'] !== 'fanzone'))
) {
    header("Location: ../auth/login.php");
    exit();
}

$manager_id = $_SESSION['user_id'];
$today      = date('Y-m-d');
$success    = '';
$error      = '';

// Selected date (default today)
$selected_date = isset($_GET['date']) ? $_GET['date'] : $today;

// Handle opening stock save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_opening'])) {
    $date = $conn->real_escape_string($_POST['stock_date']);

    foreach ($_POST['opening'] as $item_id => $qty) {
        $item_id = (int)$item_id;
        $qty     = (int)$qty;

        // Check if record exists for this item and date
        $exists = $conn->query("SELECT id FROM fanzone_stock WHERE item_id=$item_id AND stock_date='$date'")->num_rows;

        if ($exists) {
            $conn->query("UPDATE fanzone_stock SET opening_stock=$qty, recorded_by=$manager_id WHERE item_id=$item_id AND stock_date='$date'");
        } else {
            $conn->query("INSERT INTO fanzone_stock (item_id, stock_date, opening_stock, recorded_by) VALUES ($item_id, '$date', $qty, $manager_id)");
        }
    }

    $success = "Opening stock saved for " . date('d F Y', strtotime($date)) . "!";
}

// Handle closing stock save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_closing'])) {
    $date = $conn->real_escape_string($_POST['stock_date']);

    foreach ($_POST['closing'] as $item_id => $qty) {
        $item_id     = (int)$item_id;
        $closing_qty = (int)$qty;
        $added_qty   = isset($_POST['added'][$item_id]) ? (int)$_POST['added'][$item_id] : 0;
        $notes       = $conn->real_escape_string($_POST['notes'][$item_id] ?? '');

        // Get opening stock
        $opening_row = $conn->query("SELECT opening_stock FROM fanzone_stock WHERE item_id=$item_id AND stock_date='$date'")->fetch_assoc();
        $opening     = $opening_row ? (int)$opening_row['opening_stock'] : 0;

        // Calculate units sold
        $units_sold = ($opening + $added_qty) - $closing_qty;
        if ($units_sold < 0) $units_sold = 0;

        $exists = $conn->query("SELECT id FROM fanzone_stock WHERE item_id=$item_id AND stock_date='$date'")->num_rows;

        if ($exists) {
            $conn->query("UPDATE fanzone_stock SET 
                closing_stock = $closing_qty,
                units_added   = $added_qty,
                units_sold    = $units_sold,
                notes         = '$notes',
                recorded_by   = $manager_id
                WHERE item_id=$item_id AND stock_date='$date'");
        } else {
            $conn->query("INSERT INTO fanzone_stock 
                (item_id, stock_date, opening_stock, closing_stock, units_added, units_sold, notes, recorded_by)
                VALUES ($item_id, '$date', 0, $closing_qty, $added_qty, $units_sold, '$notes', $manager_id)");
        }
    }

    $success = "Closing stock saved for " . date('d F Y', strtotime($date)) . "!";
}

// Fetch all drinks from menu
$drinks = $conn->query("SELECT * FROM fanzone_menu WHERE category='drink' ORDER BY item_name ASC");

// Fetch stock records for selected date
$stock_records = [];
$records = $conn->query("SELECT s.*, m.item_name FROM fanzone_stock s JOIN fanzone_menu m ON m.id = s.item_id WHERE s.stock_date = '$selected_date' ORDER BY m.item_name ASC");
while ($r = $records->fetch_assoc()) {
    $stock_records[$r['item_id']] = $r;
}

// Fetch last 7 days stock history
$history = $conn->query("
    SELECT s.*, m.item_name
    FROM fanzone_stock s
    JOIN fanzone_menu m ON m.id = s.item_id
    WHERE s.stock_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ORDER BY s.stock_date DESC, m.item_name ASC
");

// Group history by date
$history_grouped = [];
while ($h = $history->fetch_assoc()) {
    $history_grouped[$h['stock_date']][] = $h;
}

$page_title = 'Fanzone Stock Manager';
?>
<?php include '../includes/header.php'; ?>
<div class="dashboard-layout">
    <?php include '../includes/sidebar.php'; ?>
    <div class="dashboard-main" id="dashboardMain">
        <section class="dashboard-section">
            <div class="container">

                <div class="dashboard-header">
                    <div>
                        <h2><i class="fas fa-boxes"></i> Fanzone Stock Manager</h2>
                        <p>Track daily opening and closing stock for all drinks in the chiller and store.</p>
                    </div>
                    <a href="manager.php" class="btn btn-outline">
                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
                <?php endif; ?>

                <!-- Date Selector -->
                <div class="dash-card" style="margin-bottom:25px;">
                    <h3><i class="fas fa-calendar-alt"></i> Select Date</h3>
                    <form method="GET" action="" style="display:flex; gap:15px; align-items:center; flex-wrap:wrap;">
                        <input type="date" name="date" value="<?= $selected_date ?>"
                            max="<?= $today ?>"
                            style="padding:10px 15px; border:2px solid var(--grey); border-radius:8px; font-family:'Poppins',sans-serif; font-size:14px;">
                        <button type="submit" class="btn btn-green">
                            <i class="fas fa-search"></i> Load Stock Records
                        </button>
                        <a href="stock.php" class="btn btn-outline">
                            <i class="fas fa-calendar-day"></i> Today
                        </a>
                    </form>
                </div>

                <!-- Tabs -->
                <div class="dash-tabs">
                    <button class="tab-btn active" onclick="showTab('opening')">
                        <i class="fas fa-door-open"></i> Opening Stock
                    </button>
                    <button class="tab-btn" onclick="showTab('closing')">
                        <i class="fas fa-door-closed"></i> Closing Stock
                    </button>
                    <button class="tab-btn" onclick="showTab('summary')">
                        <i class="fas fa-chart-bar"></i> Daily Summary
                    </button>
                    <button class="tab-btn" onclick="showTab('history')">
                        <i class="fas fa-history"></i> 7-Day History
                    </button>
                </div>

                <!-- TAB: Opening Stock -->
                <div class="tab-content active" id="tab-opening">
                    <div class="dash-card">
                        <h3>
                            <i class="fas fa-door-open"></i>
                            Opening Stock — <?= date('d F Y', strtotime($selected_date)) ?>
                        </h3>
                        <p style="color:var(--text-grey); font-size:14px; margin-bottom:25px;">
                            Enter the quantity of each drink available at the <strong>start of the day</strong> — both in the chiller and store.
                        </p>

                        <form method="POST" action="stock.php?date=<?= $selected_date ?>">
                            <input type="hidden" name="stock_date" value="<?= $selected_date ?>">
                            <div class="stock-grid">
                                <?php
                                $drinks->data_seek(0);
                                while ($drink = $drinks->fetch_assoc()):
                                    $record  = $stock_records[$drink['id']] ?? null;
                                    $opening = $record ? $record['opening_stock'] : 0;
                                ?>
                                    <div class="stock-item-card">
                                        <div class="stock-item-header">
                                            <span class="stock-item-icon">🥤</span>
                                            <div>
                                                <h4><?= htmlspecialchars($drink['item_name']) ?></h4>
                                                <p>₦<?= number_format($drink['price'], 0) ?> each</p>
                                            </div>
                                        </div>
                                        <div class="stock-input-wrap">
                                            <label>Opening Qty</label>
                                            <div class="stock-counter">
                                                <button type="button" onclick="adjustStock(this, -1)" class="stock-btn minus">−</button>
                                                <input type="number" name="opening[<?= $drink['id'] ?>]"
                                                    value="<?= $opening ?>" min="0"
                                                    class="stock-qty-input"
                                                    id="opening-<?= $drink['id'] ?>">
                                                <button type="button" onclick="adjustStock(this, 1)" class="stock-btn plus">+</button>
                                            </div>
                                        </div>
                                        <?php if ($record && $record['opening_stock'] > 0): ?>
                                            <div class="stock-saved-badge">
                                                <i class="fas fa-check-circle"></i> Saved: <?= $record['opening_stock'] ?> units
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            <div style="margin-top:25px;">
                                <button type="submit" name="save_opening" class="btn btn-green" style="padding:14px 40px;">
                                    <i class="fas fa-save"></i> Save Opening Stock
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- TAB: Closing Stock -->
                <div class="tab-content" id="tab-closing">
                    <div class="dash-card">
                        <h3>
                            <i class="fas fa-door-closed"></i>
                            Closing Stock — <?= date('d F Y', strtotime($selected_date)) ?>
                        </h3>
                        <p style="color:var(--text-grey); font-size:14px; margin-bottom:25px;">
                            Enter the quantity of each drink remaining at the <strong>end of the day.</strong>
                            Units sold will be calculated automatically.
                        </p>

                        <form method="POST" action="stock.php?date=<?= $selected_date ?>">
                            <input type="hidden" name="stock_date" value="<?= $selected_date ?>">
                            <div class="stock-grid">
                                <?php
                                $drinks->data_seek(0);
                                while ($drink = $drinks->fetch_assoc()):
                                    $record  = $stock_records[$drink['id']] ?? null;
                                    $closing = $record ? $record['closing_stock'] : 0;
                                    $added   = $record ? $record['units_added']   : 0;
                                    $opening = $record ? $record['opening_stock'] : 0;
                                    $sold    = $record ? $record['units_sold']    : 0;
                                ?>
                                    <div class="stock-item-card">
                                        <div class="stock-item-header">
                                            <span class="stock-item-icon">🥤</span>
                                            <div>
                                                <h4><?= htmlspecialchars($drink['item_name']) ?></h4>
                                                <p>Opening: <strong><?= $opening ?></strong> units</p>
                                            </div>
                                        </div>

                                        <!-- Units Added (restocked during day) -->
                                        <div class="stock-input-wrap" style="margin-bottom:10px;">
                                            <label>Units Added During Day</label>
                                            <div class="stock-counter">
                                                <button type="button" onclick="adjustStock(this, -1)" class="stock-btn minus">−</button>
                                                <input type="number" name="added[<?= $drink['id'] ?>]"
                                                    value="<?= $added ?>" min="0"
                                                    class="stock-qty-input">
                                                <button type="button" onclick="adjustStock(this, 1)" class="stock-btn plus">+</button>
                                            </div>
                                        </div>

                                        <!-- Closing Stock -->
                                        <div class="stock-input-wrap">
                                            <label>Closing Qty</label>
                                            <div class="stock-counter">
                                                <button type="button" onclick="adjustStock(this, -1)" class="stock-btn minus">−</button>
                                                <input type="number" name="closing[<?= $drink['id'] ?>]"
                                                    value="<?= $closing ?>" min="0"
                                                    class="stock-qty-input"
                                                    id="closing-<?= $drink['id'] ?>">
                                                <button type="button" onclick="adjustStock(this, 1)" class="stock-btn plus">+</button>
                                            </div>
                                        </div>

                                        <!-- Notes -->
                                        <div class="form-group" style="margin-top:10px;">
                                            <label style="font-size:12px;">Notes (optional)</label>
                                            <input type="text" name="notes[<?= $drink['id'] ?>]"
                                                placeholder="e.g. 2 bottles damaged"
                                                value="<?= htmlspecialchars($record['notes'] ?? '') ?>"
                                                style="font-size:12px; padding:6px 10px;">
                                        </div>

                                        <?php if ($record && $record['closing_stock'] > 0): ?>
                                            <div class="stock-saved-badge">
                                                <i class="fas fa-chart-line"></i>
                                                Sold today: <strong><?= $sold ?></strong> units
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                            <div style="margin-top:25px;">
                                <button type="submit" name="save_closing" class="btn btn-green" style="padding:14px 40px;">
                                    <i class="fas fa-save"></i> Save Closing Stock
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- TAB: Daily Summary -->
                <div class="tab-content" id="tab-summary">
                    <div class="dash-card">
                        <h3>
                            <i class="fas fa-chart-bar"></i>
                            Daily Summary — <?= date('d F Y', strtotime($selected_date)) ?>
                        </h3>
                        <?php if (count($stock_records) > 0): ?>
                            <div class="table-wrap">
                                <table class="dash-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Drink</th>
                                            <th>Opening</th>
                                            <th>Added</th>
                                            <th>Available</th>
                                            <th>Sold</th>
                                            <th>Closing</th>
                                            <th>Revenue</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $i = 1;
                                        $total_revenue = 0;
                                        $drinks->data_seek(0);
                                        while ($drink = $drinks->fetch_assoc()):
                                            $r = $stock_records[$drink['id']] ?? null;
                                            if (!$r) continue;
                                            $available = $r['opening_stock'] + $r['units_added'];
                                            $revenue   = $r['units_sold'] * $drink['price'];
                                            $total_revenue += $revenue;
                                        ?>
                                            <tr>
                                                <td><?= $i++ ?></td>
                                                <td><strong><?= htmlspecialchars($drink['item_name']) ?></strong></td>
                                                <td><?= $r['opening_stock'] ?></td>
                                                <td style="color:var(--green);">+<?= $r['units_added'] ?></td>
                                                <td><strong><?= $available ?></strong></td>
                                                <td>
                                                    <?php if ($r['units_sold'] > 0): ?>
                                                        <span class="badge badge-green"><?= $r['units_sold'] ?> sold</span>
                                                    <?php else: ?>
                                                        <span style="color:var(--text-grey);">0</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $closing = $r['closing_stock'];
                                                    $color   = $closing <= 3 ? '#dc3545' : ($closing <= 10 ? '#ffc107' : 'var(--green)');
                                                    ?>
                                                    <span style="font-weight:700; color:<?= $color ?>;">
                                                        <?= $closing ?>
                                                        <?php if ($closing <= 3 && $closing > 0): ?>
                                                            <i class="fas fa-exclamation-triangle" style="color:#ffc107;" title="Low stock!"></i>
                                                        <?php elseif ($closing == 0): ?>
                                                            <i class="fas fa-times-circle" style="color:#dc3545;" title="Out of stock!"></i>
                                                        <?php endif; ?>
                                                    </span>
                                                </td>
                                                <td><strong>₦<?= number_format($revenue, 0) ?></strong></td>
                                                <td style="font-size:12px; color:var(--text-grey);">
                                                    <?= htmlspecialchars($r['notes'] ?? '—') ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr style="background:var(--grey-light); font-weight:700;">
                                            <td colspan="7" style="text-align:right; padding:12px 15px;">
                                                Total Revenue from Drinks:
                                            </td>
                                            <td style="color:var(--green); font-size:16px;">
                                                ₦<?= number_format($total_revenue, 0) ?>
                                            </td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php else: ?>
                            <div style="text-align:center; padding:40px; color:var(--text-grey);">
                                <i class="fas fa-chart-bar" style="font-size:40px; margin-bottom:15px; display:block; opacity:0.3;"></i>
                                No stock records for this date yet. Save opening or closing stock first.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB: 7-Day History -->
                <div class="tab-content" id="tab-history">
                    <div class="dash-card">
                        <h3><i class="fas fa-history"></i> Last 7 Days Stock History</h3>
                        <?php if (count($history_grouped) > 0): ?>
                            <?php foreach ($history_grouped as $date => $items): ?>
                                <div class="history-date-group">
                                    <div class="history-date-header">
                                        <i class="fas fa-calendar-day"></i>
                                        <?= date('l, d F Y', strtotime($date)) ?>
                                        <?php if ($date === $today): ?>
                                            <span class="badge badge-green" style="margin-left:10px;">Today</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="table-wrap">
                                        <table class="dash-table" style="margin-bottom:0;">
                                            <thead>
                                                <tr>
                                                    <th>Drink</th>
                                                    <th>Opening</th>
                                                    <th>Added</th>
                                                    <th>Sold</th>
                                                    <th>Closing</th>
                                                    <th>Revenue</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($items as $item):
                                                    // Get drink price
                                                    $price_row = $conn->query("SELECT price FROM fanzone_menu WHERE id={$item['item_id']}")->fetch_assoc();
                                                    $price     = $price_row ? $price_row['price'] : 0;
                                                    $revenue   = $item['units_sold'] * $price;
                                                ?>
                                                    <tr>
                                                        <td><strong><?= htmlspecialchars($item['item_name']) ?></strong></td>
                                                        <td><?= $item['opening_stock'] ?></td>
                                                        <td style="color:var(--green);">+<?= $item['units_added'] ?></td>
                                                        <td>
                                                            <?php if ($item['units_sold'] > 0): ?>
                                                                <span class="badge badge-green"><?= $item['units_sold'] ?></span>
                                                            <?php else: ?>
                                                                <span style="color:var(--text-grey);">0</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php
                                                            $c     = $item['closing_stock'];
                                                            $color = $c <= 3 ? '#dc3545' : ($c <= 10 ? '#ffc107' : 'var(--green)');
                                                            ?>
                                                            <span style="font-weight:700; color:<?= $color ?>;"><?= $c ?></span>
                                                        </td>
                                                        <td>₦<?= number_format($revenue, 0) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align:center; padding:40px; color:var(--text-grey);">
                                <i class="fas fa-history" style="font-size:40px; margin-bottom:15px; display:block; opacity:0.3;"></i>
                                No stock history available yet.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </section>

        <?php include '../includes/footer.php'; ?>
    </div><!-- end dashboard-main -->
</div><!-- end dashboard-layout -->