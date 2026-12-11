<?php

declare(strict_types=1);

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'AuthController::loginForm');
$routes->get('login', 'AuthController::loginForm');
$routes->post('login', 'AuthController::attemptLogin');
$routes->post('logout', 'AuthController::logout', ['filter' => 'auth']);

$routes->get('dashboard', 'DashboardController::index', ['filter' => 'auth']);

$routes->get('scan', 'ScanController::index');
$routes->get('scan/(:segment)', 'ScanController::index/$1');
$routes->post('scan/lookup', 'ScanController::lookup', ['filter' => 'auth']);

$routes->group('tickets', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'TicketController::index', ['filter' => 'permission:tickets.use']);
    $routes->get('create', 'TicketController::create', ['filter' => 'permission:tickets.use']);
    $routes->post('/', 'TicketController::store', ['filter' => 'permission:tickets.use']);
    $routes->get('(:num)', 'TicketController::show/$1', ['filter' => 'permission:tickets.use']);
    $routes->post('(:num)/self-assign', 'TicketController::selfAssign/$1', ['filter' => 'permission:tickets.operate']);
    $routes->post('(:num)/assign', 'TicketController::assign/$1', ['filter' => 'permission:tickets.operate']);
    $routes->post('(:num)/transfer', 'TicketController::transfer/$1', ['filter' => 'permission:tickets.operate']);
    $routes->post('(:num)/comments', 'TicketController::comment/$1', ['filter' => 'permission:tickets.use']);
    $routes->post('(:num)/priority', 'TicketController::updatePriority/$1', ['filter' => 'permission:tickets.operate']);
    $routes->post('(:num)/pending', 'TicketController::pending/$1', ['filter' => 'permission:tickets.operate']);
    $routes->post('(:num)/resume', 'TicketController::resume/$1', ['filter' => 'permission:tickets.operate']);
    $routes->post('(:num)/resolve', 'TicketController::resolve/$1', ['filter' => 'permission:tickets.operate']);
    $routes->post('(:num)/confirm', 'TicketController::confirm/$1', ['filter' => 'permission:tickets.use']);
    $routes->post('(:num)/reopen', 'TicketController::reopen/$1', ['filter' => 'permission:tickets.use']);
});

$routes->group('notifications', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'NotificationController::index');
    $routes->post('(:num)/read', 'NotificationController::markRead/$1');
    $routes->post('mark-all-read', 'NotificationController::markAllRead');
});

$routes->group('reports', ['filter' => ['auth', 'permission:reports.view']], static function (RouteCollection $routes): void {
    $routes->get('/', 'ReportController::index');
    $routes->get('export-xlsx', 'ReportController::exportXlsx');
    $routes->get('export-pdf', 'ReportController::exportPdf');
});

$routes->get('attachments/(:num)', 'AttachmentController::view/$1', ['filter' => 'auth']);

