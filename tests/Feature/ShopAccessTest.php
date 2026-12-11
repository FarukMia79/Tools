<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShopAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_receives_email_password_and_file_after_admin_approval(): void
    {
        Storage::fake('local');

        $admin = User::factory()->create(['is_admin' => true]);
        $buyer = User::factory()->create(['is_admin' => false]);
        $otherUser = User::factory()->create(['is_admin' => false]);

        $product = Product::create([
            'name' => 'Canva Pro Subscription',
            'category' => 'Graphic Services',
            'price' => 150,
            'old_price' => 350,
            'days' => 30,
            'badge' => 'Mega Discount!',
            'active' => true,
        ]);

        // Product detail endpoint returns product and related products
        $this->getJson('/api/products/' . $product->id)
            ->assertOk()
            ->assertJsonPath('product.name', 'Canva Pro Subscription');

        // Buyer cannot use /api/admin/login
        $this->postJson('/api/admin/login', [
            'email' => $buyer->email,
            'password' => 'password',
        ])->assertStatus(422);

        // Admin can use /api/admin/login
        $this->postJson('/api/admin/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertOk()->assertJsonPath('user.email', $admin->email);

        // Buyer places order
        $this->actingAs($buyer, 'sanctum')
            ->postJson('/api/orders', [
                'product_ids' => [$product->id],
                'method' => 'bKash',
                'trx_id' => 'TRX123456',
            ])
            ->assertNoContent();

        $order = Order::firstOrFail();

        // Admin approves with email, password, note, and file
        $file = UploadedFile::fake()->createWithContent('license-key.txt', 'CANVA-KEY-9999');

        $this->actingAs($admin, 'sanctum')
            ->post('/api/admin/orders/' . $order->id, [
                'status' => 'approved',
                'access_email' => 'pro@canva.test',
                'access_password' => 'SecretPass123',
                'access_note' => 'Login via Canva web portal.',
                'access_file' => $file,
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('status', 'approved')
            ->assertJsonPath('access_email', 'pro@canva.test')
            ->assertJsonPath('access_file_name', 'license-key.txt');

        // Buyer sees credentials in /api/orders
        $this->actingAs($buyer, 'sanctum')
            ->getJson('/api/orders')
            ->assertOk()
            ->assertJsonPath('0.access_email', 'pro@canva.test')
            ->assertJsonPath('0.access_password', 'SecretPass123')
            ->assertJsonPath('0.access_file_name', 'license-key.txt');

        // Buyer can download the attached file
        $this->actingAs($buyer, 'sanctum')
            ->get('/api/orders/' . $order->id . '/download')
            ->assertOk();

        // Another user cannot download someone else's file
        $this->actingAs($otherUser, 'sanctum')
            ->get('/api/orders/' . $order->id . '/download')
            ->assertForbidden();

        // Admin can save settings & payment gateways, and public /api/settings returns them
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/settings', [
                'site_name' => 'ToolVault Pro',
                'support_phone' => '01790647979',
                'support_email' => 'support@toolvault.store',
                'address' => 'Dhaka, Bangladesh',
                'payment_gateways' => [
                    ['name' => 'bKash', 'enabled' => true, 'number' => '01790647979', 'type' => 'Merchant', 'note' => 'Pay bKash'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('site_name', 'ToolVault Pro');

        // Admin can save & fetch categories
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/categories', ['name' => 'AI Tools', 'icon' => 'fa-solid fa-robot', 'active' => true])
            ->assertCreated();

        $this->getJson('/api/categories')
            ->assertOk()
            ->assertJsonFragment(['name' => 'AI Tools']);

        // Admin dashboard loads orders, products, customers & settings
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin')
            ->assertOk()
            ->assertJsonStructure(['orders', 'products', 'customers', 'settings', 'pending', 'approved', 'rejected', 'sales']);

        $this->getJson('/api/settings')
            ->assertOk()
            ->assertJsonPath('site_name', 'ToolVault Pro')
            ->assertJsonPath('payment_gateways.0.type', 'Merchant');
    }
}
