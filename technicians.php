<?php
include "db.php";

$search = trim((string)($_GET['search'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));
$branch = trim((string)($_GET['branch'] ?? ''));
$validStatuses = ['Active', 'Leave', 'Inactive'];
if ($status !== '' && !in_array($status, $validStatuses, true)) {
    $status = '';
}

$sql = "SELECT t.*,
    COUNT(r.id) total_repairs,
    COALESCE(SUM(CASE WHEN r.status NOT IN ('Completed','Don''t Want','Agent') THEN 1 ELSE 0 END),0) active_repairs,
    COALESCE(SUM(CASE WHEN r.status='Completed' THEN 1 ELSE 0 END),0) completed_repairs,
    COALESCE(SUM(CASE WHEN r.status='Completed' THEN r.price ELSE 0 END),0) service_value
    FROM technicians t
    LEFT JOIN repairs r ON LOWER(TRIM(r.fixed_by))=LOWER(TRIM(t.technician_name))";
$conditions = [];
$types = '';
$params = [];
if ($search !== '') {
    $conditions[] = "(t.technician_name LIKE ? OR t.mobile_number LIKE ? OR t.email LIKE ? OR t.job_title LIKE ? OR t.skills LIKE ?)";
    $term = "%$search%";
    array_push($params, $term, $term, $term, $term, $term);
    $types .= 'sssss';
}
if ($status !== '') {
    $conditions[] = "t.technician_status=?";
    $params[] = $status;
    $types .= 's';
}
if ($branch !== '') {
    $conditions[] = "t.branch_location=?";
    $params[] = $branch;
    $types .= 's';
}
if ($conditions) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " GROUP BY t.id ORDER BY
    CASE t.technician_status WHEN 'Active' THEN 1 WHEN 'Leave' THEN 2 ELSE 3 END,
    active_repairs DESC, completed_repairs DESC, t.technician_name";
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$techniciansResult = $stmt->get_result();
$technicians = [];
while ($row = $techniciansResult->fetch_assoc()) {
    $technicians[] = $row;
}

$summary = $conn->query("SELECT
    COUNT(*) total_technicians,
    COALESCE(SUM(technician_status='Active'),0) active_technicians,
    COALESCE(SUM(technician_status='Leave'),0) leave_technicians,
    COALESCE(SUM(technician_status='Inactive'),0) inactive_technicians
    FROM technicians")->fetch_assoc();
$repairSummary = $conn->query("SELECT
    COALESCE(SUM(fixed_by IS NOT NULL AND fixed_by<>'' AND status NOT IN ('Completed','Don''t Want','Agent')),0) open_assignments,
    COALESCE(SUM(fixed_by IS NOT NULL AND fixed_by<>'' AND status='Completed'),0) completed_jobs,
    COALESCE(SUM(CASE WHEN fixed_by IS NOT NULL AND fixed_by<>'' AND status='Completed' THEN price ELSE 0 END),0) service_value
    FROM repairs")->fetch_assoc();
$branches = $conn->query("SELECT branch_name,location FROM branches WHERE status='Active' ORDER BY branch_name");

function technicianFilterUrl(string $newStatus): string {
    $params = $_GET;
    if ($newStatus === '') {
        unset($params['status']);
    } else {
        $params['status'] = $newStatus;
    }
    return 'technicians.php' . ($params ? '?' . http_build_query($params) : '');
}

function techInitials(string $name): string {
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= strtoupper(substr($word, 0, 1));
    }
    return $initials ?: 'T';
}

function techStatusLabel(string $status): string {
    return $status === 'Leave' ? 'On Leave' : $status;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Technicians - ANWAR AL BHARAIN PHONES</title>
  <link rel="stylesheet" href="modules.css">
  <link rel="stylesheet" href="technicians.css?v=<?php echo filemtime(__DIR__ . '/technicians.css'); ?>">
</head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" alt="Logo" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Technician Operations</span></div></div>
  <div class="nav-right"><a href="dashboard.php" class="back-btn">Dashboard</a><form method="POST" action="logout.php"><?php echo csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form></div>
</header>

<main class="main-content tech-main">
  <div class="page-header">
    <div><h2>Technicians</h2><p>Odoo-style staff workflow, workload and repair performance</p></div>
    <div class="header-actions"><a href="add_technician.php" class="btn btn-primary">+ New Technician</a></div>
  </div>

  <div class="stats-row tech-kpis">
    <div class="stat-box blue"><div class="label">Total Technicians</div><div class="value"><?php echo (int)$summary['total_technicians']; ?></div></div>
    <div class="stat-box green"><div class="label">Available Staff</div><div class="value"><?php echo (int)$summary['active_technicians']; ?></div></div>
    <div class="stat-box orange"><div class="label">Open Assignments</div><div class="value"><?php echo (int)$repairSummary['open_assignments']; ?></div></div>
    <div class="stat-box green"><div class="label">Completed Jobs</div><div class="value"><?php echo (int)$repairSummary['completed_jobs']; ?></div></div>
    <div class="stat-box blue"><div class="label">Completed Service Value</div><div class="value" style="font-size:1.3rem">BHD <?php echo number_format((float)$repairSummary['service_value'], 3); ?></div></div>
  </div>

  <section class="tech-control-panel">
    <div class="tech-toolbar">
      <form class="tech-search" method="GET">
        <input name="search" placeholder="Search technicians..." value="<?php echo e($search); ?>">
        <select name="branch"><option value="">All Branches</option><?php while ($branchRow = $branches->fetch_assoc()) { $value = $branchRow['location'] ?: $branchRow['branch_name']; ?><option value="<?php echo e($value); ?>" <?php if ($branch === $value) echo 'selected'; ?>><?php echo e($branchRow['branch_name']); ?></option><?php } ?></select>
        <?php if ($status !== '') { ?><input type="hidden" name="status" value="<?php echo e($status); ?>"><?php } ?>
        <button class="btn btn-secondary" type="submit">Search</button>
        <?php if ($search !== '' || $branch !== '') { ?><a href="technicians.php<?php echo $status !== '' ? '?status=' . rawurlencode($status) : ''; ?>" class="btn btn-secondary">Clear</a><?php } ?>
      </form>
      <div class="view-switcher" aria-label="View">
        <button class="view-button active" type="button" data-tech-view="kanban" title="Kanban view" aria-label="Kanban view">
          <svg viewBox="0 0 24 24" fill="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect></svg>
        </button>
        <button class="view-button" type="button" data-tech-view="list" title="List view" aria-label="List view">
          <svg viewBox="0 0 24 24" fill="currentColor"><rect x="3" y="4" width="18" height="3" rx="1"></rect><rect x="3" y="10.5" width="18" height="3" rx="1"></rect><rect x="3" y="17" width="18" height="3" rx="1"></rect></svg>
        </button>
      </div>
    </div>
    <nav class="stage-tabs" aria-label="Technician status">
      <a class="stage-tab <?php if ($status === '') echo 'active'; ?>" href="<?php echo e(technicianFilterUrl('')); ?>"><span>All Technicians</span><strong><?php echo (int)$summary['total_technicians']; ?></strong></a>
      <a class="stage-tab stage-active <?php if ($status === 'Active') echo 'active'; ?>" href="<?php echo e(technicianFilterUrl('Active')); ?>"><span>Active</span><strong><?php echo (int)$summary['active_technicians']; ?></strong></a>
      <a class="stage-tab stage-leave <?php if ($status === 'Leave') echo 'active'; ?>" href="<?php echo e(technicianFilterUrl('Leave')); ?>"><span>On Leave</span><strong><?php echo (int)$summary['leave_technicians']; ?></strong></a>
      <a class="stage-tab stage-inactive <?php if ($status === 'Inactive') echo 'active'; ?>" href="<?php echo e(technicianFilterUrl('Inactive')); ?>"><span>Inactive</span><strong><?php echo (int)$summary['inactive_technicians']; ?></strong></a>
    </nav>
  </section>

  <section class="tech-view" id="kanbanView">
    <div class="technician-kanban">
      <?php if ($technicians) { foreach ($technicians as $row) {
        $open = (int)$row['active_repairs'];
        $workloadClass = $open >= 8 ? 'overload' : ($open >= 4 ? 'busy' : '');
        $workloadPercent = min(100, $open * 12.5);
        $statusClass = strtolower($row['technician_status'] ?: 'inactive');
        $jobsUrl = 'repairs.php?' . http_build_query(['fixed_by' => $row['technician_name']]);
        ?>
        <article class="technician-card status-<?php echo e($statusClass); ?>">
          <div class="tech-card-top">
            <?php if ($row['technician_photo']) { ?><img class="tech-avatar" src="<?php echo e($row['technician_photo']); ?>" alt="<?php echo e($row['technician_name']); ?>"><?php } else { ?><div class="tech-avatar"><?php echo e(techInitials($row['technician_name'])); ?></div><?php } ?>
            <div class="tech-card-title">
              <h3><?php echo e($row['technician_name']); ?></h3>
              <p><?php echo e($row['job_title'] ?: 'Repair Technician'); ?></p>
              <span class="status-dot <?php echo e($statusClass); ?>"><?php echo e(techStatusLabel($row['technician_status'])); ?></span>
            </div>
          </div>
          <div class="tech-card-info">
            <div class="tech-info-item"><span>Branch</span><strong><?php echo e($row['branch_location'] ?: 'Not Assigned'); ?></strong></div>
            <div class="tech-info-item"><span>Mobile</span><strong><?php echo e($row['mobile_number'] ?: '—'); ?></strong></div>
            <div class="tech-info-item"><span>Skills</span><strong><?php echo e($row['skills'] ?: 'General repair'); ?></strong></div>
            <div class="tech-info-item"><span>Department</span><strong><?php echo e($row['department'] ?: 'Technician'); ?></strong></div>
          </div>
          <div class="workload-block">
            <div class="workload-label"><span>Current workload</span><strong><?php echo $open; ?> open</strong></div>
            <div class="workload-track"><span class="workload-fill <?php echo $workloadClass; ?>" style="width:<?php echo $workloadPercent; ?>%"></span></div>
          </div>
          <footer class="tech-card-footer">
            <a class="tech-smart-link" href="view_technician.php?id=<?php echo (int)$row['id']; ?>"><strong>Profile</strong>Open record</a>
            <a class="tech-smart-link" href="<?php echo e($jobsUrl); ?>"><strong><?php echo $open; ?></strong>Open jobs</a>
            <a class="tech-smart-link" href="edit_technician.php?id=<?php echo (int)$row['id']; ?>"><strong>Edit</strong>Details</a>
          </footer>
        </article>
      <?php }} else { ?><div class="empty-kanban">No technicians found for this filter.</div><?php } ?>
    </div>
  </section>

  <section class="tech-view" id="listView" hidden>
    <div class="table-card tech-list-card"><div class="table-wrap"><table>
      <thead><tr><th>Technician</th><th>Branch</th><th>Status</th><th>Skills</th><th>Open Repairs</th><th>Completed</th><th>Total Jobs</th><th>Service Value</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if ($technicians) { foreach ($technicians as $row) {
        $open = (int)$row['active_repairs'];
        $workloadClass = $open >= 8 ? 'overload' : ($open >= 4 ? 'busy' : '');
        $statusClass = strtolower($row['technician_status'] ?: 'inactive'); ?>
        <tr>
          <td><div class="tech-person"><?php if ($row['technician_photo']) { ?><img class="tech-avatar" src="<?php echo e($row['technician_photo']); ?>" alt=""><?php } else { ?><div class="tech-avatar"><?php echo e(techInitials($row['technician_name'])); ?></div><?php } ?><div><a class="tech-name" href="view_technician.php?id=<?php echo (int)$row['id']; ?>"><?php echo e($row['technician_name']); ?></a><div style="font-size:.7rem;color:rgba(255,255,255,.5)"><?php echo e($row['mobile_number']); ?></div></div></div></td>
          <td><?php echo e($row['branch_location'] ?: 'Not Assigned'); ?></td>
          <td><span class="status-dot <?php echo e($statusClass); ?>"><?php echo e(techStatusLabel($row['technician_status'])); ?></span></td>
          <td><?php echo e($row['skills'] ?: $row['job_title']); ?></td>
          <td><span class="workload-pill <?php echo $workloadClass; ?>"><?php echo $open; ?> open</span></td>
          <td><?php echo (int)$row['completed_repairs']; ?></td><td><?php echo (int)$row['total_repairs']; ?></td>
          <td class="metric-value">BHD <?php echo number_format((float)$row['service_value'], 3); ?></td>
          <td><a class="action-btn" href="view_technician.php?id=<?php echo (int)$row['id']; ?>">Open</a><a class="action-btn" href="edit_technician.php?id=<?php echo (int)$row['id']; ?>">Edit</a></td>
        </tr>
      <?php }} else { ?><tr><td colspan="9">No technicians found.</td></tr><?php } ?>
      </tbody>
    </table></div></div>
  </section>
</main>

<script>
  const techViewButtons = document.querySelectorAll("[data-tech-view]");
  const kanbanView = document.getElementById("kanbanView");
  const listView = document.getElementById("listView");
  const techViewKey = "anwarphones.technicians.view";

  function setTechView(view) {
    const list = view === "list";
    kanbanView.hidden = list;
    listView.hidden = !list;
    techViewButtons.forEach(function (button) {
      button.classList.toggle("active", button.dataset.techView === view);
    });
    localStorage.setItem(techViewKey, view);
  }

  techViewButtons.forEach(function (button) {
    button.addEventListener("click", function () { setTechView(button.dataset.techView); });
  });
  setTechView(localStorage.getItem(techViewKey) === "list" ? "list" : "kanban");
</script>
</body>
</html>
