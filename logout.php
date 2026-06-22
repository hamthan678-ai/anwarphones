<?php
require_once __DIR__ . '/helpers.php';
require_post();
require_csrf();
$_SESSION = [];
session_destroy();
redirect("index.php");
