<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['cust_id'])) {
    header('Location: customer_login.php');
    exit;
}

$customerId = $_SESSION['cust_id'];
$orderNo = isset($_GET['pdf']) ? trim((string) $_GET['pdf']) : '';

if ($orderNo === '') {
    http_response_code(400);
    echo '<h2>Missing invoice number.</h2>';
    exit;
}

$safeCustomerId = mysqli_real_escape_string($conn, $customerId);
$safeOrderNo = mysqli_real_escape_string($conn, $orderNo);

$hasUpdatedAt = false;
$updatedAtCheck = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE 'updated_at'");
if ($updatedAtCheck && mysqli_num_rows($updatedAtCheck) > 0) {
    $hasUpdatedAt = true;
}

$allowedStatuses = [
    'pending' => 'Pending',
    'confirmed' => 'Confirmed',
    'processing' => 'Processing',
    'out_for_delivery' => 'Out for Delivery',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
];

function status_label($status, $allowedStatuses) {
    return $allowedStatuses[$status] ?? ucfirst(str_replace('_', ' ', (string)$status));
}

function money_format_clean($value)
{
    return number_format((float) $value, 2);
}

$orderHeaderSql = "
    SELECT customer_name, address, date, total, pid, status" .
    ($hasUpdatedAt ? ", updated_at" : "") . "
    FROM orders
    WHERE cust_id='$safeCustomerId' AND order_no='$safeOrderNo'
    ORDER BY id ASC
    LIMIT 1
";
$orderHeaderResult = mysqli_query($conn, $orderHeaderSql);

if (!$orderHeaderResult || mysqli_num_rows($orderHeaderResult) === 0) {
    http_response_code(404);
    echo '<h2>Invoice not found.</h2>';
    exit;
}

$header = mysqli_fetch_assoc($orderHeaderResult);
$items = [];
$itemSql = "
    SELECT item_name, qty, price, total_price, status
    FROM orders
    WHERE cust_id='$safeCustomerId' AND order_no='$safeOrderNo'
    ORDER BY id ASC
";
$itemResult = mysqli_query($conn, $itemSql);
if ($itemResult) {
    while ($row = mysqli_fetch_assoc($itemResult)) {
        $items[] = $row;
    }
}

$subtotal = 0.0;
foreach ($items as $item) {
    $subtotal += (float) $item['total_price'];
}
$total = isset($header['total']) ? (float) $header['total'] : $subtotal;
if ($total <= 0) {
    $total = $subtotal;
}

$currentStatus = $header['status'] ?? 'pending';
$currentStatusLabel = status_label($currentStatus, $allowedStatuses);

$possibleFpdfPaths = [
    __DIR__ . '/../lib/fpdf/fpdf.php',
    __DIR__ . '/../fpdf/fpdf182/fpdf.php',
    __DIR__ . '/fpdf/fpdf182/fpdf.php',
];

$fpdfPath = null;
foreach ($possibleFpdfPaths as $path) {
    if (file_exists($path)) {
        $fpdfPath = $path;
        break;
    }
}

