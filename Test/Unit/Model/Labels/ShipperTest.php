<?php
/**
 * Frenet Shipping Gateway
 *
 * @category Frenet
 */

declare(strict_types=1);

namespace Frenet\Shipping\Test\Unit\Model\Labels;

use Frenet\Shipping\Model\Labels\Shipper;
use Frenet\Shipping\Model\Tracking\TrackUrlWriter;
use Frenet\Shipping\Model\TrackingSync\InTransit;
use Magento\Sales\Api\Data\ShipmentTrackCreationInterface;
use Magento\Sales\Api\Data\ShipmentTrackCreationInterfaceFactory;
use Magento\Sales\Api\ShipmentRepositoryInterface;
use Magento\Sales\Api\ShipOrderInterface;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Email\Sender\ShipmentSender;
use Magento\Sales\Model\Order\Shipment;
use Magento\Sales\Model\Order\Shipment\Track;
use Magento\Sales\Model\Order\Shipment\TrackFactory;
use Magento\Sales\Model\ResourceModel\Order\Shipment\Collection as ShipmentCollection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the tracking URL of a Frenet label reaches the track the Shipper puts on the order.
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)
 */
class ShipperTest extends TestCase
{
    /**
     * @var string
     */
    private const URL = 'https://rastreio.frenet.com.br/COR/FR123456789BR';

    /**
     * @var ShipOrderInterface&MockObject
     */
    private MockObject $shipOrder;

    /**
     * @var TrackFactory&MockObject
     */
    private MockObject $trackFactory;

    /**
     * @var ShipmentRepositoryInterface&MockObject
     */
    private MockObject $shipmentRepository;

    /**
     * @var TrackUrlWriter&MockObject
     */
    private MockObject $trackUrlWriter;

    /**
     * @var Shipper
     */
    private Shipper $shipper;

    /**
     * Builds the Shipper with mocked Magento services.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->shipOrder = $this->createMock(ShipOrderInterface::class);
        $trackCreationFactory = $this->createMock(ShipmentTrackCreationInterfaceFactory::class);
        $trackCreationFactory->method('create')->willReturn($this->createMock(ShipmentTrackCreationInterface::class));
        $this->trackFactory = $this->createMock(TrackFactory::class);
        $this->shipmentRepository = $this->createMock(ShipmentRepositoryInterface::class);
        $this->trackUrlWriter = $this->createMock(TrackUrlWriter::class);
        $this->shipper = new Shipper(
            $this->shipOrder,
            $trackCreationFactory,
            $this->trackFactory,
            $this->shipmentRepository,
            $this->createMock(InTransit::class),
            $this->createMock(ShipmentSender::class),
            $this->trackUrlWriter
        );
    }

    /**
     * Confirms the URL is saved on the track of the shipment created for an order that can still ship.
     *
     * @return void
     */
    public function testShouldSaveTheUrlOnTheShipmentCreatedForTheOrder(): void
    {
        $order = $this->order([], true);
        $this->shipOrder->expects($this->once())->method('execute')->willReturn(55);
        $this->trackUrlWriter->expects($this->once())->method('saveOnShipment')->with(55, 'FR123456789BR', self::URL);
        $this->trackUrlWriter->expects($this->never())->method('apply');

        $this->assertSame(Shipper::SHIPPED, $this->shipper->attach($order, ' fr123456789br ', self::URL));
    }

    /**
     * Confirms the URL is set on the track added to the last shipment before the shipment is saved.
     *
     * @return void
     */
    public function testShouldSetTheUrlOnTheTrackAddedToTheLastShipment(): void
    {
        $shipment = $this->createMock(Shipment::class);
        $shipment->method('getId')->willReturn(3);
        $shipments = $this->createMock(ShipmentCollection::class);
        $shipments->method('getLastItem')->willReturn($shipment);
        $order = $this->order([], false);
        $order->method('getShipmentsCollection')->willReturn($shipments);

        $track = $this->createMock(Track::class);
        $track->method('setCarrierCode')->willReturnSelf();
        $track->method('setTitle')->willReturnSelf();
        $track->method('setNumber')->willReturnSelf();
        $this->trackFactory->method('create')->willReturn($track);

        $calls = [];
        $this->trackUrlWriter->expects($this->once())->method('apply')->with($track, self::URL)
            ->willReturnCallback(function () use (&$calls): void {
                $calls[] = 'apply';
            });
        $this->shipmentRepository->expects($this->once())->method('save')->with($shipment)
            ->willReturnCallback(function () use (&$calls, $shipment): Shipment {
                $calls[] = 'save';

                return $shipment;
            });
        $this->trackUrlWriter->expects($this->never())->method('saveOnShipment');

        $this->assertSame(Shipper::ADDED, $this->shipper->attach($order, 'FR123456789BR', self::URL));
        $this->assertSame(['apply', 'save'], $calls);
    }

    /**
     * Confirms a code already on the order is left as it is, with its URL.
     *
     * @return void
     */
    public function testShouldLeaveAnExistingTrackUntouched(): void
    {
        $existing = $this->createMock(Track::class);
        $existing->method('getTrackNumber')->willReturn('FR123456789BR');
        $order = $this->order([$existing], true);
        $this->shipOrder->expects($this->never())->method('execute');
        $this->trackUrlWriter->expects($this->never())->method('apply');
        $this->trackUrlWriter->expects($this->never())->method('saveOnShipment');

        $this->assertFalse($this->shipper->addTracking($order, 'FR123456789BR', self::URL));
    }

    /**
     * Builds an order with the given tracks.
     *
     * @param Track[] $tracks
     * @param bool $canShip
     * @return Order&MockObject
     */
    private function order(array $tracks, bool $canShip): Order&MockObject
    {
        $order = $this->createMock(Order::class);
        $order->method('getTracksCollection')->willReturn($tracks);
        $order->method('getShippingDescription')->willReturn('Frenet - PAC');
        $order->method('canShip')->willReturn($canShip);
        $order->method('getEntityId')->willReturn(10);

        return $order;
    }
}
