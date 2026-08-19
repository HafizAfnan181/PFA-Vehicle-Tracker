<?php
require 'config.php';
require 'includes/auth.php';
$pageTitle = 'Cars';
$activePage = 'cars';
require 'includes/header.php';
?>
<div class="container-fluid px-3 px-md-4">
  <?php $type = 'car'; require 'includes/vehicle_list.php'; ?>
</div>
<?php require 'includes/footer.php'; ?>