if ($fpdfPath !== null) {
    require_once $fpdfPath;

    $pdf = new FPDF('P', 'mm', 'A4');
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(true, 15);

    $pdf->SetFont('Arial', 'B', 22);
    $pdf->Cell(0, 12, 'Smart Pharmacy Invoice', 0, 1, 'L');

    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 7, 'Order No: ' . $orderNo, 0, 1, 'L');
    $pdf->Cell(0, 7, 'Date: ' . $header['date'], 0, 1, 'L');
    $pdf->Cell(0, 7, 'Status: ' . $currentStatusLabel, 0, 1, 'L');
    if ($hasUpdatedAt && !empty($header['updated_at'])) {
        $pdf->Cell(0, 7, 'Last Update: ' . $header['updated_at'], 0, 1, 'L');
    }
    $pdf->Ln(4);

    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 8, 'Bill To', 0, 1, 'L');
    $pdf->SetFont('Arial', '', 11);
    $pdf->Cell(0, 7, $header['customer_name'], 0, 1, 'L');
    $pdf->MultiCell(0, 7, $header['address']);
    $pdf->Cell(0, 7, 'Customer ID: ' . $customerId, 0, 1, 'L');
    $pdf->Cell(0, 7, 'Pharmacy ID: ' . $header['pid'], 0, 1, 'L');
    $pdf->Ln(4);

    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(12, 9, '#', 1, 0, 'C');
    $pdf->Cell(78, 9, 'Description', 1, 0, 'C');
    $pdf->Cell(18, 9, 'Qty', 1, 0, 'C');
    $pdf->Cell(28, 9, 'Unit Price', 1, 0, 'C');
    $pdf->Cell(34, 9, 'Line Total', 1, 0, 'C');
    $pdf->Cell(20, 9, 'Status', 1, 1, 'C');

    $pdf->SetFont('Arial', '', 10);
    $index = 1;
    foreach ($items as $item) {
        $itemStatus = status_label($item['status'] ?? $currentStatus, $allowedStatuses);
        $pdf->Cell(12, 9, $index, 1, 0, 'C');
        $pdf->Cell(78, 9, substr($item['item_name'], 0, 36), 1, 0, 'L');
        $pdf->Cell(18, 9, $item['qty'], 1, 0, 'C');
        $pdf->Cell(28, 9, money_format_clean($item['price']), 1, 0, 'R');
        $pdf->Cell(34, 9, money_format_clean($item['total_price']), 1, 0, 'R');
        $pdf->Cell(20, 9, substr($itemStatus, 0, 16), 1, 1, 'C');
        $index++;
    }

    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(140, 9, 'Grand Total', 1, 0, 'R');
    $pdf->Cell(50, 9, money_format_clean($total), 1, 1, 'R');

    $pdf->Output('I', 'invoice_' . $orderNo . '.pdf');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #<?php echo htmlspecialchars($orderNo); ?></title>
    <style>
        :root {
            --primary: #1d4ed8;
            --dark: #0f172a;
            --muted: #64748b;
            --bg: #f8fafc;
            --card: #ffffff;
            --border: #e2e8f0;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: var(--bg);
            color: var(--dark);
        }
        .wrap {
            max-width: 980px;
            margin: 32px auto;
            padding: 0 16px;
        }
        .invoice {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.08);
        }
        .head {
            padding: 28px 30px;
            background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 70%, #38bdf8 100%);
            color: #fff;
        }
        .brand {
            font-size: 28px;
            font-weight: 800;
            margin: 0 0 10px;
        }
        .sub {
            color: rgba(255,255,255,0.88);
            margin: 0;
        }
        .body {
            padding: 30px;
        }
        .meta {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 26px;
        }
        .meta-card {
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 18px;
            background: #fff;
        }
        .meta-title {
            font-size: 13px;
            color: var(--muted);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: .04em;
            font-weight: 700;
        }
        .meta-value {
            font-size: 16px;
            font-weight: 700;
            line-height: 1.6;
        }
        .status-chip {
            display: inline-flex;
            align-items: center;
            padding: 8px 14px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 13px;
        }
        .status-pending { background:#eef2ff; color:#475569; }
        .status-confirmed { background:#dbeafe; color:#1d4ed8; }
        .status-processing { background:#dbeafe; color:#1e40af; }
        .status-delivery { background:#fef3c7; color:#b45309; }
        .status-delivered { background:#dcfce7; color:#15803d; }
        .status-cancelled { background:#fee2e2; color:#dc2626; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            padding: 14px 12px;
            border-bottom: 1px solid var(--border);
            text-align: left;
        }
        th {
            font-size: 13px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        td.num, th.num {
            text-align: right;
        }
        .total-box {
            margin-top: 24px;
            margin-left: auto;
            max-width: 320px;
            border: 1px solid var(--border);
            border-radius: 16px;
            overflow: hidden;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 14px 18px;
            background: #fff;
            border-bottom: 1px solid var(--border);
        }
        .total-row:last-child {
            border-bottom: none;
            background: #eff6ff;
            font-weight: 800;
            color: var(--primary);
        }
        .actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 24px;
        }
        .btn {
            display: inline-block;
            padding: 12px 18px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 700;
            border: 1px solid var(--border);
            color: var(--dark);
            background: #fff;
        }
        .btn-primary {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }
        .note {
            margin-top: 12px;
            color: var(--muted);
            font-size: 14px;
        }
        @media print {
            .actions, .note { display: none; }
            body { background: #fff; }
            .wrap { margin: 0; max-width: none; padding: 0; }
            .invoice { box-shadow: none; border: none; border-radius: 0; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="invoice">
        <div class="head">
            <h1 class="brand">Smart Pharmacy</h1>
            <p class="sub">Invoice preview is shown in-browser because the PDF library is not installed yet.</p>
        </div>
        <div class="body">
            <div class="meta">
                <div class="meta-card">
                    <div class="meta-title">Invoice</div>
                    <div class="meta-value">#<?php echo htmlspecialchars($orderNo); ?></div>
                </div>
                <div class="meta-card">
                    <div class="meta-title">Date</div>
                    <div class="meta-value"><?php echo htmlspecialchars($header['date']); ?></div>
                </div>
                <div class="meta-card">
                    <div class="meta-title">Status</div>
                    <div class="meta-value">
                        <span class="status-chip <?php
                            echo $currentStatus === 'confirmed' ? 'status-confirmed' :
                                ($currentStatus === 'processing' ? 'status-processing' :
                                ($currentStatus === 'out_for_delivery' ? 'status-delivery' :
                                ($currentStatus === 'delivered' ? 'status-delivered' :
                                ($currentStatus === 'cancelled' ? 'status-cancelled' : 'status-pending'))));
                        ?>">
                            <?php echo htmlspecialchars($currentStatusLabel); ?>
                        </span>
                        <?php if ($hasUpdatedAt && !empty($header['updated_at'])): ?>
                            <div style="margin-top:10px;font-size:14px;color:#64748b;">
                                Last update: <?php echo htmlspecialchars($header['updated_at']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="meta-card">
                    <div class="meta-title">Customer</div>
                    <div class="meta-value"><?php echo htmlspecialchars($header['customer_name']); ?><br><?php echo nl2br(htmlspecialchars($header['address'])); ?></div>
                </div>
                <div class="meta-card">
                    <div class="meta-title">Reference</div>
                    <div class="meta-value">Customer ID: <?php echo htmlspecialchars($customerId); ?><br>Pharmacy ID: <?php echo htmlspecialchars($header['pid']); ?></div>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item</th>
                        <th class="num">Qty</th>
                        <th class="num">Unit Price</th>
                        <th class="num">Line Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $index => $item): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td class="num"><?php echo (int) $item['qty']; ?></td>
                        <td class="num">EGP <?php echo money_format_clean($item['price']); ?></td>
                        <td class="num">EGP <?php echo money_format_clean($item['total_price']); ?></td>
                        <td><?php echo htmlspecialchars(status_label($item['status'] ?? $currentStatus, $allowedStatuses)); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <div class="total-box">
                <div class="total-row"><span>Items Total</span><span>EGP <?php echo money_format_clean($subtotal); ?></span></div>
                <div class="total-row"><span>Grand Total</span><span>EGP <?php echo money_format_clean($total); ?></span></div>
            </div>

            <div class="actions">
                <a class="btn btn-primary" href="#" onclick="window.print(); return false;">Print Invoice</a>
                <a class="btn" href="order_history.php">Back to Orders</a>
            </div>
            <p class="note">To export real PDF files later, install FPDF in <strong>lib/fpdf</strong>. Until then this printable invoice page avoids the fatal error and keeps the order flow working.</p>
        </div>
    </div>
</div>
</body>
</html>