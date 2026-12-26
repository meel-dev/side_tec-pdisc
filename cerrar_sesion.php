<?php
session_start();
session_unset();//vacia la sesion
session_destroy();
header("location: login.php");
exit();
?>