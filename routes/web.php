<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\PrestamoController;
use App\Http\Controllers\SolicitudController;
use App\Http\Middleware\VerificarPermiso;
use App\Http\Controllers\BitacoraController;


Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('inicio');

// Autenticación
Route::get('/login', [AuthController::class, 'mostrarLogin'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.procesar');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'inactividad'])
    ->name('dashboard');

// -----------  Usuarios  -----------
// ver usuarios
Route::get('/usuarios', [UsuarioController::class, 'index'])
    ->middleware([
        'auth',
        'inactividad',
        'permiso:usuarios.ver',
    ])
    ->name('usuarios.index');
    // Exportar usuarios a CSV
Route::get('/usuarios/exportar-csv', [UsuarioController::class, 'exportarCsv'])
    ->middleware([
        'auth',
        'inactividad',
        'permiso:usuarios.ver',
    ])
    ->name('usuarios.exportarCsv');
// Crear usuarios, es mas como mostrar el formulario
Route::get('/usuarios/create', [UsuarioController::class, 'create'])
    ->middleware([
        'auth',
        'inactividad',
        'permiso:usuarios.crear',
    ])
    ->name('usuarios.create');
//Guardar el usuario
Route::post('/usuarios', [UsuarioController::class, 'store'])
    ->middleware([
        'auth',
        'inactividad',
        'permiso:usuarios.crear',
    ])
    ->name('usuarios.store');

// Editar usuarios, muestra formulario de edición
Route::get('/usuarios/{usuario}/edit', [UsuarioController::class, 'edit'])
    ->middleware([
        'auth',
        'inactividad',
        'permiso:usuarios.editar',
    ])
    ->name('usuarios.edit');

// Guardar los cambios de usuario
Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])
    ->middleware([
        'auth',
        'inactividad',
        'permiso:usuarios.editar',
    ])
    ->name('usuarios.update');

//Eliminar usuarios
Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy'])
    ->middleware([
        'auth',
        'inactividad',
        'permiso:usuarios.eliminar',
    ])
    ->name('usuarios.destroy');

// -----------  Equipos  -----------
// Ver equipos
Route::get('/equipos', [EquipoController::class, 'index'])
    ->middleware(['auth', 'inactividad', 'permiso:equipos.ver'])
    ->name('equipos.index');


// Exportar equipos a CSV.
Route::get('/equipos/exportar-csv', [EquipoController::class, 'exportarCsv'])
    ->middleware(['auth', 'inactividad', 'permiso:equipos.ver'])
    ->name('equipos.exportarCsv');

// Mostrar imagen privada del equipo.
Route::get('/equipos/{equipo}/imagen', [EquipoController::class, 'imagen'])
    ->middleware([
        'auth',
        'inactividad',
        'permiso:equipos.ver'
    ])
    ->whereNumber('equipo')
    ->name('equipos.imagen');


// -----------  Categorías  -----------

Route::middleware(['auth', 'inactividad'])->group(function () {
    // Ver categorías
    Route::get('/categorias', [CategoriaController::class, 'index'])
        ->middleware('permiso:categorias.ver')
        ->name('categorias.index');
    //Crear categorías
    Route::get('/categorias/crear', [CategoriaController::class, 'create'])
        ->middleware('permiso:categorias.crear')
        ->name('categorias.create');

    Route::post('/categorias', [CategoriaController::class, 'store'])
        ->middleware('permiso:categorias.crear')
        ->name('categorias.store');
    //Editar categorías
    Route::get('/categorias/{categoria}/editar', [CategoriaController::class, 'edit'])
        ->middleware('permiso:categorias.editar')
        ->name('categorias.edit');

    Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])
        ->middleware('permiso:categorias.editar')
        ->name('categorias.update');
    //Eliminar categorías
    Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy'])
        ->middleware('permiso:categorias.eliminar')
        ->name('categorias.destroy');


});

// ----------- Crear equipos -----------

Route::get('/equipos/crear', [EquipoController::class, 'create'])
    ->middleware(['auth', 'inactividad', 'permiso:equipos.crear'])
    ->name('equipos.create');

Route::post('/equipos', [EquipoController::class, 'store'])
    ->middleware(['auth', 'inactividad', 'permiso:equipos.crear'])
    ->name('equipos.store');

// Editar equipos
Route::get('/equipos/{equipo}/editar', [EquipoController::class, 'edit'])
    ->middleware(['auth', 'inactividad', 'permiso:equipos.editar'])
    ->name('equipos.edit');

Route::put('/equipos/{equipo}', [EquipoController::class, 'update'])
    ->middleware(['auth', 'inactividad', 'permiso:equipos.editar'])
    ->name('equipos.update');

