<?php
// =====================================================
// API BACKEND EN PHP
// Recibe parámetros de búsqueda y devuelve resultados en JSON
// =====================================================

// Indicamos al navegador que la respuesta será JSON y en UTF-8
header('Content-Type: application/json; charset=utf-8');


// =====================================================
// ARRAY TRIDIMENSIONAL CON LOS DATOS
// =====================================================
$asturias_lugares = [

    // Primera clave → zona
    'Occidente' => [

        // Segunda clave → tipo de lugar
        'ciudad' => ['Avilés', 'Luarca'],
        'pueblo' => ['Cudillero', 'Tapia de Casariego'],
        'turístico' => ['Navia', 'Valdés'],
        'histórico' => ['Castropol', 'Vegadeo']
    ],

    'Oriente' => [
        'ciudad' => ['Ribadesella'],
        'pueblo' => ['Colunga', 'Lastres'],
        'turístico' => ['Llanes', 'Ribadesella'],
        'histórico' => ['Villaviciosa', 'Cabrales']
    ],

    'Centro' => [
        'ciudad' => ['Oviedo', 'Gijón'],
        'pueblo' => ['Mieres', 'Siero'],
        'turístico' => ['Oviedo', 'Luarca'],
        'histórico' => ['Grado', 'Cangas de Onís']
    ]
];


// =====================================================
// FUNCIÓN DE BÚSQUEDA
// Recorre el array y filtra según el modo elegido
// =====================================================
function buscar_lugares($array, $busqueda, $modo) {

    // Array donde se guardarán los resultados encontrados
    $resultados = [];

    // Recorremos cada zona (primer nivel)
    foreach ($array as $zona => $tipos) {

        // Recorremos cada tipo dentro de la zona
        foreach ($tipos as $tipo => $lugares) {

            // Recorremos cada lugar dentro del tipo
            foreach ($lugares as $lugar) {

                // Evaluamos según el modo de búsqueda seleccionado
                if (

                    // Buscar en la zona (clave nivel 1)
                    ($modo == 'clave1' && stripos($zona,$busqueda)!==false)

                    ||

                    // Buscar en el tipo (clave nivel 2)
                    ($modo == 'clave2' && stripos($tipo,$busqueda)!==false)

                    ||

                    // Buscar en combinación zona-tipo
                    ($modo == 'combinada' && stripos("$zona-$tipo",$busqueda)!==false)

                    ||

                    // Buscar en el nombre del lugar (contenido)
                    ($modo == 'contenido' && stripos($lugar,$busqueda)!==false)
                ){

                    // Si coincide, añadimos resultado como objeto estructurado
                    $resultados[] = [
                        "zona"=>$zona,
                        "tipo"=>$tipo,
                        "lugar"=>$lugar
                    ];
                }
            }
        }
    }

    // Devolvemos todos los resultados encontrados
    return $resultados;
}


// =====================================================
// RECIBIR PARÁMETROS DESDE AJAX
// =====================================================

// Texto a buscar enviado por la URL (GET)
$busqueda = $_GET['busqueda'] ?? '';

// Modo de búsqueda enviado por la URL (GET)
$modo     = $_GET['modo'] ?? 'contenido';


// =====================================================
// RESPUESTA FINAL
// Ejecutamos la búsqueda y devolvemos JSON
// =====================================================
echo json_encode(
    buscar_lugares($asturias_lugares,$busqueda,$modo),
    JSON_UNESCAPED_UNICODE
);
