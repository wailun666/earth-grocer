<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Color\Color;

class QRHelper
{
    private static $secretKey = 'earth_grocer_secret_2025'; // Change this to your own secret

    /**
     * Generate QR code for member
     * @param array $memberData Member information
     * @param bool $returnBase64 If true, returns base64 string; if false, saves to file
     * @return string Base64 string or file path
     */
    public static function generateMemberQR($memberData, $returnBase64 = true)
    {
        // Create data array with security signature
        $qrData = [
            'member_id' => $memberData['member_id'],
            'name' => $memberData['name'],
            'tier' => $memberData['level_name'] ?? 'Seed',
            'issued' => date('Y-m-d'),
            'signature' => self::generateSignature($memberData)
        ];

        // Convert to JSON
        $jsonData = json_encode($qrData);

        // Create QR code
        $qrCode = new QrCode(
            data: $jsonData,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 300,
            margin: 10,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: new Color(0, 0, 0),
            backgroundColor: new Color(255, 255, 255)
        );

        $writer = new PngWriter();
        $result = $writer->write($qrCode);

        if ($returnBase64) {
            // Return base64 encoded image
            return $result->getDataUri();
        } else {
            // Save to file
            $filename = 'member_' . $memberData['member_id'] . '_' . time() . '.png';
            $filepath = __DIR__ . '/../../public/images/qr/' . $filename;
            $result->saveToFile($filepath);
            return 'public/images/qr/' . $filename;
        }
    }

    /**
     * Generate HMAC signature for data verification
     */
    private static function generateSignature($memberData)
    {
        $data = $memberData['member_id'] . $memberData['name'] . ($memberData['level_name'] ?? 'Seed');
        return hash_hmac('sha256', $data, self::$secretKey);
    }

    /**
     * Verify QR code signature (for future scanning feature)
     */
    public static function verifySignature($qrData)
    {
        $memberData = [
            'member_id' => $qrData['member_id'],
            'name' => $qrData['name'],
            'level_name' => $qrData['tier']
        ];
        $expectedSignature = self::generateSignature($memberData);
        return hash_equals($expectedSignature, $qrData['signature']);
    }
}
