<?php

use Illuminate\Support\Facades\Route;

/*
 | Las rutas de los paneles las registra Filament:
 |   /app    Panel de clientes (ClientePanelProvider)
 |   /admin  Panel de administrador (AdminPanelProvider)
 */
Route::redirect('/', '/app');
