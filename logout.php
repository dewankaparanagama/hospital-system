<?php
session_start();
session_unset();
session_destroy();

//The page to go to after logging out
header("Location: login.php");
exit();
?>