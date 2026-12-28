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
use Frenet\Shipping\Model\Tracking\TrackingUrlValidator;
use Frenet\Shipping\Model\Tracking\TrackUrlWriter;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Sales\Api\Data\ShipmentTrackSearchResultInterface;
use Magento\Sales\Api\ShipmentTrackRepositoryInterface;
use Magento\Sales\Model\Order\Shipment\Track;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests how the tracking URL of a Frenet label reaches its shipment track.
 */
class TrackUrlWriterTest extends TestCase
{
    /**
     * @var string
     */
    private const URL = 'https://rastreio.frenet.com.br/COR/FR123456789BR';

    /**
     * @var ShipmentTrackRepositoryInterface&MockObject
     */
    private MockObject $trackRepository;

    /**
     * @var SearchCriteriaBuilder&MockObject
     */
    private MockObject $searchCriteriaBuilder;

    /**
     * @var TrackUrlWriter
     */
    private TrackUrlWriter $writer;

    /**
     * Builds the writer with the real URL accessor and validator.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->trackRepository = $this->createMock(ShipmentTrackRepositoryInterface::class);
        $this->searchCriteriaBuilder = $this->createMock(SearchCriteriaBuilder::class);
        $this->writer = new TrackUrlWriter(
            new ShipmentTrackUrl(),
            new TrackingUrlValidator(),
            $this->trackRepository,
            $this->searchCriteriaBuilder
        );
    }

    /**
     * Confirms a valid URL is set on the track that is still to be saved.
     *
     * @return void
     */
    public function testShouldSetAValidUrlOnTheTrack(): void
    {
        $track = $this->createMock(Track::class);
        $track->expects($this->once())->method('setData')->with(ShipmentTrackUrl::COLUMN, self::URL);

        $this->writer->apply($track, self::URL);
    }

    /**
     * Confirms an empty or non-https URL leaves the track untouched.
     *
     * @return void
     */
    public function testShouldIgnoreAnInvalidUrlOnTheTrack(): void
    {
        $track = $this->createMock(Track::class);
        $track->expects($this->never())->method('setData');

        $this->writer->apply($track, '');
        $this->writer->apply($track, 'http://rastreio.frenet.com.br/COR/FR123456789BR');
    }

    /**
     * Confirms the URL is saved on the Frenet tracks with the number in the shipment.
     *
     * @return void
     */
    public function testShouldSaveTheUrlOnTheFrenetTrackOfTheShipment(): void
    {
        $filters = [];
        $this->searchCriteriaBuilder->method('addFilter')->willReturnCallback(
            function (string $field, mixed $value) use (&$filters): SearchCriteriaBuilder {
                $filters[$field] = $value;

                return $this->searchCriteriaBuilder;
            }
        );
        $criteria = $this->createMock(SearchCriteria::class);
        $this->searchCriteriaBuilder->method('create')->willReturn($criteria);

        $track = $this->createMock(Track::class);
        $track->expects($this->once())->method('setData')->with(ShipmentTrackUrl::COLUMN, self::URL);
        $result = $this->createMock(ShipmentTrackSearchResultInterface::class);
        $result->method('getItems')->willReturn([$track]);
        $this->trackRepository->expects($this->once())->method('getList')->with($criteria)->willReturn($result);
        $this->trackRepository->expects($this->once())->method('save')->with($track);

        $this->writer->saveOnShipment(7, 'FR123456789BR', self::URL);

        $this->assertSame(
            ['parent_id' => 7, 'carrier_code' => 'frenetshipping', 'track_number' => 'FR123456789BR'],
            $filters
        );
    }

    /**
     * Confirms an invalid URL never queries nor saves the shipment tracks.
     *
     * @return void
     */
    public function testShouldNotTouchTheShipmentWithAnInvalidUrl(): void
    {
        $this->trackRepository->expects($this->never())->method('getList');
        $this->trackRepository->expects($this->never())->method('save');

        $this->writer->saveOnShipment(7, 'FR123456789BR', '');
        $this->writer->saveOnShipment(7, 'FR123456789BR', 'https://' . str_repeat('a', 260) . '.com');
    }
}
