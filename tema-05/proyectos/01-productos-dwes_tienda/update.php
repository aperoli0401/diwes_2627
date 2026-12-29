<?php

/*
Controlador: update.php
Descripción: Actualiza un producto (?id=)
*/

declare(strict_types=1);

// Carga configuración de la BD, las clases y el modelo
require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Producto.php';
require_once 'models/ProductoModel.php';
require_once 'libs/validar.php';

try {
    // Conexión y modelo
    $db = new Conexion();
    $productoModel = new ProductoModel($db->getConexion());

    // Validar y recoger los datos del formulario
    $producto = validarProducto($_POST);

    $productoModel->updateProducto($producto, (int) ($_GET['id'] ?? 0));

    header('Location: index.php?mensaje=actualizado');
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
