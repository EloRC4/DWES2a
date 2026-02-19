<?php
require 'vendor/autoload.php';
require 'SimplePdo.php';
use Phpml\Math\Statistic\Mean;

$dsn      = 'mysql:host=localhost;dbname=flightapi;charset=utf8';
$username = 'flightuser';
$password = 'FlightPass2024!';

Flight::register('db', 'SimplePdo', [$dsn, $username, $password]);

Flight::group('/lugares', function(\flight\net\Router $router) {

    $router->get('', function() {
        $db    = Flight::db();
        $lista = $db->query("SELECT * FROM lugares")->fetchAll();
        Flight::json(['success' => true, 'total' => count($lista), 'data' => $lista]);
    });

    $router->get('/@id', function($id) {
        $db    = Flight::db();
        $lugar = $db->query("SELECT * FROM lugares WHERE id = ?", [$id])->fetch();
        if ($lugar) {
            Flight::json(['success' => true, 'data' => $lugar]);
        } else {
            Flight::halt(404, json_encode(['success' => false, 'error' => "Lugar con id=$id no encontrado"]));
        }
    });

    $router->post('', function() {
        $db     = Flight::db();
        $r      = Flight::request();
        $zona   = $r->data->zona;
        $tipo   = $r->data->tipo;
        $nombre = $r->data->nombre;

        if (empty($zona) || empty($tipo) || empty($nombre)) {
            Flight::halt(422, json_encode(['success' => false, 'error' => 'Los campos zona, tipo y nombre son obligatorios']));
        }

        $db->query("INSERT INTO lugares (zona, tipo, nombre) VALUES (?, ?, ?)", [$zona, $tipo, $nombre]);
        $id    = $db->lastInsertId();
        $nuevo = $db->query("SELECT * FROM lugares WHERE id = ?", [$id])->fetch();
        Flight::json(['success' => true, 'data' => $nuevo], 201);
    });
});

Flight::route('GET /importar', function() {
    $db       = Flight::db();
    $response = file_get_contents('https://dummyjson.com/recipes?limit=5');
    $data     = json_decode($response, true);

    $importados = [];
    foreach ($data['recipes'] as $item) {
        $zona   = $item['cuisine'] ?? 'Internacional';
        $tipo   = ucfirst($item['mealType'][0] ?? 'gastronómico');
        $nombre = $item['name'];

        $db->query("INSERT INTO lugares (zona, tipo, nombre) VALUES (?, ?, ?)", [$zona, $tipo, $nombre]);
        $importados[] = ['id' => $db->lastInsertId(), 'zona' => $zona, 'tipo' => $tipo, 'nombre' => $nombre];
    }

    Flight::json([
        'success'         => true,
        'mensaje'         => 'Lugares gastronómicos importados desde DummyJSON recipes',
        'total_importado' => count($importados),
        'data'            => $importados
    ]);
});

Flight::route('GET /tiempo', function() {
    $db       = Flight::db();
    $url      = 'https://api.open-meteo.com/v1/forecast?latitude=43.36&longitude=-5.84&current=temperature_2m,wind_speed_10m,precipitation&timezone=Europe/Madrid';
    $response = @file_get_contents($url);

    if ($response === false) {
        Flight::halt(500, json_encode(['error' => 'No se pudo obtener el clima']));
    }

    $meteo       = json_decode($response, true);
    $current     = $meteo['current'] ?? [];
    $temperatura = $current['temperature_2m'] ?? 'N/A';
    $viento      = $current['wind_speed_10m'] ?? 'N/A';
    $lluvia      = $current['precipitation'] ?? 0;

    $tipoRecomendado = $lluvia > 0 ? 'histórico' : 'turístico';
    $lugares = $db->query("SELECT * FROM lugares WHERE tipo = ?", [$tipoRecomendado])->fetchAll();

    Flight::json([
        'success'              => true,
        'fuente'               => 'open-meteo.com',
        'tiempo_oviedo'        => [
            'temperatura_c' => $temperatura,
            'viento_kmh'    => $viento,
            'lluvia_mm'     => $lluvia,
        ],
        'recomendacion'        => "Con este tiempo se recomienda visitar lugares de tipo: $tipoRecomendado",
        'lugares_recomendados' => $lugares
    ]);
});

