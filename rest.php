<?php
/**
 * rest.php — Guía de integración REST
 */
$pageTitle = 'REST APIs';
$activeNav = 'rest';

$examples = [

  [
    'id'    => 'curl-get',
    'title' => '1. cURL básico (GET)',
    'runner' => [
      'url'     => 'https://jsonplaceholder.typicode.com/posts/1',
      'method'  => 'GET',
      'headers' => ['Accept' => 'application/json'],
      'body'    => null,
      'via'     => 'browser',
      'format'  => 'json',
      'note'    => '',
    ],
    'code'  => <<<'PHP'
<?php
// URL del servicio REST que vamos a consumir
$url = 'https://jsonplaceholder.typicode.com/posts/1';

// Inicializa una sesión cURL y devuelve un handle (identificador)
$ch = curl_init();

// Establece la URL destino de la petición
curl_setopt($ch, CURLOPT_URL, $url);

// Indica que la respuesta se devuelva como string en lugar de imprimirse
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

// Agrega la cabecera HTTP para indicar que esperamos JSON como respuesta
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);

// Ejecuta la petición y guarda el cuerpo de la respuesta
$response = curl_exec($ch);

// Obtiene el código HTTP de la respuesta (200, 404, 500, etc.)
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

// Cierra la sesión cURL y libera los recursos
curl_close($ch);

// Verifica que la respuesta fue exitosa
if ($httpCode === 200) {
    // Decodifica el JSON recibido a un array asociativo de PHP
    $data = json_decode($response, true);
    echo "Título: " . $data['title']; // Accede al campo 'title' del array
} else {
    echo "Error HTTP: " . $httpCode; // Muestra el código de error recibido
}
PHP,
  ],

  [
    'id'    => 'curl-post-bearer',
    'title' => '2. cURL con POST y autenticación Bearer',
    'runner' => [
      'url'     => 'https://jsonplaceholder.typicode.com/posts',
      'method'  => 'POST',
      'headers' => [
        'Content-Type'  => 'application/json',
        'Authorization' => 'Bearer TOKEN_DEMO',
      ],
      'body'    => '{"nombre":"Juan Pérez","email":"juan@ejemplo.com","userId":1}',
      'via'     => 'browser',
      'format'  => 'json',
      'note'    => 'Se usa jsonplaceholder.typicode.com como endpoint de demostración (acepta cualquier POST).',
    ],
    'code'  => <<<'PHP'
<?php
// URL del endpoint que creará el recurso
$url   = 'https://api.ejemplo.com/v1/usuarios';

// Token de acceso Bearer para autenticar la petición
$token = 'TU_TOKEN_AQUI';

// Codifica el array PHP a una cadena JSON para enviarlo en el cuerpo
$payload = json_encode([
    'nombre' => 'Juan Pérez',
    'email'  => 'juan@ejemplo.com',
]);

// Inicializa la sesión cURL apuntando a la URL del servicio
$ch = curl_init($url);

// Configura múltiples opciones cURL de una sola vez con un array
curl_setopt_array($ch, [
    CURLOPT_POST           => true,      // Indica que es una petición POST
    CURLOPT_POSTFIELDS     => $payload,  // Define el cuerpo de la petición
    CURLOPT_RETURNTRANSFER => true,      // Devuelve la respuesta como string
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',       // El cuerpo está en formato JSON
        'Authorization: Bearer ' . $token,      // Cabecera de autenticación con el token
    ],
]);

// Ejecuta la petición POST y captura la respuesta
$response = curl_exec($ch);

// Lee el código HTTP devuelto por el servidor
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

// Cierra la conexión cURL
curl_close($ch);

// Decodifica la respuesta JSON del servidor
$result = json_decode($response, true);

