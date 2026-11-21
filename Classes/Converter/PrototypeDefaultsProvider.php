<?php

declare(strict_types=1);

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

    public function getDefaultProperty(string $elementType, string $property): ?string
    {
        $prototype = $this->loadPrototype();
        $value = $prototype['formElementsDefinition'][$elementType]['properties'][$property] ?? null;
        return is_scalar($value) ? (string)$value : null;
    }

    public function getFinisherFormEngineElements(string $finisherIdentifier): ?array
    {
        $prototype = $this->loadPrototype();
        if ($prototype === []) {
            return null;
        }
        $elements = $prototype['finishersDefinition'][$finisherIdentifier]['FormEngine']['elements'] ?? null;
        return is_array($elements) ? $elements : [];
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
