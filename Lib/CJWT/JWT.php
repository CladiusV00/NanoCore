<?php

namespace Lib\CJWT;
// Requerimos la clase de codificación
use Lib\CJWT\Base64Url;

class JWT
{
    /**
     * @var string La clave secreta para la firma HS256. DEBE ser generada aleatoriamente y larga.
     */
    private $secretKey;

    /**
     * @var array Algoritmos permitidos para firmar. NUNCA incluir 'none'.
     */
    private $allowedAlgorithms = ['HS256'];

    /**
     * Constructor para inyectar la clave secreta.
     * @param string $secretKey La clave secreta de la aplicación.
     * @throws \Exception Si la clave secreta no es lo suficientemente larga.
     */
    public function __construct(string $secretKey)
    {
        if (strlen($secretKey) < 32) {
            throw new \Exception("La clave secreta debe tener al menos 32 caracteres para seguridad.");
        }
        $this->secretKey = $secretKey;
    }
    
    // ... Aquí irá la lógica de GENERACIÓN y VALIDACIÓN ...
    
    /**
     * Paso 2. Crea el encabezado y el payload, los codifica y los concatena para la firma.
     * @param array $header El encabezado del token.
     * @param array $payload La carga útil del token (claims).
     * @return string El string base64UrlEncode(Header) . "." . base64UrlEncode(Payload)
     */
    private function getSignedPart(array $header, array $payload): string
    {
        // 1. Codificar el Header y Payload a JSON
        $jsonHeader = json_encode($header);
        $jsonPayload = json_encode($payload);

        // 2. Codificar los JSON a Base64URL
        $base64UrlHeader = Base64Url::encode($jsonHeader);
        $base64UrlPayload = Base64Url::encode($jsonPayload);
        
        // 3. Unir las partes con un punto
        return $base64UrlHeader . '.' . $base64UrlPayload;
    }

    // Dentro de la clase JWT

    /**
     * Crea la firma usando HMAC con SHA256 (HS256).
     * @param string $data La cadena Header.Payload Base64URL codificada.
     * @return string La firma codificada en Base64URL.
     */
    private function createSignature(string $data): string
    {
        // Usamos 'sha256' como el algoritmo hash.
        // $this->secretKey es la clave secreta inyectada en el constructor.
        // El parámetro 'true' indica que el output debe ser BINARIO (RAW output).
        $signature = hash_hmac('sha256', $data, $this->secretKey, true);

        // Codificamos la firma binaria a Base64URL.
        return Base64Url::encode($signature);
    }

    // Dentro de la clase JWT

    /**
     * Genera un JSON Web Token (JWT) firmado.
     * @param array $payloadData Los datos del usuario (claims públicas).
     * @param int $expiration Tiempo de expiración en segundos (ej. 3600 para 1 hora).
     * @return string El token JWT completo (Header.Payload.Signature).
     */
    public function encode(array $payloadData, int $expiration = 3600): string
    {
        // 1. HEADER - Define el tipo y el algoritmo.
        $header = [
            'typ' => 'JWT',
            'alg' => 'HS256' // Usamos HS256 (HMAC SHA-256)
        ];

        // 2. PAYLOAD (Claims) - Combina datos del usuario con claims de seguridad.
        $time = time();
        
        // Claims Registradas ESENCIALES
        $securityClaims = [
            'iat' => $time,                       // Issued At (Momento de emisión)
            'exp' => $time + $expiration,         // Expiration Time (Momento de expiración)
            // Puedes añadir 'iss' (Issuer) y 'aud' (Audience) aquí si son estáticos.
        ];

        $payload = array_merge($payloadData, $securityClaims);

        // 3. OBTENER PARTES FIRMADAS
        // Genera el string que será firmado: Base64URL(Header) . "." . Base64URL(Payload)
        $signedPart = $this->getSignedPart($header, $payload);

        // 4. CREAR FIRMA
        $signature = $this->createSignature($signedPart);

        // 5. ENSAMBLAR TOKEN FINAL
        return $signedPart . '.' . $signature;
    }

