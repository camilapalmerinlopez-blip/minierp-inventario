<section>
    <div>
        <h2>Inventario por categoría</h2>
        <form method="get">
            <input type="hidden" name="v" value="reportes">
            <label for="minimo">Mínimo de productos</label>
            <input id="minimo" name="minimo" type="number" step="1" min="0" max="2147483647" required value="<?= h($minimo) ?>">
            <button>Aplicar</button>
        </form>
    </div>
    <div class="scroll"><table>
        <thead><tr><th>Categoría</th><th class="num">Productos</th><th class="num">Unidades en stock</th><th class="num">Valor del inventario</th></tr></thead>
        <tbody>
        <?php foreach ($filas as $fila): ?>
            <tr><td><?= h($fila['categoria']) ?></td><td class="num"><?= h($fila['productos']) ?></td>
            <td class="num"><?= h($fila['unidades']) ?></td><td class="num"><?= h($fila['valor']) ?></td></tr>
        <?php endforeach ?>
        <?php if (!$filas && $error === ''): ?><tr><td colspan="4">Ninguna categoría alcanza el mínimo indicado.</td></tr><?php endif ?>
        </tbody>
    </table></div>
</section>
