<?php

/*
    Alejandro Peralta Oliva
    Proyecto 3.2 - CRUD articulos

    Descripción : gestionar una matriz de productos infomáticos teniendo en cuenta los siguientes requisitos:      
*/

// Cargamos librerias
require_once 'libs/funciones_articulos.php';

// models
iniciar_sesion();

// negociado
// Solo se procesa si los datos llegan desde el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    modificar_articulo();
}

// Redirigimos al listado (así, al recargar la página, no se reenvía el formulario)
header('Location: index.php');
exit;