// Muestra el ID del recurso recién creado
echo "Nuevo ID: " . $result['id'];
PHP,
  ],

  [
    'id'    => 'guzzle',
    'title' => '3. Guzzle HTTP Client',
    'runner' => [
      'url'     => 'https://jsonplaceholder.typicode.com/posts?_limit=3',
      'method'  => 'GET',
      'headers' => ['Accept' => 'application/json'],
      'body'    => null,
      'via'     => 'browser',
      'format'  => 'json',
      'note'    => 'Se ejecuta el GET equivalente al ejemplo de Guzzle usando el endpoint real de jsonplaceholder.',
    ],
    'code'  => <<<'PHP'
<?php
// Carga el autoloader de Composer para usar paquetes instalados
require 'vendor/autoload.php';

// Importa la clase principal de Guzzle para realizar peticiones HTTP
use GuzzleHttp\Client;

// Importa la excepción específica de Guzzle para errores de red o HTTP
use GuzzleHttp\Exception\RequestException;

// Crea una instancia del cliente HTTP con configuración base
$client = new Client([
    'base_uri' => 'https://api.ejemplo.com/', // URL base que se antepone a todas las rutas
    'timeout'  => 5.0,                        // Tiempo máximo de espera en segundos
    'headers'  => ['Authorization' => 'Bearer TU_TOKEN'], // Cabecera de auth en todas las peticiones
]);

try {
    // Realiza un GET a base_uri + 'v1/productos' y obtiene la respuesta
    $response  = $client->get('v1/productos');

    // Convierte el cuerpo de la respuesta (stream) a array PHP
    $productos = json_decode($response->getBody(), true);

    // Realiza un POST enviando datos en formato JSON automáticamente
    $nuevo  = $client->post('v1/productos', [
        'json' => ['nombre' => 'Widget Pro', 'precio' => 29.99], // Guzzle serializa el array a JSON
    ]);

    // Decodifica la respuesta del POST para obtener el recurso creado
    $creado = json_decode($nuevo->getBody(), true);

    echo "Creado ID: " . $creado['id']; // Muestra el ID asignado por el servidor

} catch (RequestException $e) {
    // Captura errores de conexión, timeout o respuestas HTTP de error (4xx, 5xx)
    echo "Error: " . $e->getMessage();
}
PHP,
  ],

  [
    'id'    => 'file-get-contents',
    'title' => '4. file_get_contents con stream_context',
    'runner' => [
      'url'     => 'https://jsonplaceholder.typicode.com/todos?_limit=5',
      'method'  => 'GET',
      'headers' => ['Accept' => 'application/json'],
      'body'    => null,
      'via'     => 'browser',
      'format'  => 'json',
      'note'    => '',
    ],
    'code'  => <<<'PHP'
<?php
// URL del servicio REST a consumir
$url = 'https://jsonplaceholder.typicode.com/todos';

// Define las opciones del contexto de stream para la petición HTTP
$opts = [
    'http' => [
        'method'  => 'GET',                          // Método HTTP a usar
        'header'  => "Accept: application/json\r\n", // Cabeceras HTTP adicionales
        'timeout' => 10,                              // Tiempo máximo de espera en segundos
    ],
    'ssl' => [
        'verify_peer' => true, // Verifica el certificado SSL del servidor (recomendado en producción)
    ],
];

// Crea un contexto de stream con las opciones definidas
$context = stream_context_create($opts);

// Realiza la petición HTTP usando el contexto y devuelve el cuerpo como string
$response = file_get_contents($url, false, $context);

// Verifica si la petición falló (devuelve false en caso de error)
if ($response === false) {
    die("Error al conectar con el servicio"); // Termina la ejecución con un mensaje de error
}

// Decodifica el JSON recibido a un array de PHP
$datos = json_decode($response, true);

// Cuenta e imprime cuántos elementos devolvió el servicio
echo "Total items: " . count($datos);
PHP,
  ],

  [
    'id'    => 'rest-retry',
    'title' => '5. REST con manejo de errores y retry',
    'runner' => [
      'url'     => 'https://jsonplaceholder.typicode.com/posts/5',
      'method'  => 'GET',
      'headers' => ['Accept' => 'application/json'],
      'body'    => null,
      'via'     => 'browser',
      'format'  => 'json',
      'note'    => 'Se ejecuta la llamada equivalente al retry. El endpoint responde exitosamente.',
    ],
    'code'  => <<<'PHP'
<?php
// Función reutilizable que reintenta la petición ante fallos temporales
function callRestWithRetry(string $url, int $maxRetries = 3): array {
    $attempt = 0; // Contador de intentos realizados

    do {
        // Inicializa una sesión cURL para la URL indicada
        $ch = curl_init($url);

        // Configura las opciones de la petición
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,  // Retorna el body como string
            CURLOPT_TIMEOUT        => 10,    // Aborta si tarda más de 10 segundos
            CURLOPT_HTTPHEADER     => ['Accept: application/json'], // Espera respuesta JSON
        ]);

        $body     = curl_exec($ch);                            // Ejecuta la petición
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);     // Lee el código HTTP
        $curlErr  = curl_error($ch);                           // Captura errores de red de cURL
        curl_close($ch);                                       // Cierra la conexión

        // Si la respuesta fue exitosa (2xx), devuelve los datos inmediatamente
        if ($httpCode >= 200 && $httpCode < 300) {
            return ['success' => true, 'data' => json_decode($body, true)];
        }

        $attempt++; // Incrementa el contador de intentos fallidos

        // Espera antes de reintentar usando back-off exponencial (2s, 4s, 8s…)
        if ($attempt < $maxRetries) {
            sleep(2 ** $attempt);
        }
    } while ($attempt < $maxRetries); // Repite hasta agotar los reintentos

    // Si todos los intentos fallaron, devuelve el error correspondiente
    return ['success' => false, 'error' => $curlErr ?: "HTTP $httpCode"];
}

