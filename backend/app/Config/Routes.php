
<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ==========================================
// HOME
// ==========================================

$routes->get('/', 'HomeController::index');


// ==========================================
// EVENTS CUSTOMER WEBSITE
// ==========================================

// Halaman semua event
$routes->get('events', 'EventController::customerIndex');

// Detail event berdasarkan slug
$routes->get('events/(:segment)', 'EventController::show/$1');


// ==========================================
// AUTHENTICATION WEBSITE
// ==========================================

$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::loginProcess');

$routes->get('register', 'AuthController::register');
$routes->post('register', 'AuthController::registerProcess');

$routes->get('logout', 'AuthController::logout');


// ==========================================
// BOOKING WEBSITE
// ==========================================

$routes->post('checkout', 'CheckoutController::index');
$routes->post('booking/create', 'BookingController::create');


// ==========================================
// PAYMENT WEBSITE
// ==========================================

$routes->get('payment/(:segment)', 'PaymentController::show/$1');
$routes->post('payment/create', 'PaymentController::create');

$routes->post(
    'admin/payments/verify/(:num)',
    'AdminPaymentController::verify/$1'
);

$routes->post('payment/confirm', 'PaymentController::confirm');


// ==========================================
// ADMIN DASHBOARD
// ==========================================

$routes->get('admin/dashboard', 'AdminController::dashboard');


// ==========================================
// ADMIN PAYMENTS
// ==========================================

$routes->get('admin/payments', 'AdminPaymentController::index');


// ==========================================
// CUSTOMER WEBSITE
// ==========================================

$routes->get('customer/dashboard', 'CustomerController::dashboard');

$routes->get(
    'customer/bookings',
    'CustomerController::bookings'
);

$routes->get(
    'customer/tickets',
    'CustomerController::tickets'
);


// ==========================================
// ADMIN CHECK-IN
// ==========================================

$routes->get('admin/check-in', 'AdminCheckInController::index');

$routes->post(
    'admin/check-in/validate',
    'AdminCheckInController::validateTicket'
);


// ==========================================
// ADMIN EVENTS
// ==========================================

$routes->get('admin/events', 'EventController::index');

$routes->get('admin/events/create', 'EventController::create');

$routes->post('admin/events/store', 'EventController::store');

$routes->get('admin/events/edit/(:num)', 'EventController::edit/$1');

$routes->post('admin/events/update/(:num)', 'EventController::update/$1');

$routes->post('admin/events/delete/(:num)', 'EventController::delete/$1');


// ==========================================
// ADMIN TICKET CATEGORIES
// ==========================================

$routes->get(
    'admin/ticket-categories',
    'TicketCategoryController::index'
);

$routes->get(
    'admin/ticket-categories/create',
    'TicketCategoryController::create'
);

$routes->post(
    'admin/ticket-categories/store',
    'TicketCategoryController::store'
);

$routes->get(
    'admin/ticket-categories/edit/(:num)',
    'TicketCategoryController::edit/$1'
);

$routes->post(
    'admin/ticket-categories/update/(:num)',
    'TicketCategoryController::update/$1'
);

$routes->post(
    'admin/ticket-categories/delete/(:num)',
    'TicketCategoryController::delete/$1'
);


// ==========================================
// BOOKING EXPIRATION
// ==========================================

$routes->post(
    'admin/bookings/expire',
    'BookingExpirationController::run'
);


// ==========================================
// ADMIN REPORTS
// ==========================================

$routes->get('admin/reports', 'ReportController::index');


// ==========================================
// ADMIN USER MANAGEMENT
// ==========================================

$routes->get('admin/users', 'UserController::index');

$routes->get(
    'admin/users/edit/(:num)',
    'UserController::edit/$1'
);

$routes->post(
    'admin/users/update/(:num)',
    'UserController::update/$1'
);

$routes->post(
    'admin/users/toggle-status/(:num)',
    'UserController::toggleStatus/$1'
);

$routes->post(
    'admin/users/delete/(:num)',
    'UserController::delete/$1'
);


// ==========================================
// ADMIN BOOKINGS
// ==========================================

$routes->get(
    'admin/bookings',
    'AdminBookingController::index'
);


// ==========================================
// ADMIN E-TICKETS
// ==========================================

$routes->get(
    'admin/e-tickets',
    'AdminTicketController::index'
);


// ==========================================
// API MOBILE
// ==========================================

$routes->group(
    'api/v1',
    [
        'namespace' => 'App\Controllers\Api'
    ],
    function ($routes) {

        // ----------------------------------
        // EVENTS
        // ----------------------------------

        $routes->get(
            'events',
            'EventController::index'
        );


        // ----------------------------------
        // AUTHENTICATION
        // ----------------------------------

        $routes->post(
            'auth/login',
            'AuthController::login'
        );

        $routes->post(
            'auth/register',
            'AuthController::register'
        );


        // ----------------------------------
        // PROTECTED AUTHENTICATION
        // ----------------------------------

        $routes->get(
            'auth/profile',
            'AuthController::profile',
            ['filter' => 'auth']
        );

        $routes->post(
            'auth/logout',
            'AuthController::logout',
            ['filter' => 'auth']
        );


        // ----------------------------------
        // CUSTOMER DASHBOARD
        // ----------------------------------

        $routes->get(
            'customer/dashboard',
            'DashboardController::index',
            ['filter' => 'auth']
        );


        // ----------------------------------
        // CUSTOMER BOOKINGS
        // ----------------------------------

        $routes->get(
            'customer/bookings',
            'BookingController::index',
            ['filter' => 'auth']
        );

        $routes->post(
            'customer/bookings/create',
            'BookingController::create',
            ['filter' => 'auth']
        );


        // ----------------------------------
        // CUSTOMER E-TICKETS
        // ----------------------------------

        $routes->get(
            'customer/tickets',
            'BookingController::tickets',
            ['filter' => 'auth']
        );


        // ----------------------------------
        // EVENT DETAIL MOBILE
        // ----------------------------------

        $routes->get(
            'events/(:num)',
            'EventController::show/$1'
        );

        $routes->get(
            'events/(:num)/tickets',
            'EventController::tickets/$1'
        );


        // ----------------------------------
        // CUSTOMER PAYMENT
        // ----------------------------------

        $routes->post(
            'customer/bookings/(:num)/payment',
            'PaymentController::create/$1',
            ['filter' => 'auth']
        );

        $routes->post(
            'customer/bookings/(:num)/payment/simulate-success',
            'PaymentController::simulateSuccess/$1',
            ['filter' => 'auth']
        );

    }
);
