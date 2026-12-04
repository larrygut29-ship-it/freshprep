<?php
require_once 'includes/functions.php';

unset($_SESSION['customer_id'], $_SESSION['package_id'], $_SESSION['cart'], $_SESSION['last_order_id']);
session_regenerate_id(true);
flash('You have been logged out. Your cart is saved for next time.', 'info');
redirect('index.php');
