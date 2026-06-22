<?php
include "db.php";

$branches = $conn->query("SELECT branch_name, location FROM branches WHERE status='Active' ORDER BY branch_name");
$executives = $conn->query("SELECT full_name FROM users WHERE status='Active' ORDER BY full_name");
$isBranchUser = !isAdmin();
$userBranch = currentBranch();
$nextId = (int)$conn->query("SELECT COALESCE(MAX(id), 0) + 1 next_id FROM repairs")->fetch_assoc()['next_id'];
$repairReference = 'RO/' . str_pad((string)$nextId, 5, '0', STR_PAD_LEFT);
$defaultExecutive = trim((string)($_SESSION['full_name'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>New Repair</title>
  <link rel="stylesheet" href="modules.css">
  <link rel="stylesheet" href="repair_form.css?v=<?php echo filemtime(__DIR__ . '/repair_form.css'); ?>">
</head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" alt="Logo" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>New Repair Bill</span></div></div>
  <div class="nav-right"><a href="repairs.php" class="back-btn">Back to Repairs</a></div>
</header>
<main class="main-content">
  <form method="POST" action="save_repair_new.php" class="odoo-repair-form">
    <?php echo csrf_field(); ?>
    <div class="repair-reference-label">Repair Reference</div>
    <div class="repair-reference"><span class="reference-star">☆</span><span><?php echo e($repairReference); ?></span></div>

    <div class="odoo-form-row">
      <label for="customer_name">Customer <span class="required">?</span></label>
      <input class="odoo-input" id="customer_name" name="customer_name" required autofocus>
    </div>

    <div class="odoo-form-row">
      <label for="brand">Brand</label>
      <input class="odoo-input" id="brand" name="brand">
    </div>

    <div class="odoo-form-row">
      <label for="model">Model</label>
      <input class="odoo-input" id="model" name="model">
    </div>

    <div class="odoo-form-row">
      <label for="serial_imei">Serial No / IMEI No</label>
      <input class="odoo-input" id="serial_imei" name="serial_imei">
    </div>

    <div class="odoo-form-row">
      <label for="complaint">Complaint <span class="required">?</span></label>
      <textarea class="odoo-textarea" id="complaint" name="complaint" required></textarea>
    </div>

    <div class="odoo-form-row">
      <label for="accessories_included">Accessories</label>
      <textarea class="odoo-textarea" id="accessories_included" name="accessories_included" placeholder="Charger, SIM card, cover..."></textarea>
    </div>

    <div class="odoo-form-row">
      <label for="bill_executive">Bill Executive <span class="required">?</span></label>
      <input class="odoo-input" id="bill_executive" name="bill_executive" value="<?php echo e($defaultExecutive); ?>" list="executive-list" required>
      <datalist id="executive-list"><?php while ($executive = $executives->fetch_assoc()) { ?><option value="<?php echo e($executive['full_name']); ?>"><?php } ?></datalist>
    </div>

    <div class="odoo-form-row">
      <label for="branch_location">Branch Location <span class="required">?</span></label>
      <div>
        <select class="odoo-select" id="branch_location" name="branch_location" required <?php if ($isBranchUser) echo 'disabled'; ?>>
          <option value="">Select Branch</option>
          <?php while ($branch = $branches->fetch_assoc()) { $value = $branch['location'] ?: $branch['branch_name']; ?>
            <option value="<?php echo e($value); ?>" <?php if ($userBranch === $value) echo 'selected'; ?>><?php echo e($branch['branch_name']); ?></option>
          <?php } ?>
        </select>
        <?php if ($isBranchUser) { ?><input type="hidden" name="branch_location" value="<?php echo e($userBranch); ?>"><?php } ?>
      </div>
    </div>

    <div class="odoo-form-row">
      <label for="price">Min. Service Price</label>
      <div class="price-wrap"><input class="odoo-input" type="number" id="price" name="price" step="0.001" min="0" value="0.000"><span class="currency-label">BHD</span></div>
    </div>

    <div class="odoo-form-row">
      <label>Signature <span class="required">?</span></label>
      <div class="signature-box" data-signature-pad>
        <canvas class="signature-canvas" tabindex="0" aria-label="Customer signature pad"></canvas>
        <input type="hidden" name="customer_signature">
        <div class="signature-footer"><span>Sign here using finger, mouse, or stylus</span><button type="button" class="signature-clear" data-signature-clear>Clear</button></div>
      </div>
    </div>

    <div class="form-submit-row">
      <a href="repairs.php" class="btn btn-secondary">Cancel</a>
      <button class="btn btn-primary odoo-save-button" type="submit" name="save">Save Repair</button>
    </div>
  </form>
</main>
<script src="repair_signature.js?v=<?php echo filemtime(__DIR__ . '/repair_signature.js'); ?>"></script>
</body>
</html>
