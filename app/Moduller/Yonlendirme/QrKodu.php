<?php

namespace App\Moduller\Yonlendirme;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** Baskıya uygun SVG QR kodu (vektör, yüksek hata düzeltme: stant üstüne logo konabilir). */
class QrKodu
{
    public static function svg(string $adres, int $boyut = 600, string $renk = '16142E'): string
    {
        [$r, $g, $b] = sscanf($renk, '%02x%02x%02x');

        return (new Writer(new ImageRenderer(
            new RendererStyle($boyut, 2, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb($r, $g, $b))),
            new SvgImageBackEnd,
        )))->writeString($adres, 'UTF-8', ErrorCorrectionLevel::Q());
    }
}
