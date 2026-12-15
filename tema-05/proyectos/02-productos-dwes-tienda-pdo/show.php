<?php

/*
    Controlador: show.php
    Descripción: Muestra los detalles de un producto en modo solo lectura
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

    $producto = $productoModel->showProducto($id);

    if ($producto === null) {
        throw new RuntimeException('El producto no existe.');
    }

    require_once __DIR__ . '/views/show.view.php';

} catch (Exception $e) {
    // Cualquier error se muestra en la vista de error
    require_once __DIR__ . '/views/error.view.php';

} finally {
    // Cierra la conexión si llegó a abrirse
    if (isset($db)) {
        $db = null;
    }
}