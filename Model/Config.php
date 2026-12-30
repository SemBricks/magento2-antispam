<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\Antispam\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Module configuration (Stores > Configuration > Customers > Antispam), website scope.
 */
class Config
{
    public const FORM_REGISTRATION = 'registration';
    public const FORM_CONTACT = 'contact';
    public const FORM_NEWSLETTER = 'newsletter';

    /** Name of the field the browser script fills with the seconds spent on the page. */
    public const ELAPSED_FIELD = 'sb_elapsed';

    private const XML_PATH = 'sembricks_antispam/';
    private const DEFAULT_HONEYPOT_FIELD = 'sb_extra_info';

    /**
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * Is the module on, and is the given form one of the protected forms?
     *
     * @param string $form one of the FORM_* constants
     * @return bool
     */
    public function isFormProtected(string $form): bool
    {
        if (!$this->isSetFlag('general/enabled')) {
            return false;
        }
        $forms = array_map('trim', explode(',', (string)$this->getValue('general/forms')));
        return in_array($form, $forms, true);
    }

    /**
     * Log blocked submissions?
     *
     * @return bool
     */
    public function isLogEnabled(): bool
    {
        return $this->isSetFlag('general/log');
    }

    /**
     * Use the honeypot field?
     *
     * @return bool
     */
    public function isHoneypotEnabled(): bool
    {
        return $this->isSetFlag('checks/honeypot');
    }

    /**
     * Name of the honeypot field (sanitised: letters, digits and underscores only).
     *
     * @return string
     */
    public function getHoneypotField(): string
    {
        $name = preg_replace('/[^A-Za-z0-9_]/', '', (string)$this->getValue('checks/honeypot_field'));
        return $name !== '' && $name !== self::ELAPSED_FIELD ? $name : self::DEFAULT_HONEYPOT_FIELD;
    }

    /**
     * Minimum number of seconds between page load and submit; 0 = time check off.
     *
     * @return int
     */
    public function getMinSeconds(): int
    {
        return max(0, (int)$this->getValue('checks/min_seconds'));
    }

    /**
     * Lower-cased blocklist terms. Surrounding spaces are kept on purpose: " btc " only matches the separate word.
     *
     * @return string[]
     */
    public function getNameBlocklist(): array
    {
        $raw = (string)$this->getValue('checks/name_blocklist');
        $needles = array_map(
            static fn (string $line): string => mb_strtolower(rtrim($line, "\r")),
            explode("\n", $raw)
        );
        return array_values(array_filter($needles, static fn (string $needle): bool => trim($needle) !== ''));
    }

    /**
     * Website-scope flag.
     *
     * @param string $path
     * @return bool
     */
    private function isSetFlag(string $path): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH . $path, ScopeInterface::SCOPE_WEBSITE);
    }

    /**
     * Website-scope value.
     *
     * @param string $path
     * @return mixed
     */
    private function getValue(string $path)
    {
        return $this->scopeConfig->getValue(self::XML_PATH . $path, ScopeInterface::SCOPE_WEBSITE);
    }
}
