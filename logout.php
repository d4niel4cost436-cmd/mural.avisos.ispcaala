<?php
/**
 * LOGOUT.PHP - Encerra a sessão do administrador
 */
session_start();
session_unset();
session_destroy();
header('Location: login.php');
exit;
