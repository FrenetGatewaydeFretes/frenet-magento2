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

namespace Frenet\Shipping\Test\Unit\Plugin\Shipping;

use Frenet\Shipping\Model\Tracking\TrackingUrlValidator;
use Frenet\Shipping\Plugin\Shipping\AddTrackUrlValidation;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Shipping\Controller\Adminhtml\Order\Shipment\AddTrack;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Tests when adding a track on an existing shipment is stopped because of its tracking URL.
 */
class AddTrackUrlValidationTest extends TestCase
{
    /**
     * @var JsonFactory&MockObject
     */
    private MockObject $jsonFactory;

    /**
     * @var AddTrackUrlValidation
     */
    private AddTrackUrlValidation $plugin;

    /**
     * Builds the plugin with a real validator.
     *
     * @return void
     */
    protected function setUp(): void
    {
        $this->jsonFactory = $this->createMock(JsonFactory::class);
        $this->plugin = new AddTrackUrlValidation(new TrackingUrlValidator(), $this->jsonFactory);
    }

    /**
     * Lists posted values that let the track be added.
     *
     * @return array<string, array{mixed}>
     */
    public static function acceptedUrlProvider(): array
    {
        return [
            'no url' => [null],
            'blank url' => ['   '],
            'valid url' => ['https://rastreio.frenet.com.br/COR/AA123456789BR'],
        ];
    }

    /**
     * Confirms the track is added when the URL is empty or valid.
     *
     * @param mixed $url
     *
     * @return void
     */
    #[DataProvider('acceptedUrlProvider')]
    public function testShouldAddTheTrackWhenTheUrlIsEmptyOrValid(mixed $url): void
    {
        $result = $this->createMock(ResultInterface::class);
        $this->jsonFactory->expects($this->never())->method('create');

        $this->assertSame($result, $this->plugin->aroundExecute($this->controller($url), fn () => $result));
    }

    /**
     * Confirms an invalid URL answers with the validation message and never adds the track.
     *
     * @return void
     */
    public function testShouldAnswerWithTheErrorWhenTheUrlIsInvalid(): void
    {
        $json = $this->createMock(Json::class);
        $json->expects($this->once())->method('setData')->with([
            'error' => true,
            'message' => 'The tracking URL must be an https:// address with up to 255 characters.',
        ])->willReturnSelf();
        $this->jsonFactory->method('create')->willReturn($json);
        $proceed = function (): ResultInterface {
            $this->fail('the track must not be added');
        };

        $this->assertSame(
            $json,
            $this->plugin->aroundExecute($this->controller('http://rastreio.frenet.com.br/COR/AA'), $proceed)
        );
    }

    /**
     * Builds the AddTrack controller posting the given tracking URL.
     *
     * @param mixed $url
     *
     * @return AddTrack
     */
    private function controller(mixed $url): AddTrack
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->with('frenet_tracking_url')->willReturn($url);
        $controller = $this->createMock(AddTrack::class);
        $controller->method('getRequest')->willReturn($request);

        return $controller;
    }
}
