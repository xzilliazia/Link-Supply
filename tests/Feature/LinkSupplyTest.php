<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\JwtTokenService;
use Database\Seeders\AdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LinkSupplyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'jwt.secret' => str_repeat('j', 32),
        ]);
    }

    public function test_catalog_page_renders_products(): void
    {
        $product = $this->createProduct(['name' => 'Beras Pandan Wangi Premium']);

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Produk Grosir Pertanian dan Perikanan | Link Supply</title>', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical" href="'.route('catalog.index').'">', false)
            ->assertSee('href="'.route('sitemap').'"', false)
            ->assertSee('Beras Pandan Wangi Premium')
            ->assertSee('/products/'.$product->seoSlug())
            ->assertSee('<article class="flex flex-col flex-1">', false)
            ->assertSee('/assets/images/pexels-shvets-production-8900041.webp')
            ->assertSee('width="400" height="400"', false);
    }

    public function test_product_api_returns_catalog_data(): void
    {
        $product = $this->createProduct(['name' => 'Beras Pandan Wangi Premium']);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.category', 'pertanian')
            ->assertJsonPath('data.0.categoryLabel', 'Pertanian')
            ->assertJsonPath('data.0.image', '/assets/images/pexels-shvets-production-8900041.jpg')
            ->assertJsonPath('data.0.optimizedImage', '/assets/images/pexels-shvets-production-8900041.webp')
            ->assertJsonPath('data.0.url', '/products/'.$product->id.'-beras-pandan-wangi-premium');
    }

    public function test_categories_api_returns_database_categories(): void
    {
        $category = $this->createCategory();

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $category->slug)
            ->assertJsonPath('data.0.label', $category->name);
    }

    public function test_database_seeder_keeps_existing_products_and_promotes_only_configured_admin(): void
    {
        $product = $this->createProduct();
        $admin = User::factory()->create(['email' => 'admin@example.test']);
        $otherUser = $this->createAdmin();
        config(['admin.email' => $admin->email, 'admin.password' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('categories', 4);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_admin' => true]);
        $this->assertDatabaseHas('users', ['id' => $otherUser->id, 'is_admin' => false]);
        $this->assertSame(1, User::query()->where('is_admin', true)->count());
    }

    public function test_admin_seeder_creates_configured_admin_from_environment_password(): void
    {
        config([
            'admin.email' => 'new-admin@example.test',
            'admin.password' => 'a-strong-password',
        ]);

        $this->seed(AdminSeeder::class);

        $admin = User::query()->where('email', 'new-admin@example.test')->firstOrFail();

        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('a-strong-password', $admin->password));
    }

    public function test_product_uses_a_category_relationship(): void
    {
        $product = $this->createProduct();
        $product = Product::query()->with('category.products')->findOrFail($product->id);

        $this->assertSame('pertanian', $product->category->slug);
        $this->assertSame('Pertanian', $product->category->name);
        $this->assertTrue($product->category->products->contains('id', $product->id));
    }

    public function test_product_api_filters_by_category_and_search_term(): void
    {
        $this->createProduct(['name' => 'Beras Pandan Wangi Premium']);
        $this->createProduct([
            'name' => 'Ikan Segar',
            'category_id' => $this->createCategory('perikanan')->id,
        ]);

        $this->getJson('/api/products?category=perikanan')
            ->assertOk()
            ->assertJsonPath('data.0.category', 'perikanan');

        $this->getJson('/api/products?search=beras')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Beras Pandan Wangi Premium');
    }

    public function test_product_api_rejects_non_string_filters(): void
    {
        $this->getJson('/api/products?search%5B%5D=beras')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('search');
    }

    public function test_api_preflight_allows_configured_frontend_origin(): void
    {
        $this->options('/api/products', [], [
            'Origin' => 'http://localhost:3163',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3163');
    }

    public function test_product_api_returns_401_without_jwt_on_writes(): void
    {
        $this->createCategory();

        $this->postJson('/api/products', $this->validProductPayload())
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_product_api_returns_422_when_create_data_is_invalid(): void
    {
        Storage::fake('public');
        $payload = $this->validProductPayload();
        unset($payload['name']);

        $this->withToken($this->jwtToken())
            ->post('/api/products', [
                ...$payload,
                'image' => UploadedFile::fake()->image('product.png'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $this->assertDatabaseMissing('products', ['name' => 'API Test Product']);
    }

    public function test_non_admin_cannot_manage_products(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $token = app(JwtTokenService::class)->issue((int) $user->getKey())['access_token'];

        $this->actingAs($user)
            ->get('/admin/products')
            ->assertForbidden();

        $this->withToken($token)
            ->post('/api/products', [
                ...$this->validProductPayload(),
                'image' => UploadedFile::fake()->image('product.png'),
            ], ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_product_api_rejects_non_image_uploads(): void
    {
        Storage::fake('public');

        $this->withToken($this->jwtToken())
            ->post('/api/products', [
                ...$this->validProductPayload(),
                'image' => UploadedFile::fake()->createWithContent('product.pdf', 'not an image'),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertDatabaseMissing('products', ['name' => 'API Test Product']);
    }

    public function test_product_api_rejects_images_over_five_megabytes(): void
    {
        Storage::fake('public');

        $this->withToken($this->jwtToken())
            ->post('/api/products', [
                ...$this->validProductPayload(),
                'image' => UploadedFile::fake()->image('large.png')->size(5121),
            ], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');

        $this->assertDatabaseMissing('products', ['name' => 'API Test Product']);
    }

    public function test_authenticated_frontend_can_use_product_api_crud(): void
    {
        Storage::fake('public');
        $this->createCategory();
        $token = $this->jwtToken();
        $headers = [
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ];
        $payload = $this->validProductPayload();

        $created = $this->withHeaders($headers)
            ->post('/api/products', [
                ...$payload,
                'image' => UploadedFile::fake()->image('product.png'),
            ])
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'API Test Product');

        $productId = $created->json('data.id');
        $imagePath = Product::query()->findOrFail($productId)->image;

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'name' => 'API Test Product',
        ]);
        Storage::disk('public')->assertExists($imagePath);
        $this->assertSame(Storage::disk('public')->url($imagePath), $created->json('data.image'));
        $this->assertSame(Storage::disk('public')->url($imagePath), $created->json('data.optimizedImage'));

        $this->getJson('/api/products/'.$productId)
            ->assertOk()
            ->assertJsonPath('data.id', $productId);

        $this->withHeaders($headers)
            ->post('/api/products/'.$productId, [
                '_method' => 'PUT',
                ...$payload,
                'name' => 'Updated API Product',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated API Product');

        $this->assertDatabaseHas('products', [
            'id' => $productId,
            'name' => 'Updated API Product',
            'image' => $imagePath,
        ]);

        $this->withHeaders($headers)
            ->deleteJson('/api/products/'.$productId)
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('products', ['id' => $productId]);
    }

    public function test_api_login_issues_a_jwt_accepted_by_protected_routes(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->withToken($response->json('data.access_token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id);
    }

    public function test_registration_creates_a_non_admin_and_signs_in(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Buat akun');

        $this->post('/register', [
            'name' => 'New User',
            'email' => 'new-user@example.test',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])
            ->assertRedirect(route('catalog.index'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'new-user@example.test',
            'is_admin' => false,
        ]);
        $this->assertTrue(Hash::check('a-strong-password', User::query()->where('email', 'new-user@example.test')->value('password')));

        $this->post('/logout')
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_regular_user_can_sign_in_without_admin_access_token(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('catalog.index'))
            ->assertSessionMissing('api_access_token');

        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_login_exposes_jwt_to_product_editor(): void
    {
        $user = $this->createAdmin();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('api_access_token');

        $this->get(route('admin.products.create'))
            ->assertOk()
            ->assertSee('meta name="api-token" content="', false)
            ->assertSee('js/admin-products.js', false);
    }

    public function test_product_api_returns_409_when_deleting_product_used_by_an_order(): void
    {
        $product = $this->createProduct();

        $this->postJson('/api/orders', $this->validOrderPayload([
            'items' => [[
                'product_id' => $product->id,
                'quantity' => $product->min_order,
            ]],
        ]))->assertCreated();

        $this->withToken($this->jwtToken())
            ->deleteJson('/api/products/'.$product->id)
            ->assertConflict()
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_product_detail_renders_and_missing_product_is_not_found(): void
    {
        $product = $this->createProduct([
            'name' => 'Beras Pandan Wangi Premium',
            'location' => 'Bandung, Jawa Barat',
        ]);

        $this->get('/products/'.$product->seoSlug())
            ->assertOk()
            ->assertSee('Beras Pandan Wangi Premium')
            ->assertSee('<title>Beras Pandan Wangi Premium | Produk Grosir | Link Supply</title>', false)
            ->assertSee('Beli Beras Pandan Wangi Premium dari pemasok Bandung, Jawa Barat.', false)
            ->assertSee('<link rel="canonical" href="'.route('products.show', ['product' => $product->seoSlug()]).'">', false)
            ->assertSee('href="'.route('sitemap').'"', false)
            ->assertSee('/assets/images/pexels-shvets-production-8900041.webp')
            ->assertSee('width="1200" height="900"', false)
            ->assertSee('data-add-to-cart', false);

        $this->get('/products/99999')
            ->assertNotFound()
            ->assertSee('Produk yang Anda cari tidak ditemukan.')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertDontSee('<link rel="canonical"', false);
    }

    public function test_legacy_numeric_product_url_redirects_to_seo_slug(): void
    {
        $product = $this->createProduct(['name' => 'Beras Pandan Wangi Premium']);

        $this->get('/products/'.$product->id)
            ->assertMovedPermanently()
            ->assertRedirect(route('products.show', ['product' => $product->seoSlug()]));
    }

    public function test_sitemap_lists_public_catalog_and_product_urls(): void
    {
        $product = $this->createProduct(['name' => 'Beras Pandan Wangi Premium']);

        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('catalog.index'))
            ->assertSee(route('products.show', ['product' => $product->seoSlug()]));

        $this->assertNotFalse(simplexml_load_string($response->getContent()));
    }

    public function test_robots_txt_blocks_non_public_pages_without_blocking_public_api(): void
    {
        $robotsPath = public_path('robots.txt');

        $this->assertFileExists($robotsPath);

        $robotsContents = file_get_contents($robotsPath);

        $this->assertIsString($robotsContents);
        $this->assertSame(
            "User-agent: *\nDisallow: /admin/\nDisallow: /checkout\nDisallow: /login\nDisallow: /register\n",
            $robotsContents,
        );
        $this->assertStringNotContainsString('Disallow: /api/', $robotsContents);
    }

    public function test_checkout_page_is_available(): void
    {
        $this->get('/checkout')
            ->assertOk()
            ->assertSee('Konfirmasi & Pembayaran', false)
            ->assertSee('/api/orders', false)
            ->assertSee('Masuk atau', false)
            ->assertDontSee('id="btnToggleNewAddress"', false)
            ->assertDontSee('api/products.php');
    }

    public function test_authenticated_checkout_can_manage_private_shipping_addresses(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/checkout')
            ->assertOk()
            ->assertSee('id="btnToggleNewAddress"', false)
            ->assertSee('linksupply_addresses_', false)
            ->assertDontSee('Masuk atau daftar untuk mengelola alamat pengiriman.', false);
    }

    public function test_order_creation_uses_database_price_and_deducts_stock(): void
    {
        $product = $this->createProduct(['stock' => 1000]);
        $originalStock = $product->stock;

        $this->postJson('/api/orders', $this->validOrderPayload([
            'items' => [[
                'product_id' => $product->id,
                'quantity' => $product->min_order,
                'price' => 1,
            ]],
        ]))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.items.0.unit_price', $product->price)
            ->assertJsonPath('data.items.0.line_total', $product->price * $product->min_order)
            ->assertJsonPath('data.total', $product->price * $product->min_order);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => $originalStock - $product->min_order,
        ]);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
    }

    public function test_order_with_insufficient_stock_is_rejected_without_partial_changes(): void
    {
        $product = $this->createProduct(['stock' => 1000]);
        $originalStock = $product->stock;

        $this->postJson('/api/orders', $this->validOrderPayload([
            'items' => [[
                'product_id' => $product->id,
                'quantity' => $originalStock + 1,
            ]],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.quantity');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock' => $originalStock,
        ]);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
    }

    public function test_checkout_payment_options_are_accepted_by_order_endpoint(): void
    {
        $product = $this->createProduct(['stock' => 1000]);

        foreach (['gopay', 'shopeepay', 'indomaret'] as $method) {
            $this->postJson('/api/orders', $this->validOrderPayload([
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => $product->min_order,
                ]],
                'payment_method' => $method,
            ]))->assertCreated();
        }
    }

    /** @return array<string, mixed> */
    private function validOrderPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'items' => [['product_id' => 1, 'quantity' => 1]],
            'recipient_name' => 'Test Recipient',
            'recipient_phone' => '081234567890',
            'shipping_street' => 'Test Street 1',
            'shipping_city' => 'Bandung',
            'shipping_province' => 'Jawa Barat',
            'shipping_postal_code' => '40111',
            'payment_method' => 'transfer_bca',
            'notes' => null,
        ], $overrides);
    }

    /** @return array<string, mixed> */
    private function validProductPayload(): array
    {
        return [
            'category_id' => $this->createCategory()->id,
            'name' => 'API Test Product',
            'price' => 10000,
            'price_unit' => 'kg',
            'min_order' => 1,
            'min_order_unit' => 'kg',
            'stock' => 20,
            'stock_unit' => 'kg',
            'location' => 'Bandung',
            'province' => 'Jawa Barat',
            'rating' => 4.5,
            'sold_count' => '0',
            'description' => 'Product created through the API.',
        ];
    }

    private function jwtToken(): string
    {
        $user = $this->createAdmin();

        return $this->tokenFor($user);
    }

    private function tokenFor(User $user): string
    {
        return app(JwtTokenService::class)->issue((int) $user->getKey())['access_token'];
    }

    private function createAdmin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    private function createProduct(array $attributes = []): Product
    {
        $category = $this->createCategory();

        return Product::factory()->create([
            'category_id' => $category->id,
            'image' => '/assets/images/pexels-shvets-production-8900041.jpg',
            'min_order' => 1,
            'stock' => 1000,
            ...$attributes,
        ]);
    }

    private function createCategory(string $slug = 'pertanian'): Category
    {
        return Category::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'name' => $slug === 'pertanian' ? 'Pertanian' : 'Perikanan',
                'icon' => $slug === 'pertanian' ? 'wheat' : 'water',
            ],
        );
    }
}
