/**
 * Frenet_Shipping
 *
 * @vendor    Frenet
 * @package   Shipping
 *
 * @copyright © 2026 Diego M. Miyabara. All rights reserved.
 * @author    Diego M. Miyabara <diego.miyabara@frenet.com.br>
 */

define([
    'jquery',
    'mage/translate'
], function ($) {
    'use strict';

    var maxLength = 255;

    return function (target) {
        $.validator.addMethod(
            'validate-frenet-tracking-url',
            function (value) {
                var url = String(value || '').trim();

                if (url === '') {
                    return true;
                }

                return url.length <= maxLength && !/\s/.test(url) && /^https:\/\/[^\/?#\s]+\.[^\/?#\s]+/i.test(url);
            },
            $.mage.__('The tracking URL must be an https:// address with up to %1 characters.')
                .replace('%1', maxLength)
        );

        return target;
    };
});
