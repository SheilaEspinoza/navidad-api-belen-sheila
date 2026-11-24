<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$archivo = __DIR__ . '/modo.txt';

// Cambiar modo: http://localhost:4000/modo/ok | fault | lento
if (preg_match('#^/modo/(ok|fault|lento)$#', $path, $m)) {
    file_put_contents($archivo, $m[1]);
    echo "modo={$m[1]}";
    return;
}

$modo = is_file($archivo) ? trim(file_get_contents($archivo)) : 'ok';
header('Content-Type: text/xml');

if ($modo === 'fault') {
    http_response_code(500);
    echo '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">
            <soap:Body>
                <soap:Fault>
                    <faultcode>soap:Server</faultcode>
                        <faultstring>Mercado cerrado</faultstring>
                </soap:Fault>
            </soap:Body>
        </soap:Envelope>';
    return;
}
if ($modo === 'lento') {
    sleep(10);   // supera el timeout de 2 s
}

preg_match('#<mb:cantidad>(\d+)#', file_get_contents('php://input'), $m);
$resultado = ((int) ($m[1] ?? 0)) > 100 ? 'SIN_EXISTENCIAS' : 'DISPONIBLE';

echo '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:mb="http://belen.beatlech/mercado">
        <soapenv:Body>
            <mb:resultado>' . $resultado . '</mb:resultado>
        </soapenv:Body>
      </soapenv:Envelope>';