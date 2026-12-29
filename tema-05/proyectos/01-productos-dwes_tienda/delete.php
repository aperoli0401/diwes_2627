<?php

/*
Controlador: delete.php
Descripción: Elimina un producto (?id=)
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

    $productoModel->deleteProducto((int) ($_GET['id'] ?? 0));

    header('Location: index.php?mensaje=eliminado');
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
