<?php
echo password_hash("123456", PASSWORD_DEFAULT);
echo "<br><br>";
echo "ADMIN: " . password_hash("admin123", PASSWORD_DEFAULT);
echo "<br><br>";
echo "MAYORISTA: " . password_hash("mayorista123", PASSWORD_DEFAULT);