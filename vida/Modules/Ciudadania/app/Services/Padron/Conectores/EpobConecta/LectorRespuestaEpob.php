<?php

namespace Modules\Ciudadania\Services\Padron\Conectores\EpobConecta;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Modules\Ciudadania\Enums\EstadoConsultaPadron;
use Modules\Ciudadania\Services\Padron\Datos\HabitantePadron;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;

/**
 * Lee las respuestas de Conecta: el sobre SOAP, el `taoServiceResponse` que va dentro y el
 * `PoblacionServices` escapado en su `data` (manual §3.2.2.3, §6.8.2, §6.15 y §7).
 *
 * Se busca por nombre local, sin espacios de nombres: el manual mezcla el de `ns2` y el por
 * defecto, y el de `ERROR` no lo documenta.
 */
final class LectorRespuestaEpob
{
    private const PARTICULAS = ['de', 'del', 'la', 'las', 'los', 'y', 'e', 'i', 'da', 'das', 'do', 'dos', 'van', 'von', 'der', 'den', 'di'];

    /** @throws FalloIntegracionEpob */
    public static function token(string $soap): string
    {
        $token = trim(self::valor(self::xpath(self::cargar($soap)), '//*[local-name()="loginReturn"]'));
        if ($token === '') {
            throw new FalloIntegracionEpob('Login sin token: '.self::fault($soap));
        }

        return $token;
    }

    /**
     * @param array<string, string|null> $tiposDocumento Tipo de VIDA → TIPODOC (para leer el tipo del habitante).
     *
     * @throws FalloIntegracionEpob
     */
    public static function familia(string $soap, array $tiposDocumento): ResultadoPadron
    {
        $sobre = self::xpath(self::cargar($soap));
        $retorno = $sobre->query('//*[local-name()="doOperationTAOReturn"]')->item(0);
        if ($retorno === null) {
            throw new FalloIntegracionEpob('Respuesta sin doOperationTAOReturn: '.self::fault($soap));
        }

        $tao = self::xpath(self::cargar(trim($retorno->textContent)));
        $codigo = trim(self::valor($tao, '//*[local-name()="resultCode"]'));
        if ($codigo !== 'OK') {
            throw new FalloIntegracionEpob("resultCode {$codigo}: ".trim(self::valor($tao, '//*[local-name()="resultMessage"]')));
        }

        $datos = self::xpath(self::cargar(trim(self::valor($tao, '//*[local-name()="data"]'))));
        $error = trim(self::valor($datos, '//*[local-name()="ERROR"]/*[local-name()="CODE"]'));
        $habitante = $datos->query('//*[local-name()="HABITANTE"]')->item(0);
        $titular = $habitante instanceof DOMElement ? self::hijo($habitante, 'DATOSPERSONALES') : null;

        return match (true) {
            $error === '0037' => ResultadoPadron::noEncontrado(),
            $error === '0003' => ResultadoPadron::variosResultados(),
            $error === '0036' => self::colectiva($titular, $tiposDocumento),
            $error !== '' => throw new FalloIntegracionEpob("ERROR {$error}: ".trim(self::valor($datos, '//*[local-name()="ERROR"]/*[local-name()="DESCRIPCION" or local-name()="DESCRIPCIÓN"]'))),
            $habitante === null || $titular === null => throw new FalloIntegracionEpob('Respuesta sin HABITANTE ni ERROR'),
            default => self::conConvivientes($habitante, $titular, $tiposDocumento),
        };
    }

    /** «ANA MARÍA DE LA FUENTE» → «Ana María de la Fuente». */
    public static function nombrePropio(string $texto): string
    {
        $palabras = preg_split('/\s+/u', mb_convert_case(mb_strtolower(trim($texto), 'UTF-8'), MB_CASE_TITLE, 'UTF-8')) ?: [];
        $palabras = array_map(fn (string $p) => in_array(mb_strtolower($p, 'UTF-8'), self::PARTICULAS, true) ? mb_strtolower($p, 'UTF-8') : $p, $palabras);

        return implode(' ', array_filter($palabras, fn (string $p) => $p !== ''));
    }

    /**
     * Documento con letra. El DNI queda en sus 8 cifras (`004245544` + `C` → `04245544C`),
     * que es la forma con que VIDA lo guarda y lo busca por hash.
     *
     * @param array<string, string|null> $tiposDocumento
     *
     * @return array{0: ?string, 1: ?string} Tipo de VIDA y valor; [null, null] si no tiene.
     */
    public static function documento(string $tipoDoc, string $numero, string $letra, array $tiposDocumento): array
    {
        $numero = trim($numero);
        if ($numero === '') {
            return [null, null];
        }

        $tipo = array_search(trim($tipoDoc), array_filter($tiposDocumento, fn (?string $c) => $c !== null && $c !== ''), true);
        $tipo = is_string($tipo) ? $tipo : null;
        $letra = mb_strtoupper(trim($letra));

        if ($tipo === 'nif') {
            return ['nif', str_pad(ltrim($numero, '0'), 8, '0', STR_PAD_LEFT).$letra];
        }

        return [$tipo, mb_strtoupper($numero).$letra];
    }

