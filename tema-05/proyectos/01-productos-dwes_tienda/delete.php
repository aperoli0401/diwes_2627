<?php

/*
    Controlador: delete.php
    Descripción: Elimina un producto de la tabla productos a partir de su id
                 y muestra de nuevo el listado de productos.
    Parámetros en URL (método GET):
        - id - producto que quiero eliminar
*/

declare(strict_types=1);

// Carga configuración de la BD, la clase Conexion y el modelo Producto
require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Producto.php';
require_once 'models/ProductoModel.php';

// Obtengo el id del producto de la URL
// Lo convierto a entero; si no llega ningún id, vale 0
$id = (int) ($_GET['id'] ?? 0);

// Crear conexión
$db = new Conexion();

// Cargar el modelo
// Se le pasa la conexión.
$productoModel = new ProductoModel($db->getConexion());

// Elimino el producto
// deleteProducto() devuelve true si se ha borrado una fila y false si no existía
try {

    if ($productoModel->deleteProducto($id)) {
        $notify = 'Producto eliminado correctamente';
    } else {
        $error = 'El producto que quieres eliminar no existe';
    }

} catch (Exception $e) {

    // Por ejemplo: el producto está en algún pedido (tabla linea_pedido)
    // y la clave foránea (ON DELETE RESTRICT) impide borrarlo
    $error = 'No se ha podido eliminar el producto. Es posible que esté incluido en algún pedido.';
}

// Vuelvo a obtener los productos para que el listado ya no incluya el eliminado
// Devuelve un mysqli_result
$productos = $productoModel->obtenerProductos();

// Carga de la vista index.view.php
require_once __DIR__ . '/views/index.view.php';

// Cerrar la conexión aunque no es necesario ya que se cerrará automáticamente al finalizar el script
$db->cerrarConexion();