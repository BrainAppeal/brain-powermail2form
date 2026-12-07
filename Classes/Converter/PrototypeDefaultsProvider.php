<?php

declare(strict_types=1);

/*
 * This file is part of the "brain_powermail2form" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 */

namespace BrainAppeal\Powermail2form\Converter;

use TYPO3\CMS\Form\Domain\Configuration\ConfigurationService;

final class PrototypeDefaultsProvider implements PrototypeDefaultsProviderInterface
{
    /** @var array<string, mixed>|null */
    private ?array $prototype = null;
    private bool $loadFailed = false;

    public function __construct(
        private readonly ConfigurationService $configurationService,
    ) {}

    public function getFinisherFormEngineElements(string $finisherIdentifier): ?array
    {
        $prototype = $this->loadPrototype();
        if ($prototype === []) {
            return null;
        }
        $elements = $prototype['finishersDefinition'][$finisherIdentifier]['FormEngine']['elements'] ?? null;
        return is_array($elements) ? $elements : [];
    }

    public function hasFinisher(string $finisherIdentifier): bool
    {
        return isset($this->loadPrototype()['finishersDefinition'][$finisherIdentifier]['implementationClassName']);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadPrototype(): array
    {
        if ($this->prototype !== null || $this->loadFailed) {
            return $this->prototype ?? [];
        }
        try {
            $this->prototype = $this->configurationService->getPrototypeConfiguration('standard');
        } catch (\Throwable) {
            $this->loadFailed = true;
            $this->prototype = [];
        }
        return $this->prototype;
    }
}