$routes->group('admin', ['filter' => ['auth', 'role:admin']], static function (RouteCollection $routes): void {
    $routes->get('users', 'Admin\UserController::index', ['filter' => 'permission:admin.users.manage']);
    $routes->post('users', 'Admin\UserController::store', ['filter' => 'permission:admin.users.manage']);
    $routes->post('users/(:num)/update', 'Admin\UserController::update/$1', ['filter' => 'permission:admin.users.manage']);
    $routes->post('users/(:num)/toggle-status', 'Admin\UserController::toggleStatus/$1', ['filter' => 'permission:admin.users.manage']);
    $routes->post('users/(:num)/archive', 'Admin\UserController::archive/$1', ['filter' => 'permission:admin.users.manage']);

    $routes->get('sla', 'Admin\SlaController::index', ['filter' => 'permission:admin.sla.manage']);
    $routes->post('sla/policies/(:num)/update', 'Admin\SlaController::updatePolicy/$1', ['filter' => 'permission:admin.sla.manage']);
    $routes->post('sla/business-hours/(:num)/update', 'Admin\SlaController::updateBusinessHour/$1', ['filter' => 'permission:admin.sla.manage']);
    $routes->post('sla/holidays', 'Admin\SlaController::addHoliday', ['filter' => 'permission:admin.sla.manage']);
    $routes->post('sla/holidays/(:num)/delete', 'Admin\SlaController::deleteHoliday/$1', ['filter' => 'permission:admin.sla.manage']);

    $routes->get('organization', 'Admin\OrganizationController::index', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/departments', 'Admin\OrganizationController::storeDepartment', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/departments/(:num)/update', 'Admin\OrganizationController::updateDepartment/$1', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/departments/(:num)/archive', 'Admin\OrganizationController::archiveDepartment/$1', ['filter' => 'permission:admin.org.manage']);

    $routes->post('organization/buildings', 'Admin\OrganizationController::storeBuilding', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/buildings/(:num)/update', 'Admin\OrganizationController::updateBuilding/$1', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/buildings/(:num)/archive', 'Admin\OrganizationController::archiveBuilding/$1', ['filter' => 'permission:admin.org.manage']);

    $routes->post('organization/floors', 'Admin\OrganizationController::storeFloor', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/floors/(:num)/update', 'Admin\OrganizationController::updateFloor/$1', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/floors/(:num)/archive', 'Admin\OrganizationController::archiveFloor/$1', ['filter' => 'permission:admin.org.manage']);

    $routes->post('organization/rooms', 'Admin\OrganizationController::storeRoom', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/rooms/(:num)/update', 'Admin\OrganizationController::updateRoom/$1', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/rooms/(:num)/archive', 'Admin\OrganizationController::archiveRoom/$1', ['filter' => 'permission:admin.org.manage']);

    $routes->post('organization/asset-categories', 'Admin\OrganizationController::storeAssetCategory', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/asset-categories/(:num)/update', 'Admin\OrganizationController::updateAssetCategory/$1', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/asset-categories/(:num)/archive', 'Admin\OrganizationController::archiveAssetCategory/$1', ['filter' => 'permission:admin.org.manage']);

    $routes->post('organization/ticket-categories', 'Admin\OrganizationController::storeTicketCategory', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/ticket-categories/(:num)/update', 'Admin\OrganizationController::updateTicketCategory/$1', ['filter' => 'permission:admin.org.manage']);
    $routes->post('organization/ticket-categories/(:num)/archive', 'Admin\OrganizationController::archiveTicketCategory/$1', ['filter' => 'permission:admin.org.manage']);

    $routes->get('assets', 'Admin\AssetController::index', ['filter' => 'permission:admin.assets.manage']);
    $routes->post('assets', 'Admin\AssetController::store', ['filter' => 'permission:admin.assets.manage']);
    $routes->get('assets/(:num)', 'Admin\AssetController::show/$1', ['filter' => 'permission:admin.assets.manage']);
    $routes->post('assets/(:num)/update', 'Admin\AssetController::update/$1', ['filter' => 'permission:admin.assets.manage']);
    $routes->post('assets/(:num)/move-room', 'Admin\AssetController::moveRoom/$1', ['filter' => 'permission:admin.assets.manage']);
    $routes->post('assets/(:num)/archive', 'Admin\AssetController::archive/$1', ['filter' => 'permission:admin.assets.manage']);
    $routes->get('assets/(:num)/qr-label', 'Admin\QrLabelController::label/$1', ['filter' => 'permission:admin.assets.manage']);
    $routes->get('assets/(:num)/qr-download', 'Admin\QrLabelController::downloadSvg/$1', ['filter' => 'permission:admin.assets.manage']);

    $routes->get('audit-logs', 'Admin\AuditLogController::index', ['filter' => 'permission:admin.audit.view']);
    $routes->get('archives', 'Admin\ArchiveController::index');
    $routes->post('archives/restore', 'Admin\ArchiveController::restore');
});
