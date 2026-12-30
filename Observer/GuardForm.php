<?php
/**
 * Copyright (c) SemBricks (https://sembricks.com)
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace Sembricks\Antispam\Observer;

use Magento\Framework\App\ActionFlag;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;
use Sembricks\Antispam\Model\Guard;

/**
 * Stops a bot submission before the form's controller runs. One instance per form, configured in etc/frontend/di.xml.
 */
class GuardForm implements ObserverInterface
{
    /**
     * @param Guard $guard
     * @param ActionFlag $actionFlag
     * @param ManagerInterface $messageManager
     * @param UrlInterface $urlBuilder
     * @param RedirectInterface $redirect
     * @param string $form one of the Config::FORM_* constants
     * @param string $redirectPath where to send a blocked submission; empty = back to the previous page
     * @param string[] $nameFields fields to check against the name blocklist
     */
    public function __construct(
        private readonly Guard $guard,
        private readonly ActionFlag $actionFlag,
        private readonly ManagerInterface $messageManager,
        private readonly UrlInterface $urlBuilder,
        private readonly RedirectInterface $redirect,
        private readonly string $form = '',
        private readonly string $redirectPath = '',
        private readonly array $nameFields = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(Observer $observer): void
    {
        $controller = $observer->getEvent()->getControllerAction();
        if (!$controller || $this->form === '') {
            return;
        }
        $request = $controller->getRequest();
        if (!$request->isPost()) {
            return;
        }
        $reason = $this->guard->check($this->form, $request->getPost()->toArray(), array_values($this->nameFields));
        if ($reason === null) {
            return;
        }

        // Generic message: never tell a bot which check caught it.
        $this->messageManager->addErrorMessage(__('Your submission could not be completed. Please try again.'));
        $this->actionFlag->set('', ActionInterface::FLAG_NO_DISPATCH, true);
        $url = $this->redirectPath !== ''
            ? $this->redirect->error($this->urlBuilder->getUrl($this->redirectPath, ['_secure' => true]))
            : $this->redirect->getRedirectUrl();
        $controller->getResponse()->setRedirect($url);
    }
}
