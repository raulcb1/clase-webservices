<?php
/**
 * soap.php — Guía de integración SOAP
 */
$pageTitle = 'Servicios SOAP';
$activeNav = 'soap';

$SOAP_URL    = 'https://www.dataaccess.com/webservicesserver/numberconversion.wso';
$SOAP_ACTION = 'http://www.dataaccess.com/webservicesserver/numberconversion.wso/NumberToWords';

function soapEnvelope(int $num): string {
    return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope
  xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"
  xmlns:web="http://www.dataaccess.com/webservicesserver/">
  <soapenv:Header/>
  <soapenv:Body>
    <web:NumberToWords>
      <web:ubiNum>$num</web:ubiNum>
    </web:NumberToWords>
  </soapenv:Body>
</soapenv:Envelope>
XML;
}

function soapRunner(string $url, string $action, int $num, string $note = ''): array {
    return [
        'url'    => $url,
        'method' => 'POST',
        'headers' => [
            'Content-Type' => 'text/xml; charset=utf-8',
            'SOAPAction'   => '"' . $action . '"',
        ],
        'body'   => soapEnvelope($num),
        'via'    => 'proxy',
        'format' => 'xml',
        'note'   => $note,
    ];
}

$examples = [

  [
    'id'    => 'soap-basic',
    'title' => '1. SoapClient nativo — operación básica',
    'runner' => soapRunner(
        $SOAP_URL, $SOAP_ACTION, 12345,
        'Llama al servicio público NumberConversion que convierte un número en palabras en inglés. Puedes editar el número dentro del XML del cuerpo.'
    ),
    'code'  => <<<'PHP'
<?php
// URL del WSDL (contrato del servicio) que describe las operaciones disponibles
$wsdl = 'https://www.dataaccess.com/webservicesserver/numberconversion.wso?WSDL';

try {
    // Crea el cliente SOAP descargando y parseando el WSDL automáticamente
    // 'trace' => true  permite inspeccionar la petición/respuesta XML cruda después
    // 'exceptions' => true  lanza SoapFault en lugar de retornar false en errores
    $client   = new SoapClient($wsdl, ['trace' => true, 'exceptions' => true]);

    // Llama a la operación 'NumberToWords' pasando el parámetro requerido como array
    $response = $client->NumberToWords(['ubiNum' => 12345]);

    // Accede a la propiedad del objeto de respuesta que contiene el resultado
    echo "Resultado: " . $response->NumberToWordsResult;

} catch (SoapFault $fault) {
    // Captura errores devueltos por el servidor SOAP (faultcode + faultstring)
    echo "SOAP Fault [{$fault->faultcode}]: {$fault->faultstring}";
}
PHP,
  ],

  [
    'id'    => 'soap-ws-security',
    'title' => '2. SoapClient con autenticación WS-Security',
    'runner' => soapRunner(
        $SOAP_URL, $SOAP_ACTION, 99999,
        'El ejemplo muestra WS-Security con un servicio ficticio. La prueba llama al servicio público real (num=99999). Edita el XML para cambiar el número.'
    ),
    'code'  => <<<'PHP'
<?php
// Clase personalizada que construye la cabecera WS-Security con UsernameToken
class WsSecurityHeader extends SoapHeader {
    public function __construct(string $user, string $pass) {
        // Namespace estándar del esquema WS-Security
        $wsNs = 'http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd';

        $security = new stdClass();
        $ut       = new stdClass(); // UsernameToken
        $un       = new stdClass(); // Username
        $pw       = new stdClass(); // Password

        $un->_              = $user;
        $un->mustUnderstand = 1;
        $pw->_    = $pass;
        $pw->Type = 'http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-username-token-profile-1.0#PasswordText';

        $ut->Username = new SoapVar($un, SOAP_ENC_OBJECT, null, null, 'Username', $wsNs);
        $ut->Password = new SoapVar($pw, SOAP_ENC_OBJECT, null, null, 'Password', $wsNs);
        $security->UsernameToken = new SoapVar($ut, SOAP_ENC_OBJECT, null, null, 'UsernameToken', $wsNs);

        parent::__construct($wsNs, 'Security', new SoapVar($security, SOAP_ENC_OBJECT), true);
    }
}

// Crea el cliente SOAP con el WSDL del servicio protegido
$client = new SoapClient('https://servicio.ejemplo.com/api?wsdl', [
    'exceptions' => true,
    'trace'      => true,
]);

// Inyecta la cabecera WS-Security en el cliente antes de llamar operaciones
$client->__setSoapHeaders([new WsSecurityHeader('usuario', 'contraseña')]);

// Invoca la operación del servicio con el parámetro requerido
$result = $client->ConsultarFactura(['id' => 'FAC-001']);

echo "Total: " . $result->total;
PHP,
  ],

  [
    'id'    => 'soap-no-wsdl',
    'title' => '3. SoapClient sin WSDL (modo libre)',
    'runner' => soapRunner(
        $SOAP_URL, $SOAP_ACTION, 42,
        'El ejemplo usa un endpoint ficticio sin WSDL. La prueba ejecuta la misma llamada SOAP con el servicio público (num=42). Puedes editar el XML.'
    ),
    'code'  => <<<'PHP'
<?php
// Crea el cliente SOAP en modo sin WSDL (primer parámetro null)
// Útil cuando el servicio no expone un WSDL o es un sistema legado
$client = new SoapClient(null, [
    'location'   => 'https://servicio.ejemplo.com/endpoint', // URL donde se envían las peticiones
    'uri'        => 'urn:ejemplo:servicio',                  // Namespace objetivo (Target Namespace)
    'exceptions' => true,
    'trace'      => true,
]);

// Crea un parámetro SOAP con su valor y nombre de nodo XML
$params = new SoapParam('CLI-001', 'codigoCliente');

try {
    // Llama a la operación manualmente por nombre usando __soapCall
    $result = $client->__soapCall('ObtenerCliente', [$params]);

    echo "Nombre: " . $result->nombre;

} catch (SoapFault $e) {
    echo "Error SOAP: " . $e->getMessage();
    echo "\nÚltima petición:\n" . $client->__getLastRequest();
}
PHP,
  ],

  [
    'id'    => 'soap-raw-xml',
    'title' => '4. Enviar XML SOAP crudo con cURL',
    'runner' => soapRunner(
        $SOAP_URL, $SOAP_ACTION, 1000,
        'Se envía el sobre XML con cURL al servicio real (num=1000). Edita el XML del cuerpo para cambiar el número a convertir.'
    ),
    'code'  => <<<'PHP'
<?php
// URL del endpoint SOAP (sin WSDL, directo al servicio)
$endpoint = 'https://servicio.ejemplo.com/soap';

// Define el sobre SOAP completo como un string XML usando Heredoc
$xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope
    xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"
    xmlns:ex="urn:ejemplo:ns">
  <soapenv:Header/>
  <soapenv:Body>
    <ex:ConsultarStock>
      <ex:codigoProducto>PROD-42</ex:codigoProducto>
    </ex:ConsultarStock>
  </soapenv:Body>
</soapenv:Envelope>
XML;

// Inicializa cURL apuntando al endpoint SOAP
$ch = curl_init($endpoint);

curl_setopt_array($ch, [
    CURLOPT_POST           => true,        // SOAP siempre usa POST
    CURLOPT_POSTFIELDS     => $xml,        // El cuerpo del POST es el sobre XML
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: text/xml; charset=utf-8',
        'SOAPAction: "urn:ejemplo:ns:ConsultarStock"',
        'Content-Length: ' . strlen($xml),
    ],
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Parsea el XML de respuesta con SimpleXML
$xml    = simplexml_load_string($response);
$ns     = $xml->getNamespaces(true);
$body   = $xml->children($ns['soapenv'])->Body;
$result = $body->children($ns['ex'])->ConsultarStockResponse;

echo "Stock disponible: " . $result->cantidad;
PHP,
  ],

  [
    'id'    => 'soap-parse-simplexml',
    'title' => '5. Procesar respuesta SOAP con SimpleXML',
    'runner' => soapRunner(
        $SOAP_URL, $SOAP_ACTION, 777,
        'Se obtiene la respuesta XML real del servicio (num=777). Edita el XML del cuerpo para cambiar el número.'
    ),
    'code'  => <<<'PHP'
<?php
// Función genérica para parsear cualquier respuesta SOAP a un array PHP
function parseSoapResponse(string $rawXml): array {
    // Redirige los errores XML a memoria en lugar de mostrarlos en pantalla
    libxml_use_internal_errors(true);

    // Convierte el string XML en un objeto SimpleXMLElement
    // LIBXML_NOCDATA convierte secciones CDATA a texto normal
    $xml = simplexml_load_string($rawXml, 'SimpleXMLElement', LIBXML_NOCDATA);

    if (!$xml) {
        $errors = libxml_get_errors();
        libxml_clear_errors();
        throw new RuntimeException("XML inválido: " . $errors[0]->message ?? '');
    }

    // Obtiene todos los namespaces del documento (true = búsqueda recursiva)
    $ns = $xml->getNamespaces(true);

    // Localiza el nodo Body usando el namespace SOAP del documento
    $body = $xml->children($ns['soap'] ?? $ns['soapenv'] ?? array_values($ns)[0])->Body;

    if (isset($body->Fault)) {
        throw new RuntimeException((string) $body->Fault->faultstring);
    }

    // Convierte el objeto SimpleXML a JSON y luego a array asociativo PHP
    return json_decode(json_encode($body), true);
}

// Lee el XML crudo (de curl_exec, file_get_contents, etc.)
$raw  = file_get_contents('response.xml');

// Parsea la respuesta y obtiene un array PHP limpio
$data = parseSoapResponse($raw);

print_r($data);
PHP,
  ],

];

include 'includes/header.php';
?>

<div class="page-header">
  <h1>&#128196; Integración SOAP</h1>
  <p>Técnicas para conectar con servicios web SOAP, desde clases nativas hasta XML crudo.</p>
</div>

<div class="examples">
<?php foreach ($examples as $ex): ?>
  <?php
    $r      = $ex['runner'];
    $urlId  = 'url-'  . $ex['id'];
    $bodyId = 'body-' . $ex['id'];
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
                data-body-field="<?= $bodyId ?>">
          &#9654; Ejecutar
        </button>
      </div>

      <!-- Campos editables: URL del servicio y sobre SOAP -->
      <div class="try-fields">
        <div class="try-field-row">
          <span class="try-method-badge">POST</span>
          <input id="<?= $urlId ?>"
                 class="try-url-input"
                 type="text"
                 value="<?= htmlspecialchars($r['url']) ?>"
                 placeholder="https://...">
        </div>
        <div>
          <p class="try-field-label">Sobre SOAP (XML) — editable</p>
          <textarea id="<?= $bodyId ?>"
                    class="try-body-input"
                    style="min-height:110px;"><?= htmlspecialchars($r['body']) ?></textarea>
        </div>
      </div>

      <?php if (!empty($r['note'])): ?>
        <div class="try-note"><?= htmlspecialchars($r['note']) ?></div>
      <?php endif; ?>

      <div class="try-body">
        <div id="response-<?= $ex['id'] ?>" class="try-placeholder">
          Edita la URL o el sobre XML, luego haz clic en <strong>Ejecutar</strong> para ver la respuesta real.
        </div>
      </div>
    </div>

  </div>
<?php endforeach; ?>
</div>

<?php include 'includes/footer.php'; ?>
