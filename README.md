# Mini-ERP: Sistema de gestión de inventario

## ¿De qué trata el proyecto?

Este proyecto académico implementa un sistema sencillo para llevar el control de los productos de un inventario. Desde el navegador se pueden registrar, consultar, editar y eliminar productos y categorías. Cada producto tiene un nombre, un precio, una cantidad disponible y, si se desea, una categoría.

**Área de trabajo: subproyecto 4 — Reportes Analíticos y Auditoría.** La idea es que, además de consultar los productos, se pueda conocer cuánto inventario hay por categoría y revisar qué cambios se han hecho.

## ¿Cómo está organizado?

Utilicé HTML, CSS y JavaScript para la parte que se ve en el navegador, PHP para procesar las solicitudes y MySQL para guardar la información. Organicé el código con MVC para que cada parte tenga una responsabilidad distinta:

- `config/`: aquí está la conexión a MySQL mediante PDO.
- `models/`: contiene las clases que se comunican con la base de datos.
- `controllers/`: recibe los datos de los formularios, los valida y decide qué operación realizar.
- `views/`: contiene las páginas de productos, categorías, reportes y bitácora.
- `public/`: es el punto de entrada del sistema. También contiene los estilos y el código JavaScript en `assets/`.
- `sql/`: contiene el archivo `inventario_db.sql`, que crea la base de datos, los procedimientos, los triggers y los permisos.
- `pruebas/`: contiene una guía de pruebas reproducibles.

## ¿Cómo funciona?

Por ejemplo, cuando guardo un producto, el controlador recibe los datos y revisa que sean válidos. Después, el modelo utiliza PDO para llamar a un procedimiento almacenado en MySQL. Si todo está bien, la base de datos guarda el producto y un trigger registra automáticamente el alta en la bitácora.

No hice consultas directas a las tablas desde PHP. Todas las operaciones se realizan mediante `CALL`. Utilicé consultas preparadas nativas, parámetros con tipos definidos y `closeCursor()` para liberar los resultados. Si ocurre un error de MySQL, el modelo muestra un mensaje comprensible sin revelar los detalles internos.

Los procedimientos manejan sus propias transacciones con `START TRANSACTION` y `COMMIT`. Si ocurre un error, utilizan `ROLLBACK` para revertir los cambios pendientes y `RESIGNAL` para comunicarlo. El nivel de aislamiento es `READ COMMITTED`, que evita leer cambios que todavía no se han confirmado.

En los reportes utilicé `GROUP BY` para agrupar por categoría, `COUNT` para contar productos, `SUM` para sumar existencias y calcular su valor, `HAVING` para filtrar por cantidad de productos y `COALESCE` para mostrar ceros cuando no hay datos. La bitácora guarda las altas, cambios y bajas de los productos, incluyendo sus datos anteriores y posteriores cuando corresponde. Si se elimina una categoría, los productos no desaparecen, sino que quedan sin categoría.

## ¿Cómo iniciar el proyecto?

Necesitas tener instalado MySQL 8.0.18 o superior y PHP 8.0 o superior con las extensiones `pdo_mysql` y `mbstring` habilitadas.

1. Clona el repositorio y abre una terminal en su raíz:

   ```bash
   git clone https://github.com/camilapalmerinlopez-blip/minierp-inventario.git
   cd minierp-inventario
   ```
2. Si es una instalación nueva, entra a MySQL como administrador:

   ```powershell
   mysql -u root -p
   ```

3. Dentro de MySQL ejecuta:

   ```sql
   SOURCE sql/inventario_db.sql;
   ```

   Guarda la contraseña aleatoria que devuelve la creación del usuario `inventario_app` y escribe `exit` para salir. Si ya tienes la base de datos y el usuario creados, no vuelvas a ejecutar el script: utiliza tu instalación y contraseña existentes.

4. En PowerShell, desde la carpeta `MiniERP`, escribe:

   ```powershell
   $env:INVENTARIO_DB_PASSWORD = Read-Host 'Contraseña de inventario_app'
   php -S 127.0.0.1:8000 -t public
   ```

5. Abre `http://127.0.0.1:8000/` en tu navegador. Mantén abierta la terminal mientras uses el sistema.

## ¿Cómo comprobar que funciona?

Puedes crear una categoría y registrar dos productos, modificar sus datos y revisar la bitácora. Después entra a Reportes y cambia el mínimo de productos para ver cómo se filtran las categorías. Intenta guardar un stock negativo para comprobar la validación y elimina una categoría para verificar que sus productos se conservan.

En `pruebas/Guia_de_pruebas.txt` están los pasos y resultados esperados, incluyendo una prueba de ROLLBACK después de una escritura, que debe hacerse únicamente en una base de prueba. Los resultados de la guía son esperados; ejecuta las pruebas en una instalación de MySQL de desarrollo. No se proporciona un servicio de producción ni datos reales.

## Arquitectura

```mermaid
flowchart LR
  B[Navegador] --> C[Controlador PHP]
  C --> M[Modelos PDO]
  M --> S[Procedimientos MySQL]
  S --> D[(Inventario)]
  D --> A[Triggers y bitácora]
  D --> R[Reporte agregado]
```

El proyecto se entrega como aplicación local de demostración académica. No cuenta con autenticación de usuarios para exposición pública; conserva `public/` como raíz web y no publiques el servidor de desarrollo en internet.

## Verificación de código

Con PHP y Node.js instalados, valida la sintaxis y utiliza la guía de pruebas para verificar la integración con MySQL.

```bash
find . -name '*.php' -exec php -l {} \;
node --check public/assets/inventario.js
```

Las contraseñas se proporcionan mediante variables de entorno y se generan durante la instalación; nunca deben guardarse en Git.
