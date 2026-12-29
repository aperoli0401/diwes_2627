<?php

declare(strict_types=1);

class ProductoModel
{
    private mysqli $conexion;

    /**
     * Constructor: recibe la conexión mediante inyección de dependencias.
     */
    public function __construct(mysqli $conexion)
    {
        $this->conexion = $conexion;
    }

    // Consulta común del listado (la usan obtener y filtrar)
    private const SQL_LISTADO = '
        SELECT
            productos.id,
            productos.nombre,
            productos.descripcion,
            categorias.nombre AS categoria,
            productos.stock,
            productos.precio
        FROM productos
        INNER JOIN categorias
        ON productos.categoria_id = categorias.id
    ';

    /**
     * Obtiene todos los productos, ordenados por la columna indicada.
     */
    public function obtenerProductos(string $orden = 'id'): mysqli_result
    {
        try {
            // ORDER BY no admite "?", así que solo se permiten estas columnas
            $columnas = ['id', 'nombre', 'categoria', 'stock', 'precio'];

            if (!in_array($orden, $columnas, true)) {
                $orden = 'id';
            }

            return $this->conexion->query(self::SQL_LISTADO . " ORDER BY $orden");
        } catch (mysqli_sql_exception $e) {
            throw new Exception(
                'Error al obtener los productos: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /**
     * Obtiene los productos cuyo nombre, descripción o categoría contienen el texto.
     */
    public function filtrarProductos(string $texto): mysqli_result
    {
        try {
            $sql = self::SQL_LISTADO . '
                WHERE productos.nombre LIKE ?
                   OR productos.descripcion LIKE ?
                   OR categorias.nombre LIKE ?
                ORDER BY productos.id
            ';

            $stmt = $this->conexion->prepare($sql);
            $patron = '%' . $texto . '%';
            $stmt->bind_param('sss', $patron, $patron, $patron);
            $stmt->execute();

            return $stmt->get_result();
        } catch (mysqli_sql_exception $e) {
            throw new Exception(
                'Error al filtrar los productos: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /**
     * Obtiene todas las categorías.
     */
    public function obtenerCategorias(): array
    {
        try {
            $sql = "SELECT id, nombre as categoria FROM categorias ORDER BY nombre ASC";

            // Ejecuto Prepare
            // Devuelve un objeto de la clase mysqli_stmt
            $stmt = $this->conexion->prepare($sql);

            // Ejecuto el comando sql
            $stmt->execute();

            // Array asociativo con las categorias
            $result = $stmt->get_result();
            $temas = $result->fetch_all(MYSQLI_ASSOC);

            // devuelvo el array asociativo
            return $temas;
        } catch (mysqli_sql_exception $e) {
            throw new Exception(
                'Error al obtener las categorias: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /*
    Método: createProducto
    Descripción: Añade nuevo producto a la tabla productos
    Parámetros:
        $producto: objeto de la clase Producto
    */
    public function createProducto(Producto $producto)
    {
        try {
            $prepare_sql = '
                INSERT INTO productos (
                    id,
                    nombre,
                    descripcion,
                    precio,
                    stock,
                    categoria_id
                ) VALUES (null, ?, ?, ?, ?, ?)
            ';

            // Obtengo objeto clase mysqli_stmt
            $stmt = $this->conexion->prepare($prepare_sql);

            // Vincular parámetros con el objeto $producto
            $stmt->bind_param(
                'ssdii',
                $producto->nombre,
                $producto->descripcion,
                $producto->precio,
                $producto->stock,
                $producto->categoria_id
            );

            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            throw new Exception(
                'Error al añadir nuevo producto: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /*
    Método: readProducto ($id)
    Descripción: Obtiene en un objeto de la clase producto, todos los detalles del producto a editar
    Parámetros:
        $id producto
    Devuelve:
        Objeto de la clase producto
    */
    public function readProducto(int $id)
    {
        try {
            $prepare_sql = '
                SELECT id, nombre, descripcion, precio, stock, categoria_id
                FROM productos WHERE id = ? LIMIT 1;
            ';

            // Obtengo objeto clase mysqli_stmt
            $stmt = $this->conexion->prepare($prepare_sql);

            // Vincular parámetros con el objeto $producto
            $stmt->bind_param(
                'i',
                $id
            );

            $stmt->execute();

            $fila = $stmt->get_result()->fetch_assoc();

            // Si no existe ningún producto con ese id
            if ($fila === null) {
                return null;
            }

            // No usamos fetch_object('Producto'): ejecuta el constructor después
            // de rellenar el objeto y deja todos los atributos a null
            return new Producto(
                (int) $fila['id'],
                $fila['nombre'],
                $fila['descripcion'],
                (float) $fila['precio'],
                (int) $fila['stock'],
                (int) $fila['categoria_id']
            );
        } catch (mysqli_sql_exception $e) {
            throw new Exception(
                'Error al leer el producto: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /*
    Método: updateProducto ($producto, $id)
    Descripción: actualiza los detalles de un producto
    Parámetros:
        $producto (objeto de la clase Producto)
        $id id del producto
    */
    public function updateProducto(Producto $producto, int $id)
    {
        try {
            $prepare_sql = '
                UPDATE productos SET
                    nombre = ?,
                    descripcion = ?,
                    precio = ?,
                    stock = ?,
                    categoria_id = ?
                WHERE id = ?
            ';

            // Obtengo objeto clase mysqli_stmt
            $stmt = $this->conexion->prepare($prepare_sql);

            // Vincular parámetros con el objeto $producto
            $stmt->bind_param(
                'ssdiii',
                $producto->nombre,
                $producto->descripcion,
                $producto->precio,
                $producto->stock,
                $producto->categoria_id,
                $id
            );

            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            throw new Exception(
                'Error al actualizar el producto: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }

    /*
    Método: deleteProducto ($id)
    Descripción: elimina un producto
    */
    public function deleteProducto(int $id): bool
    {
        try {
            $stmt = $this->conexion->prepare('DELETE FROM productos WHERE id = ?');
            $stmt->bind_param('i', $id);

            return $stmt->execute();
        } catch (mysqli_sql_exception $e) {
            // Falla, por ejemplo, si el producto aparece en algún pedido
            throw new Exception(
                'Error al eliminar el producto: ' . $e->getMessage(),
                (int) $e->getCode(),
                $e
            );
        }
    }
}
