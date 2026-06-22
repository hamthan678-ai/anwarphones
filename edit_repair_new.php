<?php
include "db.php";

function datetimeLocalValue($value): string {
    if (!$value) return '';
    $time = strtotime((string)$value);
    return $time ? date('Y-m-d\TH:i', $time) : '';
}

$id = positive_id($_GET['id'] ?? null);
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
    exit('Repair not found.');
}

$branches = $conn->query("SELECT branch_name, location FROM branches WHERE status='Active' ORDER BY branch_name");
$executives = $conn->query("SELECT full_name FROM users WHERE status='Active' ORDER BY full_name");
$technicians = $conn->query("SELECT technician_name FROM technicians ORDER BY technician_name");
$isBranchUser = !isAdmin();
$statuses = ["Pending", "In Progress", "Completed", "Agent", "Pending Device", "Don't Want", "Store Devices"];

$stockItems = [];
$stockResult = $conn->query("SELECT id, sku, item_name, quantity, unit_price FROM stock_items ORDER BY item_name");
while ($item = $stockResult->fetch_assoc()) $stockItems[] = $item;

$parts = [];
$partStmt = $conn->prepare("SELECT * FROM repair_parts WHERE repair_id=? ORDER BY id");
$partStmt->bind_param("i", $id);
$partStmt->execute();
$partResult = $partStmt->get_result();
while ($part = $partResult->fetch_assoc()) $parts[] = $part;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Edit Repair</title>
  <link rel="stylesheet" href="modules.css">
  <link rel="stylesheet" href="repair_form.css?v=<?php echo filemtime(__DIR__ . '/repair_form.css'); ?>">
</head>
<body>
<div class="overlay"></div>
<header class="navbar">
  <div class="nav-left"><img src="anwartech log.png" alt="Logo" class="nav-logo"><div class="nav-brand"><h1>ANWAR AL BHARAIN PHONES</h1><span>Edit Repair Bill</span></div></div>
  <div class="nav-right"><a href="view_repair_new.php?id=<?php echo $id; ?>" class="back-btn">Back to Repair</a></div>
