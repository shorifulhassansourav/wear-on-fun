<?php
session_start();
unset($_SESSION['user_phone']);
header('Location: index.php');
exit;
?>