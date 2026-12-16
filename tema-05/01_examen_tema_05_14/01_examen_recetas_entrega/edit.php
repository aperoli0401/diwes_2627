<?php

/**
 * Controlador: edit.php
 * Descripción: Permite editar el listado de los libros
 */

declare(strict_types = 1);

require_once 'config/configDB.php';
require_once 'class/Conexion.php';
require_once 'class/Receta.php';
require_once 'models/RecetaModel.php';

try{
    $db = new Conexion();
    $recetaModel = new RecetaModel($db->getConexion());

    $leer_receta = $recetaModel->readReceta((int)$_GET['id']);
    $ingredientes = $recetaModel->obtenerIngredientesReceta((int)$_GET['id']);

    require_once __DIR__ . '/views/edit.view.php';

}catch (Exception $e){
    require_once __DIR__ . '/views/error.view.php';

} finally{
    if (isset($db)){
        $db = null;
    }
}