<?php
include "db.php";

function displayDateTime($value): string {
    if (!$value) return '';
    $time = strtotime((string)$value);
    return $time ? date('d/m/Y h:i A', $time) : (string)$value;
}

$id = positive_id($_GET["id"] ?? null);
$branch = currentBranch();
if (isAdmin()) {
    $stmt = $conn->prepare("SELECT * FROM repairs WHERE id=?");
    $stmt->bind_param("i", $id);
} else {
    $stmt = $conn->prepare("SELECT * FROM repairs WHERE id=? AND branch_location=?");
    $stmt->bind_param("is", $id, $branch);
}
$stmt->execute();
$repair = $stmt->get_result()->fetch_assoc();
if (!$repair) {
    http_response_code(404);
    exit("Repair not found.");
}

$parts = [];
$untaxed = 0;
$partTotal = 0;
$partStmt = $conn->prepare("SELECT * FROM repair_parts WHERE repair_id=? ORDER BY id");
$partStmt->bind_param("i", $id);
$partStmt->execute();
$partResult = $partStmt->get_result();
while ($part = $partResult->fetch_assoc()) {
    $parts[] = $part;
    $untaxed += (float)$part['subtotal'];
    $partTotal += (float)$part['total'];
}

$details = [
    "Customer" => $repair["customer_name"],
    "Brand" => $repair["brand"],
    "Model" => $repair["model"],
    "Serial No / IMEI No" => $repair["serial_imei"],
    "Complaint" => $repair["complaint"],
    "Accessories" => $repair["accessories_included"],
    "Bill Executive" => $repair["bill_executive"],
    "Branch Location" => $repair["branch_location"],
    "Min. Service Price" => "BHD " . number_format((float)$repair["price"], 3),
    "Fixed By" => $repair["fixed_by"],
    "Repair Description" => $repair["repair_description"],
    "Status" => $repair["status"],
    "Warranty Expiration" => $repair["warranty_expiration"],
    "Under Warranty" => $repair["under_warranty"],
];
if ($repair['under_warranty'] === 'Yes') {
    $details["Old Invoice No"] = $repair["old_invoice_no"];
}
$details["Tag"] = $repair["tags"];
$details["Repair Note"] = $repair["repair_note"];
$details["Pending Device"] = (int)$repair["pending_device"] === 1 ? "Yes" : "No";
if ((int)$repair["pending_device"] === 1) {
    $details["Call Back"] = (int)$repair["call_back"] === 1 ? "Yes" : "No";
    $details["Not Answer"] = (int)$repair["not_answer"] === 1 ? "Yes" : "No";
    $details["Pending Date & Time"] = displayDateTime($repair["call_back_at"]);
    $details["Pending Notes"] = $repair["pending_notes"];
}
$details["Device in Store"] = (int)$repair["device_in_store"] === 1 ? "Yes" : "No";
if ((int)$repair["device_in_store"] === 1) {
    $details["Store Date & Time"] = displayDateTime($repair["device_in_store_at"]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?php echo e($repair["repair_bill"]); ?> - Repair Details</title>
  <link rel="stylesheet" href="modules.css">
  <style>
    .repair-view-card{padding:26px;border-radius:22px;background:linear-gradient(145deg,rgba(255,255,255,.14),rgba(255,255,255,.055)),rgba(18,31,105,.6);border:1px solid rgba(255,255,255,.2);backdrop-filter:blur(20px)}
    .detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1px;background:rgba(255,255,255,.12);border-radius:14px;overflow:hidden}
    .detail-item{padding:17px 19px;background:rgba(20,30,90,.72);min-height:82px}.detail-item span{display:block;font-size:.72rem;color:rgba(255,255,255,.6);margin-bottom:8px}.detail-item strong{font-size:.92rem;word-break:break-word;white-space:pre-wrap}
    .section-title{margin:26px 0 12px;font-size:1rem}.signature-view{margin-top:18px;padding:20px}.signature-view span{display:block;font-size:.75rem;color:rgba(255,255,255,.65);margin-bottom:12px}.signature-view img{display:block;width:min(100%,720px);height:190px;object-fit:contain;object-position:left center;background:#fff;border-radius:8px}
    .parts-view{overflow-x:auto;border-radius:12px;border:1px solid rgba(255,255,255,.14)}.parts-view table{min-width:850px}.parts-summary{width:min(100%,380px);margin:18px 0 0 auto}.parts-summary div{display:flex;justify-content:space-between;padding:8px 2px;color:rgba(255,255,255,.72)}.parts-summary .total{border-top:1px solid rgba(255,255,255,.2);font-size:1.05rem;color:#fff;font-weight:800}
    @media(max-width:700px){.detail-grid{grid-template-columns:1fr}.repair-view-card{padding:16px}}
  </style>
</head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" alt="Logo" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Repair Details</span></div></div>
  <div class="nav-right"><a href="repairs.php" class="back-btn">Back to Repairs</a></div>
</header>
<main class="main-content">
  <div class="page-header">
    <div><h2><?php echo e($repair["repair_bill"]); ?></h2><p>Complete repair information</p></div>
    <div class="header-actions"><a href="edit_repair_new.php?id=<?php echo $id; ?>" class="btn btn-primary">Edit</a><button onclick="window.print()" class="btn btn-secondary">Print</button></div>
  </div>

  <section class="repair-view-card">
    <div class="detail-grid">
      <?php foreach ($details as $label => $value) { ?>
        <div class="detail-item"><span><?php echo e($label); ?></span><strong><?php echo e($value); ?></strong></div>
      <?php } ?>
    </div>

    <?php if ((int)$repair['agent_enabled'] === 1) { ?>
      <h3 class="section-title">Agent Tracking</h3>
      <div class="detail-grid">
        <div class="detail-item"><span>Agent</span><strong><?php echo e($repair['agent']); ?></strong></div>
        <div class="detail-item"><span>Send to Agent</span><strong><?php echo (int)$repair['send_to_agent'] === 1 ? 'Yes' : 'No'; ?></strong></div>
        <div class="detail-item"><span>Scheduled Date & Time</span><strong><?php echo e(displayDateTime($repair['agent_scheduled_at'])); ?></strong></div>
        <div class="detail-item"><span>Received Agent</span><strong><?php echo (int)$repair['agent_received'] === 1 ? 'Yes' : 'No'; ?></strong></div>
        <div class="detail-item"><span>Received Date & Time</span><strong><?php echo e(displayDateTime($repair['agent_received_at'])); ?></strong></div>
      </div>
    <?php } ?>

    <?php if ($parts) { ?>
      <h3 class="section-title">Parts and Services</h3>
      <div class="parts-view">
        <table>
          <thead><tr><th>Type</th><th>Product</th><th>Quantity</th><th>Unit Price</th><th>Taxes %</th><th>Subtotal</th><th>Total</th><th>Unit</th></tr></thead>
          <tbody><?php foreach ($parts as $part) { ?><tr>
            <td><?php echo e($part['line_type']); ?></td><td><?php echo e($part['product_name']); ?></td>
            <td><?php echo number_format((float)$part['quantity'], 3); ?></td><td><?php echo number_format((float)$part['unit_price'], 3); ?></td>
            <td><?php echo number_format((float)$part['tax_percent'], 3); ?></td><td><?php echo number_format((float)$part['subtotal'], 3); ?></td>
            <td><?php echo number_format((float)$part['total'], 3); ?></td><td><?php echo e($part['unit']); ?></td>
          </tr><?php } ?></tbody>
        </table>
      </div>
      <div class="parts-summary">
        <div><span>Untaxed Amount:</span><strong><?php echo number_format($untaxed, 3); ?> BHD</strong></div>
        <div><span>Taxes:</span><strong><?php echo number_format($partTotal - $untaxed, 3); ?> BHD</strong></div>
        <div class="total"><span>Total:</span><strong><?php echo number_format($partTotal, 3); ?> BHD</strong></div>
      </div>
    <?php } ?>

    <?php if (!empty($repair["customer_signature"])) { ?>
      <div class="table-card signature-view"><span>Customer Signature</span><img src="<?php echo e($repair["customer_signature"]); ?>" alt="Customer signature"></div>
    <?php } ?>
  </section>
</main>
</body>
</html>
