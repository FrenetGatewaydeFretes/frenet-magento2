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

namespace Frenet\Shipping\Plugin\Shipping;

use Frenet\Shipping\Model\Tracking\RequestTrackingUrlResolver;
use Frenet\Shipping\Model\Tracking\TrackingUrlValidator;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Shipping\Controller\Adminhtml\Order\Shipment\AddTrack;

/**
 * Refuses an invalid tracking URL before the shipment is saved, since the repository hides the reason behind a
 * generic error.
 */
class AddTrackUrlValidation
{
    /**
     * @param TrackingUrlValidator $validator
     * @param JsonFactory $jsonFactory
     */
    public function __construct(
        private readonly TrackingUrlValidator $validator,
        private readonly JsonFactory $jsonFactory
    ) {
    }

    /**
     * Answers with the validation error when the posted tracking URL is invalid, otherwise adds the track.
     *
     * @param AddTrack $subject
     * @param callable $proceed
     *
     * @return ResultInterface
     */
    public function aroundExecute(AddTrack $subject, callable $proceed): ResultInterface
    {
        $url = $subject->getRequest()->getParam(RequestTrackingUrlResolver::FIELD);
        $url = is_scalar($url) ? trim((string) $url) : '';
        if ($url === '' || $this->validator->isValid($url)) {
            return $proceed();
        }

        return $this->jsonFactory->create()->setData([
            'error' => true,
            'message' => (string) $this->validator->getErrorMessage(),
        ]);
    }
}
