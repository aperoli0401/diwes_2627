<?php

/*
    Controlador: delete.php
    Descripción: Elimina un producto y muestra el listado actualizado
*/

// Activa el tipado estricto
declare(strict_types=1);

require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Producto.php';
require_once 'models/ProductoModel.php';

// id recibido por GET (0 si no llega)
$id = (int) ($_GET['id'] ?? 0);

try {
    $db = new Conexion();
    $productoModel = new ProductoModel($db->getConexion());

    if ($productoModel->deleteProducto($id)) {
        $notify = 'Producto eliminado correctamente';
    } else {
        $error = 'No se ha encontrado el producto a eliminar';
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