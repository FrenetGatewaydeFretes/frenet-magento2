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

use Frenet\Shipping\Model\Tracking\TrackingUrlValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests which tracking URLs the admin accepts for a shipment track.
 */
class TrackingUrlValidatorTest extends TestCase
{
    /**
     * Lists https:// addresses that fit the column.
     *
     * @return array<string, array{string}>
     */
    public static function validUrlProvider(): array
    {
        return [
            'rastreio frenet' => ['https://rastreio.frenet.com.br/COR/AA123456789BR'],
            'upper case scheme' => ['HTTPS://rastreio.frenet.com.br/COR/AA123456789BR'],
            'query string' => ['https://example.com/track?code=AA123456789BR'],
            'longest accepted' => ['https://example.com/' . str_repeat('a', 235)],
        ];
    }

    /**
     * Lists addresses the admin must refuse.
     *
     * @return array<string, array{string}>
     */
    public static function invalidUrlProvider(): array
    {
        return [
            'empty' => [''],
            'http' => ['http://rastreio.frenet.com.br/COR/AA123456789BR'],
            'no scheme' => ['rastreio.frenet.com.br/COR/AA123456789BR'],
            'javascript' => ['javascript:alert(1)'],
            'no host' => ['https://'],
            'with spaces' => ['https://example.com/a b'],
            'too long' => ['https://example.com/' . str_repeat('a', 236)],
        ];
    }

    /**
     * Confirms https:// addresses up to the column size are accepted.
     *
     * @param string $url
     *
     * @return void
     */
    #[DataProvider('validUrlProvider')]
    public function testShouldAcceptTheUrlWhenItIsAnHttpsAddress(string $url): void
    {
        $this->assertTrue((new TrackingUrlValidator())->isValid($url));
    }

    /**
     * Confirms anything else is refused.
     *
     * @param string $url
     *
     * @return void
     */
    #[DataProvider('invalidUrlProvider')]
    public function testShouldRefuseTheUrlWhenItIsNotAValidHttpsAddress(string $url): void
    {
        $this->assertFalse((new TrackingUrlValidator())->isValid($url));
    }

    /**
     * Confirms the refusal message tells the shop owner the accepted format and size.
     *
     * @return void
     */
    public function testShouldExplainTheAcceptedFormatWhenTheUrlIsRefused(): void
    {
        $this->assertSame(
            'The tracking URL must be an https:// address with up to 255 characters.',
            (string) (new TrackingUrlValidator())->getErrorMessage()
        );
    }
}
