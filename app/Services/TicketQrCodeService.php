<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\Color\Color;
use Illuminate\Support\Str;

class TicketQrCodeService
{
    protected int $size = 360;
    protected int $margin = 12;
    protected string $foregroundColor = '#000000'; // default black
    protected string $backgroundColor = '#ffffff'; // default white

    /**
     * Generate HMAC token for ticket code
     */
    public function tokenForCode(string $ticketCode): string
    {
        return hash_hmac('sha256', trim($ticketCode), (string) config('app.key'));
    }

    /**
     * Validate token against ticket code
     */
    public function validateToken(string $ticketCode, string $token): bool
    {
        return hash_equals($this->tokenForCode($ticketCode), trim($token));
    }

    /**
     * Convert hex color to Endroid Color object
     */
    protected function hexToColor(string $hex): Color
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 6) {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
            return new Color($r, $g, $b);
        }

        throw new \InvalidArgumentException('Invalid hex color: ' . $hex);
    }

    /**
     * Generate QR code as SVG string
     */
    public function toSvg(string $payload): string
    {
        $result = Builder::create()
            ->writer(new SvgWriter())
            ->data($payload)
            ->encoding(new Encoding('UTF-8'))
            ->size($this->size)
            ->margin($this->margin)
            ->foregroundColor($this->hexToColor($this->foregroundColor))
            ->backgroundColor($this->hexToColor($this->backgroundColor))
            ->build();

        return $result->getString();
    }

    /**
     * Generate QR code as PNG string
     */
    public function toPng(string $payload): string
    {
        $result = Builder::create()
            ->writer(new PngWriter())
            ->data($payload)
            ->encoding(new Encoding('UTF-8'))
            ->size($this->size)
            ->margin($this->margin)
            ->foregroundColor($this->hexToColor($this->foregroundColor))
            ->backgroundColor($this->hexToColor($this->backgroundColor))
            ->build();

        return $result->getString();
    }

    /**
     * Save QR code to disk
     *
     * @param string $payload QR code content
     * @param string $format 'svg' or 'png'
     * @param string|null $path Full path to save, or null to auto-generate in storage/app/qrcodes
     * @return string Path where file is saved
     */
    public function saveToDisk(string $payload, string $format = 'png', ?string $path = null): string
    {
        if (!in_array($format, ['png', 'svg'])) {
            throw new \InvalidArgumentException('Invalid format: use png or svg');
        }

        $content = $format === 'svg' ? $this->toSvg($payload) : $this->toPng($payload);

        if ($path === null) {
            $fileName = 'qr_' . Str::random(12) . '.' . $format;
            $path = storage_path('app/qrcodes/' . $fileName);
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
        }

        file_put_contents($path, $content);

        return $path;
    }

    /**
     * Dynamically set QR code colors (hex strings)
     */
    public function setColors(string $foreground, string $background): void
    {
        $this->foregroundColor = $foreground;
        $this->backgroundColor = $background;
    }

    /**
     * Dynamically set size and margin
     */
    public function setDimensions(int $size, int $margin): void
    {
        $this->size = $size;
        $this->margin = $margin;
    }
}