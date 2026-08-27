<?php
// 1. DEFINICIÓN DE CONFIGURACIÓN Y VARIABLES
$localidades_validas = ["Usaquén", "Chapinero", "Suba", "Kennedy", "Usaquen", "Engativá", "Bosa"];
$localidad_seleccionada = "";
$paraderos = [];
$error = "";

// 2. PROCESAMIENTO DEL FORMULARIO (PETICIÓN POST)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['localidad'])) {
    // Sanitizar y capturar la localidad enviada
    $localidad_seleccionada = htmlspecialchars(trim($_POST['localidad']));
    
    // Validar que esté en la lista permitida
    if (in_array($localidad_seleccionada, $localidades_validas)) {
        
        // Transformar a mayúsculas porque el Portal de Datos de Bogotá almacena "USAQUÉN" o "USAQUEN" así
        $localidad_busqueda = strtoupper($localidad_seleccionada);
        
        // Configurar URL del Portal de Datos Abiertos (ArcGIS Transmilenio)
        $base_url = "https://transmilenio.gov.co";
        
        $params = http_build_query([
            'where' => "LOCALIDAD = '$localidad_busqueda'",
            'outFields' => 'nombre_paradero,direccion_paradero',
            'f' => 'geojson',
            'resultRecordCount' => 20 // Limitado a 20 para agilizar la carga en la tabla
        ]);
        
        $url_api = $base_url . "?" . $params;
        
        // Crear contexto de petición HTTP
        $contexto = stream_context_create([
            "http" => [
                "method" => "GET",
                "header" => "User-Agent: PHP-SITP-App\r\n"
            ]
        ]);
        
        // Consumir el portal público
        $respuesta_json = @file_get_contents($url_api, false, $contexto);
        if ($respuesta_json !== false) {
            $data_decodificada = json_decode($respuesta_json, true);
            if (isset($data_decodificada['features'])) {
                $paraderos = $data_decodificada['features'];
                
                // --- AÑADE ESTE BLOQUE DESDE AQUÍ ---
                // Si la petición viene de Postman o pide JSON, responde inmediatamente sin cargar el HTML
                if (isset($_GET['format']) && $_GET['format'] === 'json') {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        "success" => true,
                        "localidad" => $localidad_seleccionada,
                        "total" => count($paraderos),
                        "paraderos" => $paraderos
                    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                    exit; // Detiene la ejecución para que no cargue el HTML de abajo
                }
                // --- HASTA AQUÍ ---

            } else {
        if ($respuesta_json !== false) {
            $data_decodificada = json_decode($respuesta_json, true);
            if (isset($data_decodificada['features'])) {
                $paraderos = $data_decodificada['features'];
            } else {
                $error = "Estructura de respuesta inesperada del portal.";
            }
        } else {
            $error = "El portal de datos públicos no respondió o está lento.";
        }
    } else {
        $error = "Localidad no permitida.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Consulta de Paraderos SITP</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background-color: #f4f4f9; }
        .container { max-width: 800px; background: white; padding: 20px; border-radius: 8px; box-shadow: 0px 0px 10px rgba(0,0,0,0.1); }
        select, button { padding: 10px; font-size: 16px; margin-top: 10px; border-radius: 4px; }
        button { background-color: #007bff; color: white; border: none; cursor: pointer; }
        button:hover { background-color: #0056b3; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #f2f2f2; }
        .error { color: red; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <h2>Consulta de Paraderos por Localidad</h2>
    
    <!-- FORMULARIO HTML -->
    <form action="" method="POST">
        <label for="localidad">Selecciona una Localidad:</label><br>
        <select name="localidad" id="localidad">
            <option value="Usaquén" <?php echo ($localidad_seleccionada == 'Usaquén') ? 'selected' : ''; ?>>Usaquén</option>
            <option value="Chapinero" <?php echo ($localidad_seleccionada == 'Chapinero') ? 'selected' : ''; ?>>Chapinero</option>
            <option value="Suba" <?php echo ($localidad_seleccionada == 'Suba') ? 'selected' : ''; ?>>Suba</option>
            <option value="Kennedy" <?php echo ($localidad_seleccionada == 'Kennedy') ? 'selected' : ''; ?>>Kennedy</option>
        </select>
        <button type="submit">Consultar Paraderos</button>
    </form>

    <?php if (!empty($error)): ?>
        <p class="error"><?php echo $error; ?></p>
    <?php endif; ?>

    <!-- PRESENTACIÓN DINÁMICA DE RESULTADOS -->
    <?php if (!empty($paraderos)): ?>
        <h3>Resultados para: <?