Flight::route('GET /estadisticas', function() {
    $db = Flight::db();

    // Solo zonas originales de Asturias para el análisis
    $lugares = $db->query(
        "SELECT * FROM lugares WHERE zona IN ('Occidente','Centro','Oriente')"
    )->fetchAll();

    if (empty($lugares)) {
        Flight::halt(404, json_encode(['error' => 'No hay lugares para analizar']));
    }

    // Contar por zona
    $porZona = ['Occidente' => 0, 'Centro' => 0, 'Oriente' => 0];
    foreach ($lugares as $l) {
        $porZona[$l['zona']]++;
    }

    // Contar por tipo
    $porTipo = [];
    foreach ($lugares as $l) {
        $porTipo[$l['tipo']] = ($porTipo[$l['tipo']] ?? 0) + 1;
    }

    // Media con PHP-ML
    $conteosZona = array_values($porZona);
    $conteosTipo = array_values($porTipo);
    $mediaZona   = round(Mean::arithmetic($conteosZona), 2);
    $mediaTipo   = round(Mean::arithmetic($conteosTipo), 2);

    // Desviación típica
    $varianzaZona   = array_sum(array_map(fn($v) => ($v - $mediaZona) ** 2, $conteosZona)) / count($conteosZona);
    $desviacionZona = round(sqrt($varianzaZona), 2);

    // Correlación de Pearson
    $zonaMap = ['Occidente' => 1, 'Centro' => 2, 'Oriente' => 3];
    $xVals   = array_map(fn($l) => (float)$zonaMap[$l['zona']], $lugares);
    $yVals   = array_fill(0, count($lugares), 1.0);
    $n       = count($xVals);
    $sumX    = array_sum($xVals);
    $sumY    = array_sum($yVals);
    $sumXY   = array_sum(array_map(fn($x, $y) => $x * $y, $xVals, $yVals));
    $sumX2   = array_sum(array_map(fn($x) => $x ** 2, $xVals));
    $sumY2   = array_sum(array_map(fn($y) => $y ** 2, $yVals));
    $num     = ($n * $sumXY) - ($sumX * $sumY);
    $den     = sqrt((($n * $sumX2) - $sumX ** 2) * (($n * $sumY2) - $sumY ** 2));
    $pearson = ($den != 0) ? round($num / $den, 4) : 0;

    // Regresión lineal PHP-ML con exactamente 3 muestras garantizadas
    $samples   = [[1], [2], [3]]; // Occidente, Centro, Oriente
    $targets   = [$porZona['Occidente'], $porZona['Centro'], $porZona['Oriente']];
    $regresion = new \Phpml\Regression\LeastSquares();
    $regresion->train($samples, $targets);
    $estimadoCentro = round($regresion->predict([2]), 2);

    Flight::json([
        'success'             => true,
        'total_lugares'       => count($lugares),
        'distribucion_zona'   => $porZona,
        'distribucion_tipo'   => $porTipo,
        'estadisticas_zona'   => [
            'media_phpml'       => $mediaZona,
            'desviacion_tipica' => $desviacionZona,
            'varianza'          => round($varianzaZona, 2),
        ],
        'estadisticas_tipo'   => [
            'media_phpml' => $mediaTipo,
        ],
        'correlacion_pearson' => [
            'valor'          => $pearson,
            'interpretacion' => 'Relación entre índice geográfico de zona y cantidad de lugares',
        ],
        'regresion_phpml'     => [
            'descripcion'       => 'Lugares estimados para zona Centro con PHP-ML LeastSquares',
            'lugares_estimados' => $estimadoCentro,
        ],
        'libreria_utilizada'  => 'PHP-ML (Machine Learning Library)'
    ]);
});

Flight::route('GET /', function() {
    Flight::json([
        'api'       => 'API REST Lugares de Asturias',
        'version'   => '1.0',
        'endpoints' => [
            'GET  /lugares'      => 'Todos los lugares de Asturias',
            'GET  /lugares/{id}' => 'Lugar por ID (404 si no existe)',
            'POST /lugares'      => 'Crear nuevo lugar',
            'GET  /importar'     => 'Importar recetas DummyJSON como lugares gastronómicos',
            'GET  /tiempo'       => 'Tiempo en Oviedo y recomendación de lugares',
            'GET  /estadisticas' => 'Estadísticas y PHP-ML',
        ]
    ]);
});

Flight::start();
