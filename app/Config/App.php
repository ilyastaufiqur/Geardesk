<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

class App extends BaseConfig
{
    public string $baseURL = 'http://localhost:8080/';

    public array $allowedHostnames = [];

    public string $indexPage = '';

    public string $uriProtocol = 'REQUEST_URI';

    public string $permittedURIChars = 'a-z 0-9~%.:_\-';

    public string $defaultLocale = 'id';

    public bool $negotiateLocale = false;

    public array $supportedLocales = ['id', 'en'];

    public string $appTimezone = 'Asia/Jakarta';

    public string $charset = 'UTF-8';

    public bool $forceGlobalSecureRequests = false;

    public int $sessionExpiration = 7200;

    public string $sessionDriver = 'CodeIgniter\Session\Handlers\FileHandler';

    public string $sessionCookieName = 'geardesk_session';

    public string $sessionSavePath = WRITEPATH . 'session';

    public int $sessionMatchIP = 0;

    public int $sessionTimeToUpdate = 300;

    public bool $sessionRegenerateDestroy = true;

    public ?string $sessionDBGroup = null;

    public string $cookiePrefix = '';

    public string $cookieDomain = '';

    public string $cookiePath = '/';

    public bool $cookieSecure = false;

    public bool $cookieHTTPOnly = true;

    public ?string $cookieSameSite = 'Lax';

    public array $proxyIPs = [];

    public bool $CSPEnabled = false;
}
