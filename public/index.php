<?php
declare(strict_types=1);

ini_set('display_errors', '0');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
$_SESSION['token'] ??= bin2hex(random_bytes(32));
require __DIR__ . '/../config/Conexion.php';
require __DIR__ . '/../models/Modelo.php';
require __DIR__ . '/../models/Producto.php';
require __DIR__ . '/../models/Categoria.php';
require __DIR__ . '/../models/Reporte.php';
require __DIR__ . '/../controllers/InventarioController.php';

(new InventarioController())->atender();
