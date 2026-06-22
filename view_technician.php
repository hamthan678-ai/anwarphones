<?php
include "db.php";

$id = positive_id($_GET['id'] ?? null);
$stmt = $conn->prepare("SELECT * FROM technicians WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$tech = $stmt->get_result()->fetch_assoc();
if (!$tech) {
    http_response_code(404);
    exit('Technician not found.');
}

$name = $tech['technician_name'];
$metricStmt = $conn->prepare("SELECT
    COUNT(*) total_jobs,
    COALESCE(SUM(status NOT IN ('Completed','Don''t Want','Agent')),0) open_jobs,
    COALESCE(SUM(status='Completed'),0) completed_jobs,
    COALESCE(SUM(CASE WHEN status='Completed' THEN price ELSE 0 END),0) service_value
    FROM repairs WHERE LOWER(TRIM(fixed_by))=LOWER(TRIM(?))");
$metricStmt->bind_param("s", $name);
$metricStmt->execute();
$metrics = $metricStmt->get_result()->fetch_assoc();

$repairStmt = $conn->prepare("SELECT id,repair_bill,customer_name,brand,model,branch_location,status,price,repair_date
    FROM repairs WHERE LOWER(TRIM(fixed_by))=LOWER(TRIM(?))
    ORDER BY CASE WHEN status='Completed' THEN 1 ELSE 0 END, repair_date DESC, id DESC");
$repairStmt->bind_param("s", $name);
$repairStmt->execute();
$repairs = $repairStmt->get_result();

function profileInitials(string $name): string {
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= strtoupper(substr($word, 0, 1));
    }
    return $initials ?: 'T';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?php echo e($tech['technician_name']); ?> - Technician</title>
  <link rel="stylesheet" href="modules.css">
  <link rel="stylesheet" href="technicians.css?v=<?php echo filemtime(__DIR__ . '/technicians.css'); ?>">
</head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" alt="Logo" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Technician Record</span></div></div>
  <div class="nav-right"><a href="technicians.php" class="back-btn">Back to Technicians</a></div>
</header>

<main class="main-content tech-main">
  <div class="page-header">
    <div><h2>Technician / <?php echo e($tech['technician_name']); ?></h2><p>Profile, stage, workload and assigned repair history</p></div>
  </div>

  <section class="table-card tech-profile-sheet">
    <div class="profile-command">
      <div class="profile-command-actions">
        <a href="edit_technician.php?id=<?php echo $id; ?>" class="btn btn-primary">Edit</a>
        <a href="technicians.php" class="btn btn-secondary">Discard</a>
      </div>
      <div class="status-flow" aria-label="Technician workflow stage">
        <?php foreach (['Active' => 'Active', 'Leave' => 'On Leave', 'Inactive' => 'Inactive'] as $stageValue => $stageLabel) { ?>
        <form method="POST" action="update_technician_status.php">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="id" value="<?php echo $id; ?>">
          <input type="hidden" name="technician_status" value="<?php echo e($stageValue); ?>">
          <button class="stage-button <?php if ($tech['technician_status'] === $stageValue) echo 'active'; ?>" type="submit"><?php echo e($stageLabel); ?></button>
        </form>
        <?php } ?>
      </div>
    </div>

    <div class="profile-body">
      <div class="profile-identity">
        <?php if ($tech['technician_photo']) { ?><img class="profile-photo" src="<?php echo e($tech['technician_photo']); ?>" alt="<?php echo e($tech['technician_name']); ?>"><?php } else { ?><div class="profile-photo"><?php echo e(profileInitials($tech['technician_name'])); ?></div><?php } ?>
        <div class="profile-title">
          <h1><?php echo e($tech['technician_name']); ?></h1>
          <p><?php echo e($tech['job_title'] ?: 'Repair Technician'); ?></p>
          <div class="profile-contact">
            <div><span>Mobile</span><strong><?php echo e($tech['mobile_number'] ?: '—'); ?></strong></div>
            <div><span>Email</span><strong><?php echo e($tech['email'] ?: '—'); ?></strong></div>
            <div><span>Branch</span><strong><?php echo e($tech['branch_location'] ?: 'Not Assigned'); ?></strong></div>
            <div><span>Department</span><strong><?php echo e($tech['department'] ?: 'Technician'); ?></strong></div>
          </div>
        </div>
      </div>

      <div class="profile-smart-buttons">
        <a class="profile-smart-button" href="repairs.php?<?php echo e(http_build_query(['fixed_by' => $tech['technician_name']])); ?>"><strong><?php echo (int)$metrics['total_jobs']; ?></strong>Repairs</a>
        <a class="profile-smart-button" href="repairs.php?<?php echo e(http_build_query(['fixed_by' => $tech['technician_name'], 'status' => 'In Progress'])); ?>"><strong><?php echo (int)$metrics['open_jobs']; ?></strong>Open Jobs</a>
        <a class="profile-smart-button" href="repairs.php?<?php echo e(http_build_query(['fixed_by' => $tech['technician_name'], 'status' => 'Completed'])); ?>"><strong><?php echo (int)$metrics['completed_jobs']; ?></strong>Completed</a>
        <span class="profile-smart-button"><strong>BHD <?php echo number_format((float)$metrics['service_value'], 3); ?></strong>Service Value</span>
      </div>
    </div>

    <div class="profile-tabs"><span class="profile-tab active">Work Information</span></div>
    <div class="profile-details">
      <?php
      $details = [
          'Company' => $tech['company'], 'Work Mobile' => $tech['work_mobile'], 'Manager' => $tech['manager'],
          'Branch Location' => $tech['branch_location'], 'Job Position' => $tech['job_position'], 'Skills' => $tech['skills'],
          'Work Address' => $tech['work_address'], 'Resume Details' => $tech['resume_details'],
          'Personal Details' => $tech['personal_details'], 'Internal Notes' => $tech['notes']
      ];
      foreach ($details as $label => $value) { ?>
        <div class="profile-detail"><span><?php echo e($label); ?></span><strong><?php echo e($value ?: '—'); ?></strong></div>
      <?php } ?>
    </div>
  </section>

  <div class="page-header" style="margin-top:28px;margin-bottom:14px"><div><h2 style="font-size:1.2rem">Assigned Repair History</h2><p>Open work appears first; click the repair bill to open it</p></div></div>
  <div class="table-card"><div class="table-wrap"><table>
    <thead><tr><th>Repair Bill</th><th>Customer</th><th>Device</th><th>Branch</th><th>Status</th><th>Price</th><th>Date</th></tr></thead>
    <tbody><?php if ($repairs->num_rows) { while ($repair = $repairs->fetch_assoc()) { ?><tr class="<?php echo $repair['status'] === 'Completed' ? '' : 'open-row'; ?>">
      <td><a class="repair-link" href="view_repair_new.php?id=<?php echo (int)$repair['id']; ?>"><?php echo e($repair['repair_bill']); ?></a></td>
      <td><?php echo e($repair['customer_name']); ?></td><td><?php echo e(trim($repair['brand'] . ' ' . $repair['model'])); ?></td>
      <td><?php echo e($repair['branch_location']); ?></td><td><span class="badge badge-progress"><?php echo e($repair['status']); ?></span></td>
      <td>BHD <?php echo number_format((float)$repair['price'], 3); ?></td><td><?php echo e($repair['repair_date']); ?></td>
    </tr><?php }} else { ?><tr><td colspan="7">No repairs assigned to this technician.</td></tr><?php } ?></tbody>
  </table></div></div>
</main>
</body>
</html>