// Llama a la función con la URL del servicio
$result = callRestWithRetry('https://api.ejemplo.com/v1/pedidos');

if ($result['success']) {
    print_r($result['data']); // Imprime el array de datos si todo salió bien
} else {
    echo "Falló: " . $result['error']; // Muestra el error tras agotar los reintentos
}
PHP,
  ],

];

include 'includes/header.php';
?>

<div class="page-header">
  <h1>&#127760; Integración REST</h1>
  <p>Patrones habituales para consumir APIs RESTful con JSON en aplicaciones PHP.</p>
</div>

<div class="examples">
<?php foreach ($examples as $ex): ?>
  <?php
    $r      = $ex['runner'];
    $hasBody = !empty($r['body']);
    $urlId   = 'url-'  . $ex['id'];
    $bodyId  = 'body-' . $ex['id'];
  ?>
  <div class="example-section">

    <!-- ===== Bloque de código EDITABLE ===== -->
    <div class="code-block">
      <div class="code-block-header">
        <span class="code-block-title"><?= htmlspecialchars($ex['title']) ?></span>
        <div style="display:flex;align-items:center;gap:8px;">
          <span class="editable-badge">&#9998; editable</span>
          <button class="btn-copy" data-target="pre-<?= $ex['id'] ?>">
            <span>&#10064;</span> Copiar
          </button>
        </div>
      </div>
      <!-- contenteditable permite al alumno editar el código directamente -->
      <pre id="pre-<?= $ex['id'] ?>"
           contenteditable="true"
           spellcheck="false"><code class="language-php"><?= htmlspecialchars($ex['code']) ?></code></pre>
    </div>

    <!-- ===== Panel "Probar en vivo" ===== -->
    <div class="try-panel">
      <div class="try-panel-header">
        <span class="try-label">&#9654; Probar en vivo</span>
        <button class="btn-run"
                data-panel="response-<?= $ex['id'] ?>"
                data-method="<?= htmlspecialchars($r['method']) ?>"
                data-headers="<?= htmlspecialchars(json_encode($r['headers'] ?? [])) ?>"
                data-via="<?= htmlspecialchars($r['via']) ?>"
                data-format="<?= htmlspecialchars($r['format']) ?>"
                data-url-field="<?= $urlId ?>"
                <?= $hasBody ? 'data-body-field="' . $bodyId . '"' : '' ?>>
          &#9654; Ejecutar
        </button>
      </div>

      <!-- Campos editables: URL (y body si aplica) -->
      <div class="try-fields">
        <div class="try-field-row">
          <span class="try-method-badge"><?= htmlspecialchars($r['method']) ?></span>
          <input id="<?= $urlId ?>"
                 class="try-url-input"
                 type="text"
                 value="<?= htmlspecialchars($r['url']) ?>"
                 placeholder="https://...">
        </div>
        <?php if ($hasBody): ?>
          <div>
            <p class="try-field-label">Cuerpo (body)</p>
            <textarea id="<?= $bodyId ?>" class="try-body-input"><?= htmlspecialchars($r['body']) ?></textarea>
          </div>
        <?php endif; ?>
      </div>

      <?php if (!empty($r['note'])): ?>
        <div class="try-note"><?= htmlspecialchars($r['note']) ?></div>
      <?php endif; ?>

      <div class="try-body">
        <div id="response-<?= $ex['id'] ?>" class="try-placeholder">
          Edita la URL si quieres, luego haz clic en <strong>Ejecutar</strong> para ver la respuesta real.
        </div>
      </div>
    </div>

  </div>
<?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>
