<?php
session_start();
if (!isset($_SESSION['pharm_id']) || $_SESSION['pharm_id'] === '') {
    header('Location: login.php');
    exit;
}
header('Location: dashboard.php');
exit;
