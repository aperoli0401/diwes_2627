<?php

/*
    Controlador: filter.php
    Descripción: Muestra los productos que contienen la expresión buscada
*/

// Activa el tipado estricto
declare(strict_types=1);

require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Producto.php';
require_once 'models/ProductoModel.php';

// Texto a buscar (sin espacios al principio ni al final)
$expresion = trim($_GET['expresion'] ?? '');

try {
    $db = new Conexion();
    $productoModel = new ProductoModel($db->getConexion());

    $productos = $productoModel->filterProductos($expresion);

    // htmlspecialchars evita que se ejecute código escrito en el buscador (XSS)
    $notify = 'Productos filtrados por: ' . htmlspecialchars($expresion);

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