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

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order\Shipment\Track;

/**
 * Finds the tracking URL typed next to a track number in the admin forms, which core drops when it builds the track.
 */
class RequestTrackingUrlResolver
{
    /**
     * @var string
     */
    public const FIELD = 'frenet_tracking_url';

    /**
     * @param RequestInterface $request
     */
    public function __construct(
        private readonly RequestInterface $request
    ) {
    }

    /**
     * Returns the tracking URL posted for the track, an empty string when it was left blank, or null when not posted.
     *
     * @param Track $track
     *
     * @return string|null
     */
    public function resolve(Track $track): ?string
    {
        $number = trim((string) $track->getTrackNumber());
        $carrier = (string) $track->getCarrierCode();
        if ($number === '') {
            return null;
        }

        $postedNumber = $this->request->getParam('number');
        if ($this->matches($postedNumber, $this->request->getParam('carrier'), $number, $carrier)) {
            return $this->fieldValue($this->request->getParam(self::FIELD));
        }

        $rows = $this->request->getParam('tracking');
        if (!is_array($rows)) {
            return null;
        }

        $matchingRows = array_values(array_filter(
            $rows,
            fn (mixed $row): bool => is_array($row)
                && $this->matches($row['number'] ?? null, $row['carrier_code'] ?? null, $number, $carrier)
        ));
        if ($matchingRows === []) {
            return null;
        }

        $position = count($matchingRows) > 1 ? $this->positionInShipment($track, $number, $carrier) : 0;
        $row = $matchingRows[$position] ?? $matchingRows[0];

        return $this->fieldValue($row[self::FIELD] ?? null);
    }

    /**
     * Counts the tracks with the same number and carrier added to the shipment before this one.
     *
     * @param Track $track
     * @param string $number
     * @param string $carrier
     *
     * @return int
     */
    private function positionInShipment(Track $track, string $number, string $carrier): int
    {
        try {
            $tracks = $track->getShipment()->getTracks() ?? [];
        } catch (LocalizedException) {
            return 0;
        }

        $position = 0;
        foreach ($tracks as $shipmentTrack) {
            if ($shipmentTrack === $track) {
                return $position;
            }
            if ($this->matches($shipmentTrack->getTrackNumber(), $shipmentTrack->getCarrierCode(), $number, $carrier)) {
                $position++;
            }
        }

        return 0;
    }

    /**
     * Checks whether a posted number and carrier belong to the track.
     *
     * @param mixed $postedNumber
     * @param mixed $postedCarrier
     * @param string $number
     * @param string $carrier
     *
     * @return bool
     */
    private function matches(mixed $postedNumber, mixed $postedCarrier, string $number, string $carrier): bool
    {
        return $this->toText($postedNumber) === $number && $this->toText($postedCarrier) === $carrier;
    }

    /**
     * Turns the posted URL into trimmed text, or null when the form did not post the field.
     *
     * @param mixed $value
     *
     * @return string|null
     */
    private function fieldValue(mixed $value): ?string
    {
        return $value === null ? null : $this->toText($value);
    }

    /**
     * Turns a posted value into trimmed text, ignoring arrays and objects.
     *
     * @param mixed $value
     *
     * @return string
     */
    private function toText(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
