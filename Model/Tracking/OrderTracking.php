<?php
/**
 * Frenet_Shipping
 *
 * @vendor    Frenet
 * @package   Shipping
 *
 * @copyright © 2026 Diego M. Miyabara. All rights reserved.
 * @author    Diego M. Miyabara <diego.miyabara@frenet.com.br>
 */

declare(strict_types=1);

namespace Frenet\Shipping\Model\Tracking;

/**
 * Carries the latest Frenet tracking code of an order and its tracking URL, when the admin informed one.
 */
class OrderTracking
{
    /**
     * @param string $code
     * @param string|null $url
     */
    public function __construct(
        public readonly string $code,
        public readonly ?string $url
    ) {
    }
}
