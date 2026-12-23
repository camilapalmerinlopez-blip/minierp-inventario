<?php
function h(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$titulos = ['productos' => 'Productos', 'categorias' => 'Categorías', 'reportes' => 'Reportes', 'bitacora' => 'Bitácora'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($titulos[$vista]) ?> · Mini-ERP</title>
    <link rel="stylesheet" href="assets/inventario.css">
    <script src="assets/inventario.js" defer></script>
</head>
<body>
<header>
    <strong>Mini-ERP</strong>
    <nav aria-label="Principal">
            <?php foreach ($titulos as $clave => $titulo): ?>
                <a href="?v=<?= h($clave) ?>" <?= $clave === $vista ? 'aria-current="page"' : '' ?>><?= h($titulo) ?></a>
            <?php endforeach ?>
        </nav>
</header>
<main>
    <h1><?= h($titulos[$vista]) ?></h1>
    <?php if ($error !== ''): ?><p role="alert"><?= h($error) ?></p><?php endif ?>
    <?php if ($aviso !== ''): ?><p role="status"><?= h($aviso) ?></p><?php endif ?>
    <?php if ($vista === 'reportes'): require __DIR__ . '/reporte.php';
    elseif ($vista === 'bitacora'): require __DIR__ . '/bitacora.php';
    else: require __DIR__ . '/catalogo.php'; endif ?>
</main>
</body>
</html>