</header>
<main class="main-content">
  <form method="POST" action="update_repair_new.php" class="odoo-repair-form">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <div class="repair-reference-label">Repair Reference</div>
    <div class="repair-reference"><span class="reference-star"><?php echo (int)$repair['priority'] === 1 ? '★' : '☆'; ?></span><span><?php echo e($repair['repair_bill']); ?></span></div>

    <div class="odoo-form-row"><label for="customer_name">Customer <span class="required">?</span></label><input class="odoo-input" id="customer_name" name="customer_name" value="<?php echo e($repair['customer_name']); ?>" required></div>
    <div class="odoo-form-row"><label for="brand">Brand</label><input class="odoo-input" id="brand" name="brand" value="<?php echo e($repair['brand']); ?>"></div>
    <div class="odoo-form-row"><label for="model">Model</label><input class="odoo-input" id="model" name="model" value="<?php echo e($repair['model']); ?>"></div>
    <div class="odoo-form-row"><label for="complaint">Complaint <span class="required">?</span></label><textarea class="odoo-textarea" id="complaint" name="complaint" required><?php echo e($repair['complaint']); ?></textarea></div>

    <div class="odoo-form-row">
      <label for="bill_executive">Bill Executive <span class="required">?</span></label>
      <div><input class="odoo-input" id="bill_executive" name="bill_executive" value="<?php echo e($repair['bill_executive']); ?>" list="executive-list" required>
      <datalist id="executive-list"><?php while ($executive = $executives->fetch_assoc()) { ?><option value="<?php echo e($executive['full_name']); ?>"><?php } ?></datalist></div>
    </div>

    <div class="odoo-form-row">
      <label for="branch_location">Branch Location <span class="required">?</span></label>
      <div>
        <select class="odoo-select" id="branch_location" name="branch_location" required <?php if ($isBranchUser) echo 'disabled'; ?>>
          <?php while ($item = $branches->fetch_assoc()) { $value = $item['location'] ?: $item['branch_name']; ?>
            <option value="<?php echo e($value); ?>" <?php if ($repair['branch_location'] === $value) echo 'selected'; ?>><?php echo e($item['branch_name']); ?></option>
          <?php } ?>
        </select>
        <?php if ($isBranchUser) { ?><input type="hidden" name="branch_location" value="<?php echo e($repair['branch_location']); ?>"><?php } ?>
      </div>
    </div>

    <div class="odoo-form-row">
      <label for="fixed_by">Fixed By</label>
      <div><input class="odoo-input" id="fixed_by" name="fixed_by" value="<?php echo e($repair['fixed_by']); ?>" list="technician-list">
      <datalist id="technician-list"><?php while ($technician = $technicians->fetch_assoc()) { ?><option value="<?php echo e($technician['technician_name']); ?>"><?php } ?></datalist></div>
    </div>
    <div class="odoo-form-row"><label for="repair_description">Repair Description</label><textarea class="odoo-textarea" id="repair_description" name="repair_description"><?php echo e($repair['repair_description']); ?></textarea></div>
    <div class="odoo-form-row"><label for="status">Status</label><select class="odoo-select" id="status" name="status"><?php foreach ($statuses as $status) { ?><option value="<?php echo e($status); ?>" <?php if ($repair['status'] === $status) echo 'selected'; ?>><?php echo e($status); ?></option><?php } ?></select></div>

    <div class="odoo-form-row"><label for="agent_enabled">Agent</label><label class="check-control"><input type="checkbox" id="agent_enabled" name="agent_enabled" value="1" <?php if ((int)$repair['agent_enabled'] === 1) echo 'checked'; ?>> Use agent workflow</label></div>
    <section class="workflow-section" id="agentPanel" <?php if ((int)$repair['agent_enabled'] !== 1) echo 'hidden'; ?>>
      <div class="workflow-title">Agent Tracking</div>
      <div class="odoo-form-row"><label for="agent">Agent Name</label><input class="odoo-input" id="agent" name="agent" value="<?php echo e($repair['agent']); ?>"></div>
      <div class="odoo-form-row"><label for="send_to_agent">Send to Agent</label><label class="check-control"><input type="checkbox" id="send_to_agent" name="send_to_agent" value="1" <?php if ((int)$repair['send_to_agent'] === 1) echo 'checked'; ?>> Sent</label></div>
      <div class="odoo-form-row"><label for="agent_scheduled_at">Scheduled Date & Time</label><input class="odoo-input" type="datetime-local" id="agent_scheduled_at" name="agent_scheduled_at" value="<?php echo e(datetimeLocalValue($repair['agent_scheduled_at'])); ?>"></div>
      <div class="odoo-form-row"><label for="agent_received">Received Agent</label><label class="check-control"><input type="checkbox" id="agent_received" name="agent_received" value="1" <?php if ((int)$repair['agent_received'] === 1) echo 'checked'; ?>> Received</label></div>
      <div class="odoo-form-row"><label for="agent_received_at">Received Date & Time</label><input class="odoo-input" type="datetime-local" id="agent_received_at" name="agent_received_at" value="<?php echo e(datetimeLocalValue($repair['agent_received_at'])); ?>"></div>
    </section>

    <div class="odoo-form-row"><label for="warranty_expiration">Warranty Expiration</label><input class="odoo-input" type="date" id="warranty_expiration" name="warranty_expiration" value="<?php echo e($repair['warranty_expiration']); ?>"></div>
    <div class="odoo-form-row"><label for="under_warranty">Under Warranty</label><label class="check-control"><input type="checkbox" id="under_warranty" name="under_warranty" value="Yes" <?php if ($repair['under_warranty'] === 'Yes') echo 'checked'; ?>> Yes</label></div>
    <div class="odoo-form-row conditional-row" id="oldInvoiceRow" <?php if ($repair['under_warranty'] !== 'Yes') echo 'hidden'; ?>><label for="old_invoice_no">Old Invoice No</label><input class="odoo-input" id="old_invoice_no" name="old_invoice_no" value="<?php echo e($repair['old_invoice_no']); ?>"></div>

    <div class="odoo-form-row"><label for="tags">Tag</label><input class="odoo-input" id="tags" name="tags" value="<?php echo e($repair['tags']); ?>"></div>
    <div class="odoo-form-row"><label for="repair_note">Repair Note</label><textarea class="odoo-textarea" id="repair_note" name="repair_note"><?php echo e($repair['repair_note']); ?></textarea></div>

    <div class="odoo-form-row"><label for="pending_device">Pending Device</label><label class="check-control"><input type="checkbox" id="pending_device" name="pending_device" value="1" <?php if ((int)$repair['pending_device'] === 1) echo 'checked'; ?>> Pending</label></div>
    <section class="workflow-section" id="pendingDevicePanel" <?php if ((int)$repair['pending_device'] !== 1) echo 'hidden'; ?>>
      <div class="workflow-title">Pending Device Tracking</div>
      <div class="odoo-form-row"><label for="call_back">Call Back</label><label class="check-control"><input type="checkbox" id="call_back" name="call_back" value="1" <?php if ((int)$repair['call_back'] === 1) echo 'checked'; ?>> Call customer</label></div>
      <div class="odoo-form-row"><label for="not_answer">Not Answer</label><label class="check-control"><input type="checkbox" id="not_answer" name="not_answer" value="1" <?php if ((int)$repair['not_answer'] === 1) echo 'checked'; ?>> No answer</label></div>
      <div class="odoo-form-row"><label for="call_back_at">Date & Time</label><input class="odoo-input" type="datetime-local" id="call_back_at" name="call_back_at" value="<?php echo e(datetimeLocalValue($repair['call_back_at'])); ?>"></div>
      <div class="odoo-form-row"><label for="pending_notes">Pending Notes</label><textarea class="odoo-textarea" id="pending_notes" name="pending_notes"><?php echo e($repair['pending_notes']); ?></textarea></div>
    </section>

    <div class="odoo-form-row"><label for="device_in_store">Device in Store</label><label class="check-control"><input type="checkbox" id="device_in_store" name="device_in_store" value="1" <?php if ((int)$repair['device_in_store'] === 1) echo 'checked'; ?>> Stored</label></div>
    <div class="odoo-form-row conditional-row" id="deviceInStoreRow" <?php if ((int)$repair['device_in_store'] !== 1) echo 'hidden'; ?>><label for="device_in_store_at">Store Date & Time</label><input class="odoo-input" type="datetime-local" id="device_in_store_at" name="device_in_store_at" value="<?php echo e(datetimeLocalValue($repair['device_in_store_at'])); ?>"></div>

    <div class="odoo-form-row"><label>Add Parts</label><button type="button" class="btn btn-secondary parts-toggle" id="partsToggle">+ Add Parts</button></div>
    <section class="workflow-section parts-workflow-section" id="partsPanel" <?php if (!$parts) echo 'hidden'; ?>>
      <div class="workflow-title">Parts and Services</div>
      <datalist id="stock-catalog"><?php foreach ($stockItems as $stock) { ?><option value="<?php echo e($stock['item_name']); ?>"><?php echo e($stock['sku']); ?></option><?php } ?></datalist>
      <div class="parts-table-shell">
        <div class="parts-column-chooser">
          <button type="button" class="parts-column-button" id="partsColumnToggle" aria-label="Choose parts columns" aria-expanded="false" title="Choose columns">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
              <path d="M4 7h10M18 7h2M4 17h2M10 17h10M14 4v6M7 14v6"></path>
              <circle cx="16" cy="7" r="2"></circle><circle cx="8" cy="17" r="2"></circle>
            </svg>
          </button>
          <div class="parts-column-menu" id="partsColumnMenu" hidden>
            <?php foreach (["type"=>"Type","product"=>"Product","quantity"=>"Quantity","unit_price"=>"Unit Price","tax"=>"Taxes %","subtotal"=>"Subtotal","total"=>"Total","unit"=>"Unit"] as $key=>$label) { ?>
              <label class="parts-column-choice"><input type="checkbox" data-parts-column-choice="<?php echo e($key); ?>" checked><span><?php echo e($label); ?></span></label>
            <?php } ?>
          </div>
        </div>
        <div class="parts-table-wrap">
          <table class="parts-table">
            <thead><tr><th data-part-column="type">Type</th><th data-part-column="product">Product</th><th data-part-column="quantity">Quantity</th><th data-part-column="unit_price">Unit Price</th><th data-part-column="tax">Taxes %</th><th data-part-column="subtotal">Subtotal</th><th data-part-column="total">Total</th><th data-part-column="unit">Unit</th><th class="parts-settings-heading"></th></tr></thead>
            <tbody id="partsBody" data-next-index="<?php echo count($parts); ?>">
            <?php foreach ($parts as $index => $part) { ?>
              <tr data-part-row>
                <td data-part-column="type"><select name="parts[<?php echo $index; ?>][line_type]"><option <?php if ($part['line_type'] === 'Part') echo 'selected'; ?>>Part</option><option <?php if ($part['line_type'] === 'Service') echo 'selected'; ?>>Service</option></select></td>
                <td data-part-column="product"><input class="part-product" list="stock-catalog" name="parts[<?php echo $index; ?>][product_name]" value="<?php echo e($part['product_name']); ?>"><input class="part-stock-id" type="hidden" name="parts[<?php echo $index; ?>][stock_item_id]" value="<?php echo e($part['stock_item_id']); ?>"><span class="part-availability unavailable">Product</span></td>
                <td data-part-column="quantity"><input class="part-quantity" type="number" min="0.001" step="0.001" name="parts[<?php echo $index; ?>][quantity]" value="<?php echo e($part['quantity']); ?>"></td>
                <td data-part-column="unit_price"><input class="part-price" type="number" min="0" step="0.001" name="parts[<?php echo $index; ?>][unit_price]" value="<?php echo e($part['unit_price']); ?>"></td>
                <td data-part-column="tax"><input class="part-tax" type="number" min="0" step="0.001" name="parts[<?php echo $index; ?>][tax_percent]" value="<?php echo e($part['tax_percent']); ?>"></td>
                <td data-part-column="subtotal"><input class="part-subtotal" value="<?php echo e($part['subtotal']); ?>" readonly></td><td data-part-column="total"><input class="part-total" value="<?php echo e($part['total']); ?>" readonly></td>
                <td data-part-column="unit"><input name="parts[<?php echo $index; ?>][unit]" value="<?php echo e($part['unit']); ?>"></td><td><button type="button" class="part-remove">×</button></td>
              </tr>
            <?php } ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="parts-actions"><button type="button" class="parts-link" id="addPartLine">Add a line</button><button type="button" class="parts-link" id="catalogFocus">Catalog</button></div>
      <div class="parts-summary">
        <div class="parts-summary-row"><span>Untaxed Amount:</span><strong id="partsUntaxed">0.000 BHD</strong></div>
        <div class="parts-summary-row"><span>Taxes:</span><strong id="partsTaxes">0.000 BHD</strong></div>
        <div class="parts-summary-row total"><span>Total:</span><strong id="partsTotal">0.000 BHD</strong></div>
      </div>
    </section>

    <div class="form-submit-row edit-repair-actions">
      <a href="view_repair_new.php?id=<?php echo $id; ?>" class="btn btn-secondary">Cancel</a>
      <button class="btn btn-secondary odoo-save-button" type="submit" name="update_action" value="update">Update Repair</button>
      <button class="btn btn-primary odoo-save-button" type="submit" name="update_action" value="submit">Submit</button>
    </div>
  </form>
