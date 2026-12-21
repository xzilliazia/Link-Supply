<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DemandMatch;
use App\Models\DemandRequest;
use App\Models\InstantPaySchedule;
use App\Models\InstantPayTransaction;
use App\Models\LogisticsPartner;
use App\Models\Product;
use App\Models\SenggolNotification;
use App\Models\User;
use App\Services\JwtTokenService;
use App\Services\PlatformFeeCalculator;
use Database\Seeders\LogisticsPartnerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplyLinkMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'jwt.secret' => str_repeat('j', 32),
        ]);
        $this->seed(LogisticsPartnerSeeder::class);
    }

    public function test_senggol_seller_smart_matches_and_notifies_seller_when_at_least_three_criteria_match(): void
    {
        $category = Category::factory()->create(['slug' => 'perikanan', 'name' => 'Perikanan']);
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER, 'location' => 'Sidoarjo']);
        $matchingSeller = User::factory()->create(['role' => User::ROLE_SELLER, 'location' => 'Sidoarjo']);
        $nonMatchingSeller = User::factory()->create(['role' => User::ROLE_SELLER, 'location' => 'Medan']);

        // Matching seller: Udang, Sidoarjo, 52rb/kg (within 10% of 50rb), open bulk
        $matchingProduct = Product::factory()->create([
            'user_id' => $matchingSeller->id,
            'category_id' => $category->id,
            'name' => 'Udang Vaname Segar Tambak',
            'location' => 'Sidoarjo',
            'province' => 'Jawa Timur',
            'price' => 52000,
            'stock' => 500,
            'accepts_bulk' => true,
            'bulk_min_qty' => 100,
        ]);

        // Non-matching seller: Beras, Medan, 90rb/kg, no bulk -> 0 criteria match
        Product::factory()->create([
            'user_id' => $nonMatchingSeller->id,
            'name' => 'Beras Organik',
            'location' => 'Medan',
            'province' => 'Sumatera Utara',
            'price' => 90000,
            'stock' => 20,
            'accepts_bulk' => false,
        ]);

        $response = $this->actingAs($buyer)->postJson('/senggol/demands', [
            'category_id' => $category->id,
            'commodity' => 'Udang',
            'location' => 'Sidoarjo',
            'surrounding_areas' => ['Surabaya', 'Mojokerto'],
            'province' => 'Jawa Timur',
            'target_price' => 50000,
            'price_unit' => 'kg',
            'quantity' => 150,
            'is_bulk' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.notified_matches_count', 1)
            ->assertJsonPath('data.recommendations.0.product_id', $matchingProduct->id);

        $this->assertDatabaseHas('demand_matches', [
            'seller_id' => $matchingSeller->id,
            'product_id' => $matchingProduct->id,
            'source' => DemandMatch::SOURCE_SMART_MATCH,
            'status' => DemandMatch::STATUS_NOTIFIED,
            'matched_criteria_count' => 4,
        ]);

        $this->assertDatabaseHas('senggol_notifications', [
            'user_id' => $matchingSeller->id,
            'type' => SenggolNotification::TYPE_SENGGOL_MATCH,
        ]);

        $this->assertDatabaseMissing('senggol_notifications', [
            'user_id' => $nonMatchingSeller->id,
        ]);
    }

    public function test_seller_can_accept_ignore_and_manually_browse_demand(): void
    {
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $sellerAccept = User::factory()->create(['role' => User::ROLE_SELLER]);
        $sellerIgnore = User::factory()->create(['role' => User::ROLE_SELLER]);
        $sellerManual = User::factory()->create(['role' => User::ROLE_SELLER]);

        $demand = DemandRequest::query()->create([
            'buyer_id' => $buyer->id,
            'commodity' => 'Udang',
            'location' => 'Sidoarjo',
            'surrounding_areas' => ['Surabaya'],
            'target_price' => 50000,
            'quantity' => 150,
            'is_bulk' => true,
        ]);

        $matchAccept = DemandMatch::query()->create([
            'demand_request_id' => $demand->id,
            'seller_id' => $sellerAccept->id,
            'source' => DemandMatch::SOURCE_SMART_MATCH,
            'matched_criteria_count' => 3,
            'matched_criteria' => ['commodity', 'location', 'bulk'],
            'status' => DemandMatch::STATUS_NOTIFIED,
        ]);

        $matchIgnore = DemandMatch::query()->create([
            'demand_request_id' => $demand->id,
            'seller_id' => $sellerIgnore->id,
            'source' => DemandMatch::SOURCE_SMART_MATCH,
            'matched_criteria_count' => 3,
            'matched_criteria' => ['commodity', 'location', 'price'],
            'status' => DemandMatch::STATUS_NOTIFIED,
        ]);

        $this->actingAs($sellerAccept)
            ->postJson("/senggol/matches/{$matchAccept->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', DemandMatch::STATUS_ACCEPTED);

        $this->assertDatabaseHas('senggol_notifications', [
            'user_id' => $buyer->id,
            'type' => SenggolNotification::TYPE_OFFER_ACCEPTED,
        ]);

        $this->actingAs($sellerIgnore)
            ->postJson("/senggol/matches/{$matchIgnore->id}/ignore")
            ->assertOk()
            ->assertJsonPath('data.status', DemandMatch::STATUS_IGNORED);

        // Buyer cannot select an ignored offer
        $this->actingAs($buyer)
            ->postJson("/senggol/matches/{$matchIgnore->id}/select")
            ->assertUnprocessable();

        // Active browse-by-demand manual accept by third seller
        $this->actingAs($sellerManual)
            ->postJson("/senggol/demands/{$demand->id}/accept")
            ->assertCreated()
            ->assertJsonPath('data.source', DemandMatch::SOURCE_MANUAL_BROWSE)
            ->assertJsonPath('data.status', DemandMatch::STATUS_ACCEPTED);
    }

    public function test_end_to_end_chat_seller_discount_platform_fee_sponsored_logistics_and_deal_closing(): void
    {
        $category = Category::factory()->create();
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $seller = User::factory()->create(['role' => User::ROLE_SELLER]);
        $outsider = User::factory()->create(['role' => User::ROLE_BUYER]);

        $product = Product::factory()->create([
            'user_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Udang Tambak Premium',
            'price' => 52000,
            'stock' => 200,
            'accepts_bulk' => true,
        ]);

        $demand = DemandRequest::query()->create([
            'buyer_id' => $buyer->id,
            'category_id' => $category->id,
            'commodity' => 'Udang',
            'location' => 'Sidoarjo',
            'target_price' => 50000,
            'quantity' => 50,
            'is_bulk' => false,
        ]);

        $match = DemandMatch::query()->create([
            'demand_request_id' => $demand->id,
            'seller_id' => $seller->id,
            'product_id' => $product->id,
            'source' => DemandMatch::SOURCE_SMART_MATCH,
            'matched_criteria_count' => 4,
            'status' => DemandMatch::STATUS_ACCEPTED,
            'agreed_unit_price' => 52000,
            'agreed_quantity' => 50,
        ]);

        // Outsider cannot access deal chat
        $this->actingAs($outsider)
            ->getJson("/senggol/matches/{$match->id}")
            ->assertForbidden();

        // Buyer selects supplier -> enters chat
        $this->actingAs($buyer)
            ->postJson("/senggol/matches/{$match->id}/select")
            ->assertOk()
            ->assertJsonPath('data.status', DemandMatch::STATUS_SELECTED);

        // Chat message
        $this->actingAs($buyer)
            ->postJson("/senggol/matches/{$match->id}/messages", [
                'body' => 'Bisa 50rb/kg untuk 50kg?',
                'proposed_unit_price' => 50000,
                'proposed_quantity' => 50,
            ])
            ->assertCreated();

        // Check PlatformFeeCalculator math: 50kg x 50rb = 2.5jt; base 2% = 50rb; with Sponsor (-1%) = 25rb
        $sponsored = LogisticsPartner::query()->where('code', 'supplylink-express')->firstOrFail();
        $regular = LogisticsPartner::query()->where('code', 'armada-mandiri')->firstOrFail();

        $calculator = new PlatformFeeCalculator;
        $regularQuote = $calculator->calculate(2500000, $regular);
        $sponsoredQuote = $calculator->calculate(2500000, $sponsored);

        $this->assertSame(2.0, $regularQuote['effective_fee_rate']);
        $this->assertSame(50000, $regularQuote['platform_fee']);
        $this->assertSame(1.0, $sponsoredQuote['effective_fee_rate']);
        $this->assertSame(25000, $sponsoredQuote['platform_fee']);

        // Seller sets final price 52000 with 2000 discount -> effective 50000/kg + chooses sponsored logistics
        $this->actingAs($seller)
            ->postJson("/senggol/matches/{$match->id}/agreement", [
                'agreed_unit_price' => 52000,
                'discount_amount' => 2000,
                'agreed_quantity' => 50,
                'logistics_partner_id' => $sponsored->id,
                'shipping_notes' => 'Kirim jam 06:00 pagi',
            ])
            ->assertOk();

        // Buyer closes deal -> creates Order with 1% discounted platform fee + deducts stock
        $this->actingAs($buyer)
            ->postJson("/senggol/matches/{$match->id}/close", [
                'recipient_name' => 'Resto Bahari',
                'recipient_phone' => '081234567890',
                'shipping_street' => 'Jl. Raya Darmo 10',
                'shipping_city' => 'Surabaya',
                'shipping_province' => 'Jawa Timur',
                'payment_method' => 'transfer_bca',
                'logistics_partner_id' => $sponsored->id,
            ])
            ->assertCreated()
            ->assertJsonPath('data.subtotal', 2500000)
            ->assertJsonPath('data.platform_fee_rate', 1)
            ->assertJsonPath('data.platform_fee', 25000)
            ->assertJsonPath('data.shipping_cost', $sponsored->base_shipping_cost)
            ->assertJsonPath('data.total', 2500000 + 25000 + $sponsored->base_shipping_cost);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => 150,
        ]);

        // Closing again is rejected
        $this->actingAs($buyer)
            ->postJson("/senggol/matches/{$match->id}/close", [
                'recipient_name' => 'Resto Bahari',
                'recipient_phone' => '081234567890',
                'shipping_street' => 'Jl. Raya Darmo 10',
                'shipping_city' => 'Surabaya',
                'shipping_province' => 'Jawa Timur',
                'payment_method' => 'transfer_bca',
            ])
            ->assertUnprocessable();
    }

    public function test_buyer_only_subscription_unlocks_premium_suppliers_and_market_analytics(): void
    {
        $category = Category::factory()->create(['name' => 'Perikanan']);
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $seller = User::factory()->create(['role' => User::ROLE_SELLER]);
        $premiumSupplier = User::factory()->create([
            'role' => User::ROLE_SELLER,
            'name' => 'Tambak Emas Premium',
            'location' => 'Sidoarjo',
            'province' => 'Jawa Timur',
        ]);
        $premiumSupplier->is_premium_supplier = true;
        $premiumSupplier->save();

        Product::factory()->create([
            'user_id' => $premiumSupplier->id,
            'category_id' => $category->id,
            'name' => 'Udang Windu Super',
            'price' => 80000,
            'province' => 'Jawa Timur',
            'is_premium' => true,
        ]);

        // Seller cannot subscribe (buyer-only)
        $this->actingAs($seller)
            ->postJson('/subscription', ['plan' => 'restoran'])
            ->assertForbidden();

        // Unsubscribed buyer cannot access market analytics API
        $buyerToken = app(JwtTokenService::class)->issue($buyer->id)['access_token'];
        $this->withToken($buyerToken)
            ->getJson('/api/analytics/market-prices')
            ->assertForbidden();

        // Buyer subscribes to Restoran plan
        $this->actingAs($buyer)
            ->postJson('/subscription', ['plan' => 'restoran'])
            ->assertCreated()
            ->assertJsonPath('data.plan', 'restoran');

        // Subscribed buyer unlocks analytics & premium suppliers
        $this->withToken($buyerToken)
            ->getJson('/api/analytics/market-prices')
            ->assertOk()
            ->assertJsonPath('data.analytics.by_category.0.avg_price', 80000)
            ->assertJsonPath('data.premium_suppliers.0.name', 'Tambak Emas Premium');

        $this->actingAs($buyer)
            ->get('/subscription')
            ->assertOk()
            ->assertSee('Analytics Harga Pasar')
            ->assertSee('Tambak Emas Premium');
    }

    public function test_instant_pay_holds_funds_in_supplylink_escrow_and_releases_when_buyer_confirms_delivery(): void
    {
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $seller = User::factory()->create(['role' => User::ROLE_SELLER]);
        $otherBuyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $sponsored = LogisticsPartner::query()->where('code', 'supplylink-express')->firstOrFail();

        // Buyer creates custom daily InstantPay schedule (05:00 WIB, GoPay)
        $scheduleResponse = $this->actingAs($buyer)->postJson('/instant-pay/schedules', [
            'seller_id' => $seller->id,
            'item_name' => 'Udang Segar Stok Harian Resto',
            'quantity' => 20,
            'unit_price' => 50000,
            'frequency' => InstantPaySchedule::FREQUENCY_DAILY,
            'schedule_time' => '05:00',
            'payment_method' => 'gopay',
            'logistics_partner_id' => $sponsored->id,
        ]);

        $scheduleResponse->assertCreated()
            ->assertJsonPath('data.total_amount', 1000000)
            ->assertJsonPath('data.schedule_time', '05:00');

        $scheduleId = (int) $scheduleResponse->json('data.id');

        // Buyer pays -> funds held in Rekening SupplyLink escrow (seller balance still 0)
        $payResponse = $this->actingAs($buyer)
            ->postJson("/instant-pay/schedules/{$scheduleId}/pay")
            ->assertCreated()
            ->assertJsonPath('data.escrow_status', InstantPayTransaction::ESCROW_HELD)
            ->assertJsonPath('data.seller_payout', 1000000);

        $txId = (int) $payResponse->json('data.id');
        $this->assertSame(0, $seller->fresh()->escrow_balance);

        // Unauthorized user cannot confirm delivery
        $this->actingAs($otherBuyer)
            ->postJson("/instant-pay/transactions/{$txId}/confirm-delivery")
            ->assertUnprocessable();

        // Buyer presses "Barang Sudah Sampai" -> funds released to seller balance
        $this->actingAs($buyer)
            ->postJson("/instant-pay/transactions/{$txId}/confirm-delivery")
            ->assertOk()
            ->assertJsonPath('data.escrow_status', InstantPayTransaction::ESCROW_RELEASED);

        $this->assertSame(1000000, $seller->fresh()->escrow_balance);
        $this->assertDatabaseHas('senggol_notifications', [
            'user_id' => $seller->id,
            'type' => SenggolNotification::TYPE_INSTANTPAY_RELEASED,
        ]);

        // Double confirmation cannot double-pay seller
        $this->actingAs($buyer)
            ->postJson("/instant-pay/transactions/{$txId}/confirm-delivery")
            ->assertUnprocessable();

        $this->assertSame(1000000, $seller->fresh()->escrow_balance);
    }

    public function test_seller_can_register_publish_passive_listing_and_fetch_logistics_and_notifications_api(): void
    {
        $category = Category::factory()->create();

        $this->post('/register', [
            'name' => 'Pak Budi Nelayan',
            'email' => 'budi@nelayan.test',
            'role' => User::ROLE_SELLER,
            'location' => 'Sidoarjo',
            'province' => 'Jawa Timur',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('catalog.index'));

        $seller = User::query()->where('email', 'budi@nelayan.test')->firstOrFail();
        $this->assertSame(User::ROLE_SELLER, $seller->role);

        $this->actingAs($seller)
            ->postJson('/seller/products', [
                'category_id' => $category->id,
                'name' => 'Udang Tambak Pak Budi',
                'price' => 52000,
                'price_unit' => 'kg',
                'min_order' => 10,
                'min_order_unit' => 'kg',
                'stock' => 300,
                'stock_unit' => 'kg',
                'location' => 'Sidoarjo',
                'province' => 'Jawa Timur',
                'accepts_bulk' => true,
                'bulk_min_qty' => 100,
                'description' => 'Udang segar langsung dari tambak Sidoarjo.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.accepts_bulk', true);

        $this->getJson('/api/logistics')
            ->assertOk()
            ->assertJsonPath('data.partners.0.is_sponsored', true);

        $token = app(JwtTokenService::class)->issue($seller->id)['access_token'];
        $this->withToken($token)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_feature_pages_render_shared_top_navbar_search_and_breadcrumbs_without_sidebar(): void
    {
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);

        foreach ([
            '/senggol' => 'SenggolSeller',
            '/subscription' => 'Statistik',
            '/instant-pay' => 'InstantPay',
        ] as $url => $breadcrumbLabel) {
            $this->actingAs($buyer)
                ->get($url)
                ->assertOk()
                ->assertSee('Cari produk, kategori, atau merek')
                ->assertSee('aria-label="Breadcrumb"', false)
                ->assertSee('Beranda')
                ->assertSee($breadcrumbLabel)
                ->assertDontSee('class="app-sidebar', false);
        }
    }

    public function test_instant_pay_initial_config_enables_checkout_option_and_auto_splits_escrow_across_multiple_sellers(): void
    {
        $category = Category::factory()->create();
        $buyer = User::factory()->create(['role' => User::ROLE_BUYER]);
        $sellerA = User::factory()->create(['role' => User::ROLE_SELLER, 'name' => 'Tambak Udang A']);
        $sellerB = User::factory()->create(['role' => User::ROLE_SELLER, 'name' => 'Kebun Cabai B']);

        $productA = Product::factory()->create([
            'user_id' => $sellerA->id,
            'category_id' => $category->id,
            'name' => 'Udang Vaname A',
            'price' => 50000,
            'min_order' => 1,
            'stock' => 100,
        ]);

        $productB = Product::factory()->create([
            'user_id' => $sellerB->id,
            'category_id' => $category->id,
            'name' => 'Cabai Rawit B',
            'price' => 40000,
            'min_order' => 1,
            'stock' => 100,
        ]);

        // Before enabling InstantPay config, paying with instant_pay is rejected
        $this->actingAs($buyer)->postJson('/checkout/orders', [
            'items' => [['product_id' => $productA->id, 'quantity' => 10]],
            'recipient_name' => 'Resto Nusantara',
            'recipient_phone' => '081234567890',
            'shipping_street' => 'Jl. Pemuda 12',
            'shipping_city' => 'Surabaya',
            'shipping_province' => 'Jawa Timur',
            'payment_method' => 'instant_pay',
        ])->assertUnprocessable();

        // Buyer saves Initial InstantPay Configuration
        $this->actingAs($buyer)->postJson('/instant-pay/settings', [
            'instant_pay_enabled' => true,
            'instant_pay_frequency' => 'daily',
            'instant_pay_time' => '05:30',
            'instant_pay_method' => 'transfer_bca',
        ])->assertOk()
            ->assertJsonPath('data.enabled', true);

        // Checkout page now shows InstantPay Escrow option
        $this->actingAs($buyer->fresh())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('InstantPay Escrow')
            ->assertSee('value="instant_pay"', false);

        // Checkout multi-seller cart with InstantPay -> sellers auto-selected & split per seller
        $orderResponse = $this->actingAs($buyer->fresh())->postJson('/checkout/orders', [
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 10],
                ['product_id' => $productB->id, 'quantity' => 5],
            ],
            'recipient_name' => 'Resto Nusantara',
            'recipient_phone' => '081234567890',
            'shipping_street' => 'Jl. Pemuda 12',
            'shipping_city' => 'Surabaya',
            'shipping_province' => 'Jawa Timur',
            'payment_method' => 'instant_pay',
        ]);

        $orderResponse->assertCreated()
            ->assertJsonPath('data.escrow_status', InstantPayTransaction::ESCROW_HELD);

        $orderId = (int) $orderResponse->json('data.id');

        $this->assertDatabaseHas('instant_pay_schedules', [
            'buyer_id' => $buyer->id,
            'seller_id' => $sellerA->id,
            'total_amount' => 500000,
            'schedule_time' => '05:30',
            'payment_method' => 'transfer_bca',
        ]);

        $this->assertDatabaseHas('instant_pay_schedules', [
            'buyer_id' => $buyer->id,
            'seller_id' => $sellerB->id,
            'total_amount' => 200000,
            'schedule_time' => '05:30',
            'payment_method' => 'transfer_bca',
        ]);

        $txA = InstantPayTransaction::query()
            ->where('order_id', $orderId)
            ->where('seller_id', $sellerA->id)
            ->firstOrFail();

        $txB = InstantPayTransaction::query()
            ->where('order_id', $orderId)
            ->where('seller_id', $sellerB->id)
            ->firstOrFail();

        $this->assertSame(InstantPayTransaction::ESCROW_HELD, $txA->escrow_status);
        $this->assertSame(500000, $txA->seller_payout);
        $this->assertSame(200000, $txB->seller_payout);

        // Confirming Seller A's delivery releases ONLY Seller A's escrow
        $this->actingAs($buyer->fresh())
            ->postJson("/instant-pay/transactions/{$txA->id}/confirm-delivery")
            ->assertOk();

        $this->assertSame(500000, $sellerA->fresh()->escrow_balance);
        $this->assertSame(0, $sellerB->fresh()->escrow_balance);
    }
}
