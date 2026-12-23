<?php
declare(strict_types=1);

final class Reporte extends Modelo
{
    public function porCategoria(int $minimo): array
    {
        return $this->llamar('CALL sp_reporte_por_categoria(?)', [[$minimo, PDO::PARAM_INT]], true);
    }

    public function bitacora(): array
    {
        return $this->llamar('CALL sp_consultar_bitacora()', [], true);
    }
}
