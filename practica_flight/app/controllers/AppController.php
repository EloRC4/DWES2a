<?php
/**
 * Archivo: AppController.php
 * Ubicación: app/controllers/AppController.php
 * Propósito: Controlador principal. Gestiona todas las rutas,
 *            recibe las peticiones HTTP, llama al modelo y
 *            elige qué plantilla renderizar. Es la C del MVC.
 */

require_once __DIR__ . "/../models/DataModel.php"; // Importamos el modelo para poder usarlo

class AppController                                // Declaramos la clase controladora
{
    private DataModel $model;                      // Atributo: instancia del modelo de datos
    private \Latte\Engine $latte;                  // Atributo: motor de plantillas Latte

    /**
     * Constructor: recibe modelo y Latte ya creados (inyección de dependencias)
     * No los crea él mismo, los recibe desde fuera (index.php)
     * Ventaja: facilita pruebas y reduce el acoplamiento entre clases
     */
    public function __construct(DataModel $model, \Latte\Engine $latte)
    {
        $this->model = $model;                     // Guardamos el modelo en el atributo
        $this->latte = $latte;                     // Guardamos Latte en el atributo
    }

    /**
     * startSession(): Inicia la sesión PHP si no está ya activa
     * PHP no permite iniciar una sesión que ya existe, por eso comprobamos
     */
    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) // Si la sesión NO está iniciada
            session_start();                        // La iniciamos
    }

    /**
     * checkLogin(): Verifica si el usuario tiene sesión activa
     * Si no la tiene, redirige al login y devuelve false
     * Si la tiene, devuelve true y el método que lo llamó continúa
     */
    private function checkLogin(): bool
    {
        $this->startSession();                      // Nos aseguramos de que la sesión está activa
        if (empty($_SESSION['usuario'])) {          // Si no hay usuario en sesión
            Flight::redirect('/login');             // Redirigimos al login
            return false;                           // Indicamos que NO está logueado
        }
        return true;                                // Indicamos que SÍ está logueado
    }

    /**
     * index(): Controla la página principal GET /
     * Muestra el buscador y la tabla de todos los alumnos
     * Si llegan parámetros GET, realiza la búsqueda y muestra resultados
     */
    public function index(): void
    {
        if (!$this->checkLogin()) return;           // Si no está logueado, redirige y para

        $params = Flight::request()->query;         // Recogemos parámetros de la URL (?campo=&valor=)
        $campoBusqueda    = '';                     // Campo seleccionado en el buscador (vacío por defecto)
        $valorBusqueda    = '';                     // Valor introducido en el buscador (vacío por defecto)
        $resultados       = [];                     // Array de resultados (vacío por defecto)
        $mostrarResultados = false;                 // Controla si se muestra la sección de resultados

        if (!empty($params['campo']) && !empty($params['valor'])) { // Si se enviaron ambos parámetros
            $campoBusqueda    = htmlspecialchars($params['campo']);  // Saneamos el campo (anti-XSS)
            $valorBusqueda    = htmlspecialchars($params['valor']);  // Saneamos el valor (anti-XSS)
            $resultados       = $this->model->search($campoBusqueda, $valorBusqueda); // Buscamos
            $mostrarResultados = true;              // Activamos la visualización de resultados
        }

        $this->latte->render(                       // Renderizamos la plantilla index.latte
            __DIR__ . "/../../templates/index.latte", // Ruta absoluta a la plantilla
            [                                       // Array de variables que recibirá la plantilla
                'usuario'           => $_SESSION['usuario'],          // Nombre del usuario logueado
                'campos'            => $this->model->getCamposBusqueda(), // Opciones del select
                'campoBusqueda'     => $campoBusqueda,                // Para repintar el select
                'valorBusqueda'     => $valorBusqueda,                // Para repintar el input
                'resultados'        => $resultados,                   // Alumnos encontrados
                'mostrarResultados' => $mostrarResultados,            // true/false para el if
                'todos'             => $this->model->getAll(),        // Todos los alumnos del JSON
            ]
        );
    }

    /**
     * loginForm(): Muestra el formulario de login GET /login
     * Si ya hay sesión activa redirige al inicio directamente
     */
    public function loginForm(): void
    {
        $this->startSession();                      // Iniciamos sesión para poder leerla
        if (!empty($_SESSION['usuario'])) {         // Si ya hay un usuario logueado
            Flight::redirect('/');                  // Lo mandamos al inicio
            return;                                 // Salimos del método
        }
        $this->latte->render(                       // Renderizamos el formulario de login
            __DIR__ . "/../../templates/login.latte",
            ['error' => '']                         // Sin mensaje de error (primera carga)
        );
    }

    /**
     * loginPost(): Procesa el formulario de login POST /login
     * Valida el nombre y si es correcto crea la sesión
     */
    public function loginPost(): void
    {
        $this->startSession();                      // Iniciamos sesión para poder escribir en ella
        $nombre = trim(                             // trim() elimina espacios al inicio y final
            Flight::request()->data['nombre'] ?? '' // Recogemos el campo "nombre" del POST
        );

        if (empty($nombre)) {                       // Si el nombre está vacío
            $this->latte->render(                   // Repintamos el login con error
                __DIR__ . "/../../templates/login.latte",
                ['error' => 'Por favor, introduce tu nombre para continuar.']
            );
            return;                                 // Salimos sin crear sesión
        }

        if (preg_match('/[0-9]/', $nombre)) {       // Si el nombre contiene algún dígito
            $this->latte->render(                   // Repintamos el login con error
                __DIR__ . "/../../templates/login.latte",
                ['error' => 'El nombre no puede contener números.']
            );
            return;                                 // Salimos sin crear sesión
        }

        $_SESSION['usuario'] = htmlspecialchars($nombre); // Guardamos el nombre en sesión (saneado)
        Flight::redirect('/');                      // Redirigimos a la página principal
    }

    /**
     * logout(): Destruye la sesión y redirige al login GET /logout
     */
    public function logout(): void
    {
        $this->startSession();                      // Necesitamos la sesión activa para destruirla
        session_destroy();                          // Eliminamos todos los datos de la sesión
        Flight::redirect('/login');                 // Mandamos al login
    }

    /**
     * dashboard(): Muestra el formulario de inserción GET /dashboard
     * Ruta protegida: solo accesible si hay sesión activa
     */
    public function dashboard(): void
    {
        if (!$this->checkLogin()) return;           // Protegemos la ruta
        $this->latte->render(
            __DIR__ . "/../../templates/dashboard.latte",
            [
                'usuario' => $_SESSION['usuario'], // Nombre para mostrar en la cabecera
                'errores' => [],                   // Sin errores (primera carga del formulario)
                'datos'   => [],                   // Sin datos previos (formulario vacío)
            ]
        );
    }

    /**
     * dashboardPost(): Procesa el formulario de inserción POST /dashboard
     * Si hay errores repinta el formulario conservando los datos introducidos
     * Si todo es correcto inserta en JSON y redirige al inicio
     */
    public function dashboardPost(): void
    {
        if (!$this->checkLogin()) return;           // Protegemos la ruta

        $data = Flight::request()->data;            // Recogemos TODOS los campos del formulario POST

        $nuevo = [                                  // Construimos el array del nuevo alumno
            'id'     => trim($data['id']     ?? ''), // trim() quita espacios, ?? '' evita error si no existe
            'nombre' => trim($data['nombre'] ?? ''), // Nombre del alumno
            'edad'   => trim($data['edad']   ?? ''), // Edad (como string por ahora)
            'email'  => trim($data['email']  ?? ''), // Email
            'curso'  => trim($data['curso']  ?? ''), // Curso
            'asignaturas' => [                       // Sub-array con las notas (array tridimensional)
                'DWES' => is_numeric($data['dwes'] ?? '') ? (float)$data['dwes'] : null, // Si es número lo guardamos, si no null
                'DWEC' => is_numeric($data['dwec'] ?? '') ? (float)$data['dwec'] : null, // (float) convierte a decimal
                'DIW'  => is_numeric($data['diw']  ?? '') ? (float)$data['diw']  : null, // null si el campo está vacío
            ]
        ];

        if (is_numeric($nuevo['edad']))             // Si la edad es numérica
            $nuevo['edad'] = (int)$nuevo['edad'];   // La convertimos a entero para el JSON

        $errores = $this->model->insert($nuevo);    // Intentamos insertar (valida internamente)

        if (!empty($errores)) {                     // Si el modelo devolvió errores
            $this->latte->render(                   // Repintamos el formulario
                __DIR__ . "/../../templates/dashboard.latte",
                [
                    'usuario' => $_SESSION['usuario'], // Mantenemos el nombre del usuario
                    'errores' => $errores,             // Pasamos los errores a la vista
                    'datos'   => $data,                // Pasamos los datos para no perderlos
                ]
            );
            return;                                 // Salimos sin redirigir
        }

        Flight::redirect('/');                      // Éxito: vamos al inicio a ver el nuevo alumno
    }
}
