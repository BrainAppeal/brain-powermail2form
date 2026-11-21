<?php

declare(strict_types=1);

namespace BrainAppeal\Powermail2form\Converter;

use BrainAppeal\Powermail2form\Domain\Dto\PluginConfiguration;

/**
 * Builds EXT:form finishers from the mail settings of a powermail plugin FlexForm.
 */
final readonly class FinisherConverter
{
    private const FALLBACK_SENDER_ADDRESS = 'noreply@example.com';

    public function __construct(
        private MarkerReplacer $markerReplacer,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function convert(ConversionContext $context): array
    {
        $plugin = $context->plugin;
        if ($plugin === null) {
            $context->addWarning('No powermail plugin references this form: no finishers (mails, redirect, confirmation) were created.');
            return [];
        }

        $finishers = [];
        $receiverFinisher = $this->buildReceiverFinisher($plugin, $context);
        if ($receiverFinisher !== null) {
            $finishers[] = $receiverFinisher;
        }
        $senderFinisher = $this->buildSenderFinisher($plugin, $context);
        if ($senderFinisher !== null) {
            $finishers[] = $senderFinisher;
        }

        if ($plugin->optin) {
            $context->addWarning('Double opt-in (settings.flexform.main.optin) is not supported by EXT:form and was dropped.');
        }

        $redirectFinisher = $this->buildRedirectFinisher($plugin, $context);
        if ($redirectFinisher !== null) {
            $finishers[] = $redirectFinisher;
            if ($plugin->thxBody !== '') {
                $context->addWarning('Thank you text is not shown because a redirect is configured (same behaviour as powermail).');
            }
        } elseif ($plugin->thxBody !== '') {
            $finishers[] = [
                'identifier' => 'Confirmation',
                'options' => [
                    'message' => $this->markerReplacer->replace($plugin->thxBody, $context, false, 'thank you text'),
                    'contentElementUid' => '',
                ],
            ];
        }

        return $finishers;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildReceiverFinisher(PluginConfiguration $plugin, ConversionContext $context): ?array
    {
        if ($plugin->receiverType !== PluginConfiguration::RECEIVER_TYPE_EMAILS) {
            $context->addWarning(sprintf(
                'Receiver type %d (%s) is not supported; EmailToReceiver finisher was not created. Configure the recipients manually.',
                $plugin->receiverType,
                match ($plugin->receiverType) {
                    PluginConfiguration::RECEIVER_TYPE_FRONTEND_GROUP => 'frontend user group',
                    PluginConfiguration::RECEIVER_TYPE_PREDEFINED => 'predefined receivers "' . $plugin->receiverPredefinedEmail . '"',
                    PluginConfiguration::RECEIVER_TYPE_BACKEND_GROUP => 'backend user group',
                    default => 'unknown',
                }
            ));
            return null;
        }

        $recipients = $this->parseRecipients($plugin->receiverEmail, $plugin->receiverName, $context, 'receiver email');
        if ($recipients === [] && $context->options->defaultReceivers !== []) {
            // powermail falls back to the TypoScript default receiver when the plugin has none
            $recipients = array_fill_keys($context->options->defaultReceivers, $plugin->receiverName);
            $context->addWarning(sprintf('No receiver email address configured in the plugin; default receiver(s) %s used (--default-receiver).', implode(', ', $context->options->defaultReceivers)));
        }
        if ($recipients === []) {
            $context->addWarning('No valid receiver email address configured; EmailToReceiver finisher was not created (powermail used its TypoScript default receiver, see --default-receiver).');
            return null;
        }

        $options = [
            'subject' => $this->subject($plugin->receiverSubject, $context, 'receiver subject'),
            'recipients' => $recipients,
            'senderAddress' => $this->defaultSenderAddress($context),
            'senderName' => $context->options->senderName !== '' ? $context->options->senderName : $plugin->receiverName,
            'replyToRecipients' => $this->userAsRecipients($context),
            'addHtmlPart' => true,
            'attachUploads' => $plugin->receiverAttachment,
        ];
        $message = $this->message($plugin->receiverBody, $context, 'receiver mail body');
        if ($message !== null) {
            $options['message'] = $message;
        }

        return ['identifier' => 'EmailToReceiver', 'options' => $options];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildSenderFinisher(PluginConfiguration $plugin, ConversionContext $context): ?array
    {
        if ($plugin->senderSubject === '' && $plugin->senderBody === '') {
            return null;
        }
        $recipients = $this->userAsRecipients($context);
        if ($recipients === []) {
            $context->addWarning('Mail to sender configured, but no field is flagged as "sender email"; EmailToSender finisher was not created.');
            return null;
        }

        $senderAddress = $plugin->senderEmail;
        if ($senderAddress === '' || !$this->isValidAddressOrPlaceholder($senderAddress, $context)) {
            if ($senderAddress !== '') {
                $context->addWarning(sprintf('Sender address "%s" of the mail to sender is invalid; default sender address used.', $senderAddress));
            }
            $senderAddress = $this->defaultSenderAddress($context);
        } else {
            $senderAddress = $this->markerReplacer->replace($senderAddress, $context, false, 'sender address');
        }

        $options = [
            'subject' => $this->subject($plugin->senderSubject, $context, 'sender subject'),
            'recipients' => $recipients,
            'senderAddress' => $senderAddress,
            'senderName' => $this->markerReplacer->replace($plugin->senderName, $context, false, 'sender name'),
            'addHtmlPart' => true,
            'attachUploads' => $plugin->senderAttachment,
        ];
        $message = $this->message($plugin->senderBody, $context, 'sender mail body');
        if ($message !== null) {
            $options['message'] = $message;
        }

        return ['identifier' => 'EmailToSender', 'options' => $options];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildRedirectFinisher(PluginConfiguration $plugin, ConversionContext $context): ?array
    {
        $redirect = $plugin->thxRedirect;
        if ($redirect === '') {
            return null;
        }

        $pageUid = null;
        $fragment = '';
        $additionalParameters = '';
        if (preg_match('/^t3:\/\/page\?uid=(\d+)(?:&([^#]*))?(?:#(.*))?$/', $redirect, $matches)) {
            $pageUid = (int)$matches[1];
            $additionalParameters = $matches[2] ?? '';
            $fragment = $matches[3] ?? '';
        } elseif (preg_match('/^(\d+)(?:#(.*))?$/', $redirect, $matches)) {
            $pageUid = (int)$matches[1];
            $fragment = $matches[2] ?? '';
        }

        if ($pageUid === null) {
            $context->addWarning(sprintf('Redirect target "%s" is not a page link; Redirect finisher was not created.', $redirect));
            return null;
        }

        return [
            'identifier' => 'Redirect',
            'options' => [
                'pageUid' => (string)$pageUid,
                'additionalParameters' => $additionalParameters,
                'fragment' => $fragment,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function parseRecipients(string $list, string $name, ConversionContext $context, string $subject): array
    {
        $recipients = [];
        $tokens = preg_split('/[\s,;|]+/', $list) ?: [];
        foreach ($tokens as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }
            if (!$this->isValidAddressOrPlaceholder($token, $context)) {
                $context->addWarning(sprintf('%s: "%s" is not a valid email address and was skipped.', ucfirst($subject), $token));
                continue;
            }
            $recipients[$this->markerReplacer->replace($token, $context, false, $subject)] = $name;
        }
        return $recipients;
    }

    /**
     * @return array<string, string>
     */
    private function userAsRecipients(ConversionContext $context): array
    {
        if ($context->senderEmailIdentifier === null) {
            return [];
        }
        $name = implode(' ', array_map(static fn(string $identifier): string => '{' . $identifier . '}', $context->senderNameIdentifiers));
        return ['{' . $context->senderEmailIdentifier . '}' => $name];
    }

    private function subject(string $subject, ConversionContext $context, string $what): string
    {
        $subject = $this->markerReplacer->replace($subject, $context, false, $what);
        if ($subject === '') {
            $subject = $context->form->title;
            $context->addWarning(sprintf('%s is empty; the form title is used as subject.', ucfirst($what)));
        }
        return $subject;
    }

    /**
     * Returns null when the body only consists of {powermail_all} (default template output is sufficient).
     */
    private function message(string $body, ConversionContext $context, string $what): ?string
    {
        $message = $this->markerReplacer->replace($body, $context, true, $what);
        $stripped = trim(strip_tags($message));
        if ($stripped === '' || $stripped === '{formValues}') {
            return null;
        }
        return $message;
    }

    private function defaultSenderAddress(ConversionContext $context): string
    {
        if ($context->options->senderAddress !== '') {
            return $context->options->senderAddress;
        }
        $context->addWarning(sprintf('No default sender address configured (--sender-address); "%s" used.', self::FALLBACK_SENDER_ADDRESS));
        return self::FALLBACK_SENDER_ADDRESS;
    }

    private function isValidAddressOrPlaceholder(string $value, ConversionContext $context): bool
    {
        if (filter_var($value, FILTER_VALIDATE_EMAIL) !== false) {
            return true;
        }
        if (preg_match('/^\{([a-zA-Z0-9_-]+)\}$/', $value, $matches)) {
            return $context->getIdentifierForMarker($matches[1]) !== null;
        }
        return false;
    }
}
