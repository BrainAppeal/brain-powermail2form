<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Domain\Dto;

/**
 * A powermail plugin (tt_content CType=powermail_pi1) including its parsed FlexForm.
 */
final readonly class PluginConfiguration
{
    public const RECEIVER_TYPE_EMAILS = 0;
    public const RECEIVER_TYPE_FRONTEND_GROUP = 1;
    public const RECEIVER_TYPE_PREDEFINED = 2;
    public const RECEIVER_TYPE_BACKEND_GROUP = 3;

    /**
     * @param list<int> $formUids All form uids referenced by the plugin (normally exactly one)
     * @param list<PluginConfiguration> $translations Localized plugin records (l18n_parent = this uid)
     */
    public function __construct(
        public int $uid,
        public int $pid,
        public string $header,
        public int $sysLanguageUid,
        public int $l18nParent,
        public array $formUids,
        public bool $confirmation,
        public bool $optin,
        public bool $moreSteps,
        public int $receiverType,
        public string $receiverName,
        public string $receiverEmail,
        public string $receiverPredefinedEmail,
        public string $receiverSubject,
        public string $receiverBody,
        public bool $receiverAttachment,
        public string $senderName,
        public string $senderEmail,
        public string $senderSubject,
        public string $senderBody,
        public bool $senderAttachment,
        public string $thxBody,
        public string $thxRedirect,
        public array $translations = [],
    ) {}

    /**
     * @param array<string, mixed> $row tt_content row
     * @param array<string, mixed> $flexForm Parsed FlexForm (settings.flexform.*)
     * @param list<PluginConfiguration> $translations
     */
    public static function fromRow(array $row, array $flexForm, array $translations = []): self
    {
        $main = $flexForm['settings']['flexform']['main'] ?? [];
        $receiver = $flexForm['settings']['flexform']['receiver'] ?? [];
        $sender = $flexForm['settings']['flexform']['sender'] ?? [];
        $thx = $flexForm['settings']['flexform']['thx'] ?? [];

        $formUids = [];
        foreach (explode(',', (string)($main['form'] ?? '')) as $formUid) {
            $formUid = (int)trim($formUid);
            if ($formUid > 0) {
                $formUids[] = $formUid;
            }
        }

        return new self(
            uid: (int)$row['uid'],
            pid: (int)($row['pid'] ?? 0),
            header: (string)($row['header'] ?? ''),
            sysLanguageUid: (int)($row['sys_language_uid'] ?? 0),
            l18nParent: (int)($row['l18n_parent'] ?? 0),
            formUids: $formUids,
            confirmation: (bool)($main['confirmation'] ?? false),
            optin: (bool)($main['optin'] ?? false),
            moreSteps: (bool)($main['moresteps'] ?? false),
            receiverType: (int)($receiver['type'] ?? self::RECEIVER_TYPE_EMAILS),
            receiverName: trim((string)($receiver['name'] ?? '')),
            receiverEmail: trim((string)($receiver['email'] ?? '')),
            receiverPredefinedEmail: trim((string)($receiver['predefinedemail'] ?? '')),
            receiverSubject: trim((string)($receiver['subject'] ?? '')),
            receiverBody: trim((string)($receiver['body'] ?? '')),
            receiverAttachment: (bool)($receiver['attachment'] ?? false),
            senderName: trim((string)($sender['name'] ?? '')),
            senderEmail: trim((string)($sender['email'] ?? '')),
            senderSubject: trim((string)($sender['subject'] ?? '')),
            senderBody: trim((string)($sender['body'] ?? '')),
            senderAttachment: (bool)($sender['attachment'] ?? false),
            thxBody: trim((string)($thx['body'] ?? '')),
            thxRedirect: trim((string)($thx['redirect'] ?? '')),
            translations: $translations,
        );
    }

    public function getFormUid(): int
    {
        return $this->formUids[0] ?? 0;
    }

    /**
     * Fingerprint of every setting that ends up in the form definition (finishers, pages, summary).
     * Plugins sharing a form but having different fingerprints need separate form definitions.
     */
    public function getDefinitionFingerprint(): string
    {
        return md5(json_encode([
            $this->confirmation,
            $this->moreSteps,
            $this->receiverType,
            $this->receiverName,
            $this->receiverEmail,
            $this->receiverPredefinedEmail,
            $this->receiverSubject,
            $this->receiverBody,
            $this->receiverAttachment,
            $this->senderName,
            $this->senderEmail,
            $this->senderSubject,
            $this->senderBody,
            $this->senderAttachment,
            $this->thxBody,
            $this->thxRedirect,
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @param list<PluginConfiguration> $translations
     */
    public function withTranslations(array $translations): self
    {
        return new self(
            $this->uid,
            $this->pid,
            $this->header,
            $this->sysLanguageUid,
            $this->l18nParent,
            $this->formUids,
            $this->confirmation,
            $this->optin,
            $this->moreSteps,
            $this->receiverType,
            $this->receiverName,
            $this->receiverEmail,
            $this->receiverPredefinedEmail,
            $this->receiverSubject,
            $this->receiverBody,
            $this->receiverAttachment,
            $this->senderName,
            $this->senderEmail,
            $this->senderSubject,
            $this->senderBody,
            $this->senderAttachment,
            $this->thxBody,
            $this->thxRedirect,
            $translations,
        );
    }

    public function describe(): string
    {
        return sprintf('plugin #%d "%s" (page %d)', $this->uid, $this->header, $this->pid);
    }
}
