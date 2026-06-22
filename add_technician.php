<?php
include "db.php";
$branches = $conn->query("SELECT branch_name,location FROM branches WHERE status='Active' ORDER BY branch_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>New Technician</title>
  <link rel="stylesheet" href="modules.css">
  <link rel="stylesheet" href="technicians.css?v=<?php echo filemtime(__DIR__ . '/technicians.css'); ?>">
</head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" alt="Logo" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>New Technician</span></div></div>
  <div class="nav-right"><a href="technicians.php" class="back-btn">Back to Technicians</a></div>
</header>
<main class="main-content">
  <div class="page-header"><div><h2>New Technician</h2><p>Create a technician record using the staff workflow</p></div></div>
  <section class="table-card tech-form-sheet">
    <div class="tech-form-header"><h3>Technician Profile</h3><p>Profile, branch, skills and employment information</p></div>
    <form class="tech-form" method="POST" action="save_technician.php" enctype="multipart/form-data">
      <?php echo csrf_field(); ?>
      <div class="form-photo-row"><div class="tech-avatar">NEW</div><div><strong>Profile Photo</strong><br><input type="file" name="technician_photo" accept="image/*"></div></div>

      <section class="form-section">
        <h3 class="form-section-title">Private Information</h3>
        <div class="form-grid">
          <div class="form-field"><label>Technician Name</label><input type="text" name="technician_name" required></div>
          <div class="form-field"><label>Mobile Number</label><input type="text" name="mobile_number" required></div>
          <div class="form-field"><label>Email</label><input type="email" name="email"></div>
          <div class="form-field"><label>Personal Details</label><input type="text" name="personal_details"></div>
        </div>
      </section>

      <section class="form-section">
        <h3 class="form-section-title">Work Information</h3>
        <div class="form-grid">
          <div class="form-field"><label>Company</label><input type="text" name="company" value="Anwar Al Bahrain Phones"></div>
          <div class="form-field"><label>Work Mobile</label><input type="text" name="work_mobile"></div>
          <div class="form-field"><label>Department</label><select name="department"><option>Technician</option><option>Sales</option><option>Stock</option><option>Admin</option></select></div>
          <div class="form-field"><label>Branch</label><select name="branch_location"><option value="">Select Branch</option><?php while ($branch = $branches->fetch_assoc()) { $value = $branch['location'] ?: $branch['branch_name']; ?><option value="<?php echo e($value); ?>"><?php echo e($branch['branch_name']); ?></option><?php } ?></select></div>
          <div class="form-field"><label>Job Position</label><input type="text" name="job_position"></div>
          <div class="form-field"><label>Job Title</label><input type="text" name="job_title" value="Repair Technician"></div>
          <div class="form-field"><label>Manager</label><input type="text" name="manager"></div>
          <div class="form-field"><label>Status</label><select name="technician_status"><option>Active</option><option value="Leave">On Leave</option><option>Inactive</option></select></div>
          <div class="form-field full"><label>Skills</label><input type="text" name="skills" placeholder="Example: iPhone, Samsung, microsoldering"></div>
          <div class="form-field full"><label>Work Address</label><input type="text" name="work_address"></div>
        </div>
      </section>

      <section class="form-section">
        <h3 class="form-section-title">Resume & Notes</h3>
        <div class="form-grid">
          <div class="form-field full"><label>Resume Details</label><textarea name="resume_details"></textarea></div>
          <div class="form-field full"><label>Internal Notes</label><textarea name="notes"></textarea></div>
        </div>
      </section>
      <div class="form-actions"><a href="technicians.php" class="btn btn-secondary">Discard</a><button class="btn btn-primary" type="submit" name="save">Save Technician</button></div>
    </form>
  </section>
</main>
</body>
</html>
