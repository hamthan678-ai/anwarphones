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
$branches = $conn->query("SELECT branch_name,location FROM branches WHERE status='Active' ORDER BY branch_name");

function editInitials(string $name): string {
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
  <title>Edit Technician</title>
  <link rel="stylesheet" href="modules.css">
  <link rel="stylesheet" href="technicians.css?v=<?php echo filemtime(__DIR__ . '/technicians.css'); ?>">
</head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" alt="Logo" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Edit Technician</span></div></div>
  <div class="nav-right"><a href="view_technician.php?id=<?php echo $id; ?>" class="back-btn">Back to Profile</a></div>
</header>
<main class="main-content">
  <div class="page-header"><div><h2>Edit Technician</h2><p>Update <?php echo e($tech['technician_name']); ?> profile and work information</p></div></div>
  <section class="table-card tech-form-sheet">
    <div class="tech-form-header"><h3>Technician Profile</h3><p>Changes will update future repair assignment lists</p></div>
    <form class="tech-form" method="POST" action="update_technician.php" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="id" value="<?php echo $id; ?>">
      <input type="hidden" name="old_photo" value="<?php echo e($tech['technician_photo']); ?>">
      <div class="form-photo-row">
        <?php if ($tech['technician_photo']) { ?><img class="tech-avatar" src="<?php echo e($tech['technician_photo']); ?>" alt=""><?php } else { ?><div class="tech-avatar"><?php echo e(editInitials($tech['technician_name'])); ?></div><?php } ?>
        <div><strong>Profile Photo</strong><br><input type="file" name="technician_photo" accept="image/*"></div>
      </div>

      <section class="form-section">
        <h3 class="form-section-title">Private Information</h3>
        <div class="form-grid">
          <div class="form-field"><label>Technician Name</label><input type="text" name="technician_name" value="<?php echo e($tech['technician_name']); ?>" required></div>
          <div class="form-field"><label>Mobile Number</label><input type="text" name="mobile_number" value="<?php echo e($tech['mobile_number']); ?>" required></div>
          <div class="form-field"><label>Email</label><input type="email" name="email" value="<?php echo e($tech['email']); ?>"></div>
          <div class="form-field"><label>Personal Details</label><input type="text" name="personal_details" value="<?php echo e($tech['personal_details']); ?>"></div>
        </div>
      </section>

      <section class="form-section">
        <h3 class="form-section-title">Work Information</h3>
        <div class="form-grid">
          <div class="form-field"><label>Company</label><input type="text" name="company" value="<?php echo e($tech['company']); ?>"></div>
          <div class="form-field"><label>Work Mobile</label><input type="text" name="work_mobile" value="<?php echo e($tech['work_mobile']); ?>"></div>
          <div class="form-field"><label>Department</label><select name="department"><?php foreach (['Technician','Sales','Stock','Admin'] as $item) { ?><option <?php if ($tech['department'] === $item) echo 'selected'; ?>><?php echo e($item); ?></option><?php } ?></select></div>
          <div class="form-field"><label>Branch</label><select name="branch_location"><option value="">Select Branch</option><?php while ($branch = $branches->fetch_assoc()) { $value = $branch['location'] ?: $branch['branch_name']; ?><option value="<?php echo e($value); ?>" <?php if ($tech['branch_location'] === $value) echo 'selected'; ?>><?php echo e($branch['branch_name']); ?></option><?php } ?></select></div>
          <div class="form-field"><label>Job Position</label><input type="text" name="job_position" value="<?php echo e($tech['job_position']); ?>"></div>
          <div class="form-field"><label>Job Title</label><input type="text" name="job_title" value="<?php echo e($tech['job_title']); ?>"></div>
          <div class="form-field"><label>Manager</label><input type="text" name="manager" value="<?php echo e($tech['manager']); ?>"></div>
          <div class="form-field"><label>Status</label><select name="technician_status"><?php foreach (['Active' => 'Active','Leave' => 'On Leave','Inactive' => 'Inactive'] as $value => $label) { ?><option value="<?php echo e($value); ?>" <?php if ($tech['technician_status'] === $value) echo 'selected'; ?>><?php echo e($label); ?></option><?php } ?></select></div>
          <div class="form-field full"><label>Skills</label><input type="text" name="skills" value="<?php echo e($tech['skills']); ?>"></div>
          <div class="form-field full"><label>Work Address</label><input type="text" name="work_address" value="<?php echo e($tech['work_address']); ?>"></div>
        </div>
      </section>

      <section class="form-section">
        <h3 class="form-section-title">Resume & Notes</h3>
        <div class="form-grid">
          <div class="form-field full"><label>Resume Details</label><textarea name="resume_details"><?php echo e($tech['resume_details']); ?></textarea></div>
          <div class="form-field full"><label>Internal Notes</label><textarea name="notes"><?php echo e($tech['notes']); ?></textarea></div>
        </div>
      </section>
      <div class="form-actions"><a href="view_technician.php?id=<?php echo $id; ?>" class="btn btn-secondary">Discard</a><button class="btn btn-primary" type="submit" name="update">Save Changes</button></div>
    </form>
  </section>
</main>
</body>
</html>
