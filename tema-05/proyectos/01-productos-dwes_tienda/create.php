<?php

/*
Controlador: create.php
Descripción: Añade un nuevo producto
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

    $productoModel->createProducto($producto);

    header('Location: index.php?mensaje=creado');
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
