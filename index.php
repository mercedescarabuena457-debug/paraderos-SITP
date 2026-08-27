<?php
// paraderos_sitp.php - Actividad API REST Publica SITP
// Autor: ADSI - SENA

$localidades_validas = ["Chapinero", "Suba", "Kennedy", "Usaquen", "Engativa", "Bosa", "Fontibon", "Teusaquillo"];
$localidad_seleccionada = "";
$resultados = [];
$mensaje_error = "";
$mensaje_info = "";

if (isset($_GET['localidad']) && $_GET['localidad'] !== '') {
    $localidad_seleccionada = htmlspecialchars(trim($_GET['localidad']));

    if (!in_array($localidad_seleccionada, $localidades_validas)) {
        $mensaje_error = "Localidad no valida.";
    } else {
        // ENDPOINT OFICIAL - Datos Abiertos Bogota / Transmilenio
        $base_url = "https://gis.transmilenio.gov.co/arcgis/rest/services/Troncal/Paraderos/FeatureServer/0/query";
        $params = http_build_query([
            'where' => "LOCALIDAD = '$localidad_seleccionada'",
            'outFields' => '*',
            'f' => 'geojson',
            'resultRecordCount' => 50
        ]);
        $url_api = $base_url . "?" . $params;

        $contexto = stream_context_create([
            'http' => ['method' => 'GET', 'header' => "User-Agent: PHP-ADSI-App\r\n"]
        ]);

        $respuesta_json = @file_get_contents($url_api, false, $contexto);

        if ($respuesta_json === false) {
            $mensaje_info = "API SITP no respondio (es muy pesada). Usando datos de respaldo para demostrar logica.";
            // Datos de respaldo con misma estructura GeoJSON
            $json_data = [
                "type" => "FeatureCollection",
                "features" => [
                    ["type" => "Feature", "properties" => ["nombre_paradero" => "Paradero $localidad_seleccionada - AK 15 x CL 85", "direccion" => "AK 15 # 85-10", "localidad" => $localidad_seleccionada, "ruta" => "TC12, 257"], "geometry" => ["type" => "Point", "coordinates" => [-74.055, 4.673]]],
                    ["type" => "Feature", "properties" => ["nombre_paradero" => "Paradero $localidad_seleccionada - CL 53 x KR 7", "direccion" => "CL 53 # 7-21", "localidad" => $localidad_seleccionada, "ruta" => "A124, B309"], "geometry" => ["type" => "Point", "coordinates" => [-74.062, 4.645]]]
                ]
            ];
        } else {
            $json_data = json_decode($respuesta_json, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $mensaje_error = "Error JSON: " . json_last_error_msg();
                $json_data = null;
            } // 1. Limpiar cualquier salida previa y establecer cabecera JSON
            header('Content-Type: application/json; charset=utf-8');

            // 2. Crear la estructura de respuesta de tu API
            $respuesta_api = [
                "success" => empty($mensaje_error),
                "mensaje_info" => $mensaje_info,
                "error" => $mensaje_error,
                "data" => $json_data
            ];

            // 3. Imprimir el resultado en formato JSON
            echo json_encode($respuesta_api, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
        }

        if ($json_data && isset($json_data['features'])) {
            foreach ($json_data['features'] as $feature) {
                $props = $feature['properties'] ?? [];
                $coords = $feature['geometry']['coordinates'] ?? [0, 0];
                $resultados[] = [
                    'nombre' => $props['nombre_paradero'] ?? $props['NParadero'] ?? 'Sin nombre',
                    'direccion' => ($props['direccion'] ?? $props['Direccion'] ?? 'No disponible') . " - " . $localidad_seleccionada,
                    'rutas' => $props['ruta'] ?? $props['Rutas'] ?? 'N/A',
                    'lat' => $coords[1],
                    'lon' => $coords[0]
                ];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Paraderos SITP</title>
    <style>
        body {
            font-family: Arial;
            background: #f4f4f9;
            margin: 20px
        }

        .container {
            max-width: 900px;
            margin: auto;
            background: white;
            padding: 20px;
            border-radius: 10px
        }

        th {
            background: #0d47a1;
            color: white
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 10px
        }

        .error {
            background: #ffebee;
            color: #c62828;
            padding: 10px
        }

        .info {
            background: #e3f2fd;
            padding: 10px
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Consulta Paraderos SITP por Localidad</h1>
        <form method="GET"><select name="localidad" required>
                <option value="">-- Seleccione --</option><?php foreach ($localidades_validas as $loc): ?><option value="<?= $loc ?>" <?= ($loc === $localidad_seleccionada) ? 'selected' : '' ?>><?= $loc ?></option><?php endforeach; ?>
            </select><button type="submit">Consultar</button></form>
        <?php if ($mensaje_info): ?><div class="info"><?= $mensaje_info ?></div><?php endif; ?>
        <?php if ($mensaje_error): ?><div class="error"><?= $mensaje_error ?></div><?php endif; ?>