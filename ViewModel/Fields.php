<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\Antispam\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Sembricks\Antispam\Model\Config;

/**
 * Data for the honeypot and timer fields in the protected forms.
 */
class Fields implements ArgumentInterface
{
    /**
     * @param Config $config
     */
    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * Render the fields for this form at all?
     *
     * @param string $form
     * @return bool
     */
    public function isActive(string $form): bool
    {
        return $this->config->isFormProtected($form) && ($this->isHoneypotEnabled() || $this->isTimerEnabled());
    }

    /**
     * Honeypot field on?
     *
     * @return bool
     */
    public function isHoneypotEnabled(): bool
    {
        return $this->config->isHoneypotEnabled();
    }

    /**
     * Honeypot field name.
     *
     * @return string
     */
    public function getHoneypotField(): string
    {
        return $this->config->getHoneypotField();
    }

    /**
     * Time check on?
     *
     * @return bool
     */
    public function isTimerEnabled(): bool
    {
        return $this->config->getMinSeconds() > 0;
    }

    /**
     * Timer field name.
     *
     * @return string
     */
    public function getTimerField(): string
    {
        return Config::ELAPSED_FIELD;
    }
}
