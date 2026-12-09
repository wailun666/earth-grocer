<?php
class RecaptchaHelper
{
    private $siteKey;
    private $secretKey;
    private $verifyUrl;

    public function __construct()
    {
        $config = require __DIR__ . '/../config/recaptcha.php';
        $this->siteKey = $config['site_key'];
        $this->secretKey = $config['secret_key'];
        $this->verifyUrl = $config['verify_url'];
    }

    public function getSiteKey()
    {
        return $this->siteKey;
    }

    public function verify($response, $remoteIp = null)
    {
        if (empty($response)) {
            return false;
        }

        $data = [
            'secret' => $this->secretKey,
            'response' => $response
        ];

        if ($remoteIp) {
            $data['remoteip'] = $remoteIp;
        }

        $options = [
            'http' => [
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($data)
            ]
        ];

        $context = stream_context_create($options);
        $result = file_get_contents($this->verifyUrl, false, $context);
        
        if ($result === false) {
            return false;
        }

        $json = json_decode($result, true);
        return isset($json['success']) && $json['success'] === true;
    }
}
?>