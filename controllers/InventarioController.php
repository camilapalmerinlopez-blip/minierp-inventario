<?php
declare(strict_types=1);

final class InventarioController
{
    private const VISTAS = ['productos', 'categorias', 'reportes', 'bitacora'];

    private static function texto(array $origen, string $campo): string
    {
        $dato = $origen[$campo] ?? '';
        if (!is_string($dato)) {
            throw new ErrorInventario('El formato de los datos es inválido.');
        }
        return trim($dato);
    }

    private static function entero(string $valor, int $minimo, string $mensaje): int
    {
        $numero = filter_var($valor, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minimo, 'max_range' => 2147483647],
        ]);
        if ($numero === false) {
            throw new ErrorInventario($mensaje);
        }
        return $numero;
    }

    public function atender(): void
    {
        $producto = new Producto();
        $categoria = new Categoria();
        $reporte = new Reporte();
        $vista = $_GET['v'] ?? 'productos';
        if (!in_array($vista, self::VISTAS, true)) {
            http_response_code(404);
            echo 'Vista inexistente.';
            return;
        }

        $esProducto = $vista === 'productos';
        $modelo = $esProducto ? $producto : $categoria;
        $filas = $categorias = $form = [];
        $error = '';
        $aviso = $_SESSION['aviso'] ?? '';
        unset($_SESSION['aviso']);
        $editando = false;
        $minimo = 0;
        $metodo = $_SERVER['REQUEST_METHOD'];

        try {
            if ($metodo === 'POST') {
                if (!in_array($vista, ['productos', 'categorias'], true)) {
                    http_response_code(405);
                    header('Allow: GET');
                    throw new ErrorInventario('Esta vista es de consulta.');
                }
                if (!hash_equals($_SESSION['token'], self::texto($_POST, 'token'))) {
                    http_response_code(403);
                    throw new ErrorInventario('La sesión del formulario cambió. Vuelve a intentarlo.');
                }
                $accion = self::texto($_POST, 'accion');
                $idTexto = self::texto($_POST, 'id');
                $id = $idTexto === '' ? null : self::entero($idTexto, 1, 'Identificador inválido.');
                if ($accion === 'eliminar' && $id !== null) {
                    $modelo->eliminar($id);
                    $aviso = $esProducto ? 'Producto eliminado.' : 'Categoría eliminada.';
                } elseif ($accion === 'guardar') {
                    $form = ['id' => $id, 'nombre' => self::texto($_POST, 'nombre')];
                    $editando = $id !== null;
                    if ($esProducto) {
                        foreach (['categoria_id', 'precio', 'stock'] as $campo) {
                            $form[$campo] = self::texto($_POST, $campo);
                        }
                    }
                    if ($form['nombre'] === '' || !mb_check_encoding($form['nombre'], 'UTF-8')
                        || mb_strlen($form['nombre'], 'UTF-8') > 100) {
                        throw new ErrorInventario('Escribe un nombre de 1 a 100 caracteres.');
                    }
                    if ($esProducto) {
                        $cat = $form['categoria_id'] === '' ? null
                            : self::entero($form['categoria_id'], 1, 'Categoría inválida.');
                        if (!preg_match('/^[0-9]{1,8}([.][0-9]{1,2})?$/D', $form['precio'])) {
                            throw new ErrorInventario('Usa un precio de 0 a 99999999.99 con hasta dos decimales.');
                        }
                        $stock = self::entero($form['stock'], 0, 'El stock debe ser un entero entre 0 y 2147483647.');
                        $producto->guardar($id, $form['nombre'], $cat, $form['precio'], $stock);
                    } else {
                        $categoria->guardar($id, $form['nombre']);
                    }
                    $aviso = $esProducto ? 'Producto guardado.' : 'Categoría guardada.';
                } else {
                    throw new ErrorInventario('Acción inválida.');
                }
                $_SESSION['aviso'] = $aviso;
                header('Location: ?v=' . $vista, true, 303);
                return;
            }
            if ($metodo !== 'GET') {
                header('Allow: ' . (in_array($vista, ['productos', 'categorias'], true) ? 'GET, POST' : 'GET'));
                http_response_code(405);
                throw new ErrorInventario('Método no permitido.');
            }
            if (isset($_GET['id']) && in_array($vista, ['productos', 'categorias'], true)) {
                $id = self::entero(self::texto($_GET, 'id'), 1, 'Identificador inválido.');
                $form = $modelo->obtener($id);
                $editando = true;
            }
            if ($vista === 'reportes' && isset($_GET['minimo'])) {
                $minimo = self::entero(self::texto($_GET, 'minimo'), 0, 'El mínimo debe ser un entero no negativo.');
            }
        } catch (ErrorInventario $e) {
            $aviso = '';
            $error = $e->getMessage();
            if (http_response_code() < 400) {
                http_response_code(422);
            }
        }

        try {
            $filas = match ($vista) {
                'productos' => $producto->listar(),
                'categorias' => $categoria->listar(),
                'reportes' => $reporte->porCategoria($minimo),
                'bitacora' => $reporte->bitacora(),
            };
            if ($esProducto) {
                $categorias = $categoria->listar();
            }
        } catch (ErrorInventario $e) {
            http_response_code(503);
            $error = $e->getMessage();
        }
        require __DIR__ . '/../views/layout.php';
    }
}
