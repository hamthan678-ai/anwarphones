<?php
include "db.php";

$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';

$where = [];

if ($search !== '') {
    $safeSearch = $conn->real_escape_string($search);
    $where[] = "(branch_code LIKE '%$safeSearch%' OR branch_name LIKE '%$safeSearch%' OR phone LIKE '%$safeSearch%' OR manager_name LIKE '%$safeSearch%' OR location LIKE '%$safeSearch%')";
}

if ($status !== '') {
    $safeStatus = $conn->real_escape_string($status);
    $where[] = "status = '$safeStatus'";
}

$whereSql = count($where) ? "WHERE " . implode(" AND ", $where) : "";

$branches = $conn->query("SELECT * FROM branches $whereSql ORDER BY id DESC");
$totalBranches = $conn->query("SELECT COUNT(*) AS total FROM branches")->fetch_assoc()['total'];
$activeBranches = $conn->query("SELECT COUNT(*) AS total FROM branches WHERE status='Active'")->fetch_assoc()['total'];
$inactiveBranches = $conn->query("SELECT COUNT(*) AS total FROM branches WHERE status='Inactive'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Branches - ANWAR AL BHARAIN PHONES</title>
  <link rel="stylesheet" href="modules.css" />
  <style>
    .branches-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 22px;
      margin-top: 22px;
    }

    .branch-card {
      min-height: 230px;
      padding: 24px 18px;
      border-radius: 18px;
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.18);
      backdrop-filter: blur(14px);
      color: white;
      text-align: center;
      text-decoration: none;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      transition: 0.2s;
    }

    .branch-card:hover {
      transform: translateY(-4px);
      background: rgba(255, 255, 255, 0.16);
    }

    .branch-image {
      width: 86px;
      height: 86px;
      border-radius: 22px;
      object-fit: cover;
      background: rgba(255, 255, 255, 0.18);
      margin-bottom: 16px;
    }

    .branch-placeholder {
      width: 86px;
      height: 86px;
      border-radius: 22px;
      background: linear-gradient(135deg, #2563eb, #14b8a6);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 2rem;
      font-weight: 800;
      margin-bottom: 16px;
    }

    .branch-card h3 {
      font-size: 1.1rem;
      margin-bottom: 8px;
    }

    .branch-card p {
      color: rgba(255, 255, 255, 0.72);
      font-size: 0.86rem;
      margin-bottom: 12px;
    }

    .branch-actions {
      display: flex;
      gap: 8px;
      justify-content: center;
      flex-wrap: wrap;
      margin-top: 8px;
    }
  </style>
</head>
<body>
  <div class="overlay"></div>

  <header class="navbar">
    <div class="nav-left">
      <img src="anwartech log.png" alt="Logo" class="nav-logo" />
      <div class="nav-brand">
        <h1>ANWAR AL BHARAIN PHONES</h1>
        <span>Branches Module</span>
      </div>
    </div>
    <div class="nav-right">
      <a href="dashboard.php" class="back-btn">Dashboard</a>
      <form method="POST" action="logout.php"><?php echo csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form>
    </div>
  </header>

  <main class="main-content">
    <div class="page-header">
      <div>
        <h2>Branches</h2>
        <p>Manage shop branches and locations</p>
      </div>
      <div class="header-actions">
        <a href="add_branch.php" class="btn btn-primary">+ New Branch</a>
      </div>
    </div>

    <div class="stats-row">
      <div class="stat-box blue"><div class="label">Total Branches</div><div class="value"><?php echo $totalBranches; ?></div></div>
      <div class="stat-box green"><div class="label">Active</div><div class="value"><?php echo $activeBranches; ?></div></div>
      <div class="stat-box red"><div class="label">Inactive</div><div class="value"><?php echo $inactiveBranches; ?></div></div>
    </div>

    <form class="filters-bar" method="GET">
      <input type="text" name="search" placeholder="Search branch name, code, manager, location..." value="<?php echo htmlspecialchars($search); ?>">
      <select name="status">
        <option value="">All Status</option>
        <option value="Active" <?php if ($status === "Active") echo "selected"; ?>>Active</option>
        <option value="Inactive" <?php if ($status === "Inactive") echo "selected"; ?>>Inactive</option>
      </select>
      <button class="btn btn-secondary" type="submit">Filter</button>
    </form>

    <div class="branches-grid">
      <?php if ($branches && $branches->num_rows > 0) { ?>
        <?php while ($row = $branches->fetch_assoc()) { ?>
          <div class="branch-card">
            <?php if (!empty($row['branch_photo'])) { ?>
              <img class="branch-image" src="<?php echo htmlspecialchars($row['branch_photo']); ?>" alt="Branch">
            <?php } else { ?>
              <div class="branch-placeholder"><?php echo strtoupper(substr($row['branch_name'], 0, 1)); ?></div>
            <?php } ?>
            <h3><?php echo htmlspecialchars($row['branch_name']); ?></h3>
            <p><?php echo htmlspecialchars($row['location']); ?></p>
            <span class="badge <?php echo $row['status'] === 'Active' ? 'badge-ok' : 'badge-low'; ?>">
              <?php echo htmlspecialchars($row['status']); ?>
            </span>
            <div class="branch-actions">
              <a class="action-btn" href="view_branch.php?id=<?php echo $row['id']; ?>">View</a>
              <a class="action-btn" href="edit_branch.php?id=<?php echo $row['id']; ?>">Edit</a>
              <form method="POST" action="delete_branch.php" style="display:inline" onsubmit="return confirm('Delete this branch?')"><?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>"><button class="action-btn" type="submit">Delete</button></form>
            </div>
          </div>
        <?php } ?>
      <?php } else { ?>
        <div class="table-card" style="padding:24px;">No branches found.</div>
      <?php } ?>
    </div>
  </main>
</body>
</html>
