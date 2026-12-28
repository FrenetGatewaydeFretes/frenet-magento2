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

namespace Frenet\Shipping\Test\Unit\Plugin\Sales;

use Frenet\Shipping\Model\Tracking\OrderTracking;
use Frenet\Shipping\Model\Tracking\OrderTrackingReader;
use Frenet\Shipping\Plugin\Sales\OrderRepositoryTracking;
use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderExtensionInterface;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests how the Frenet tracking code and URL reach the orders returned by the order repository.
 */
class OrderRepositoryTrackingTest extends TestCase
{
    /**
     * @var OrderTrackingReader&MockObject
     */
    private MockObject $reader;

    /**
     * @var OrderExtensionFactory&MockObject
     */
    private MockObject $extensionFactory;

    /**
     * @var OrderRepositoryTracking
     */
    private OrderRepositoryTracking $plugin;

    /**
     * Builds the plugin with a mocked reader and extension factory.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->reader = $this->createMock(OrderTrackingReader::class);
        $this->extensionFactory = $this->createMock(OrderExtensionFactory::class);
        $this->plugin = new OrderRepositoryTracking($this->reader, $this->extensionFactory);
    }

    /**
     * Confirms a loaded order gets the code and URL of its latest Frenet track.
     *
     * @return void
     */
    public function testShouldAddTheCodeAndUrlWhenTheOrderHasAFrenetTrack(): void
    {
        $extension = $this->extension();
        $extension->expects($this->once())->method('setFrenetTrackingCode')->with('AA123456789BR');
        $extension->expects($this->once())->method('setFrenetTrackingUrl')
            ->with('https://rastreio.frenet.com.br/COR/AA123456789BR');

        $order = $this->order(10, $extension);
        $order->expects($this->once())->method('setExtensionAttributes')->with($extension);
        $this->reader->expects($this->once())->method('getByOrderIds')->with([10])->willReturn([
            10 => new OrderTracking('AA123456789BR', 'https://rastreio.frenet.com.br/COR/AA123456789BR'),
        ]);

        $this->assertSame($order, $this->plugin->afterGet($this->createStub(OrderRepositoryInterface::class), $order));
    }

    /**
     * Confirms the URL attribute stays absent when no URL was informed, and a new extension object is created.
     *
     * @return void
     */
    public function testShouldAddOnlyTheCodeWhenTheTrackHasNoUrl(): void
    {
        $extension = $this->extension();
        $extension->expects($this->once())->method('setFrenetTrackingCode')->with('AA123456789BR');
        $extension->expects($this->never())->method('setFrenetTrackingUrl');
        $this->extensionFactory->expects($this->once())->method('create')->willReturn($extension);

        $order = $this->order(10, null);
        $order->expects($this->once())->method('setExtensionAttributes')->with($extension);
        $this->reader->method('getByOrderIds')->willReturn([10 => new OrderTracking('AA123456789BR', null)]);

        $this->plugin->afterGet($this->createStub(OrderRepositoryInterface::class), $order);
    }

    /**
     * Confirms an order without a Frenet track is left untouched.
     *
     * @return void
     */
    public function testShouldLeaveTheOrderUntouchedWhenItHasNoFrenetTrack(): void
    {
        $order = $this->order(10, null);
        $order->expects($this->never())->method('setExtensionAttributes');
        $this->reader->method('getByOrderIds')->willReturn([]);

        $this->plugin->afterGet($this->createStub(OrderRepositoryInterface::class), $order);
    }

    /**
     * Confirms every order of a list is filled from a single lookup.
     *
     * @return void
     */
    public function testShouldFillEveryOrderOfTheListWithOneLookup(): void
    {
        $first = $this->extension();
        $first->expects($this->once())->method('setFrenetTrackingCode')->with('AA111111111BR');
        $firstOrder = $this->order(10, $first);
        $firstOrder->expects($this->once())->method('setExtensionAttributes');

        $secondOrder = $this->order(11, null);
        $secondOrder->expects($this->never())->method('setExtensionAttributes');

        $result = $this->createStub(OrderSearchResultInterface::class);
        $result->method('getItems')->willReturn([$firstOrder, $secondOrder]);
        $this->reader->expects($this->once())->method('getByOrderIds')->with([10, 11])
            ->willReturn([10 => new OrderTracking('AA111111111BR', null)]);

        $this->assertSame(
            $result,
            $this->plugin->afterGetList($this->createStub(OrderRepositoryInterface::class), $result)
        );
    }

    /**
     * Builds an order extension mock with the setters generated from extension_attributes.xml.
     *
     * @return OrderExtensionInterface&MockObject
     */
    private function extension(): OrderExtensionInterface&MockObject
    {
        return $this->getMockBuilder(OrderExtensionInterface::class)
            ->addMethods(['setFrenetTrackingCode', 'setFrenetTrackingUrl'])
            ->getMock();
    }

    /**
     * Builds an order with the given ID and extension attributes.
     *
     * @param int $entityId
     * @param OrderExtensionInterface|null $extension
     *
     * @return OrderInterface&MockObject
     */
    private function order(int $entityId, ?OrderExtensionInterface $extension): OrderInterface&MockObject
    {
        $order = $this->createMock(OrderInterface::class);
        $order->method('getEntityId')->willReturn($entityId);
        $order->method('getExtensionAttributes')->willReturn($extension);

        return $order;
    }
}
