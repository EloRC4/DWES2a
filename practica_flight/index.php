<?php
/**
 * Archivo: index.php
 * Ubicación: raíz del proyecto
 * Propósito: Punto de entrada único de la aplicación (Front Controller).
 *            El .htaccess redirige TODAS las peticiones aquí.
 *            Aquí configuramos el framework y definimos las rutas.
 */

// ── CARGA DE CLASES ──────────────────────────────────────────────────────────
require_once __DIR__ . "/vendor/autoload.php";          // Autoload de Composer: carga Flight y Latte
require_once __DIR__ . "/app/models/DataModel.php";     // Cargamos nuestra clase DataModel
require_once __DIR__ . "/app/controllers/AppController.php"; // Cargamos nuestro controlador

// ── CONFIGURACIÓN DE LATTE ───────────────────────────────────────────────────
$latte = new \Latte\Engine();                           // Creamos el motor de plantillas Latte
$latte->setTempDirectory(__DIR__ . "/tmp");             // Carpeta donde Latte guarda las plantillas compiladas
                                                        // Latte compila .latte a PHP puro para mayor velocidad

// ── CREACIÓN DE OBJETOS (Inyección de dependencias) ─────────────────────────
$model = new DataModel(__DIR__ . "/data/datos.json");   // Modelo con la ruta al JSON
$controller = new AppController($model, $latte);        // Controlador recibe modelo y Latte

// ── DEFINICIÓN DE RUTAS ──────────────────────────────────────────────────────
// Flight::route("MÉTODO /ruta", función) asocia cada URL a un método del controlador

Flight::route("GET /", function() use ($controller) {          // Página principal
    $controller->index();                                       // Llama a index()
});

Flight::route("GET /login", function() use ($controller) {     // Mostrar formulario login
    $controller->loginForm();                                   // Llama a loginForm()
});

Flight::route("POST /login", function() use ($controller) {    // Procesar formulario login
    $controller->loginPost();                                   // Llama a loginPost()
});

Flight::route("GET /logout", function() use ($controller) {    // Cerrar sesión
    $controller->logout();                                      // Llama a logout()
});

Flight::route("GET /dashboard", function() use ($controller) { // Mostrar formulario inserción
    $controller->dashboard();                                   // Llama a dashboard()
});

Flight::route("POST /dashboard", function() use ($controller) { // Procesar formulario inserción
    $controller->dashboardPost();                                // Llama a dashboardPost()
});

// ── ARRANCAR FLIGHT ──────────────────────────────────────────────────────────
Flight::start(); // Flight lee la URL actual, busca la ruta coincidente y la ejecuta
