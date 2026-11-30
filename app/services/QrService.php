<?php
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

class QrService
{
    /** Returns a data: URI of a QR PNG for $text (cached in storage/qr). */
    public static function dataUri(string $text): string
    {
        $file = STORAGE_PATH . '/qr/' . md5($text) . '.png';
        if (!is_file($file)) {
            $result = Builder::create()
                ->writer(new PngWriter())
                ->data($text)
                ->size(240)
                ->margin(2)
                ->build();
            $result->saveToFile($file);
        }
        return 'data:image/png;base64,' . base64_encode(file_get_contents($file));
    }
}
