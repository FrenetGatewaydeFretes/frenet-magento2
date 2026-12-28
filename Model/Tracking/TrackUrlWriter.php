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

use Frenet\Shipping\Model\Carrier\Frenet;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Sales\Api\ShipmentTrackRepositoryInterface;
use Magento\Sales\Model\Order\Shipment\Track;

/**
 * Writes the tracking URL of a Frenet label on its shipment track, keeping only the links the admin form accepts.
 */
class TrackUrlWriter
{
    /**
     * @param ShipmentTrackUrl $trackUrl
     * @param TrackingUrlValidator $validator
     * @param ShipmentTrackRepositoryInterface $trackRepository
     * @param SearchCriteriaBuilder $criteriaBuilder
     */
    public function __construct(
        private readonly ShipmentTrackUrl $trackUrl,
        private readonly TrackingUrlValidator $validator,
        private readonly ShipmentTrackRepositoryInterface $trackRepository,
        private readonly SearchCriteriaBuilder $criteriaBuilder
    ) {
    }

    /**
     * Sets the tracking URL on a track that is still to be saved, when the URL is valid.
     *
     * @param Track $track
     * @param string $url
     *
     * @return void
     */
    public function apply(Track $track, string $url): void
    {
        if ($this->validator->isValid($url)) {
            $this->trackUrl->set($track, $url);
        }
    }

    /**
     * Saves the tracking URL on the Frenet tracks with this number in an already saved shipment, when it is valid.
     *
     * @param int $shipmentId
     * @param string $number
     * @param string $url
     *
     * @return void
     */
    public function saveOnShipment(int $shipmentId, string $number, string $url): void
    {
        if (!$this->validator->isValid($url)) {
            return;
        }

        $criteria = $this->criteriaBuilder
            ->addFilter('parent_id', $shipmentId)
            ->addFilter('carrier_code', Frenet::CARRIER_CODE)
            ->addFilter('track_number', $number)
            ->create();
        foreach ($this->trackRepository->getList($criteria)->getItems() as $track) {
            if ($track instanceof Track) {
                $this->trackUrl->set($track, $url);
                $this->trackRepository->save($track);
            }
        }
    }
}
