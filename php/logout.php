<?php
// php/logout.php

session_start();
session_destroy();
header("Location: /various_system/front/login.html");
exit;
?>