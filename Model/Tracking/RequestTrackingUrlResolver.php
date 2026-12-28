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
use Magento\Sales\Api\Data\ShipmentTrackInterface;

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
     * Returns the tracking URL posted for the track, or an empty string when none was typed.
     *
     * @param ShipmentTrackInterface $track
     *
     * @return string
     */
    public function resolve(ShipmentTrackInterface $track): string
    {
        $number = trim((string) $track->getTrackNumber());
        $carrier = (string) $track->getCarrierCode();
        if ($number === '') {
            return '';
        }

        $postedNumber = $this->request->getParam('number');
        if ($this->matches($postedNumber, $this->request->getParam('carrier'), $number, $carrier)) {
            return $this->toText($this->request->getParam(self::FIELD));
        }

        $rows = $this->request->getParam('tracking');
        if (!is_array($rows)) {
            return '';
        }

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($this->matches($row['number'] ?? null, $row['carrier_code'] ?? null, $number, $carrier)) {
                return $this->toText($row[self::FIELD] ?? null);
            }
        }

        return '';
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
