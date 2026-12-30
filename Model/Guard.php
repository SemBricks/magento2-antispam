<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\Antispam\Model;

use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Psr\Log\LoggerInterface;

/**
 * Decides whether a form submission comes from a bot, and logs the ones it blocks.
 */
class Guard
{
    /**
     * @param Config $config
     * @param RemoteAddress $remoteAddress
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly Config $config,
        private readonly RemoteAddress $remoteAddress,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Check a submission.
     *
     * @param string $form one of the Config::FORM_* constants
     * @param array $post submitted fields
     * @param string[] $nameFields fields to check against the name blocklist
     * @return string|null reason it was blocked, or null when it looks fine
     */
    public function check(string $form, array $post, array $nameFields = []): ?string
    {
        if (!$this->config->isFormProtected($form)) {
            return null;
        }
        $reason = $this->detect($post, $nameFields);
        if ($reason !== null && $this->config->isLogEnabled()) {
            $this->logger->info(sprintf(
                'blocked %s (%s) ip=%s email=%s',
                $form,
                $reason,
                (string)$this->remoteAddress->getRemoteAddress(),
                is_scalar($post['email'] ?? null) ? (string)$post['email'] : ''
            ));
        }
        return $reason;
    }

    /**
     * Run the checks.
     *
     * @param array $post
     * @param string[] $nameFields
     * @return string|null
     */
    private function detect(array $post, array $nameFields): ?string
    {
        if ($this->config->isHoneypotEnabled()) {
            $value = $post[$this->config->getHoneypotField()] ?? '';
            if (!is_scalar($value) || trim((string)$value) !== '') {
                return 'honeypot';
            }
        }

        $minSeconds = $this->config->getMinSeconds();
        // The timer field is part of the module's form fields. When it is missing altogether, the form was not
        // rendered with them (a custom theme template, a third-party form): skip the time check rather than
        // block real customers. When it is present but empty, the browser did not run JavaScript.
        if ($minSeconds > 0 && array_key_exists(Config::ELAPSED_FIELD, $post)) {
            $elapsed = $post[Config::ELAPSED_FIELD];
            if (!is_scalar($elapsed) || !is_numeric($elapsed)) {
                return 'no-timer';
            }
            if ((float)$elapsed < $minSeconds) {
                return 'too-fast:' . (int)$elapsed . 's';
            }
        }

        $blocklist = $this->config->getNameBlocklist();
        foreach ($nameFields as $field) {
            $value = $post[$field] ?? '';
            if (!is_scalar($value)) {
                continue;
            }
            // Pad with spaces so a term like " btc " also matches at the start or end of the name.
            $value = ' ' . mb_strtolower((string)$value) . ' ';
            foreach ($blocklist as $needle) {
                if (str_contains($value, $needle)) {
                    return 'name-blocklist:' . trim($needle);
                }
            }
        }
        return null;
    }
}
