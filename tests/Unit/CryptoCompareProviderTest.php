<?php

namespace Tests\Unit;

use App\Services\CurrencyReader\Providers\CryptoCompareProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CryptoCompareProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'cryptocompare.endpoint' => 'https://cryptocompare.test',
            'cryptocompare.key' => 'test-key',
            'cryptocompare.default_conversion_currency' => 'EUR',
        ]);
    }

    public function test_get_prices_returns_price_and_24h_change_per_asset(): void
    {
        Http::fake([
            'cryptocompare.test/data/pricemultifull*' => Http::response([
                'RAW' => [
                    'BTC' => ['EUR' => ['PRICE' => 50000.5, 'CHANGEPCT24HOUR' => 2.5, 'CHANGE24HOUR' => 1220, 'OPEN24HOUR' => 48780.5]],
                    'ETH' => ['EUR' => ['PRICE' => 3000, 'CHANGEPCT24HOUR' => -1.25, 'CHANGE24HOUR' => -38, 'OPEN24HOUR' => 3038]],
                ],
                'DISPLAY' => [],
            ]),
        ]);

        $prices = (new CryptoCompareProvider)->getPrices(['BTC', 'ETH']);

        $this->assertSame([
            ['name' => 'BTC', 'prices' => ['EUR' => 50000.5], 'change24h' => ['EUR' => 2.5], 'open24h' => ['EUR' => 48780.5]],
            ['name' => 'ETH', 'prices' => ['EUR' => 3000], 'change24h' => ['EUR' => -1.25], 'open24h' => ['EUR' => 3038]],
        ], $prices);

        Http::assertSent(function (Request $request) {
            return str_starts_with($request->url(), 'https://cryptocompare.test/data/pricemultifull')
                && $request['fsyms'] === 'BTC,ETH'
                && $request['tsyms'] === 'EUR'
                && $request['api_key'] === 'test-key';
        });
    }

    public function test_get_prices_returns_null_change_and_open_when_provider_omits_them(): void
    {
        Http::fake([
            '*' => Http::response(['RAW' => ['BTC' => ['EUR' => ['PRICE' => 50000]]]]),
        ]);

        $prices = (new CryptoCompareProvider)->getPrices(['BTC']);

        $this->assertSame([
            ['name' => 'BTC', 'prices' => ['EUR' => 50000], 'change24h' => ['EUR' => null], 'open24h' => ['EUR' => null]],
        ], $prices);
    }

    public function test_get_prices_without_currencies_does_not_call_the_api(): void
    {
        Http::fake();

        $this->assertSame([], (new CryptoCompareProvider)->getPrices([]));

        Http::assertNothingSent();
    }

    public function test_get_prices_returns_empty_list_on_api_error_response(): void
    {
        Http::fake([
            '*' => Http::response([
                'Response' => 'Error',
                'Message' => 'fsyms is a required param.',
                'HasWarning' => false,
                'Type' => 2,
            ]),
        ]);

        $this->assertSame([], (new CryptoCompareProvider)->getPrices(['NOPE']));
    }
}