// Eliminar equipos
Route::delete('/equipos/{equipo}', [EquipoController::class, 'destroy'])
    ->middleware(['auth', 'inactividad', 'permiso:equipos.eliminar'])
    ->name('equipos.destroy');

// ----------- Proveedores -----------

Route::middleware(['auth', 'inactividad'])->group(function () {

    Route::get('/proveedores', [ProveedorController::class, 'index'])
        ->middleware('permiso:proveedores.ver')
        ->name('proveedores.index');

    Route::get('/proveedores/crear', [ProveedorController::class, 'create'])
        ->middleware('permiso:proveedores.crear')
        ->name('proveedores.create');

    Route::post('/proveedores', [ProveedorController::class, 'store'])
        ->middleware('permiso:proveedores.crear')
        ->name('proveedores.store');

    Route::get('/proveedores/{id}/editar', [ProveedorController::class, 'edit'])
        ->middleware('permiso:proveedores.editar')
        ->name('proveedores.edit');

    Route::put('/proveedores/{id}', [ProveedorController::class, 'update'])
        ->middleware('permiso:proveedores.editar')
        ->name('proveedores.update');

    Route::delete('/proveedores/{id}', [ProveedorController::class, 'destroy'])
        ->middleware('permiso:proveedores.eliminar')
        ->name('proveedores.destroy');
            // Exportar proveedores a CSV.
    Route::get('/proveedores/exportar-csv', [ProveedorController::class, 'exportarCsv'])
        ->middleware('permiso:proveedores.ver')
        ->name('proveedores.exportarCsv');
});
// ----------- Préstamos -----------

Route::middleware(['auth', 'inactividad'])->group(function () {

    // Consultar préstamos
    Route::get('/prestamos', [PrestamoController::class, 'index'])
        ->middleware('permiso:prestamos.ver')
        ->name('prestamos.index');

    // Mostrar formulario de préstamo
    Route::get('/prestamos/crear', [PrestamoController::class, 'create'])
        ->middleware('permiso:prestamos.crear')
        ->name('prestamos.create');

    // Registrar préstamo
    Route::post('/prestamos', [PrestamoController::class, 'store'])
        ->middleware('permiso:prestamos.crear')
        ->name('prestamos.store');

    // Registrar devolución
    Route::put('/prestamos/{prestamo}/devolver', [PrestamoController::class, 'devolver'])
        ->middleware('permiso:prestamos.devolver')
        ->name('prestamos.devolver');

    // Exportar préstamos a CSV
    Route::get('/prestamos/exportar-csv', [
        PrestamoController::class,
        'exportarCsv'
    ])
        ->middleware('permiso:prestamos.ver')
        ->name('prestamos.exportarCsv');
});

// -----------  Solicitudes  -----------

Route::middleware(['auth', 'inactividad'])
    ->prefix('solicitudes')
    ->name('solicitudes.')
    ->group(function () {

        // Ver solicitudes
        Route::get('/', [
            SolicitudController::class,
            'index'
        ])->name('index');

        // Mostrar formulario de solicitud
        Route::get('/crear', [
            SolicitudController::class,
            'create'
        ])
            ->middleware(VerificarPermiso::class . ':solicitudes.crear')
            ->name('create');

        // Guardar solicitud
        Route::post('/', [
            SolicitudController::class,
            'store'
        ])
            ->middleware(VerificarPermiso::class . ':solicitudes.crear')
            ->name('store');

        // Cancelar solicitudes
        Route::patch('/cancelar', [
            SolicitudController::class,
            'cancelar'
        ])
            ->middleware(VerificarPermiso::class . ':solicitudes.cancelar')
            ->name('cancelar');

        // Aprobar solicitudes
        Route::patch('/aprobar', [SolicitudController::class, 'aprobar'])
            ->middleware(VerificarPermiso::class . ':solicitudes.aprobar')
            ->name('aprobar');

        // Rechazar solicitudes
        Route::patch('/rechazar', [SolicitudController::class, 'rechazar'])
            ->middleware(VerificarPermiso::class . ':solicitudes.rechazar')
            ->name('rechazar');

        // Exportar solicitudes a CSV.
        Route::get('/exportar-csv', [SolicitudController::class, 'exportarCsv'])
            ->middleware(VerificarPermiso::class . ':reportes.ver')
            ->name('exportarCsv');
    });

        // ----------- Bitácora -----------

        Route::get('/bitacora', [BitacoraController::class, 'index'])
            ->middleware(['auth', 'inactividad', 'permiso:reportes.ver'])
            ->name('bitacora.index');

        Route::get('/bitacora/exportar-csv', [
            BitacoraController::class,
            'exportarCsv'
        ])
            ->middleware(['auth', 'inactividad', 'permiso:reportes.ver'])
            ->name('bitacora.exportarCsv');

