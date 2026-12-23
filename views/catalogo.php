<section aria-label="Registros">
    <h2><?= $esProducto ? 'Inventario actual' : 'Categorías registradas' ?></h2>
    <div class="scroll">
    <table>
        <thead><tr><th>Nombre</th>
            <?php if ($esProducto): ?><th>Categoría</th><th class="num">Precio</th><th class="num">Stock</th><?php endif ?>
            <th>Acciones</th>
        </tr></thead>
        <tbody>
        <?php foreach ($filas as $fila): ?>
            <tr>
                <td><?= h($fila['nombre']) ?></td>
                <?php if ($esProducto): ?>
                    <td><?= h($fila['categoria'] ?? 'Sin categoría') ?></td>
                    <td class="num"><?= h($fila['precio']) ?></td>
                    <td class="num"><?= h($fila['stock']) ?></td>
                <?php endif ?>
                <td><div class="acciones">
                    <a href="?v=<?= h($vista) ?>&amp;id=<?= h($fila['id']) ?>">Editar</a>
                    <form method="post" action="?v=<?= h($vista) ?>">
                        <input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
                        <input type="hidden" name="accion" value="eliminar">
                        <input type="hidden" name="id" value="<?= h($fila['id']) ?>">
                        <button>Eliminar</button>
                    </form>
                </div></td>
            </tr>
        <?php endforeach ?>
        <?php if (!$filas && $error === ''): ?>
            <tr><td colspan="<?= $esProducto ? '5' : '2' ?>"><?= $esProducto ? 'Aún no hay productos.' : 'Aún no hay categorías.' ?></td></tr>
        <?php endif ?>
        </tbody>
    </table>
    </div>
</section>
<section>
    <h2><?= $esProducto ? ($editando ? 'Editar producto' : 'Nuevo producto') : ($editando ? 'Editar categoría' : 'Nueva categoría') ?></h2>
    <form method="post" action="?v=<?= h($vista) ?>" data-captura>
        <input type="hidden" name="token" value="<?= h($_SESSION['token']) ?>">
        <input type="hidden" name="accion" value="guardar">
        <?php if ($editando): ?><input type="hidden" name="id" value="<?= h($form['id']) ?>"><?php endif ?>
        <label>Nombre<input name="nombre" maxlength="100" required value="<?= h($form['nombre'] ?? '') ?>"></label>
        <?php if ($esProducto): ?>
            <label>Categoría<select name="categoria_id">
                <option value="">Sin categoría</option>
                <?php foreach ($categorias as $c): ?>
                    <option value="<?= h($c['id']) ?>" <?= (string) ($form['categoria_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= h($c['nombre']) ?></option>
                <?php endforeach ?>
            </select></label>
                <label>Precio<input name="precio" type="text" inputmode="decimal" pattern="[0-9]{1,8}([.][0-9]{1,2})?" placeholder="0.00" required value="<?= h($form['precio'] ?? '') ?>"></label>
                <label>Stock<input name="stock" type="number" min="0" max="2147483647" step="1" required value="<?= h($form['stock'] ?? '') ?>"></label>
        <?php endif ?>
        <div><button><?= $editando ? 'Guardar cambios' : ($esProducto ? 'Crear producto' : 'Crear categoría') ?></button>
        <?php if ($editando): ?><a href="?v=<?= h($vista) ?>">Cancelar</a><?php endif ?></div>
    </form>
</section>
