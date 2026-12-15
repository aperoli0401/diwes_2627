<?php

/*
    Controlador: edit.php
    Descripción: Muestra el formulario de edición con los datos actuales del producto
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

    $producto = $productoModel->readProducto($id);

    if ($producto === null) {
        throw new RuntimeException('El producto no existe.');
    }

    // Datos necesarios para el desplegable y los checkboxes
    $categorias = $productoModel->obtenerCategorias();
    $etiquetas = $productoModel->obtenerEtiquetas();
    $etiquetasProducto = $productoModel->obtenerEtiquetasProducto($id);

    require_once __DIR__ . '/views/edit.view.php';

} catch (Exception $e) {
    // Cualquier error se muestra en la vista de error
    require_once __DIR__ . '/views/error.view.php';

} finally {
    // Cierra la conexión si llegó a abrirse
    if (isset($db)) {
        $db = null;
    }
}