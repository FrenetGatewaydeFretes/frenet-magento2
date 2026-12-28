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

use Magento\Sales\Model\Order\Shipment\Track;

/**
 * Reads and writes the tracking URL kept in the frenet_tracking_url column of the shipment track.
 */
class ShipmentTrackUrl
{
    /**
     * @var string
     */
    public const COLUMN = 'frenet_tracking_url';

    /**
     * Returns the tracking URL of the track, or an empty string when it has none.
     *
     * @param Track $track
     *
     * @return string
     */
    public function get(Track $track): string
    {
        $url = $track->getData(self::COLUMN);

        return is_string($url) ? $url : '';
    }

    /**
     * Sets the tracking URL on the track, to be saved with it.
     *
     * @param Track $track
     * @param string $url
     *
     * @return void
     */
    public function set(Track $track, string $url): void
    {
        $track->setData(self::COLUMN, $url);
    }

    /**
     * Removes the tracking URL from the track, so a blank or unreadable value posted by the form is never saved.
     *
     * @param Track $track
     *
     * @return void
     */
    public function clear(Track $track): void
    {
        $track->unsetData(self::COLUMN);
    }
}
