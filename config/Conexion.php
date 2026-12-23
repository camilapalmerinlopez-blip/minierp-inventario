<?php
declare(strict_types=1);

final class Conexion
{
    public static function abrir(): PDO
    {
        $host = getenv('INVENTARIO_DB_HOST') ?: 'localhost';
        $puerto = getenv('INVENTARIO_DB_PORT') ?: '3306';
        $dsn = "mysql:host=$host;port=$puerto;dbname=inventario_db;charset=utf8mb4";
        return new PDO($dsn, 'inventario_app', (string) getenv('INVENTARIO_DB_PASSWORD'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}
