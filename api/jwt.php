<?php
// Simple JWT implementation
class JWT {
    
    public static function encode($payload, $secret, $algorithm = 'HS256') {
        $header = [
            'typ' => 'JWT',
            'alg' => $algorithm
        ];
        
        $header64 = self::base64urlEncode(json_encode($header));
        $payload64 = self::base64urlEncode(json_encode($payload));
        
        $signature = hash_hmac('sha256', "$header64.$payload64", $secret, true);
        $signature64 = self::base64urlEncode($signature);
        
        return "$header64.$payload64.$signature64";
    }
    
    public static function decode($token, $secret, $verify = true) {
        $parts = explode('.', $token);
        
        if (count($parts) != 3) {
            throw new Exception('Invalid token format');
        }
        
        list($header64, $payload64, $signature64) = $parts;
        
        if ($verify) {
            $signature = hash_hmac('sha256', "$header64.$payload64", $secret, true);
            $signature64_computed = self::base64urlEncode($signature);
            
            if (!hash_equals($signature64, $signature64_computed)) {
                throw new Exception('Invalid signature');
            }
        }
        
        $payload = json_decode(self::base64urlDecode($payload64), true);
        
        // Check expiration
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            throw new Exception('Token expired');
        }
        
        return $payload;
    }
    
    private static function base64urlEncode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
    
    private static function base64urlDecode($data) {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', 4 - strlen($data) % 4));
    }
}
?>