</main>

<template id="partRowTemplate">
  <tr data-part-row>
    <td data-part-column="type"><select name="parts[__INDEX__][line_type]"><option>Part</option><option>Service</option></select></td>
    <td data-part-column="product"><input class="part-product" list="stock-catalog" name="parts[__INDEX__][product_name]"><input class="part-stock-id" type="hidden" name="parts[__INDEX__][stock_item_id]"><span class="part-availability unavailable">Select product</span></td>
    <td data-part-column="quantity"><input class="part-quantity" type="number" min="0.001" step="0.001" name="parts[__INDEX__][quantity]" value="1.000"></td>
    <td data-part-column="unit_price"><input class="part-price" type="number" min="0" step="0.001" name="parts[__INDEX__][unit_price]" value="0.000"></td>
    <td data-part-column="tax"><input class="part-tax" type="number" min="0" step="0.001" name="parts[__INDEX__][tax_percent]" value="0.000"></td>
    <td data-part-column="subtotal"><input class="part-subtotal" value="0.000" readonly></td><td data-part-column="total"><input class="part-total" value="0.000" readonly></td>
    <td data-part-column="unit"><input name="parts[__INDEX__][unit]" value="Unit"></td><td><button type="button" class="part-remove">×</button></td>
  </tr>
</template>
<script>window.repairStockCatalog = <?php echo json_encode($stockItems, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;</script>
<script src="repair_workflow.js?v=<?php echo filemtime(__DIR__ . '/repair_workflow.js'); ?>"></script>
</body>
</html>
