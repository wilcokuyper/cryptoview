<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WalletItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PriceListTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_fetch_prices(): void
    {
        $this->getJson('/api/prices')->assertUnauthorized();
    }

    public function test_prices_include_24h_change_for_wallet_currencies(): void
    {
        config(['cryptocompare.endpoint' => 'https://cryptocompare.test']);

        $user = User::query()->create(['email' => 'holder@example.test', 'name' => 'Holder']);
        WalletItem::query()->create(['userid' => $user->id, 'currency' => 'BTC', 'amount' => 0.5]);

        Http::fake([
            'cryptocompare.test/*' => Http::response([
                'RAW' => ['BTC' => ['EUR' => ['PRICE' => 40000, 'CHANGEPCT24HOUR' => 3.2, 'OPEN24HOUR' => 38760]]],
            ]),
        ]);

        $this->actingAs($user)
            ->getJson('/api/prices')
            ->assertOk()
            ->assertExactJson([
                ['name' => 'BTC', 'prices' => ['EUR' => 40000], 'change24h' => ['EUR' => 3.2], 'open24h' => ['EUR' => 38760]],
            ]);

        Http::assertSent(fn (Request $request) => $request['fsyms'] === 'BTC');
    }

    public function test_prices_for_empty_wallet_is_empty_list(): void
    {
        $user = User::query()->create(['email' => 'empty@example.test']);

        Http::fake();

        $this->actingAs($user)
            ->getJson('/api/prices')
            ->assertOk()
            ->assertExactJson([]);

        Http::assertNothingSent();
    }
}
