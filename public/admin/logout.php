<?php
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

cerrarSesionAdministrador();
header('Location: ' . BASE_URL . '/admin/login.php');
exit;
