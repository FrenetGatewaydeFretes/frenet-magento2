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

namespace Frenet\Shipping\Test\Unit\ViewModel\Adminhtml;

use Frenet\Shipping\Model\Tracking\ShipmentTrackUrl;
use Frenet\Shipping\ViewModel\Adminhtml\ShipmentTrackingUrls;
use Magento\Sales\Model\Order\Shipment\Track;
use PHPUnit\Framework\TestCase;

/**
 * Tests what the admin tracking templates get to render the tracking URL.
 */
class ShipmentTrackingUrlsTest extends TestCase
{
    /**
     * Confirms the templates get the URL saved on the track, the field name and the length limit.
     *
     * @return void
     */
    public function testShouldGiveTheTemplatesTheTrackUrlAndTheFieldSettings(): void
    {
        $track = $this->createStub(Track::class);
        $trackUrl = $this->createMock(ShipmentTrackUrl::class);
        $trackUrl->expects($this->once())->method('get')->with($track)->willReturn('https://a.example/1');

        $viewModel = new ShipmentTrackingUrls($trackUrl);

        $this->assertSame('https://a.example/1', $viewModel->getUrl($track));
        $this->assertSame('frenet_tracking_url', $viewModel->getFieldName());
        $this->assertSame(255, $viewModel->getMaxLength());
    }
}
