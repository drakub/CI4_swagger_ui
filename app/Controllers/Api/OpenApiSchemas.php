<?php
/**
 * Documentation-only class holding shared OpenAPI schema components
 * (e.g. the common error response shape) referenced via $ref across every endpoint.
 *
 * @package   MFAS
 * @copyright Copyright (c) 2026 Draku Job. All rights reserved.
 * @license   Proprietary - not licensed for redistribution
 * @author    Job Draku <jobdraku497@gmail.com>
 */

namespace App\Controllers\Api;

use OpenApi\Attributes as OA;

/**
 * Documentation-only class - no runtime logic, never instantiated.
 * Holds OpenAPI schema components shared across multiple endpoints'
 * responses, matching the real YetiForce docs' pattern of $ref-ing a
 * shared "Exception" schema instead of redefining the error shape
 * inline on every single operation. swagger-php's Generator::scan()
 * picks up attributes from any class in the scanned path, so this
 * doesn't need to be wired into Dispatcher or routed to - it exists
 * purely to be found during the /swagger/generate scan.
 */
#[OA\Schema(
    schema: 'Exception',
    title: 'Error response',
    properties: [
        new OA\Property(property: 'status', type: 'integer', enum: [0], example: 0),
        new OA\Property(property: 'error', type: 'string', example: 'Invalid username or password'),
    ],
    type: 'object'
)]
class OpenApiSchemas
{
}