<?php
// hash.php
$passwordToHash = 'password123';
$hash = password_hash($passwordToHash, PASSWORD_BCRYPT);

echo "Your password is: <strong>" . $passwordToHash . "</strong><br>";
echo "Your hash (copy this): <pre>" . $hash . "</pre>";
?>