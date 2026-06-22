<?php
include "db.php";
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

$statuses = ["Pending", "In Progress", "Agent", "Pending Device", "Completed", "Don't Want", "Store Devices"];
$statusLabels = [
    "Pending" => "Pending",
    "In Progress" => "In Progress",
    "Agent" => "Agent",
    "Pending Device" => "Waiting for Customer",
    "Completed" => "Completed",
    "Don't Want" => "Don't Want to Fix",
    "Store Devices" => "Store Device"
];
$status = trim($_GET["status"] ?? "");
$search = trim($_GET["search"] ?? "");
$branch = trim($_GET["branch_location"] ?? "");
$mobile = trim($_GET["customer_mobile"] ?? "");
$mobile2 = trim($_GET["customer_mobile_2"] ?? "");
$brand = trim($_GET["brand"] ?? "");
$model = trim($_GET["model"] ?? "");
$agent = trim($_GET["agent"] ?? "");
$fixedBy = trim($_GET["fixed_by"] ?? "");
$date = trim($_GET["date"] ?? "");
$month = trim($_GET["month"] ?? "");
$year = trim($_GET["year"] ?? "");
$billCreated = trim($_GET["bill_created"] ?? "");
$underWarranty = trim($_GET["under_warranty"] ?? "");
$isBranchUser = isset($_SESSION["role"]) && $_SESSION["role"] === "branch";
if ($isBranchUser) {
    $branch = trim($_SESSION["branch_location"] ?? "");
}
$hasAdvancedFilter = $branch !== "" || $mobile !== "" || $mobile2 !== "" || $brand !== "" ||
    $model !== "" || $agent !== "" || $date !== "" || $month !== "" || $year !== "" ||
    $fixedBy !== "" || $billCreated !== "" || $underWarranty !== "";

$where = [];
function addLike(&$where, $conn, $column, $value) {
    if ($value !== "") {
        $safe = $conn->real_escape_string($value);
        $where[] = "$column LIKE '%$safe%'";
    }
}

if ($search !== "") {
    $safe = $conn->real_escape_string($search);
    $where[] = "(repair_bill LIKE '%$safe%' OR customer_name LIKE '%$safe%' OR customer_mobile LIKE '%$safe%'
        OR customer_mobile_2 LIKE '%$safe%' OR brand LIKE '%$safe%' OR model LIKE '%$safe%'
        OR complaint LIKE '%$safe%' OR agent LIKE '%$safe%' OR fixed_by LIKE '%$safe%'
        OR branch_location LIKE '%$safe%' OR tags LIKE '%$safe%')";
}
addLike($where, $conn, "branch_location", $branch);
addLike($where, $conn, "customer_mobile", $mobile);
addLike($where, $conn, "customer_mobile_2", $mobile2);
addLike($where, $conn, "brand", $brand);
addLike($where, $conn, "model", $model);
addLike($where, $conn, "agent", $agent);
addLike($where, $conn, "fixed_by", $fixedBy);

if ($status === "Store Devices") {
    $where[] = "device_in_store=1";
} elseif ($status !== "") {
    $safe = $conn->real_escape_string($status);
    $where[] = "status='$safe'";
}
if ($date !== "") {
    $safe = $conn->real_escape_string($date);
    $where[] = "repair_date='$safe'";
}
if ($month !== "") {
    $where[] = "MONTH(repair_date)=" . (int)$month;
}
if ($year !== "") {
    $where[] = "YEAR(repair_date)=" . (int)$year;
}
if ($billCreated !== "") {
    $safe = $conn->real_escape_string($billCreated);
    $where[] = "bill_created='$safe'";
}
if ($underWarranty !== "") {
    $safe = $conn->real_escape_string($underWarranty);
    $where[] = "under_warranty='$safe'";
}

$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";
$repairs = $conn->query("SELECT * FROM repairs $whereSql ORDER BY priority DESC, repair_date DESC, id DESC");

