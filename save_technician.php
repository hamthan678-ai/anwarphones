<?php
include "db.php";
require_post();
require_csrf();

try {
    $photo = upload_image('technician_photo');
    $values = [];
    foreach (['technician_name','mobile_number','email','work_mobile','company','department','job_position','job_title','skills','branch_location','technician_status','manager','work_address','resume_details','personal_details','notes'] as $key) {
        $values[$key] = trim((string)($_POST[$key] ?? ''));
    }
    if ($values['technician_name'] === '' || $values['mobile_number'] === '') {
        throw new RuntimeException('Technician name and mobile number are required.');
    }
    if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Please enter a valid email address.');
    }
    if (!in_array($values['technician_status'], ['Active','Leave','Inactive'], true)) $values['technician_status']='Active';
    $stmt = $conn->prepare("INSERT INTO technicians
        (technician_photo, technician_name, mobile_number, email, work_mobile, company, branch_location,
         department, job_position, job_title, skills, technician_status, manager, work_address,
         resume_details, personal_details, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssssssssss", $photo, $values['technician_name'], $values['mobile_number'],
        $values['email'], $values['work_mobile'], $values['company'], $values['branch_location'],
        $values['department'], $values['job_position'], $values['job_title'], $values['skills'],
        $values['technician_status'], $values['manager'], $values['work_address'], $values['resume_details'],
        $values['personal_details'], $values['notes']);
    $stmt->execute();
    redirect('technicians.php');
} catch (Throwable $exception) {
    http_response_code(422);
    exit(e($exception->getMessage()));
}
