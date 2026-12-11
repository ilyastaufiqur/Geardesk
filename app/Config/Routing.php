<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\Routing as BaseRouting;

class Routing extends BaseRouting
{
    public string $defaultNamespace = 'App\Controllers';

    public string $defaultController = 'DashboardController';

    public string $defaultMethod = 'index';

    public bool $translateURIDashes = false;

    public bool $autoRoute = false;

    public int $maximumURILength = 1000;
}
