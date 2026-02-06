<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

// Create API documentation ...
$routes->get('swagger/generate', 'Api\SwaggerDocGenerator::generate');
$routes->get('docs', 'Api\SwaggerDocGenerator::index');

$routes->group('ws', ['namespace' => 'App\Controllers\Api\Standard', 'filter' => 'apiAuth'], function($routes) {

    // This captures the 3 segments and passes them as arguments to index()
//    $routes->add('(:segment)/(:segment)/(:segment)', 'Dispatcher::index/$1/$2/$3');
    $routes->match(['get', 'post', 'put', 'delete'], '(:segment)/(:segment)/(:segment)', 'Dispatcher::index/$1/$2/$3');
});
