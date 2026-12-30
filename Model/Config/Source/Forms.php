<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\Antispam\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Sembricks\Antispam\Model\Config;

/**
 * Forms the module can protect.
 */
class Forms implements OptionSourceInterface
{
    /**
     * @inheritDoc
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => Config::FORM_REGISTRATION, 'label' => __('Customer Registration')],
            ['value' => Config::FORM_CONTACT, 'label' => __('Contact Us')],
            ['value' => Config::FORM_NEWSLETTER, 'label' => __('Newsletter Subscription')],
        ];
    }
}
