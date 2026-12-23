<?php
function mostrarEstado(?string $json): void
{
    if ($json === null) {
        echo '—';
        return;
    }
    $dato = json_decode($json, true);
    ?>
    <?= h($dato['nombre']) ?><br>
    Categoría: <?= h($dato['categoria_id'] ?? 'Sin categoría') ?><br>
    Precio: <?= h($dato['precio']) ?><br>
    Stock: <?= h($dato['stock']) ?>
    <?php
}
?>
<section>
    <div><h2>Historial de productos</h2></div>
    <div class="scroll"><table>
        <thead><tr><th>Fecha y hora</th><th>Producto</th><th>Operación</th><th>Antes</th><th>Después</th></tr></thead>
        <tbody>
        <?php foreach ($filas as $fila): ?>
            <tr><td><?= h(substr($fila['fecha'], 0, 19)) ?></td>
                <td>#<?= h($fila['producto_origen']) ?><?php if ($fila['producto_id'] === null): ?><small>Eliminado</small><?php endif ?></td>
                <td><?= h($fila['accion']) ?></td>
                <td><?php mostrarEstado($fila['antes']); ?></td><td><?php mostrarEstado($fila['despues']); ?></td></tr>
        <?php endforeach ?>
        <?php if (!$filas && $error === ''): ?><tr><td colspan="5">Aún no hay movimientos de productos.</td></tr><?php endif ?>
        </tbody>
    </table></div>
</section>
