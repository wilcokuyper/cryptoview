<?php

namespace App\Services\CurrencyReader\Providers;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use JetBrains\PhpStorm\Pure;
use JsonException;
use App\Services\CurrencyReader\Contracts\CryptoCurrencyDataContract;

class CryptoCompareProvider implements CryptoCurrencyDataContract
{
    protected string $endpoint;

    protected string $api_key;

    protected string $defaultCurrency;

    public function __construct()
    {
        $this->endpoint = config('cryptocompare.endpoint');
        $this->api_key = config('cryptocompare.key');
        $this->defaultCurrency = config('cryptocompare.default_conversion_currency');
    }

    /**
     * @throws JsonException
     */
    public function getSymbols(): array
    {
        return $this->request('/data/all/coinlist');
    }

    /**
     * Fetch the current price, 24h change (in percent) and the price 24h ago for each currency.
     *
     * @param array<int, string> $currencies
     * @return array<int, array{name: string, prices: array<string, float|int>, change24h: array<string, float|int|null>, open24h: array<string, float|int|null>}>
     * @throws JsonException
     */
    public function getPrices(array $currencies, ?string $convertTo = null): array
    {
        if ($currencies === []) {
            return [];
        }

        $response = $this->request('/data/pricemultifull', [
            'fsyms' => implode(',', $currencies),
            'tsyms' => $convertTo ?? $this->defaultCurrency,
        ]);

        // Error responses ({"Response": "Error", ...}) carry no RAW section.
        $raw = $response['RAW'] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $list = [];
        foreach ($raw as $asset => $conversions) {
            if (!is_array($conversions)) {
                continue;
            }

            $prices = [];
            $changes = [];
            $opens = [];
            foreach ($conversions as $toSymbol => $data) {
                if (!is_array($data) || !isset($data['PRICE'])) {
                    continue;
                }
                $prices[$toSymbol] = $data['PRICE'];
                $changes[$toSymbol] = $data['CHANGEPCT24HOUR'] ?? null;
                $opens[$toSymbol] = $data['OPEN24HOUR'] ?? null;
            }

            if ($prices === []) {
                continue;
            }

            $list[] = [
                'name' => (string) $asset,
                'prices' => $prices,
                'change24h' => $changes,
                'open24h' => $opens,
            ];
        }

        return $list;
    }

    /**
     * @throws JsonException
     */
    public function getHistoricalData(
        string $currency,
        int $limit = 10,
        int $aggregate = 1,
        ?string $convertTo = null
    ): array {
        $historicalData = $this->request('/data/v2/histominute', [
            'fsym' => $currency,
            'tsym' => $convertTo ?? $this->defaultCurrency,
            'aggregate' => $aggregate,
            'limit' => $limit,
        ]);

        return $historicalData['Data']['Data'] ?? [];
    }

    protected function request(string $path, array $data = []): array
    {
        $url = $this->buildRequest($path, $data);

        $json = Http::get($url);

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    #[Pure]
    protected function buildRequest(string $uri, array $data = []): string
    {
        if (!Str::startsWith($uri, '/')) {
            $uri = '/' . $uri;
        }

        $data['api_key'] = $this->api_key;

        return $this->endpoint . $uri . '?' . http_build_query($data);
    }
}