    /** @param array<string, string|null> $tiposDocumento */
    private static function conConvivientes(DOMElement $habitante, DOMElement $titular, array $tiposDocumento): ResultadoPadron
    {
        $principal = self::habitante($titular, $tiposDocumento);
        $convivientes = [];

        foreach ($habitante->childNodes as $nodo) {
            if (! $nodo instanceof DOMElement || $nodo->localName !== 'DATOSFAMILIARES') {
                continue;
            }
            $familiar = self::habitante($nodo, $tiposDocumento);
            // El manual repite al titular dentro de DATOSFAMILIARES
            if (self::mismaPersona($principal, $familiar)) {
                continue;
            }
            $convivientes[] = $familiar;
        }

        return ResultadoPadron::encontrado($principal, $convivientes);
    }

    /** @param array<string, string|null> $tiposDocumento */
    private static function colectiva(?DOMElement $titular, array $tiposDocumento): ResultadoPadron
    {
        $mensaje = 'Inscripción colectiva: el Padrón no informa de convivientes.';

        return $titular === null
            ? new ResultadoPadron(EstadoConsultaPadron::Encontrado, null, [], $mensaje)
            : ResultadoPadron::encontrado(self::habitante($titular, $tiposDocumento), [], $mensaje);
    }

    /** @param array<string, string|null> $tiposDocumento */
    private static function habitante(DOMElement $nodo, array $tiposDocumento): HabitantePadron
    {
        $campo = fn (string $nombre): string => trim((string) self::hijo($nodo, $nombre)?->textContent);
        [$tipo, $documento] = self::documento($campo('HABTIPDOC'), $campo('HABNUMIDE'), $campo('HABCONDIG'), $tiposDocumento);
        $direccion = self::hijo($nodo, 'DIRECCION');
        $textoDireccion = $direccion === null ? '' : trim((string) self::hijo($direccion, 'ADDRESS')?->textContent);
        $cp = $direccion === null ? '' : trim((string) self::hijo($direccion, 'ZIPCODE')?->textContent);
        $apellido2 = self::nombrePropio(trim($campo('HABPARAP2').' '.$campo('HABAP2HAB')));

        return new HabitantePadron(
            identificadorPadron: $campo('HABCODIND') ?: null,
            tipoDocumento: $tipo,
            valorDocumento: $documento,
            nombre: self::nombrePropio($campo('HABNOM')),
            apellido1: self::nombrePropio(trim($campo('HABPARAP1').' '.$campo('HABAP1HAB'))),
            apellido2: $apellido2 !== '' ? $apellido2 : null,
            fechaNacimiento: self::fecha($campo('HABFECNAC')),
            sexo: match ($campo('HABELSEXO')) {
                '1' => 'M',
                '6' => 'F',
                default => null,
            },
            direccionTexto: $textoDireccion === '' ? null : trim($textoDireccion.($cp !== '' ? ", {$cp}" : '')),
            protegido: strcasecmp($campo('HABPROTEGIDO'), 'true') === 0,
        );
    }

    private static function mismaPersona(HabitantePadron $a, HabitantePadron $b): bool
    {
        if ($a->identificadorPadron !== null && $b->identificadorPadron !== null) {
            return $a->identificadorPadron === $b->identificadorPadron;
        }

        return $a->valorDocumento !== null && $a->valorDocumento === $b->valorDocumento;
    }

    /** AAAAMMDD → Y-m-d; null si no es una fecha válida. */
    private static function fecha(string $valor): ?string
    {
        if (! preg_match('/^(\d{4})(\d{2})(\d{2})$/', $valor, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return "{$m[1]}-{$m[2]}-{$m[3]}";
    }

    private static function hijo(DOMElement $nodo, string $nombre): ?DOMElement
    {
        foreach ($nodo->childNodes as $hijo) {
            if ($hijo instanceof DOMElement && $hijo->localName === $nombre) {
                return $hijo;
            }
        }

        return null;
    }

    /** @throws FalloIntegracionEpob */
    private static function cargar(string $xml): DOMDocument
    {
        $previo = libxml_use_internal_errors(true);
        $documento = new DOMDocument;
        // Sin red ni entidades externas: la respuesta viene de fuera
        $ok = $xml !== '' && $documento->loadXML($xml, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previo);

        if (! $ok) {
            throw new FalloIntegracionEpob('XML ilegible');
        }

        return $documento;
    }

    private static function xpath(DOMDocument $documento): DOMXPath
    {
        return new DOMXPath($documento);
    }

    private static function valor(DOMXPath $xpath, string $consulta): string
    {
        return (string) $xpath->query($consulta)->item(0)?->textContent;
    }

    private static function fault(string $soap): string
    {
        return preg_match('/<faultstring>(.*?)<\/faultstring>/s', $soap, $m) ? trim($m[1]) : 'sin faultstring';
    }
}
