<?php

declare(strict_types=1);

// Comprueba los datos del formulario y devuelve un objeto Producto
function validarProducto(array $datos): Producto
{
    $nombre = trim($datos['nombre'] ?? '');
    $descripcion = trim($datos['descripcion'] ?? '');
    $precio = $datos['precio'] ?? '';
    $stock = $datos['stock'] ?? '';
    $categoria_id = (int) ($datos['categoria_id'] ?? 0);

    if ($nombre === '' || !is_numeric($precio) || $precio < 0 || !is_numeric($stock) || $stock < 0 || $categoria_id <= 0) {
        throw new Exception('Datos del formulario no válidos');
    }

    return new Producto(null, $nombre, $descripcion, (float) $precio, (int) $stock, $categoria_id);
}
