<?php
declare(strict_types=1);

final class Producto extends Modelo
{
    public function listar(): array
    {
        return $this->llamar('CALL sp_listar_productos()', [], true);
    }

    public function obtener(int $id): array
    {
        return $this->llamar('CALL sp_obtener_producto(?)', [[$id, PDO::PARAM_INT]], true)[0]
            ?? throw new ErrorInventario('El producto ya no existe.');
    }

    public function guardar(?int $id, string $nombre, ?int $categoria, string $precio, int $stock): void
    {
        $params = [
            [$nombre, PDO::PARAM_STR],
            [$categoria, $categoria === null ? PDO::PARAM_NULL : PDO::PARAM_INT],
            [$precio, PDO::PARAM_STR],
            [$stock, PDO::PARAM_INT],
        ];
        if ($id === null) {
            $this->llamar('CALL sp_crear_producto(?, ?, ?, ?)', $params);
            return;
        }
        array_unshift($params, [$id, PDO::PARAM_INT]);
        $this->llamar('CALL sp_editar_producto(?, ?, ?, ?, ?)', $params);
    }

    public function eliminar(int $id): void
    {
        $this->llamar('CALL sp_eliminar_producto(?)', [[$id, PDO::PARAM_INT]]);
    }
}