$baseCountWhere = "";
if ($isBranchUser && $branch !== "") {
    $safeBranch = $conn->real_escape_string($branch);
    $baseCountWhere = " WHERE branch_location='$safeBranch'";
}
$totalRepairs = (int)$conn->query("SELECT COUNT(*) total FROM repairs$baseCountWhere")->fetch_assoc()["total"];
$statusCounts = [];
foreach ($statuses as $item) {
    $join = $baseCountWhere === "" ? " WHERE " : $baseCountWhere . " AND ";
    if ($item === "Store Devices") {
        $statusCounts[$item] = (int)$conn->query("SELECT COUNT(*) total FROM repairs{$join}device_in_store=1")->fetch_assoc()["total"];
    } else {
        $safeStatus = $conn->real_escape_string($item);
        $statusCounts[$item] = (int)$conn->query("SELECT COUNT(*) total FROM repairs{$join}status='$safeStatus'")->fetch_assoc()["total"];
    }
}

$branches = $conn->query("SELECT branch_name, location FROM branches WHERE status='Active' ORDER BY branch_name");
$agents = $conn->query("SELECT DISTINCT agent FROM repairs WHERE agent IS NOT NULL AND agent<>'' ORDER BY agent");
$fixers = $conn->query("SELECT DISTINCT fixed_by FROM repairs WHERE fixed_by IS NOT NULL AND fixed_by<>'' ORDER BY fixed_by");
$years = $conn->query("SELECT DISTINCT YEAR(repair_date) repair_year FROM repairs WHERE repair_date IS NOT NULL ORDER BY repair_year DESC");

function statusClass($status) {
    $map = [
        "Pending"=>"pending", "In Progress"=>"progress", "Completed"=>"completed", "Agent"=>"agent",
        "Pending Device"=>"callback", "Don't Want"=>"dontwant", "Store Devices"=>"store"
    ];
    return $map[$status] ?? "pending";
}

