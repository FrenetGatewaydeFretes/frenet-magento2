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

namespace Frenet\Shipping\Model\Tracking;

use Magento\Framework\Phrase;

/**
 * Accepts only https:// addresses that fit the tracking URL column, so the admin never stores a link it cannot open.
 */
class TrackingUrlValidator
{
    /**
     * @var int
     */
    public const MAX_LENGTH = 255;

    /**
     * Checks whether the tracking URL is a valid https:// address with up to MAX_LENGTH characters.
     *
     * @param string $url
     *
     * @return bool
     */
    public function isValid(string $url): bool
    {
        if ($url === '' || strlen($url) > self::MAX_LENGTH || preg_match('/\s/', $url) === 1) {
            return false;
        }

        return str_starts_with(strtolower($url), 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Returns the message shown when the tracking URL is refused.
     *
     * @return Phrase
     */
    public function getErrorMessage(): Phrase
    {
        return __('The tracking URL must be an https:// address with up to %1 characters.', self::MAX_LENGTH);
    }
}
