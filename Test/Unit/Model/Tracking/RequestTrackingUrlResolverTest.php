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

namespace Frenet\Shipping\Test\Unit\Model\Tracking;

use Frenet\Shipping\Model\Tracking\RequestTrackingUrlResolver;
use Magento\Framework\App\RequestInterface;
use Magento\Sales\Api\Data\ShipmentTrackInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests how the tracking URL typed in each admin form is matched to the track about to be saved.
 */
class RequestTrackingUrlResolverTest extends TestCase
{
    /**
     * Confirms the URL of the "add tracking" form of an existing shipment is used for the new track.
     *
     * @return void
     */
    public function testShouldReturnTheUrlWhenTheShipmentFormPostedTheSameTrack(): void
    {
        $resolver = new RequestTrackingUrlResolver($this->request([
            'carrier' => 'frenetshipping',
            'number' => 'AA123456789BR',
            'frenet_tracking_url' => ' https://rastreio.frenet.com.br/COR/AA123456789BR ',
        ]));

        $this->assertSame(
            'https://rastreio.frenet.com.br/COR/AA123456789BR',
            $resolver->resolve($this->track('frenetshipping', 'AA123456789BR'))
        );
    }

    /**
     * Confirms the row of the new shipment and invoice forms with the same number and carrier gives the URL.
     *
     * @return void
     */
    public function testShouldReturnTheUrlOfTheMatchingRowWhenTheFormPostedSeveralTracks(): void
    {
        $resolver = new RequestTrackingUrlResolver($this->request([
            'tracking' => [
                1 => [
                    'carrier_code' => 'custom',
                    'number' => 'AA123456789BR',
                    'frenet_tracking_url' => 'https://a.example',
                ],
                2 => ['carrier_code' => 'frenetshipping', 'number' => 'BB987654321BR', 'frenet_tracking_url' => ' '],
                3 => [
                    'carrier_code' => 'frenetshipping',
                    'number' => 'AA123456789BR',
                    'frenet_tracking_url' => 'https://rastreio.frenet.com.br/COR/AA123456789BR',
                ],
            ],
        ]));

        $this->assertSame(
            'https://rastreio.frenet.com.br/COR/AA123456789BR',
            $resolver->resolve($this->track('frenetshipping', 'AA123456789BR'))
        );
        $this->assertSame('', $resolver->resolve($this->track('frenetshipping', 'BB987654321BR')));
    }

    /**
     * Confirms null is returned for a track the request did not post, such as an older track saved again.
     *
     * @return void
     */
    public function testShouldReturnNullWhenTheTrackWasNotPosted(): void
    {
        $resolver = new RequestTrackingUrlResolver($this->request([
            'carrier' => 'frenetshipping',
            'number' => 'BB987654321BR',
            'frenet_tracking_url' => 'https://rastreio.frenet.com.br/COR/BB987654321BR',
            'tracking' => 'not a list',
        ]));

        $this->assertNull($resolver->resolve($this->track('frenetshipping', 'AA123456789BR')));
        $this->assertNull($resolver->resolve($this->track('frenetshipping', '')));
    }

    /**
     * Confirms null is returned when the matching row comes from a form without the tracking URL field.
     *
     * @return void
     */
    public function testShouldReturnNullWhenTheFormHasNoUrlField(): void
    {
        $resolver = new RequestTrackingUrlResolver($this->request([
            'tracking' => [['carrier_code' => 'frenetshipping', 'number' => 'AA123456789BR']],
        ]));

        $this->assertNull($resolver->resolve($this->track('frenetshipping', 'AA123456789BR')));
    }

    /**
     * Confirms values that are not text read as blank, so they are cleared instead of saved.
     *
     * @return void
     */
    public function testShouldReadTheUrlAsBlankWhenItIsNotText(): void
    {
        $resolver = new RequestTrackingUrlResolver($this->request([
            'tracking' => [
                ['carrier_code' => 'frenetshipping', 'number' => 'AA123456789BR', 'frenet_tracking_url' => ['x']],
                'not a row',
            ],
        ]));

        $this->assertSame('', $resolver->resolve($this->track('frenetshipping', 'AA123456789BR')));
    }

    /**
     * Builds a request that answers getParam() from the given parameters.
     *
     * @param mixed[] $params
     *
     * @return RequestInterface
     */
    private function request(array $params): RequestInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $key, mixed $default = null): mixed => $params[$key] ?? $default
        );

        return $request;
    }

    /**
     * Builds a track with the given carrier and number.
     *
     * @param string $carrier
     * @param string $number
     *
     * @return ShipmentTrackInterface
     */
    private function track(string $carrier, string $number): ShipmentTrackInterface
    {
        $track = $this->createStub(ShipmentTrackInterface::class);
        $track->method('getCarrierCode')->willReturn($carrier);
        $track->method('getTrackNumber')->willReturn($number);

        return $track;
    }
}
