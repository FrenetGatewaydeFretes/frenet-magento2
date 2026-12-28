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

use Frenet\Shipping\Model\Tracking\OrderTrackingReader;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\TestCase;

/**
 * Tests how the latest Frenet track of each order is picked from one query.
 */
class OrderTrackingReaderTest extends TestCase
{
    /**
     * Confirms the latest Frenet track of each order wins and a missing URL stays null.
     *
     * @return void
     */
    public function testShouldKeepTheLatestFrenetTrackOfEachOrder(): void
    {
        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('order')->with('track.entity_id ASC')->willReturnSelf();
        $select->expects($this->exactly(2))->method('where')->willReturnCallback(
            function (string $condition, mixed $value) use ($select): Select {
                $expected = [
                    'track.order_id IN (?)' => [10, 11],
                    'track.carrier_code = ?' => 'frenetshipping',
                ];
                $this->assertSame($expected[$condition], $value);

                return $select;
            }
        );

        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->expects($this->once())->method('fetchAll')->with($select)->willReturn([
            ['order_id' => '10', 'track_number' => 'AA111111111BR', 'tracking_url' => 'https://a.example/1'],
            ['order_id' => '11', 'track_number' => 'CC333333333BR', 'tracking_url' => null],
            ['order_id' => '10', 'track_number' => 'BB222222222BR', 'tracking_url' => 'https://a.example/2'],
        ]);

        $trackings = (new OrderTrackingReader($this->resource($connection)))->getByOrderIds([10, 11]);

        $this->assertSame('BB222222222BR', $trackings[10]->code);
        $this->assertSame('https://a.example/2', $trackings[10]->url);
        $this->assertSame('CC333333333BR', $trackings[11]->code);
        $this->assertNull($trackings[11]->url);
    }

    /**
     * Confirms no query runs when there is no order.
     *
     * @return void
     */
    public function testShouldNotQueryWhenThereIsNoOrder(): void
    {
        $resource = $this->createMock(ResourceConnection::class);
        $resource->expects($this->never())->method('getConnection');

        $this->assertSame([], (new OrderTrackingReader($resource))->getByOrderIds([]));
    }

    /**
     * Builds a resource connection that returns the given adapter and the plain table names.
     *
     * @param AdapterInterface $connection
     *
     * @return ResourceConnection
     */
    private function resource(AdapterInterface $connection): ResourceConnection
    {
        $resource = $this->createStub(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturnArgument(0);

        return $resource;
    }
}
