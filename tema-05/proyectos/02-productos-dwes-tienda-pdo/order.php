<?php

/*
    Controlador: order.php
    Descripción: Muestra el listado ordenado por la columna elegida
*/

// Activa el tipado estricto
declare(strict_types=1);

require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Producto.php';
require_once 'models/ProductoModel.php';

// Número de columna por la que ordenar
$criterio = (int) ($_GET['criterio'] ?? 1);

$columnas = [1 => 'Id', 2 => 'Nombre', 3 => 'Descripción', 4 => 'Categoría', 5 => 'Etiquetas', 6 => 'Stock', 7 => 'Precio'];

// Si el número no es válido se ordena por Id
if (!isset($columnas[$criterio])) {
    $criterio = 1;
}

try {
    $db = new Conexion();
    $productoModel = new ProductoModel($db->getConexion());

    $productos = $productoModel->orderProductos($criterio);
    $notify = 'Productos ordenados por: ' . $columnas[$criterio];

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