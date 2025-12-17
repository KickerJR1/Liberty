<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for TwoFactorService.
 */
namespace App\Services;

use App\Core\Config;
use Sonata\GoogleAuthenticator\GoogleAuthenticator;
use Sonata\GoogleAuthenticator\GoogleQrUrl;

class TwoFactorService
{
    private GoogleAuthenticator $google;
    private string $appName;

    public function __construct()
    {
        $this->google = new GoogleAuthenticator();
        $this->appName = Config::get('app.name', 'My PHP Site');
    }

    public function generateSecret(): string
    {
        return $this->google->generateSecret();
    }

    public function verify(string $secret, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code);
        if (!$secret || !$code) {
            return false;
        }
        return $this->google->checkCode($secret, $code);
    }

    public function qrCodeUrl(string $identifier, string $secret): string
    {
        $label = $this->appName . ' (' . $identifier . ')';
        return GoogleQrUrl::generate($label, $secret, $this->appName);
    }
}
