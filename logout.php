<?php
session_start();
session_destroy();

// Redirigir al login
header("Location: /KorePrime/login.php");
exit;