<?php

/*
Controlador: show.php
Descripción: Muestra los detalles de un producto (?id=)
*/

declare(strict_types=1);

// Carga configuración de la BD, las clases y el modelo
require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Producto.php';
require_once 'models/ProductoModel.php';

try {
    // Conexión y modelo
    $db = new Conexion();
    $productoModel = new ProductoModel($db->getConexion());

    $id = (int) ($_GET['id'] ?? 0);
    $producto = $productoModel->readProducto($id);

    if ($producto === null) {
        throw new Exception('El producto no existe');
    }

    $categorias = $productoModel->obtenerCategorias();

    require_once __DIR__ . '/views/show.view.php';
} catch (Exception $e) {
    // Cualquier error se muestra en la vista de error
    $error = $e->getMessage();
    require_once __DIR__ . '/views/error.view.php';
} finally {
    // Cerrar la conexión si se llegó a abrir
    if (isset($db)) {
        $db->cerrarConexion();
    }
}
