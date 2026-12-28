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

namespace Frenet\Shipping\Observer\Sales;

use Frenet\Shipping\Model\Tracking\RequestTrackingUrlResolver;
use Frenet\Shipping\Model\Tracking\ShipmentTrackUrl;
use Frenet\Shipping\Model\Tracking\TrackingUrlValidator;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order\Shipment\Track;

/**
 * Puts the tracking URL typed in the admin on the track before it is saved, so a bad link saves nothing.
 */
class SaveTrackingUrl implements ObserverInterface
{
    /**
     * @param RequestTrackingUrlResolver $resolver
     * @param TrackingUrlValidator $validator
     * @param ShipmentTrackUrl $trackUrl
     */
    public function __construct(
        private readonly RequestTrackingUrlResolver $resolver,
        private readonly TrackingUrlValidator $validator,
        private readonly ShipmentTrackUrl $trackUrl
    ) {
    }

    /**
     * Sets the tracking URL posted for the track about to be saved, refusing an invalid one.
     *
     * @param Observer $observer
     *
     * @return void
     *
     * @throws LocalizedException
     */
    public function execute(Observer $observer): void
    {
        $track = $observer->getEvent()->getData('track');
        if (!$track instanceof Track) {
            return;
        }

        $url = $this->resolver->resolve($track);
        if ($url === null) {
            return;
        }

        if ($url === '') {
            $this->trackUrl->clear($track);

            return;
        }

        if (!$this->validator->isValid($url)) {
            throw new LocalizedException($this->validator->getErrorMessage());
        }

        $this->trackUrl->set($track, $url);
    }
}
