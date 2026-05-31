<?php
/**
 * proxy.php — Proxy HTTP/SOAP del lado del servidor
 *
 * Recibe peticiones JSON del cliente (JavaScript) y las reenvía
 * al servicio externo usando cURL, evitando restricciones CORS.
 */

// Solo acepta peticiones POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Método no permitido
    echo json_encode(['error' => 'Solo se aceptan peticiones POST']);
    exit;
}

// Decodifica el cuerpo JSON enviado por el cliente
$input = json_decode(file_get_contents('php://input'), true);

// Valida que se haya proporcionado una URL destino
if (empty($input['url'])) {
    http_response_code(400); // Petición incorrecta
    echo json_encode(['error' => "El campo 'url' es obligatorio"]);
    exit;
}

$url     = $input['url'];                         // URL del servicio externo
$method  = strtoupper($input['method'] ?? 'GET'); // Método HTTP (GET o POST)
$headers = $input['headers'] ?? [];               // Cabeceras HTTP a enviar
$body    = $input['body'] ?? null;                // Cuerpo de la petición (para POST)

// Convierte el array asociativo de cabeceras al formato que espera cURL
$curlHeaders = [];
foreach ($headers as $name => $value) {
    $curlHeaders[] = "$name: $value"; // Formato: "Nombre: Valor"
}

// Inicializa la sesión cURL
$ch = curl_init($url);

curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,         // Devuelve la respuesta como string
    CURLOPT_HTTPHEADER     => $curlHeaders, // Aplica las cabeceras personalizadas
    CURLOPT_TIMEOUT        => 15,           // Máximo 15 segundos de espera
    CURLOPT_FOLLOWLOCATION => true,         // Sigue redirecciones automáticamente
    CURLOPT_SSL_VERIFYPEER => true,         // Verifica el certificado SSL (seguro)
]);

// Configura la petición POST si corresponde
if ($method === 'POST') {
    curl_setopt($ch, CURLOPT_POST, true);          // Activa el modo POST
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body); // Establece el cuerpo de la petición
    }
}

// Registra el tiempo de inicio para medir la duración
$start    = microtime(true);
$response = curl_exec($ch);                        // Ejecuta la petición
$duration = round((microtime(true) - $start) * 1000); // Duración en milisegundos

// Obtiene el código HTTP de la respuesta
$httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError  = curl_error($ch); // Captura errores de red o SSL
curl_close($ch);               // Cierra la sesión cURL y libera memoria

// Responde con un error si cURL falló a nivel de red
if ($response === false) {
    http_response_code(502); // Bad Gateway
    echo json_encode([
        'error'   => 'Error al conectar con el servicio',
        'message' => $curlError,
    ]);
    exit;
}

// Devuelve la respuesta al cliente JavaScript como JSON
header('Content-Type: application/json');
echo json_encode([
    'status'     => $httpCode,   // Código HTTP de la respuesta del servicio
    'statusText' => getStatusText($httpCode), // Texto descriptivo del código
    'duration'   => $duration,   // Tiempo de respuesta en ms
    'body'       => $response,   // Cuerpo de la respuesta del servicio
]);

/**
 * Devuelve el texto descriptivo de un código HTTP estándar.
 */
function getStatusText(int $code): string {
    $texts = [
        200 => 'OK', 201 => 'Created', 204 => 'No Content',
        301 => 'Moved Permanently', 302 => 'Found',
        400 => 'Bad Request', 401 => 'Unauthorized',
        403 => 'Forbidden', 404 => 'Not Found',
        500 => 'Internal Server Error', 502 => 'Bad Gateway',
        503 => 'Service Unavailable',
    ];
    return $texts[$code] ?? 'Unknown';
}
