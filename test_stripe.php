<?php
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['amount' => 250, 'currency' => 'myr', 'order_type' => 'direct'];
// Bypass session check by mocking
session_start();
$_SESSION['user_id'] = 1;
require 'api/create_payment_intent.php';
