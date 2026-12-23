<?php
declare(strict_types=1);

final class Categoria extends Modelo
{
    public function listar(): array
    {
        return $this->llamar('CALL sp_listar_categorias()', [], true);
    }

    public function obtener(int $id): array
    {
        return $this->llamar('CALL sp_obtener_categoria(?)', [[$id, PDO::PARAM_INT]], true)[0]
            ?? throw new ErrorInventario('La categoría ya no existe.');
    }

    public function guardar(?int $id, string $nombre): void
    {
        if ($id === null) {
            $this->llamar('CALL sp_crear_categoria(?)', [[$nombre, PDO::PARAM_STR]]);
            return;
        }
        $this->llamar('CALL sp_editar_categoria(?, ?)', [[$id, PDO::PARAM_INT], [$nombre, PDO::PARAM_STR]]);
    }

    public function eliminar(int $id): void
    {
        $this->llamar('CALL sp_eliminar_categoria(?)', [[$id, PDO::PARAM_INT]]);
    }
}
