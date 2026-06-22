<?php
include "db.php";
require_post();
require_csrf();

try {
    $id = positive_id($_POST['id'] ?? null);
    $photo = upload_image('technician_photo', (string)($_POST['old_photo'] ?? ''));
    $values = [];
    foreach (['technician_name','mobile_number','email','work_mobile','company','branch_location','department',
        'job_position','job_title','skills','technician_status','manager','work_address','resume_details',
        'personal_details','notes'] as $key) {
        $values[$key] = trim((string)($_POST[$key] ?? ''));
    }
    if ($values['technician_name'] === '' || $values['mobile_number'] === '') {
        throw new RuntimeException('Technician name and mobile number are required.');
    }
    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Please enter a valid email address.');
    }
    if (!in_array($values['technician_status'], ['Active','Leave','Inactive'], true)) {
        $values['technician_status'] = 'Active';
    }

    $oldStmt = $conn->prepare("SELECT technician_name FROM technicians WHERE id=?");
    $oldStmt->bind_param("i", $id);
    $oldStmt->execute();
    $old = $oldStmt->get_result()->fetch_assoc();
    if (!$old) throw new RuntimeException('Technician not found.');

    $conn->begin_transaction();
    $stmt = $conn->prepare("UPDATE technicians SET technician_photo=?, technician_name=?, mobile_number=?,
        email=?, work_mobile=?, company=?, branch_location=?, department=?, job_position=?, job_title=?,
        skills=?, technician_status=?, manager=?, work_address=?, resume_details=?, personal_details=?, notes=?
        WHERE id=?");
    $stmt->bind_param("sssssssssssssssssi", $photo, $values['technician_name'], $values['mobile_number'],
        $values['email'], $values['work_mobile'], $values['company'], $values['branch_location'],
        $values['department'], $values['job_position'], $values['job_title'], $values['skills'],
        $values['technician_status'], $values['manager'], $values['work_address'], $values['resume_details'],
        $values['personal_details'], $values['notes'], $id);
    $stmt->execute();

    if (strcasecmp((string)$old['technician_name'], $values['technician_name']) !== 0) {
        $repairStmt = $conn->prepare("UPDATE repairs SET fixed_by=? WHERE LOWER(TRIM(fixed_by))=LOWER(TRIM(?))");
        $repairStmt->bind_param("ss", $values['technician_name'], $old['technician_name']);
        $repairStmt->execute();
    }
    $conn->commit();
    redirect('view_technician.php?id=' . $id);
} catch (Throwable $exception) {
    try { $conn->rollback(); } catch (Throwable $ignored) {}
    http_response_code(422);
    exit(e($exception->getMessage()));
}
