<?php

namespace Modules\Ciudadania\Services\Padron\Conectores\EpobConecta;

/**
 * Mensajes SOAP de Conecta (manual «ePob - Conecta WS v5.1», §3.2 y anexo §11).
 *
 * `doOperationTAO` lleva en `xmlIn` un `taoServiceRequest` (en CDATA) cuyo `data` es el XML de
 * `PoblacionServices` escapado como texto.
 */
final class PeticionEpob
{
    private const NS_GENERICO = 'http://generic.services.conecta.es';

    private const NS_POBLACION = 'http://dto.poblacion.conecta.es';

    public static function login(string $usuario, string $password): string
    {
        return self::sobre('<gen:login><gen:user>'.self::texto($usuario).'</gen:user><gen:password>'.self::texto($password).'</gen:password></gen:login>');
    }

    /**
     * Titular y convivientes con datos personales y dirección (PAD-1): `NIVEL = 2`, sin PDF ni bajas.
     *
     * @param string $idNumber Ya en el formato de ePob (`idNumber()`).
     */
    public static function familiaPorDocumento(string $oidparins, string $tipoDoc, string $idNumber, string $token): string
    {
        $poblacion = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<PoblacionServices xmlns="'.self::NS_POBLACION.'"><getFamiliaHabitanteByDNI><getFamiliaHabitanteByDNIRequest>'
            .'<OIDPARINS>'.self::texto($oidparins).'</OIDPARINS>'
            .'<TIPODOC>'.self::texto($tipoDoc).'</TIPODOC>'
            .'<IDNUMBER>'.self::texto($idNumber).'</IDNUMBER>'
            .'<NIVEL>2</NIVEL><PDF>0</PDF><INCLUYEBAJA>0</INCLUYEBAJA>'
            .'</getFamiliaHabitanteByDNIRequest></getFamiliaHabitanteByDNI></PoblacionServices>';

        $tao = '<taoServiceRequest><application>EPOB</application><businessName>ConectaVolanteePobBC</businessName>'
            .'<operationName>getFamiliaHabitanteByDNI</operationName>'
            .'<data>'.self::texto($poblacion).'</data></taoServiceRequest>';

        // El `data` escapado no puede contener «]]>»: el CDATA es seguro
        return self::sobre('<gen:doOperationTAO><gen:xmlIn><![CDATA['.$tao.']]></gen:xmlIn><gen:token>'.self::texto($token).'</gen:token></gen:doOperationTAO>');
    }

    /**
     * Documento en el formato de `IDNUMBER`. En los ejemplos del manual, el DNI va sin letra y con
     * ceros a la izquierda hasta 9 cifras (`004245544`). El del NIE no lo documenta: va sin la letra
     * de control, provisional hasta que IAM lo confirme (BACKLOG «Padrón Madrid: confirmar con IAM»).
     *
     * @param string $tipo nif | nie | pasaporte
     * @param string $valor Documento normalizado, con letra.
     */
    public static function idNumber(string $tipo, string $valor): string
    {
        return match ($tipo) {
            'nif' => str_pad((string) preg_replace('/\D/', '', $valor), 9, '0', STR_PAD_LEFT),
            'nie' => (string) preg_replace('/[A-Z]$/', '', $valor),
            default => $valor,
        };
    }

    private static function sobre(string $cuerpo): string
    {
        return '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:gen="'.self::NS_GENERICO.'">'
            .'<soapenv:Header/><soapenv:Body>'.$cuerpo.'</soapenv:Body></soapenv:Envelope>';
    }

    private static function texto(string $valor): string
    {
        return htmlspecialchars($valor, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
