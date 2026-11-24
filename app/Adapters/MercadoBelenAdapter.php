<?php
namespace App\Adapters;

use App\Exceptions\MercadoNoDisponibleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class MercadoBelenAdapter
{
    private const MAX_INTENTOS = 2;

    /** @return 'DISPONIBLE'|'SIN_EXISTENCIAS' */
    public function consultarExistencias(string $categoria, int $cantidad): string
    {
        $ultimo = null;
        for ($i = 1; $i <= self::MAX_INTENTOS; $i++) {
            try {
                return $this->intento($categoria, $cantidad);
            } catch (MercadoNoDisponibleException $e) {
                $ultimo = $e;
                if ($i < self::MAX_INTENTOS) {
                    usleep(300_000 * $i);   // backoff
                }
            }
        }
        throw $ultimo;                       // se declara caído
    }

    private function intento(string $categoria, int $cantidad): string
    {
        $xml = <<<XML
<?xml version="1.0"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:mb="http://belen.beatlech/mercado">
  <soapenv:Body>
    <mb:ConsultarExistenciasRequest>
      <mb:categoria>{$categoria}</mb:categoria>
      <mb:cantidad>{$cantidad}</mb:cantidad>
    </mb:ConsultarExistenciasRequest>
  </soapenv:Body>
</soapenv:Envelope>
XML;

        try {
            $resp = Http::timeout(config('services.mercado.timeout'))
                ->withBody($xml, 'text/xml; charset=utf-8')
                ->post(config('services.mercado.url'));
        } catch (ConnectionException $e) {   // timeout o conexión rechazada
            throw new MercadoNoDisponibleException('SOAP inaccesible: ' . $e->getMessage(), 0, $e);
        }

        $body = $resp->body();

        if (preg_match('/<(?:\w+:)?faultstring>(.*?)<\/(?:\w+:)?faultstring>/s', $body, $m)) {
            throw new MercadoNoDisponibleException('SOAP Fault: ' . $m[1]);
        }
        if ($resp->failed()) {
            throw new MercadoNoDisponibleException('SOAP respondió HTTP ' . $resp->status());
        }
        if (!preg_match('/<(?:\w+:)?resultado>\s*(DISPONIBLE|SIN_EXISTENCIAS)\s*</', $body, $m)) {
            throw new MercadoNoDisponibleException('Respuesta SOAP no reconocida');
        }
        return $m[1];
    }
}