
<?php

session_start();

unset($_SESSION['user'], $_SESSION['coupon']);

session_regenerate_id(true);

header('Location: index.php');
exit;
