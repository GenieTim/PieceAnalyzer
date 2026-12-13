<?php

declare(strict_types=1);

namespace App\Twig;

use App\Enum\Currency;
use App\Service\ExchangeRateService;
use App\Service\UserPreferencesService;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtension
{
    public function __construct(
        private readonly UserPreferencesService $preferencesService,
        private readonly ExchangeRateService $exchangeRateService
    ) {
    }

    #[\Twig\Attribute\AsTwigFunction(name: 'user_currency')]
    public function getUserCurrency(): string
    {
        return $this->preferencesService->getCurrency();
    }

    #[\Twig\Attribute\AsTwigFilter(name: 'currency_symbol')]
    #[\Twig\Attribute\AsTwigFunction(name: 'currency_symbol')]
    public function getCurrencySymbol(?string $currency = null): string
    {
        $curr = $currency !== null && $currency !== '' ? strtoupper(trim($currency)) : $this->getUserCurrency();
        $case = Currency::tryFrom($curr);

        return $case?->symbol() ?? ($curr . ' ');
    }

    #[\Twig\Attribute\AsTwigFilter(name: 'minor_unit')]
    #[\Twig\Attribute\AsTwigFunction(name: 'minor_unit')]
    public function getMinorUnit(?string $currency = null): string
    {
        $curr = $currency !== null && $currency !== '' ? strtoupper(trim($currency)) : $this->getUserCurrency();
        $case = Currency::tryFrom($curr);

        return $case?->minorUnit() ?? '¢';
    }

    /**
     * @return Currency[]
     */
    #[\Twig\Attribute\AsTwigFunction(name: 'supported_currencies')]
    public function getSupportedCurrencies(): array
    {
        return Currency::cases();
    }

    #[\Twig\Attribute\AsTwigFilter(name: 'convert_currency')]
    #[\Twig\Attribute\AsTwigFunction(name: 'convert_price')]
    public function convertPrice(?float $amount, ?string $fromCurrency = null, ?string $toCurrency = null): ?float
    {
        if ($amount === null || $amount <= 0.0) {
            return null;
        }

        $target = $toCurrency !== null && $toCurrency !== '' ? strtoupper(trim($toCurrency)) : $this->getUserCurrency();
        $source = $fromCurrency !== null && $fromCurrency !== '' ? strtoupper(trim($fromCurrency)) : 'CHF';

        if ($source === $target) {
            return round($amount, 2);
        }

        return round($this->exchangeRateService->convert($amount, $source, $target), 2);
    }
}
