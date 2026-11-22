<?php

namespace Tests\Feature\Orders;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Orders\Services\OrderPlacement;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
        $this->withHeaders(['Origin' => 'http://localhost:3000', 'Accept-Language' => 'az']);
    }

    private function place(ClientAccount $client, string $dropoff): string
    {
        return app(OrderPlacement::class)->place($client, [
            'vehicle' => 'moto', 'mode' => 'fast', 'weight' => 2, 'payment_method' => 'cash',
            'stops' => [['address' => 'Nizami küç. 203'], ['address' => $dropoff, 'contact_phone' => '+994557654321']],
        ])[0]->tracking_id;
    }

    public function test_guests_cannot_export(): void
    {
        $this->get('/api/v1/orders/export', ['Accept' => 'application/json'])->assertUnauthorized();
    }

    public function test_export_holds_only_own_filtered_orders_and_neutralises_formulas(): void
    {
        $client = ClientAccount::create(['phone' => '+994501234567']);
        $other = ClientAccount::create(['phone' => '+994507654321']);
        $mine = $this->place($client, '=HYPERLINK("http://evil")');
        $second = $this->place($client, 'Ağ Şəhər');
        $theirs = $this->place($other, 'Gənclik');

        $response = $this->actingAs($client, 'client')->get('/api/v1/orders/export?search='.$mine)->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\u{FEFF}Sifariş;Tarix;Status", $csv);
        $this->assertStringContainsString($mine, $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString($second, $csv);
        $this->assertStringNotContainsString($theirs, $csv);
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));

        $all = $this->get('/api/v1/orders/export')->streamedContent();
        $this->assertStringContainsString($second, $all);
        $this->assertStringNotContainsString($theirs, $all);
    }
}
