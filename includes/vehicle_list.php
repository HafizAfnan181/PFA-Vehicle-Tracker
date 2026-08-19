<?php
// Expects $type = 'car' or 'bike' to be set before including this file.
$stmt = $conn->prepare("SELECT * FROM vehicles WHERE vehicle_type = ? ORDER BY created_at DESC");
$stmt->bind_param('s', $type);
$stmt->execute();
$vehicles = $stmt->get_result();
$total = $vehicles->num_rows;
?>
<div class="page-header">
  <h3 class="page-title mb-0">
    <i class="fa-solid <?php echo $type === 'car' ? 'fa-car' : 'fa-motorcycle'; ?> me-2"></i>
    <?php echo $type === 'car' ? 'Cars' : 'Bikes'; ?> <span class="badge bg-success ms-1"><?php echo $total; ?></span>
  </h3>
  <a href="vehicle_form.php?type=<?php echo $type; ?>" class="btn btn-success btn-sm">
    <i class="fa-solid fa-plus me-1"></i>Add <?php echo $type === 'car' ? 'Car' : 'Bike'; ?>
  </a>
</div>

<?php if ($total === 0): ?>
  <div class="section-card text-center py-5">
    <i class="fa-solid <?php echo $type === 'car' ? 'fa-car' : 'fa-motorcycle'; ?> fa-3x text-success mb-3"></i>
    <p class="text-muted mb-3">No <?php echo $type === 'car' ? 'cars' : 'bikes'; ?> added yet.</p>
    <a href="vehicle_form.php?type=<?php echo $type; ?>" class="btn btn-success"><i class="fa-solid fa-plus me-1"></i>Add <?php echo $type === 'car' ? 'Car' : 'Bike'; ?></a>
  </div>
<?php else: ?>
  <div class="row g-3">
    <?php while ($v = $vehicles->fetch_assoc()): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <a href="vehicle_detail.php?id=<?php echo $v['id']; ?>" class="text-decoration-none">
          <div class="vehicle-card">
            <div class="vehicle-card-top">
              <div class="vehicle-icon"><i class="fa-solid <?php echo $type === 'car' ? 'fa-car' : 'fa-motorcycle'; ?>"></i></div>
              <div class="overflow-hidden">
                <div class="vehicle-number text-truncate"><?php echo htmlspecialchars($v['vehicle_number']); ?></div>
                <div class="small text-muted text-truncate"><?php echo htmlspecialchars($v['brand'] ?: ''); ?> <?php echo htmlspecialchars($v['model'] ?: ''); ?></div>
              </div>
            </div>
            <div class="vehicle-body">
              <div><i class="fa-solid fa-bolt text-success me-1"></i><?php echo htmlspecialchars($v['power'] ?: 'N/A'); ?></div>
              <div><i class="fa-solid fa-calendar text-success me-1"></i><?php echo htmlspecialchars($v['year_of_manufacture'] ?: 'N/A'); ?></div>
              <span class="badge badge-transmission <?php echo $v['transmission'] === 'auto' ? 'bg-info' : 'bg-secondary'; ?> text-uppercase">
                <?php echo htmlspecialchars($v['transmission']); ?>
              </span>
            </div>
          </div>
        </a>
      </div>
    <?php endwhile; ?>
  </div>
<?php endif; ?>
