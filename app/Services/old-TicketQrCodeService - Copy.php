<?php

namespace App\Services;

use Endroid\QrCode\QrCode;
//old v.4
//use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin;
// New (v5)
//use Endroid\QrCode\RoundBlockSizeMode\MarginBlockSizeMode;

use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeMode; // constants
use Endroid\QrCode\Writer\SvgWriter;

class TicketQrCodeService
{
    public function tokenForCode(string $ticketCode): string
    {
        return hash_hmac('sha256', trim($ticketCode), (string) config('app.key'));
    }

    public function validateToken(string $ticketCode, string $token): bool
    {
        return hash_equals($this->tokenForCode($ticketCode), trim($token));
    }

    public function toSvg(string $payload): string
    {
        $qrCode = QrCode::create($payload)
            ->setSize(360)
            ->setMargin(12)
            //->setRoundBlockSizeMode(new RoundBlockSizeMode());
            //->setRoundBlockSizeMode(new MarginBlockSizeMode());
            ->setRoundBlockSizeMode(RoundBlockSizeMode::MARGIN); // use constant

        return (new SvgWriter())->write($qrCode)->getString();
    }
}
