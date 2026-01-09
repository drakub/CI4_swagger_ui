<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');

// Create API documentation ...
$routes->get('swagger/generate', 'Api\SwaggerDocGenerator::generate');
$routes->get('docs', 'Api\SwaggerDocGenerator::index');
