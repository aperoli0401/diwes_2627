<?php

/*
    Controlador: show.php
    Descripción: Muestra los detalles de un producto a partir de su id
    Parámetros en URL (método GET):
        - id - producto que quiero mostrar
*/

declare(strict_types=1);

// Carga configuración de la BD, la clase Conexion y el modelo Producto
require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Producto.php';
require_once 'models/ProductoModel.php';

// Obtengo el id del producto de la URL
// Lo convierto a entero; si no llega ningún id, vale 0
$id = (int) ($_GET['id'] ?? 0);

// Crear conexión
$db = new Conexion();

// Cargar el modelo
// Se le pasa la conexión.
$productoModel = new ProductoModel($db->getConexion());

// Obtengo los detalles del producto (incluido el nombre de su categoría)
// Devuelve un objeto con los datos, o null si el producto no existe
$producto = $productoModel->showProducto($id);

// Si no existe, preparo el mensaje que mostrará error.partial.php
if ($producto === null) {
    $error = 'El producto solicitado no existe';
}

// Carga de la vista
require_once __DIR__ . '/views/show.view.php';

// Cerrar la conexión aunque no es necesario ya que se cerrará automáticamente al finalizar el script
$db->cerrarConexion();