    // Dentro de la clase JWT

    /**
     * Realiza la validación de seguridad (Algoritmo y Tiempo).
     * @param array $header El header decodificado.
     * @param array $payload El payload decodificado.
     * @throws \Exception Si falla alguna validación.
     */
    private function validateCriticalClaims(array $header, array $payload): void
    {
        $time = time();

        // 1. Ataque de Algoritmo "none"
        if (!isset($header['alg']) || !in_array($header['alg'], $this->allowedAlgorithms)) {
            // $this->allowedAlgorithms = ['HS256']
            throw new \Exception("Algoritmo ('alg') no permitido o ausente. NO se permite 'none'.");
        }

        // 2. Expiración (exp): ¡CRÍTICO!
        if (!isset($payload['exp']) || $payload['exp'] < $time) {
            throw new \Exception("Token expirado ('exp').");
        }

        // 3. No Antes (nbf): Opcional pero recomendado para retraso de uso.
        if (isset($payload['nbf']) && $payload['nbf'] > $time) {
            throw new \Exception("Token no válido todavía ('nbf').");
        }
        
        // 4. (Opcional) Validación de Emisor (iss) y Audiencia (aud)
        
        // if ($payload['iss'] !== 'tu-dominio.com') { ... }
    }

    // Dentro de la clase JWT

    /**
     * Verifica que la firma recalculada coincida con la firma proporcionada.
     * @throws \Exception Si la firma no coincide.
     */
    private function verifySignature(
        string $base64UrlHeader, 
        string $base64UrlPayload, 
        string $base64UrlSignature
    ): void
    {
        // String a firmar: Base64URL(Header) . "." . Base64URL(Payload)
        $dataToVerify = $base64UrlHeader . '.' . $base64UrlPayload;

        // Recalcular la firma usando nuestra clave secreta
        $recalculatedSignature = $this->createSignature($dataToVerify);
        
        // Comparar la firma recalculada con la firma recibida.
        // OJO: Usar hash_equals() es crucial para prevenir ataques de temporización (timing attacks).
        if (!hash_equals($recalculatedSignature, $base64UrlSignature)) {
            throw new \Exception("Firma del token inválida. El token ha sido manipulado.");
        }
    }

    // Dentro de la clase JWT

    /**
     * Decodifica y verifica un JSON Web Token (JWT).
     * @param string $token El token JWT a validar.
     * @return array Los datos del Payload (claims).
     * @throws \Exception Si el token es inválido o la firma no coincide.
     */
    public function decode(string $token): array
    {
        // 1. Verificar la estructura: debe tener 3 partes separadas por puntos.
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new \Exception("Formato de token JWT inválido. Se esperan 3 partes.");
        }
        
        // Asignar las partes
        list($base64UrlHeader, $base64UrlPayload, $base64UrlSignature) = $parts;

        // 2. Decodificar Header y Payload
        $header = $this->decodeJsonPart($base64UrlHeader);
        $payload = $this->decodeJsonPart($base64UrlPayload);

        // 3. Validación de Claims Críticas (Antes de verificar la firma)
        $this->validateCriticalClaims($header, $payload);
        
        // 4. Verificación de la Firma
        $this->verifySignature($base64UrlHeader, $base64UrlPayload, $base64UrlSignature);

        // Si todo es exitoso, devuelve los datos
        return $payload;
    }

    /**
     * Método helper para decodificar una parte Base64URL y convertirla a un array JSON.
     */
    private function decodeJsonPart(string $base64UrlPart): array
    {
        $json = Base64Url::decode($base64UrlPart);
        $data = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            throw new \Exception("Parte del token (Header o Payload) es inválida o no es JSON.");
        }
        return $data;
    }

    // ... otros métodos
}
