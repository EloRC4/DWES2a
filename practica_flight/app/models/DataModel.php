<?php
/**
 * Archivo: DataModel.php
 * Ubicación: app/models/DataModel.php
 * Propósito: Modelo de datos. Gestiona la lectura, escritura,
 *            búsqueda y validación sobre el archivo JSON.
 *            Forma parte del patrón MVC (la M de Model).
 */

class DataModel                          // Declaramos la clase DataModel
{
    // Atributo privado: guarda la ruta al archivo JSON
    // "private" significa que solo se puede usar dentro de esta clase
    // "string" es el tipo de dato (solo acepta cadenas de texto)
    private string $filePath;

    /**
     * Constructor: se ejecuta automáticamente al crear un objeto DataModel
     * Recibe la ruta del JSON y la almacena en $filePath
     */
    public function __construct(string $filePath)  // Método constructor, recibe la ruta
    {
        $this->filePath = $filePath;               // Guardamos la ruta en el atributo
    }

    /**
     * getAll(): Lee el archivo JSON y devuelve todos los registros
     * Retorna: array con todos los alumnos, o [] si el archivo no existe
     */
    public function getAll(): array                // Método público que devuelve un array
    {
        if (!file_exists($this->filePath))         // Si el archivo JSON no existe...
            return [];                             // ...devolvemos array vacío

        $contenido = file_get_contents($this->filePath);  // Leemos el archivo completo
        return json_decode($contenido, true) ?? [];       // Convertimos JSON a array PHP
                                                          // "true" = array asociativo
                                                          // "?? []" = si falla, array vacío
    }

    /**
     * saveAll(): Guarda el array completo en el archivo JSON
     * Es privada porque solo la usa insert() internamente
     * Retorna: true si se guardó bien, false si hubo error
     */
    private function saveAll(array $data): bool           // Solo accesible desde esta clase
    {
        $json = json_encode(                              // Convertimos el array PHP a JSON
            $data,                                        // El array a convertir
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE    // Con formato bonito y tildes
        );
        return file_put_contents($this->filePath, $json) !== false; // Escribimos y comprobamos
    }

    /**
     * search(): Busca registros que contengan $value en el campo $field
     * Búsqueda parcial e insensible a mayúsculas
     * Ejemplo: buscar "ana" en "nombre" encuentra "Ana García"
     */
    public function search(string $field, string $value): array  // Recibe campo y valor
    {
        $results = [];                                    // Array vacío para los resultados

        foreach ($this->getAll() as $item) {             // Recorremos todos los alumnos
            if (isset($item[$field])) {                  // Si el campo existe en el registro
                $itemVal   = strtolower((string)$item[$field]); // Campo del registro en minúsculas
                $searchVal = strtolower($value);                 // Valor buscado en minúsculas
                if (str_contains($itemVal, $searchVal)) {        // Si uno contiene al otro
                    $results[] = $item;                          // Lo añadimos a resultados
                }
            }
        }
        return $results;                                  // Devolvemos los encontrados
    }

    /**
     * insert(): Valida e inserta un nuevo alumno en el JSON
     * Primero valida, si hay errores los devuelve sin insertar
     * Si no hay errores, guarda y devuelve array vacío (= éxito)
     */
    public function insert(array $nuevo): array           // Recibe el nuevo alumno como array
    {
        $errores = $this->validar($nuevo);                // Ejecutamos todas las validaciones
        if (!empty($errores)) return $errores;            // Si hay errores, los devolvemos

        $all = $this->getAll();                           // Leemos todos los alumnos actuales
        $all[] = $nuevo;                                  // Añadimos el nuevo al array
        $this->saveAll($all);                             // Guardamos todo en el JSON
        return [];                                        // Devolvemos [] = inserción exitosa
    }

    /**
     * validar(): Aplica 4 tipos de validaciones a los datos recibidos
     * 1. Campos obligatorios (no vacíos, no NULL)
     * 2. Longitud adecuada de cada campo
     * 3. Sin números donde no procede / edad numérica / email válido
     * 4. Sin valores duplicados (id y email únicos)
     * Retorna: array asociativo campo => mensaje_error (vacío = sin errores)
     */
    public function validar(array $datos): array
    {
        $errores = [];                                    // Empezamos sin errores
        $all = $this->getAll();                           // Cargamos existentes para duplicados

        // ── VALIDACIÓN 1: Campos obligatorios / no NULL / no vacíos ──────────
        foreach (['id','nombre','edad','email','curso'] as $campo) {  // Para cada campo obligatorio
            if (!isset($datos[$campo])                   // Si el campo no existe en el array
                || trim((string)$datos[$campo]) === '') { // O está vacío (trim quita espacios)
                $errores[$campo] = "El campo '$campo' es obligatorio y no puede estar vacío.";
            }                                            // Guardamos el error con el campo como clave
        }

        if (!empty($errores)) return $errores;           // Si hay vacíos paramos (evita cascada)

        // ── VALIDACIÓN 2: Longitud adecuada de cada campo ────────────────────
        if (strlen($datos['id']) < 1 || strlen($datos['id']) > 10)       // ID: 1 a 10 caracteres
            $errores['id'] = "El ID debe tener entre 1 y 10 caracteres.";

        if (strlen($datos['nombre']) < 3 || strlen($datos['nombre']) > 60) // Nombre: 3 a 60
            $errores['nombre'] = "El nombre debe tener entre 3 y 60 caracteres.";

        if (strlen($datos['email']) < 5 || strlen($datos['email']) > 80)  // Email: 5 a 80
            $errores['email'] = "El email debe tener entre 5 y 80 caracteres.";

        if (strlen($datos['curso']) < 2 || strlen($datos['curso']) > 20)  // Curso: 2 a 20
            $errores['curso'] = "El curso debe tener entre 2 y 20 caracteres.";

        // ── VALIDACIÓN 3a: El nombre no puede tener dígitos ──────────────────
        if (preg_match('/[0-9]/', $datos['nombre']))     // Si encuentra algún dígito 0-9
            $errores['nombre'] = "El nombre no puede contener números.";

        // ── VALIDACIÓN 3b: La edad debe ser numérica y estar entre 16 y 99 ───
        if (!is_numeric($datos['edad'])                  // Si no es un número
            || (int)$datos['edad'] < 16                  // O es menor que 16
            || (int)$datos['edad'] > 99)                 // O es mayor que 99
            $errores['edad'] = "La edad debe ser un número entre 16 y 99.";

        // ── VALIDACIÓN 3c: El email debe tener formato válido ─────────────────
        if (empty($errores['email'])                     // Solo si no hay ya error de longitud
            && !filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) // Y el formato es inválido
            $errores['email'] = "El email no tiene un formato válido.";

        // ── VALIDACIÓN 4: Sin duplicados (id y email deben ser únicos) ────────
        foreach ($all as $item) {                        // Recorremos todos los registros
            if (strtolower($item['id']) === strtolower($datos['id']))     // Comparamos IDs
                $errores['id'] = "Ya existe un alumno con el ID '{$datos['id']}'.";

            if (strtolower($item['email']) === strtolower($datos['email'])) // Comparamos emails
                $errores['email'] = "Ya existe un alumno con el email '{$datos['email']}'.";
        }

        return $errores;    // Devolvemos los errores encontrados (vacío = todo correcto)
    }

    /**
     * getCamposBusqueda(): Devuelve los campos disponibles para el buscador
     * Excluimos "asignaturas" porque es un sub-array, no un valor simple
     */
    public function getCamposBusqueda(): array
    {
        return ['id', 'nombre', 'edad', 'email', 'curso']; // Array con los campos buscables
    }
}
