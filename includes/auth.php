<?php
/**
 * Include this at the top of every protected page (after config.php)
 */
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
