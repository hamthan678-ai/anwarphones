<?php
include "db.php";
require_post();
require_csrf();

function normalizedDateTime($value, bool $enabled): ?string {
    if (!$enabled) return null;
    $value = trim((string)$value);
    if ($value === '') return date('Y-m-d H:i:s');
    $time = strtotime($value);
    if ($time === false) throw new RuntimeException('Invalid date and time.');
    return date('Y-m-d H:i:s', $time);
}

function normalizedDate($value): ?string {
    $value = trim((string)$value);
    if ($value === '') return null;
    $date = DateTime::createFromFormat('Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) throw new RuntimeException('Invalid date.');
    return $value;
}

try {
    $updateAction = ($_POST['update_action'] ?? 'submit') === 'update' ? 'update' : 'submit';
    $id = positive_id($_POST['id'] ?? null);
    $customer = trim((string)($_POST['customer_name'] ?? ''));
    $brand = trim((string)($_POST['brand'] ?? ''));
    $model = trim((string)($_POST['model'] ?? ''));
    $complaint = trim((string)($_POST['complaint'] ?? ''));
    $billExecutive = trim((string)($_POST['bill_executive'] ?? ''));
    $branchLocation = isAdmin() ? trim((string)($_POST['branch_location'] ?? '')) : currentBranch();
    $fixedBy = trim((string)($_POST['fixed_by'] ?? ''));
    $repairDescription = trim((string)($_POST['repair_description'] ?? ''));
    $status = (string)($_POST['status'] ?? 'Pending');
    $allowedStatuses = ["Pending", "In Progress", "Completed", "Agent", "Pending Device", "Don't Want", "Store Devices"];
    if (!in_array($status, $allowedStatuses, true)) $status = 'Pending';

    $agentEnabled = isset($_POST['agent_enabled']) ? 1 : 0;
    $agent = $agentEnabled ? trim((string)($_POST['agent'] ?? '')) : '';
    $sendToAgent = $agentEnabled && isset($_POST['send_to_agent']) ? 1 : 0;
    $agentScheduledAt = normalizedDateTime($_POST['agent_scheduled_at'] ?? '', $sendToAgent === 1);
    $agentReceived = $agentEnabled && isset($_POST['agent_received']) ? 1 : 0;
    $agentReceivedAt = normalizedDateTime($_POST['agent_received_at'] ?? '', $agentReceived === 1);

    $warrantyExpiration = normalizedDate($_POST['warranty_expiration'] ?? '');
    $underWarranty = isset($_POST['under_warranty']) ? 'Yes' : 'No';
    $oldInvoiceNo = $underWarranty === 'Yes' ? trim((string)($_POST['old_invoice_no'] ?? '')) : '';
    $tags = trim((string)($_POST['tags'] ?? ''));
    $repairNote = trim((string)($_POST['repair_note'] ?? ''));
    $pendingDevice = isset($_POST['pending_device']) ? 1 : 0;
    $callBack = $pendingDevice && isset($_POST['call_back']) ? 1 : 0;
    $notAnswer = $pendingDevice && isset($_POST['not_answer']) ? 1 : 0;
    $callBackAt = normalizedDateTime($_POST['call_back_at'] ?? '', $pendingDevice === 1);
    $pendingNotes = $pendingDevice ? trim((string)($_POST['pending_notes'] ?? '')) : '';
    $deviceInStore = isset($_POST['device_in_store']) ? 1 : 0;
    $deviceInStoreAt = normalizedDateTime($_POST['device_in_store_at'] ?? '', $deviceInStore === 1);
    if ($updateAction === 'submit') {
        $status = 'Completed';
    } elseif ($deviceInStore === 1) {
        $status = 'Store Devices';
    } elseif ($pendingDevice === 1) {
        $status = 'Pending Device';
    } elseif ($agentEnabled === 1 && $agent !== '') {
        $status = 'Agent';
    } elseif ($fixedBy !== '') {
        $status = 'In Progress';
    } elseif ($status === 'Pending Device' || $status === 'Store Devices') {
        $status = 'Pending';
    }

    if ($customer === '' || $complaint === '' || $billExecutive === '' || $branchLocation === '') {
        throw new RuntimeException('Please complete all required repair fields.');
    }

    $conn->begin_transaction();
    $updateSql = "UPDATE repairs SET customer_name=?, brand=?, model=?, complaint=?,
        bill_executive=?, branch_location=?, fixed_by=?, repair_description=?, status=?,
        agent_enabled=?, agent=?, send_to_agent=?,
        agent_scheduled_at=?, agent_received=?, agent_received_at=?, warranty_expiration=?,
        under_warranty=?, old_invoice_no=?, tags=?, repair_note=?, pending_device=?, call_back=?,
        not_answer=?, call_back_at=?, pending_notes=?, device_in_store=?, device_in_store_at=? WHERE id=?";

    if (!isAdmin()) {
        $updateSql .= " AND branch_location=?";
    }
    $stmt = $conn->prepare($updateSql);
    $types = str_repeat('s', 9) . 'i' . 's' . 'i' . 's' . 'i' .
        str_repeat('s', 6) . 'iii' . 'ssisi';

    if (isAdmin()) {
        $stmt->bind_param($types, $customer, $brand, $model, $complaint, $billExecutive, $branchLocation,
            $fixedBy, $repairDescription, $status,
            $agentEnabled, $agent, $sendToAgent, $agentScheduledAt, $agentReceived, $agentReceivedAt,
            $warrantyExpiration, $underWarranty, $oldInvoiceNo, $tags, $repairNote, $pendingDevice,
            $callBack, $notAnswer, $callBackAt, $pendingNotes, $deviceInStore, $deviceInStoreAt, $id);
    } else {
        $currentBranch = currentBranch();
        $stmt->bind_param($types . 's', $customer, $brand, $model, $complaint, $billExecutive, $branchLocation,
            $fixedBy, $repairDescription, $status,
            $agentEnabled, $agent, $sendToAgent, $agentScheduledAt, $agentReceived, $agentReceivedAt,
            $warrantyExpiration, $underWarranty, $oldInvoiceNo, $tags, $repairNote, $pendingDevice,
            $callBack, $notAnswer, $callBackAt, $pendingNotes, $deviceInStore, $deviceInStoreAt,
            $id, $currentBranch);
    }
    $stmt->execute();

    $deleteParts = $conn->prepare("DELETE FROM repair_parts WHERE repair_id=?");
    $deleteParts->bind_param("i", $id);
    $deleteParts->execute();

    $insertPart = $conn->prepare("INSERT INTO repair_parts
        (repair_id, line_type, stock_item_id, product_name, quantity, unit_price, tax_percent, subtotal, total, unit)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach (($_POST['parts'] ?? []) as $part) {
        $productName = trim((string)($part['product_name'] ?? ''));
        if ($productName === '') continue;
        $lineType = in_array(($part['line_type'] ?? ''), ['Part', 'Service'], true) ? $part['line_type'] : 'Part';
        $stockItemId = filter_var($part['stock_item_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $stockItemId = $stockItemId === false ? null : (int)$stockItemId;
        $quantity = max(0.001, (float)($part['quantity'] ?? 1));
        $unitPrice = max(0, (float)($part['unit_price'] ?? 0));
        $taxPercent = max(0, (float)($part['tax_percent'] ?? 0));
        $subtotal = $quantity * $unitPrice;
        $total = $subtotal + ($subtotal * $taxPercent / 100);
        $unit = trim((string)($part['unit'] ?? 'Unit')) ?: 'Unit';
        $insertPart->bind_param("isisddddds", $id, $lineType, $stockItemId, $productName, $quantity,
            $unitPrice, $taxPercent, $subtotal, $total, $unit);
        $insertPart->execute();
    }

    $conn->commit();
    if ($updateAction === 'update') {
        redirect('edit_repair_new.php?id=' . $id);
    }
    redirect('view_repair_new.php?id=' . $id);
} catch (Throwable $exception) {
    if (isset($conn) && $conn->errno === 0) {
        try { $conn->rollback(); } catch (Throwable $ignored) {}
    }
    http_response_code(422);
    exit(e($exception->getMessage()));
}
