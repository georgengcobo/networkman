<?php
$password = 'admin';
$hashed = password_hash($password, PASSWORD_BCRYPT);
echo "Password: " . $password . "\n";
echo "Hash: " . $hashed . "\n";
?>
