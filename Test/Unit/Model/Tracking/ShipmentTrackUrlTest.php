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

use Frenet\Shipping\Model\Tracking\ShipmentTrackUrl;
use Magento\Sales\Model\Order\Shipment\Track;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests how the tracking URL is kept in the frenet_tracking_url column of the shipment track.
 */
class ShipmentTrackUrlTest extends TestCase
{
    /**
     * Lists column values and the URL they are read as.
     *
     * @return array<string, array{mixed, string}>
     */
    public static function storedValueProvider(): array
    {
        return [
            'saved url' => ['https://a.example/1', 'https://a.example/1'],
            'no url' => [null, ''],
        ];
    }

    /**
     * Confirms the URL is read from the column, and a track without one reads as empty.
     *
     * @param mixed $stored
     * @param string $expected
     *
     * @return void
     */
    #[DataProvider('storedValueProvider')]
    public function testShouldReadTheUrlFromTheTrackColumn(mixed $stored, string $expected): void
    {
        $track = $this->createMock(Track::class);
        $track->method('getData')->with('frenet_tracking_url')->willReturn($stored);

        $this->assertSame($expected, (new ShipmentTrackUrl())->get($track));
    }

    /**
     * Confirms the URL is written to the column, to be saved with the track.
     *
     * @return void
     */
    public function testShouldWriteTheUrlToTheTrackColumn(): void
    {
        $track = $this->createMock(Track::class);
        $track->expects($this->once())->method('setData')->with('frenet_tracking_url', 'https://a.example/1');

        (new ShipmentTrackUrl())->set($track, 'https://a.example/1');
    }

    /**
     * Confirms clearing removes the URL from the track data, so nothing is written to the column.
     *
     * @return void
     */
    public function testShouldRemoveTheUrlFromTheTrack(): void
    {
        $track = $this->createMock(Track::class);
        $track->expects($this->once())->method('unsetData')->with('frenet_tracking_url');

        (new ShipmentTrackUrl())->clear($track);
    }
}
