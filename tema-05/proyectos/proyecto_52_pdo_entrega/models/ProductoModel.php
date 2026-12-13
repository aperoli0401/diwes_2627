<?php

// Activa el tipado estricto
declare(strict_types=1);

/*
    Clase: ProductoModel
    Descripción: Modelo que gestiona las operaciones CRUD sobre la tabla productos
*/
class ProductoModel
{
    // Manejador de la conexión a la base de datos
    private PDO $conexion;

    /*
        Método: __construct()
        Descripción: Inicializa el modelo inyectando la conexión activa a la base de datos
        Parámetros:
            - $conexion (PDO): Objeto de conexión PDO activo
        Devuelve: void
    */
    public function __construct(PDO $conexion)
    {
        // Almacena la conexión recibida en la propiedad privada
        $this->conexion = $conexion;
    }

    /*
        Método: obtenerProductos()
        Descripción: Consulta todos los productos junto con el nombre de su categoría ordenados por ID
        Parámetros: Ninguno
        Devuelve: PDOStatement - Sentencia ya ejecutada; se recorre con foreach o fetch()
                  (cada fila llega como objeto stdClass por FETCH_OBJ)
        Lanza: RuntimeException - Envuelve la PDOException original si falla la consulta
        Nota: query() se usa porque la SQL no contiene datos del usuario; si los
              tuviera habría que usar prepare() + execute() para evitar inyección SQL.
    */
    public function obtenerProductos(): PDOStatement
    {
        try {

            // Consulta SQL para obtener todos los productos con su categoría asociada, así como las etiquetas asociadas a cada producto, ordenados por ID
            $sql = "
               SELECT
                    productos.id,
                    productos.nombre,
                    productos.descripcion,
                    categorias.nombre AS categoria,
                    productos.stock,
                    productos.precio,
                    (
                        SELECT GROUP_CONCAT(DISTINCT etiquetas.nombre ORDER BY etiquetas.nombre SEPARATOR ', ')
                        FROM productos_etiquetas
                        INNER JOIN etiquetas
                            ON productos_etiquetas.etiqueta_id = etiquetas.id
                        WHERE productos_etiquetas.producto_id = productos.id
                    ) AS etiquetas
                FROM productos
                INNER JOIN categorias
                    ON productos.categoria_id = categorias.id
                ORDER BY productos.id ASC
            ";

            // Cambia el modo de fetch por defecto a objetos anónimos (stdClass).
            // Debe hacerse ANTES de query(): el PDOStatement hereda el modo en el momento de crearse
            $this->conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);

            // Ejecuta la consulta directa y devuelve el objeto PDOStatement
            return $this->conexion->query($sql);

        } catch (PDOException $e) {

            // Relanza una excepción descriptiva si falla la consulta
            throw new RuntimeException(
                'Error al obtener los productos: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /*
        Método: obtenerCategorias()
        Descripción: Obtiene todas las categorías ordenadas alfabéticamente para poblar listas desplegables
        Parámetros: Ninguno
        Devuelve: array - Array asociativo con el id y nombre (categoria) de cada categoría
    */
    public function obtenerCategorias(): array
    {
        try {

            // Consulta SQL para obtener todas las categorías ordenadas por nombre
            $sql = "SELECT id, nombre as categoria FROM categorias ORDER BY nombre ASC";

            
            // Establecer tipo fectch para obtener un array asociativo con id => categoria
            $this->conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_KEY_PAIR);

            // Ejecuta la consulta directa al no requerir parámetros de entrada
            $resultado = $this->conexion->query($sql);
            

            // Con FETCH_KEY_PAIR, fetchAll() devuelve [id => categoria, ...]
            return $resultado->fetchAll();

        } catch (PDOException $e) {

            // Relanza una excepción descriptiva si falla la consulta de categorías
            throw new Exception(
                'Error al obtener las categorias: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    
    /*
        Método: obtenerEtiquetas()
        Descripción: Obtiene todas las etiquetas ordenadas alfabéticamente para poblar listas de checkboxes
        Parámetros: Ninguno
        Devuelve: array - Array asociativo con el id y nombre (etiqueta) de cada etiqueta
    */
    public function obtenerEtiquetas(): array
    {
        try {

            // Consulta SQL para obtener todas las etiquetas ordenadas por nombre
            $sql = "SELECT id, nombre as etiqueta FROM etiquetas ORDER BY nombre ASC";

            // Modo de fetch KEY_PAIR (id => etiqueta); se fija antes de query() para que el
            // PDOStatement lo herede (si se fija después, no afecta a la sentencia ya creada)
            $this->conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_KEY_PAIR);

            // Ejecuta la consulta directa al no requerir parámetros de entrada
            $resultado = $this->conexion->query($sql);

            // Devuelve [id => etiqueta, ...]
            return $resultado->fetchAll();

        } catch (PDOException $e) {

            // Relanza una excepción descriptiva si falla la consulta de etiquetas
            throw new Exception(
                'Error al obtener las etiquetas: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /*
        Método: createProducto()
        Descripción: Inserta un producto y sus etiquetas (tabla intermedia productos_etiquetas)
                     dentro de UNA ÚNICA TRANSACCIÓN.
        Parámetros:
            - $producto (Producto): Objeto con los datos del nuevo producto a insertar
            - $etiquetas (array): IDs de las etiquetas asignadas (puede estar vacío)
        Devuelve: bool - true si todo se confirmó (commit)
        Lanza: RuntimeException - Si algo falla, tras deshacer los cambios (rollBack)

        Por qué una transacción:
            Añadir un producto implica DOS tipos de INSERT dependientes:
              1) una fila en productos
              2) N filas en productos_etiquetas (una por etiqueta), que necesitan el id
                 autogenerado en (1).
            Si fallara el paso 2 (p. ej. etiqueta inexistente -> error de clave foránea)
            sin transacción quedaría un producto sin sus etiquetas (datos inconsistentes).
            Con transacción es "todo o nada" (atomicidad).

        Flujo:
            beginTransaction() -> INSERT producto -> lastInsertId() -> INSERT etiquetas
            (bucle) -> commit()      |   ante PDOException -> rollBack()
    */
    public function createProducto(Producto $producto, array $etiquetas):bool
    {

        try {

            // Desactiva el autocommit: los cambios no son definitivos hasta llamar a commit()
            $this->conexion->beginTransaction();

            // Plantilla SQL parametrizada para insertar un nuevo producto
            $prepare_sql = '
            INSERT INTO productos (
                nombre,
                descripcion,
                precio,
                stock,
                categoria_id
            ) VALUES ( 
                :nombre, 
                :descripcion, 
                :precio, 
                :stock, 
                :categoria_id
            )
        ';
        
        // Prepara la sentencia SQL y obtiene el objeto PDOStatement
        $stmt = $this->conexion->prepare($prepare_sql);

        // Vincula con bindValue() el VALOR actual de cada dato al marcador con nombre (:nombre...).
        // El tercer argumento indica el tipo PDO. El precio se envía como PARAM_STR porque PDO
        // no tiene tipo decimal y así se evitan errores de redondeo de float en columnas DECIMAL.
        $stmt->bindValue(':nombre', $producto->nombre, PDO::PARAM_STR);
        $stmt->bindValue(':descripcion', $producto->descripcion, PDO::PARAM_STR);
        $stmt->bindValue(':precio', $producto->precio, PDO::PARAM_STR);
        $stmt->bindValue(':stock', $producto->stock, PDO::PARAM_INT);
        $stmt->bindValue(':categoria_id', $producto->categoria_id, PDO::PARAM_INT);

        // Ejecuta la sentencia preparada
        $stmt->execute();

        // Obtiene el ID autogenerado del producto recién insertado (necesario para la tabla intermedia).
        // Es válido dentro de la transacción aunque todavía no se haya hecho commit.
        $producto_id = (int) $this->conexion->lastInsertId();

        // Inserta las etiquetas asociadas al producto en la tabla intermedia productos_etiquetas
        $insert_etiqueta_sql = '
            INSERT INTO productos_etiquetas (producto_id, etiqueta_id)
            VALUES (:producto_id, :etiqueta_id)
        ';
        $stmt_etiqueta = $this->conexion->prepare($insert_etiqueta_sql);
        
        // Aquí se usa bindParam() (vincula por REFERENCIA a la variable, no a su valor):
        // la sentencia se prepara una vez y se ejecuta varias veces cambiando solo la variable
        $stmt_etiqueta->bindParam(':producto_id', $producto_id, PDO::PARAM_INT);
        $etiqueta_id_param = 0;
        $stmt_etiqueta->bindParam(':etiqueta_id', $etiqueta_id_param, PDO::PARAM_INT);

        // Una ejecución (una fila en productos_etiquetas) por cada etiqueta seleccionada
        foreach ($etiquetas as $etiqueta_id) {
            $etiqueta_id_param = (int) $etiqueta_id;
            $stmt_etiqueta->execute();
        }

        // Confirma la transacción: producto y etiquetas se hacen permanentes a la vez
        $this->conexion->commit();

        return true;

        } catch (PDOException $e) {
            // PDOException la lanza PDO (ERRMODE_EXCEPTION) ante cualquier fallo SQL.
            // Revierte la transacción: se descarta el producto y las etiquetas ya insertadas.
            // Se comprueba inTransaction() porque rollBack() sin transacción activa lanza otra excepción
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            
            // Relanza una excepción descriptiva si falla la inserción
            throw new RuntimeException(
                'Error al añadir nuevo producto: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /*
        Método: readProducto()
        Descripción: Obtiene un producto por su id (lo usa la edición)
        Parámetros:
            - $id (int): id del producto
        Devuelve: Producto, o null si no existe
    */
    public function readProducto(int $id): ?Producto
    {
        try {
            $stmt = $this->conexion->prepare('
                SELECT id, nombre, descripcion, precio, stock, categoria_id
                FROM productos WHERE id = :id LIMIT 1
            ');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            // La fila se devuelve como un objeto de la clase Producto
            $stmt->setFetchMode(PDO::FETCH_CLASS, 'Producto');

            // fetch() devuelve false si no hay fila; lo convertimos en null
            // para respetar el tipo de retorno ?Producto
            $producto = $stmt->fetch();
            return $producto ?: null;

        } catch (PDOException $e) {
            throw new RuntimeException('Error al leer el producto: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    /*
        Método: obtenerEtiquetasProducto()
        Descripción: Obtiene los ids de las etiquetas de un producto (para marcar los checkboxes)
        Parámetros:
            - $id (int): id del producto
        Devuelve: array - por ejemplo [1, 2]
    */
    public function obtenerEtiquetasProducto(int $id): array
    {
        try {
            $stmt = $this->conexion->prepare('SELECT etiqueta_id FROM productos_etiquetas WHERE producto_id = :id');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            // FETCH_COLUMN devuelve un array simple con los valores de la primera columna
            return $stmt->fetchAll(PDO::FETCH_COLUMN);

        } catch (PDOException $e) {
            throw new RuntimeException('Error al obtener las etiquetas del producto: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    /*
        Método: updateProducto()
        Descripción: Actualiza un producto y sus etiquetas en una única transacción
        Parámetros:
            - $producto (Producto): datos nuevos
            - $id (int): id del producto a modificar
            - $etiquetas (array): ids de las etiquetas marcadas (puede estar vacío)
        Devuelve: bool - true si se hizo commit
    */
    public function updateProducto(Producto $producto, int $id, array $etiquetas): bool
    {
        try {
            // 1. Inicio de la transacción
            $this->conexion->beginTransaction();

            // 2. Actualiza los datos del producto
            $stmt = $this->conexion->prepare('
                UPDATE productos SET
                    nombre = :nombre,
                    descripcion = :descripcion,
                    precio = :precio,
                    stock = :stock,
                    categoria_id = :categoria_id,
                    update_up = CURRENT_TIMESTAMP
                WHERE id = :id
            ');
            $stmt->bindValue(':nombre', $producto->nombre, PDO::PARAM_STR);
            $stmt->bindValue(':descripcion', $producto->descripcion, PDO::PARAM_STR);
            $stmt->bindValue(':precio', $producto->precio, PDO::PARAM_STR);
            $stmt->bindValue(':stock', $producto->stock, PDO::PARAM_INT);
            $stmt->bindValue(':categoria_id', $producto->categoria_id, PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            // 3. Borra las etiquetas anteriores
            $stmt_borrar = $this->conexion->prepare('DELETE FROM productos_etiquetas WHERE producto_id = :id');
            $stmt_borrar->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt_borrar->execute();

            // 4. Inserta las etiquetas marcadas ahora
            $stmt_etiqueta = $this->conexion->prepare('
                INSERT INTO productos_etiquetas (producto_id, etiqueta_id)
                VALUES (:producto_id, :etiqueta_id)
            ');
            $etiqueta_id_param = 0;
            $stmt_etiqueta->bindParam(':producto_id', $id, PDO::PARAM_INT);
            $stmt_etiqueta->bindParam(':etiqueta_id', $etiqueta_id_param, PDO::PARAM_INT);

            foreach ($etiquetas as $etiqueta_id) {
                $etiqueta_id_param = (int) $etiqueta_id;
                $stmt_etiqueta->execute();
            }

            // 5. Todo ha ido bien: se confirman los cambios
            $this->conexion->commit();
            return true;

        } catch (PDOException $e) {
            // Si algo falla se deshace todo
            if ($this->conexion->inTransaction()) {
                $this->conexion->rollBack();
            }
            throw new RuntimeException('Error al actualizar el producto: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    /*
        Método: showProducto()
        Descripción: Obtiene todos los datos de un producto, con el nombre de la categoría y sus etiquetas
        Parámetros:
            - $id (int): id del producto
        Devuelve: object (stdClass), o null si no existe
    */
    public function showProducto(int $id): ?object
    {
        try {
            $sql = "
                SELECT
                    productos.id,
                    productos.nombre,
                    productos.descripcion,
                    categorias.nombre AS categoria,
                    productos.stock,
                    productos.precio,
                    (
                        SELECT GROUP_CONCAT(DISTINCT etiquetas.nombre ORDER BY etiquetas.nombre SEPARATOR ', ')
                        FROM productos_etiquetas
                        INNER JOIN etiquetas ON productos_etiquetas.etiqueta_id = etiquetas.id
                        WHERE productos_etiquetas.producto_id = productos.id
                    ) AS etiquetas
                FROM productos
                INNER JOIN categorias ON productos.categoria_id = categorias.id
                WHERE productos.id = :id
            ";
            $stmt = $this->conexion->prepare($sql);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $producto = $stmt->fetch(PDO::FETCH_OBJ);
            return $producto ?: null;

        } catch (PDOException $e) {
            throw new RuntimeException('Error al mostrar el producto: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    /*
        Método: deleteProducto()
        Descripción: Elimina un producto. Sus etiquetas se borran solas (ON DELETE CASCADE)
        Parámetros:
            - $id (int): id del producto
        Devuelve: bool - true si se borró alguna fila
    */
    public function deleteProducto(int $id): bool
    {
        try {
            $stmt = $this->conexion->prepare('DELETE FROM productos WHERE id = :id LIMIT 1');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->rowCount() > 0;

        } catch (PDOException $e) {
            // 23000 = violación de una restricción (el producto está en linea_pedido)
            $mensaje = $e->getCode() === '23000'
                ? 'No se puede eliminar: el producto forma parte de algún pedido.'
                : 'Error al eliminar el producto: ' . $e->getMessage();
            throw new RuntimeException($mensaje, (int) $e->getCode(), $e);
        }
    }

    /*
        Método: orderProductos()
        Descripción: Listado de productos ordenado por la columna indicada
        Parámetros:
            - $criterio (int): 1 id, 2 nombre, 3 descripción, 4 categoría,
                               5 etiquetas, 6 stock, 7 precio
        Devuelve: PDOStatement
        Ojo: el número de ORDER BY es la POSICIÓN de la columna en el SELECT,
             por eso aquí etiquetas va antes que stock y precio.
    */
    public function orderProductos(int $criterio): PDOStatement
    {
        // ORDER BY no admite marcadores, así que se valida el número antes de concatenarlo
        if ($criterio < 1 || $criterio > 7) {
            $criterio = 1;
        }

        try {
            $sql = "
                SELECT
                    productos.id,
                    productos.nombre,
                    productos.descripcion,
                    categorias.nombre AS categoria,
                    (
                        SELECT GROUP_CONCAT(DISTINCT etiquetas.nombre ORDER BY etiquetas.nombre SEPARATOR ', ')
                        FROM productos_etiquetas
                        INNER JOIN etiquetas ON productos_etiquetas.etiqueta_id = etiquetas.id
                        WHERE productos_etiquetas.producto_id = productos.id
                    ) AS etiquetas,
                    productos.stock,
                    productos.precio
                FROM productos
                INNER JOIN categorias ON productos.categoria_id = categorias.id
                ORDER BY $criterio ASC
            ";
            $this->conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
            return $this->conexion->query($sql);

        } catch (PDOException $e) {
            throw new RuntimeException('Error al ordenar los productos: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    /*
        Método: filterProductos()
        Descripción: Busca una expresión en cualquier campo del listado, incluidas las etiquetas
        Parámetros:
            - $expresion (string): texto a buscar
        Devuelve: PDOStatement
    */
    public function filterProductos(string $expresion): PDOStatement
    {
        try {
            // La consulta se envuelve en una tabla derivada (listado) para poder
            // usar los alias categoria y etiquetas en el WHERE
            $sql = "
                SELECT * FROM (
                    SELECT
                        productos.id,
                        productos.nombre,
                        productos.descripcion,
                        categorias.nombre AS categoria,
                        (
                            SELECT GROUP_CONCAT(DISTINCT etiquetas.nombre ORDER BY etiquetas.nombre SEPARATOR ', ')
                            FROM productos_etiquetas
                            INNER JOIN etiquetas ON productos_etiquetas.etiqueta_id = etiquetas.id
                            WHERE productos_etiquetas.producto_id = productos.id
                        ) AS etiquetas,
                        productos.stock,
                        productos.precio
                    FROM productos
                    INNER JOIN categorias ON productos.categoria_id = categorias.id
                ) AS listado
                WHERE CONCAT_WS(' ', id, nombre, descripcion, categoria, etiquetas, stock, precio) LIKE :expresion
                ORDER BY id ASC
            ";
            $this->conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
            $stmt = $this->conexion->prepare($sql);
            // Los comodines % van en el valor, nunca dentro de la SQL
            $stmt->bindValue(':expresion', '%' . $expresion . '%', PDO::PARAM_STR);
            $stmt->execute();
            return $stmt;

        } catch (PDOException $e) {
            throw new RuntimeException('Error al filtrar los productos: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }
}