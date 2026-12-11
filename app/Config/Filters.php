<?php

declare(strict_types=1);

namespace Config;

use App\Filters\AuthFilter;
use App\Filters\PermissionFilter;
use App\Filters\RoleFilter;
use CodeIgniter\Config\Filters as BaseFilters;
use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Filters\SecureHeaders;

class Filters extends BaseFilters
{
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'auth'          => AuthFilter::class,
        'role'          => RoleFilter::class,
        'permission'    => PermissionFilter::class,
    ];

    public array $required = [
        'before' => [
            'invalidchars',
        ],
        'after' => [
            'performance',
            'toolbar',
        ],
    ];

    public array $globals = [
        'before' => [
            'csrf' => [
                'except' => [],
            ],
            'secureheaders',
        ],
        'after' => [],
    ];

    public array $methods = [];

    public array $filters = [
        'auth' => [
            'before' => [
                'dashboard',
                'dashboard/*',
                'scan',
                'scan/*',
                'tickets',
                'tickets/*',
                'notifications',
                'notifications/*',
                'reports',
                'reports/*',
                'attachments',
                'attachments/*',
                'admin',
                'admin/*',
            ],
        ],
    ];
}
