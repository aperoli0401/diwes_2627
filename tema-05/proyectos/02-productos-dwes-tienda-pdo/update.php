<?php

/*
    Controlador: update.php
    Descripción: Recoge el formulario de edición, actualiza el producto y muestra el listado
*/

// Activa el tipado estricto
declare(strict_types=1);

require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Producto.php';
require_once 'models/ProductoModel.php';

// id recibido por GET (0 si no llega)
$id = (int) ($_GET['id'] ?? 0);

// Datos del formulario
$nombre = $_POST['nombre'] ?? '';
$descripcion = $_POST['descripcion'] ?? '';
$precio = (float) ($_POST['precio'] ?? 0);
$stock = (int) ($_POST['stock'] ?? 0);
$categoria_id = (int) ($_POST['categoria_id'] ?? 0);
$etiquetas = $_POST['etiquetas'] ?? [];

$producto = new Producto($id, $nombre, $descripcion, $precio, $stock, $categoria_id);

try {
    $db = new Conexion();
    $productoModel = new ProductoModel($db->getConexion());

    // Comprueba que el producto existe antes de actualizarlo
    if ($productoModel->readProducto($id) === null) {
        throw new RuntimeException('El producto no existe.');
    }

    if ($productoModel->updateProducto($producto, $id, $etiquetas)) {
        $notify = 'Producto actualizado correctamente';
    } else {
        $error = 'Error al actualizar el producto';
    }

    $productos = $productoModel->obtenerProductos();
    require_once __DIR__ . '/views/index.view.php';

} catch (Exception $e) {
    // Cualquier error se muestra en la vista de error
    require_once __DIR__ . '/views/error.view.php';

} finally {
    // Cierra la conexión si llegó a abrirse
    if (isset($db)) {
        $db = null;
    }
}