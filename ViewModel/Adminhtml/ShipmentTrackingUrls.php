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

namespace Frenet\Shipping\ViewModel\Adminhtml;

use Frenet\Shipping\Model\Tracking\RequestTrackingUrlResolver;
use Frenet\Shipping\Model\Tracking\ShipmentTrackUrl;
use Frenet\Shipping\Model\Tracking\TrackingUrlValidator;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Sales\Model\Order\Shipment\Track;

/**
 * Gives the admin tracking templates the tracking URL field and the URL saved on each track.
 */
class ShipmentTrackingUrls implements ArgumentInterface
{
    /**
     * @param ShipmentTrackUrl $trackUrl
     */
    public function __construct(
        private readonly ShipmentTrackUrl $trackUrl
    ) {
    }

    /**
     * Returns the tracking URL saved on the track, or an empty string when it has none.
     *
     * @param Track $track
     *
     * @return string
     */
    public function getUrl(Track $track): string
    {
        return $this->trackUrl->get($track);
    }

    /**
     * Returns the name of the tracking URL field posted by the forms.
     *
     * @return string
     */
    public function getFieldName(): string
    {
        return RequestTrackingUrlResolver::FIELD;
    }

    /**
     * Returns the longest tracking URL the admin accepts.
     *
     * @return int
     */
    public function getMaxLength(): int
    {
        return TrackingUrlValidator::MAX_LENGTH;
    }
}
