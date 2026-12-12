<?php
session_start();
require_once __DIR__ . '/../db_connect.php';

if (!isset($_SESSION['pharm_id'])) {
    header('Location: login.php');
    exit;
}

$sessionPharmacy = trim((string)$_SESSION['pharm_id']);
$pharmacyId = '';
$pharmacyName = 'Smart Pharmacy';

$stmt = mysqli_prepare(
    $conn,
    "SELECT p_id, p_name, p_email, p_username
     FROM pharmacy
     WHERE p_id = ? OR p_email = ? OR p_username = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'sss', $sessionPharmacy, $sessionPharmacy, $sessionPharmacy);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if ($res && mysqli_num_rows($res) > 0) {
    $row = mysqli_fetch_assoc($res);
    $pharmacyId = (string)($row['p_id'] ?? '');
    $pharmacyName = (string)($row['p_name'] ?? $pharmacyName);
}

$filename = 'sales_report_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $pharmacyId ?: 'pharmacy') . '_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ['Pharmacy', $pharmacyName]);
fputcsv($output, ['Generated At', date('Y-m-d H:i:s')]);
fputcsv($output, []);
fputcsv($output, ['Order No', 'Customer Email', 'Customer Name', 'Address', 'Date', 'Item Name', 'Qty', 'Unit Price', 'Line Total', 'Pharmacy ID']);

if ($pharmacyId !== '') {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT order_no, cust_id, customer_name, address, date, item_name, qty, price, total_price, pid
         FROM orders
         WHERE pid = ?
         ORDER BY id DESC"
    );
    mysqli_stmt_bind_param($stmt, 's', $pharmacyId);
    mysqli_stmt_execute($stmt);
    $rows = mysqli_stmt_get_result($stmt);

    if ($rows) {
        while ($row = mysqli_fetch_assoc($rows)) {
            fputcsv($output, [
                $row['order_no'] ?? '',
                $row['cust_id'] ?? '',
                $row['customer_name'] ?? '',
                $row['address'] ?? '',
                $row['date'] ?? '',
                $row['item_name'] ?? '',
                $row['qty'] ?? '',
                $row['price'] ?? '',
                $row['total_price'] ?? '',
                $row['pid'] ?? '',
            ]);
        }
    }
}

fclose($output);
exit;
?>