function filterUrl($newStatus = null) {
    $params = $_GET;
    if ($newStatus === null || $newStatus === "") unset($params["status"]);
    else $params["status"] = $newStatus;
    return "repairs.php" . ($params ? "?" . http_build_query($params) : "");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Repairs - ANWAR AL BHARAIN PHONES</title>
  <link rel="stylesheet" href="modules.css">
  <style>
    .repair-status-grid{display:grid;grid-template-columns:repeat(4,minmax(180px,1fr));gap:16px;margin-bottom:28px}
    .repair-status-card{min-height:104px;padding:20px 22px;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.1);backdrop-filter:blur(12px);color:#fff;text-decoration:none;display:flex;flex-direction:column;align-items:flex-start;justify-content:space-between;border-radius:18px;transition:.2s}
    .repair-status-card:hover,.repair-status-card.active{transform:translateY(-2px);background:rgba(255,255,255,.18);border-color:#fff}
    .repair-status-card span{font-size:.8rem;color:rgba(255,255,255,.74);font-weight:500;text-transform:none}
    .repair-status-card strong{font-size:1.85rem}
    .repair-status-card.pending strong{color:#fbbf24}.repair-status-card.progress strong{color:#60a5fa}
    .repair-status-card.completed strong{color:#4ade80}.repair-status-card.agent strong{color:#c084fc}
    .repair-status-card.callback strong{color:#fb923c}.repair-status-card.dontwant strong{color:#f87171}
    .repair-status-card.store strong{color:#22d3ee}.repair-status-card.total strong{color:#fff}
    .new-repair-button{justify-content:center;align-items:center;font-size:.86rem}
    .search-area{position:relative;margin-bottom:22px}
    .quick-search{display:grid;grid-template-columns:minmax(240px,1fr) 140px 120px;gap:14px}
    .quick-search input{width:100%;padding:13px 16px;border-radius:12px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.1);backdrop-filter:blur(10px);color:#fff;font:inherit}
    .quick-search input::placeholder{color:rgba(255,255,255,.5)}
    .filter-popover{display:none;position:absolute;right:0;top:58px;width:min(720px,calc(100vw - 80px));min-height:390px;z-index:80;background:#fff;color:#202124;border:1px solid #d8dadd;border-radius:6px;box-shadow:0 16px 40px rgba(0,0,0,.32)}
    .filter-popover.open{display:grid;grid-template-columns:250px 1fr}
    .filter-menu{padding:12px 0;border-right:1px solid #dedede;max-height:440px;overflow-y:auto}
    .filter-menu-title{padding:8px 18px 12px;font-size:.86rem;font-weight:800;color:#6b3f62}
    .filter-option{width:100%;display:flex;align-items:center;justify-content:space-between;padding:10px 18px;border:0;background:transparent;color:#252525;font:inherit;font-size:.84rem;text-align:left;cursor:pointer}
    .filter-option:hover,.filter-option.active{background:#eee7ed;color:#714b67}
    .filter-option.has-value::after{content:"";width:7px;height:7px;border-radius:50%;background:#17a673}
    .filter-editor{padding:22px;display:flex;flex-direction:column}
    .filter-editor h3{font-size:1rem;margin-bottom:6px}
    .filter-editor p{font-size:.78rem;color:#777;margin-bottom:18px}
    .filter-control{display:none}
    .filter-control.active{display:block}
    .filter-control input,.filter-control select{width:100%;padding:11px 12px;border:1px solid #bfc3c8;border-radius:4px;background:#fff;color:#222;font:inherit}
    .filter-control select option{color:#222}
    .filter-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:auto;padding-top:24px}
    .filter-actions .btn-secondary{color:#333;background:#f1f1f1;border-color:#ccc}
    .active-filter-line{display:flex;gap:7px;flex-wrap:wrap;margin-top:12px}
    .filter-chip{padding:5px 9px;border-radius:4px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.18);font-size:.7rem}
    .repair-table-shell{position:relative}
    .repair-table{min-width:1390px}.price{font-weight:700;color:#86efac;white-space:nowrap}
    .repair-bill-link{color:#fff;font-weight:800;text-decoration:none;border-bottom:1px solid rgba(255,255,255,.4)}
    .repair-bill-link:hover{color:#67e8f9;border-bottom-color:#67e8f9}
    .status-pill{display:inline-block;padding:5px 10px;border-radius:999px;font-size:.72rem;font-weight:700;background:rgba(255,255,255,.12);white-space:nowrap}
    .priority-cell,.priority-heading{width:54px;min-width:54px;text-align:center!important;padding-left:10px!important;padding-right:10px!important}
    .priority-toggle{appearance:none;border:0;background:transparent;color:rgba(255,255,255,.36);font-size:1.35rem;line-height:1;cursor:pointer;padding:5px;transition:transform .15s,color .15s;text-shadow:0 1px 5px rgba(0,0,0,.25)}
    .priority-toggle:hover{transform:scale(1.18);color:#fde68a}.priority-toggle.is-priority{color:#fbbf24}
    .column-chooser{position:absolute;right:10px;top:9px;z-index:45}
    .column-chooser-button{width:34px;height:34px;border:1px solid rgba(255,255,255,.42);border-radius:7px;background:rgba(22,32,90,.88);color:#fff;display:grid;place-items:center;cursor:pointer;box-shadow:0 5px 16px rgba(0,0,0,.2)}
    .column-chooser-button:hover,.column-chooser-button[aria-expanded="true"]{background:#fff;color:#172554;border-color:#fff}
    .column-chooser-button svg{width:18px;height:18px}
    .column-menu{display:none;position:absolute;right:0;top:42px;width:245px;max-height:440px;overflow-y:auto;padding:8px 0;background:#fff;color:#253043;border:1px solid #d8dce3;border-radius:6px;box-shadow:0 14px 34px rgba(0,0,0,.32)}
    .column-menu.open{display:block}
    .column-menu-title{padding:8px 16px 10px;font-size:.76rem;font-weight:800;color:#6b3f62;text-transform:uppercase;letter-spacing:.06em;border-bottom:1px solid #edf0f4}
    .column-choice{display:flex;align-items:center;gap:10px;padding:8px 16px;font-size:.83rem;cursor:pointer;user-select:none}
    .column-choice:hover{background:#f3eef2}
    .column-choice input{width:15px;height:15px;accent-color:#0f8b8d}
    .column-reset{width:100%;padding:10px 16px;border:0;border-top:1px solid #edf0f4;background:#fafafa;color:#6b3f62;text-align:left;font:inherit;font-size:.8rem;font-weight:700;cursor:pointer}
    .column-reset:hover{background:#f1e9ef}
    [data-column].column-hidden{display:none!important}
    @media(max-width:1000px){.repair-status-grid{grid-template-columns:repeat(2,1fr)}.filter-popover{width:min(650px,calc(100vw - 50px))}}
    @media(max-width:650px){.repair-status-grid{grid-template-columns:1fr}.quick-search{grid-template-columns:1fr}.new-repair-button{width:100%}.filter-popover{position:fixed;inset:80px 12px 12px;width:auto;min-height:0}.filter-popover.open{grid-template-columns:1fr}.filter-menu{border-right:0;border-bottom:1px solid #dedede;max-height:210px}.filter-editor{min-height:260px}}
  </style>
</head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" alt="Logo" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Repairs Module</span></div></div>
  <div class="nav-right"><a href="dashboard.php" class="back-btn">Dashboard</a><form method="POST" action="logout.php"><?php echo csrf_field(); ?><button class="logout-btn" type="submit">Logout</button></form></div>
</header>
<main class="main-content">
  <div class="page-header">
    <div><h2>Repairs</h2><p>Manage repair devices across every branch</p></div>
    <div class="header-actions"><a href="add_repair_form.php" class="btn btn-primary new-repair-button">+ New Repair</a></div>
  </div>

  <div class="repair-status-grid">
      <a href="<?php echo e(filterUrl()); ?>" class="repair-status-card total <?php if ($status==="") echo "active"; ?>">
        <span>Total Repairs</span><strong><?php echo $totalRepairs; ?></strong>
      </a>
      <a href="<?php echo e(filterUrl("Pending")); ?>" class="repair-status-card pending <?php if ($status==="Pending") echo "active"; ?>">
        <span>Pending</span><strong><?php echo $statusCounts["Pending"]; ?></strong>
      </a>
      <a href="<?php echo e(filterUrl("In Progress")); ?>" class="repair-status-card progress <?php if ($status==="In Progress") echo "active"; ?>">
        <span>In Progress</span><strong><?php echo $statusCounts["In Progress"]; ?></strong>
      </a>
      <a href="<?php echo e(filterUrl("Agent")); ?>" class="repair-status-card agent <?php if ($status==="Agent") echo "active"; ?>">
        <span>Agent</span><strong><?php echo $statusCounts["Agent"]; ?></strong>
      </a>
      <a href="<?php echo e(filterUrl("Pending Device")); ?>" class="repair-status-card callback <?php if ($status==="Pending Device") echo "active"; ?>">
        <span>Waiting for Customer</span><strong><?php echo $statusCounts["Pending Device"]; ?></strong>
      </a>
      <a href="<?php echo e(filterUrl("Completed")); ?>" class="repair-status-card completed <?php if ($status==="Completed") echo "active"; ?>">
        <span>Completed</span><strong><?php echo $statusCounts["Completed"]; ?></strong>
      </a>
      <a href="<?php echo e(filterUrl("Don't Want")); ?>" class="repair-status-card dontwant <?php if ($status==="Don't Want") echo "active"; ?>">
        <span>Don't Want to Fix</span><strong><?php echo $statusCounts["Don't Want"]; ?></strong>
      </a>
      <a href="<?php echo e(filterUrl("Store Devices")); ?>" class="repair-status-card store <?php if ($status==="Store Devices") echo "active"; ?>">
        <span>Store Device</span><strong><?php echo $statusCounts["Store Devices"]; ?></strong>
      </a>
  </div>

  <div class="search-area">
    <form method="GET" class="quick-search">
      <input name="search" value="<?php echo e($search); ?>" placeholder="Search repair bill, customer, mobile, brand, model...">
      <button class="btn btn-primary" type="submit">Search</button>
      <button class="btn btn-secondary" type="button" id="filterToggle">Filter</button>

      <div class="filter-popover" id="filterPopover">
        <div class="filter-menu">
          <div class="filter-menu-title">Filters</div>
          <?php
          $filterItems = [
              "branch"=>"Branch Location", "mobile"=>"Customer Mobile", "mobile2"=>"Customer Mobile 2",
              "brand"=>"Brand", "model"=>"Model", "agent"=>"Agent", "status"=>"Status",
              "date"=>"Date", "month"=>"Month", "year"=>"Year", "fixed"=>"Fixed By",
              "bill"=>"Bill Created", "warranty"=>"Under Warranty"
          ];
          $filterValues = [
              "branch"=>$branch, "mobile"=>$mobile, "mobile2"=>$mobile2, "brand"=>$brand, "model"=>$model,
              "agent"=>$agent, "status"=>$status, "date"=>$date, "month"=>$month, "year"=>$year,
              "fixed"=>$fixedBy, "bill"=>$billCreated, "warranty"=>$underWarranty
          ];
          foreach ($filterItems as $key=>$label) { ?>
            <button type="button" class="filter-option <?php if ($filterValues[$key] !== "") echo "has-value"; ?>" data-filter="<?php echo e($key); ?>">
              <span><?php echo e($label); ?></span><span>›</span>
            </button>
          <?php } ?>
        </div>
        <div class="filter-editor">
          <h3 id="filterEditorTitle">Select a Filter</h3>
          <p>Choose one filter from the list and enter its value.</p>

          <div class="filter-control" data-control="branch">
            <select name="branch_location" <?php if ($isBranchUser) echo "disabled"; ?>><option value="">All Branches</option>
              <?php while($row=$branches->fetch_assoc()){ $value=$row["location"] ?: $row["branch_name"]; ?>
                <option value="<?php echo e($value); ?>" <?php if($branch===$value) echo "selected"; ?>><?php echo e($row["branch_name"]); ?></option>
              <?php } ?>
            </select>
            <?php if ($isBranchUser) { ?><input type="hidden" name="branch_location" value="<?php echo e($branch); ?>"><?php } ?>
          </div>
          <div class="filter-control" data-control="mobile"><input name="customer_mobile" value="<?php echo e($mobile); ?>" placeholder="Enter customer mobile"></div>
          <div class="filter-control" data-control="mobile2"><input name="customer_mobile_2" value="<?php echo e($mobile2); ?>" placeholder="Enter customer mobile 2"></div>
          <div class="filter-control" data-control="brand"><input name="brand" value="<?php echo e($brand); ?>" placeholder="Enter brand"></div>
          <div class="filter-control" data-control="model"><input name="model" value="<?php echo e($model); ?>" placeholder="Enter model"></div>
          <div class="filter-control" data-control="agent"><select name="agent"><option value="">All Agents</option><?php while($row=$agents->fetch_assoc()){ ?><option value="<?php echo e($row["agent"]); ?>" <?php if($agent===$row["agent"]) echo "selected"; ?>><?php echo e($row["agent"]); ?></option><?php } ?></select></div>
          <div class="filter-control" data-control="status"><select name="status"><option value="">All Status</option><?php foreach($statuses as $item){ ?><option value="<?php echo e($item); ?>" <?php if($status===$item) echo "selected"; ?>><?php echo e($statusLabels[$item] ?? $item); ?></option><?php } ?></select></div>
          <div class="filter-control" data-control="date"><input type="date" name="date" value="<?php echo e($date); ?>"></div>
          <div class="filter-control" data-control="month"><select name="month"><option value="">All Months</option><?php for($i=1;$i<=12;$i++){ ?><option value="<?php echo $i; ?>" <?php if((int)$month===$i) echo "selected"; ?>><?php echo date("F",mktime(0,0,0,$i,1)); ?></option><?php } ?></select></div>
          <div class="filter-control" data-control="year"><select name="year"><option value="">All Years</option><?php while($row=$years->fetch_assoc()){ ?><option value="<?php echo e($row["repair_year"]); ?>" <?php if($year==$row["repair_year"]) echo "selected"; ?>><?php echo e($row["repair_year"]); ?></option><?php } ?></select></div>
          <div class="filter-control" data-control="fixed"><select name="fixed_by"><option value="">All Technicians</option><?php while($row=$fixers->fetch_assoc()){ ?><option value="<?php echo e($row["fixed_by"]); ?>" <?php if($fixedBy===$row["fixed_by"]) echo "selected"; ?>><?php echo e($row["fixed_by"]); ?></option><?php } ?></select></div>
          <div class="filter-control" data-control="bill"><input type="date" name="bill_created" value="<?php echo e($billCreated); ?>"></div>
          <div class="filter-control" data-control="warranty"><select name="under_warranty"><option value="">All</option><option value="Yes" <?php if($underWarranty==="Yes") echo "selected"; ?>>Yes</option><option value="No" <?php if($underWarranty==="No") echo "selected"; ?>>No</option></select></div>

          <div class="filter-actions">
            <a href="repairs.php" class="btn btn-secondary">Clear All</a>
            <button class="btn btn-primary" type="submit">Apply Filters</button>
          </div>
        </div>
      </div>
    </form>

    <?php if ($hasAdvancedFilter) { ?>
    <div class="active-filter-line">
      <?php foreach ($filterItems as $key=>$label) { if ($filterValues[$key] !== "") { ?>
        <span class="filter-chip"><?php echo e($label . ": " . $filterValues[$key]); ?></span>
      <?php }} ?>
    </div>
    <?php } ?>
  </div>

  <div class="table-card repair-table-shell">
    <div class="column-chooser">
      <button type="button" class="column-chooser-button" id="columnChooserToggle" aria-label="Choose visible columns" aria-expanded="false" title="Choose columns">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
          <path d="M4 7h10M18 7h2M4 17h2M10 17h10M14 4v6M7 14v6"></path>
          <circle cx="16" cy="7" r="2"></circle><circle cx="8" cy="17" r="2"></circle>
        </svg>
      </button>
      <div class="column-menu" id="columnMenu">
        <div class="column-menu-title">Columns</div>
        <?php
        $tableColumns = [
            "priority"=>"Priority", "repair_bill"=>"Repair Bill", "customer"=>"Customer", "mobile"=>"Mobile",
            "brand"=>"Brand", "model"=>"Model", "complaint"=>"Complaint", "agent"=>"Agent",
            "fixed_by"=>"Fixed By", "branch"=>"Branch", "warranty"=>"Warranty", "status"=>"Status",
            "price"=>"Price"
        ];
        foreach ($tableColumns as $columnKey=>$columnLabel) { ?>
          <label class="column-choice"><input type="checkbox" data-column-choice="<?php echo e($columnKey); ?>" checked><span><?php echo e($columnLabel); ?></span></label>
        <?php } ?>
        <button type="button" class="column-reset" id="columnReset">Show all columns</button>
      </div>
    </div>
    <div class="table-wrap"><table class="repair-table">
    <thead><tr>
      <th class="priority-heading" data-column="priority" title="Priority">★</th>
      <th data-column="repair_bill">Repair Bill</th><th data-column="customer">Customer</th><th data-column="mobile">Mobile</th>
      <th data-column="brand">Brand</th><th data-column="model">Model</th><th data-column="complaint">Complaint</th>
      <th data-column="agent">Agent</th><th data-column="fixed_by">Fixed By</th><th data-column="branch">Branch</th>
      <th data-column="warranty">Warranty</th><th data-column="status">Status</th><th data-column="price">Price</th>
    </tr></thead>
    <tbody>
    <?php if($repairs && $repairs->num_rows){ while($row=$repairs->fetch_assoc()){ ?>
      <tr data-repair-row data-priority="<?php echo (int)$row["priority"]; ?>">
        <td class="priority-cell" data-column="priority"><button type="button" class="priority-toggle <?php if((int)$row["priority"]===1) echo "is-priority"; ?>" data-repair-id="<?php echo (int)$row["id"]; ?>" aria-pressed="<?php echo (int)$row["priority"]===1 ? "true" : "false"; ?>" title="Toggle priority">★</button></td>
        <td data-column="repair_bill"><a class="repair-bill-link" href="view_repair_new.php?id=<?php echo (int)$row["id"]; ?>"><?php echo e($row["repair_bill"]); ?></a></td><td data-column="customer"><?php echo e($row["customer_name"]); ?></td>
        <td data-column="mobile"><?php echo e($row["customer_mobile"]); ?></td><td data-column="brand"><?php echo e($row["brand"]); ?></td><td data-column="model"><?php echo e($row["model"]); ?></td>
        <td data-column="complaint"><?php echo e($row["complaint"]); ?></td><td data-column="agent"><?php echo e($row["agent"]); ?></td><td data-column="fixed_by"><?php echo e($row["fixed_by"]); ?></td>
        <td data-column="branch"><?php echo e($row["branch_location"]); ?></td><td data-column="warranty"><?php echo e($row["under_warranty"]); ?></td>
        <td data-column="status"><span class="status-pill"><?php echo e($row["status"]); ?></span></td><td class="price" data-column="price">BD <?php echo number_format((float)$row["price"],3); ?></td>
      </tr>
    <?php }} else { ?><tr><td colspan="13">No repairs found for this filter.</td></tr><?php } ?>
    </tbody>
  </table></div></div>
</main>
<script>
  const filterToggle = document.getElementById("filterToggle");
  const filterPopover = document.getElementById("filterPopover");
  const filterOptions = document.querySelectorAll(".filter-option");
  const filterControls = document.querySelectorAll(".filter-control");
  const filterEditorTitle = document.getElementById("filterEditorTitle");

  filterToggle.addEventListener("click", function () {
    filterPopover.classList.toggle("open");
  });

  filterOptions.forEach(function (option) {
    option.addEventListener("click", function () {
      const target = option.dataset.filter;
      filterOptions.forEach(function (item) { item.classList.remove("active"); });
      filterControls.forEach(function (control) { control.classList.remove("active"); });
      option.classList.add("active");
      document.querySelector('[data-control="' + target + '"]').classList.add("active");
      filterEditorTitle.textContent = option.querySelector("span").textContent;
    });
  });

  document.addEventListener("click", function (event) {
    if (!filterPopover.contains(event.target) && event.target !== filterToggle) {
      filterPopover.classList.remove("open");
    }
  });

  const columnChooserToggle = document.getElementById("columnChooserToggle");
  const columnMenu = document.getElementById("columnMenu");
  const columnChoices = Array.from(document.querySelectorAll("[data-column-choice]"));
  const columnStorageKey = "anwarphones.repairs.visibleColumns";
  const allColumnKeys = columnChoices.map(function (choice) { return choice.dataset.columnChoice; });

  function applyVisibleColumns(visibleColumns) {
    allColumnKeys.forEach(function (column) {
      const visible = visibleColumns.includes(column);
      document.querySelectorAll('[data-column="' + column + '"]').forEach(function (cell) {
        cell.classList.toggle("column-hidden", !visible);
      });
      const checkbox = document.querySelector('[data-column-choice="' + column + '"]');
      if (checkbox) checkbox.checked = visible;
    });
  }

  function savedColumns() {
    try {
      const saved = JSON.parse(localStorage.getItem(columnStorageKey));
      return Array.isArray(saved) && saved.length ? saved.filter(function (item) { return allColumnKeys.includes(item); }) : allColumnKeys;
    } catch (error) {
      return allColumnKeys;
    }
  }

  applyVisibleColumns(savedColumns());
  columnChooserToggle.addEventListener("click", function (event) {
    event.stopPropagation();
    const open = !columnMenu.classList.contains("open");
    columnMenu.classList.toggle("open", open);
    columnChooserToggle.setAttribute("aria-expanded", open ? "true" : "false");
  });
  columnMenu.addEventListener("click", function (event) { event.stopPropagation(); });
  columnChoices.forEach(function (choice) {
    choice.addEventListener("change", function () {
      let visible = columnChoices.filter(function (item) { return item.checked; }).map(function (item) { return item.dataset.columnChoice; });
      if (!visible.length) {
        choice.checked = true;
        visible = [choice.dataset.columnChoice];
      }
      localStorage.setItem(columnStorageKey, JSON.stringify(visible));
      applyVisibleColumns(visible);
    });
  });
  document.getElementById("columnReset").addEventListener("click", function () {
    localStorage.removeItem(columnStorageKey);
    applyVisibleColumns(allColumnKeys);
  });

  const repairRows = Array.from(document.querySelectorAll("[data-repair-row]"));
  repairRows.forEach(function (row, index) { row.dataset.originalOrder = index; });
  function sortRepairRows() {
    const tbody = document.querySelector(".repair-table tbody");
    repairRows.sort(function (a, b) {
      return Number(b.dataset.priority) - Number(a.dataset.priority) ||
        Number(a.dataset.originalOrder) - Number(b.dataset.originalOrder);
    }).forEach(function (row) { tbody.appendChild(row); });
  }

  document.querySelectorAll(".priority-toggle").forEach(function (button) {
    button.addEventListener("click", async function () {
      button.disabled = true;
      try {
        const data = new FormData();
        data.append("id", button.dataset.repairId);
        data.append("csrf_token", <?php echo json_encode(csrf_token()); ?>);
        const response = await fetch("toggle_repair_priority.php", { method: "POST", body: data });
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.message || "Priority could not be updated");
        const active = Number(result.priority) === 1;
        button.classList.toggle("is-priority", active);
        button.setAttribute("aria-pressed", active ? "true" : "false");
        button.closest("[data-repair-row]").dataset.priority = active ? "1" : "0";
        sortRepairRows();
      } catch (error) {
        alert(error.message);
      } finally {
        button.disabled = false;
      }
    });
  });

  document.addEventListener("click", function (event) {
    if (!columnMenu.contains(event.target) && event.target !== columnChooserToggle) {
      columnMenu.classList.remove("open");
      columnChooserToggle.setAttribute("aria-expanded", "false");
    }
  });
</script>
</body></html>
