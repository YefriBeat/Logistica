<?php
/** Stub — redirige a acciones/clientes.php (accion=editar). */
if (!isset($_GET['accion']))  $_GET['accion']  = 'editar';
if (!isset($_POST['accion'])) $_POST['accion'] = 'editar';
require_once __DIR__ . '/../acciones/clientes.php';
