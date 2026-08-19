<?php
require 'config.php';
require 'includes/auth.php';
$pageTitle = 'Bikes';
$activePage = 'bikes';
require 'includes/header.php';
?>
<div class="container-fluid px-3 px-md-4">
  <?php $type = 'bike'; require 'includes/vehicle_list.php'; ?>
</div>
<?php require 'includes/footer.php'; ?>
