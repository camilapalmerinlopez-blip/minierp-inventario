<?php
declare(strict_types=1);

final class ErrorInventario extends RuntimeException {}

abstract class Modelo
{
    private ?PDO $conexion = null;

    /** Recibe un CALL fijo y pares [valor, tipo PDO] definidos por el modelo. */
    protected function llamar(string $sql, array $parametros = [], bool $leer = false): array
    {
        try {
            $this->conexion ??= Conexion::abrir();
            $stmt = $this->conexion->prepare($sql);
            try {
                foreach ($parametros as $i => [$valor, $tipo]) {
                    $stmt->bindValue($i + 1, $valor, $tipo);
                }
                $stmt->execute();
                return $leer ? $stmt->fetchAll() : [];
            } finally {
                $stmt->closeCursor();
            }
        } catch (PDOException $e) {
            $codigo = (int) ($e->errorInfo[1] ?? 0);
            $mensaje = match ($codigo) {
                1062 => 'Ya existe una categoría con ese nombre.',
                1452 => 'La categoría seleccionada ya no existe.',
                30001 => 'Revisa los datos ingresados.',
                30002 => 'El registro ya no existe. Actualiza la lista.',
                1205, 1213 => 'Otro cambio está en curso. Vuelve a intentarlo.',
                default => 'No se pudo completar la operación. Revisa la conexión o inténtalo de nuevo.',
            };
            throw new ErrorInventario($mensaje, 0, $e);
        }
    }
}
