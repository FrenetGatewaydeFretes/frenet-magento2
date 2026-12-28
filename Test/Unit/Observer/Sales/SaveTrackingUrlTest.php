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

namespace Frenet\Shipping\Test\Unit\Observer\Sales;

use Frenet\Shipping\Model\Tracking\RequestTrackingUrlResolver;
use Frenet\Shipping\Model\Tracking\ShipmentTrackUrl;
use Frenet\Shipping\Model\Tracking\TrackingUrlValidator;
use Frenet\Shipping\Observer\Sales\SaveTrackingUrl;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order\Shipment\Track;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests when the tracking URL typed in the admin is put on the track about to be saved.
 */
class SaveTrackingUrlTest extends TestCase
{
    /**
     * @var RequestTrackingUrlResolver&MockObject
     */
    private MockObject $resolver;

    /**
     * @var ShipmentTrackUrl&MockObject
     */
    private MockObject $trackUrl;

    /**
     * @var SaveTrackingUrl
     */
    private SaveTrackingUrl $observer;

    /**
     * Builds the observer with a real validator.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->resolver = $this->createMock(RequestTrackingUrlResolver::class);
        $this->trackUrl = $this->createMock(ShipmentTrackUrl::class);
        $this->observer = new SaveTrackingUrl($this->resolver, new TrackingUrlValidator(), $this->trackUrl);
    }

    /**
     * Confirms a valid URL is set on the track.
     *
     * @return void
     */
    public function testShouldSetTheUrlWhenItIsValid(): void
    {
        $track = $this->createStub(Track::class);
        $this->resolver->method('resolve')->with($track)
            ->willReturn('https://rastreio.frenet.com.br/COR/AA123456789BR');
        $this->trackUrl->expects($this->once())->method('set')
            ->with($track, 'https://rastreio.frenet.com.br/COR/AA123456789BR');

        $this->observer->execute($this->event($track));
    }

    /**
     * Confirms an invalid URL stops the save, so the transaction of the shipment is rolled back.
     *
     * @return void
     */
    public function testShouldRefuseTheSaveWhenTheUrlIsInvalid(): void
    {
        $this->resolver->method('resolve')->willReturn('http://rastreio.frenet.com.br/COR/AA123456789BR');
        $this->trackUrl->expects($this->never())->method('set');

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('The tracking URL must be an https:// address with up to 255 characters.');

        $this->observer->execute($this->event($this->createStub(Track::class)));
    }

    /**
     * Confirms a URL left blank is removed from the track, so a value the form posted with spaces is never saved.
     *
     * @return void
     */
    public function testShouldClearTheUrlWhenItWasLeftBlank(): void
    {
        $track = $this->createStub(Track::class);
        $this->resolver->method('resolve')->willReturn('');
        $this->trackUrl->expects($this->once())->method('clear')->with($track);
        $this->trackUrl->expects($this->never())->method('set');

        $this->observer->execute($this->event($track));
    }

    /**
     * Confirms the track is left as it is when the request did not post a URL for it.
     *
     * @return void
     */
    public function testShouldLeaveTheTrackAloneWhenNoUrlWasPosted(): void
    {
        $this->resolver->method('resolve')->willReturn(null);
        $this->trackUrl->expects($this->never())->method('set');
        $this->trackUrl->expects($this->never())->method('clear');

        $this->observer->execute($this->event($this->createStub(Track::class)));
    }

    /**
     * Confirms events without a track are ignored.
     *
     * @return void
     */
    public function testShouldIgnoreTheEventWhenThereIsNoTrack(): void
    {
        $this->resolver->expects($this->never())->method('resolve');
        $this->trackUrl->expects($this->never())->method('set');

        $this->observer->execute($this->event(new DataObject()));
    }

    /**
     * Builds the save_before event observer carrying the given track.
     *
     * @param object $track
     *
     * @return Observer
     */
    private function event(object $track): Observer
    {
        return new Observer(['event' => new Event(['track' => $track])]);
    }
}
