<?php
include "db.php";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $enteredPassword = $_POST["password"] ?? "";

    $stmt = $conn->prepare("SELECT id, full_name, email, password, role, branch_location, status FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    $valid = false;
    if ($user) {
        $valid = password_verify($enteredPassword, $user["password"]);
    }

    if ($valid && $user["status"] === "Active") {
        session_regenerate_id(true);
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["email"] = $user["email"];
        $_SESSION["full_name"] = $user["full_name"];
        $_SESSION["role"] = $user["role"];
        $_SESSION["branch_location"] = $user["branch_location"] ?? "";
        redirect("dashboard.php");
    }

    $_SESSION['login_error'] = 'Invalid email, password, or inactive account.';
    redirect('index.php');
}
?>
