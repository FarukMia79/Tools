<?php

namespace App\Http\Controllers;

use App\Models\{Category, Order, Product, Setting, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ApiController extends Controller
{
    private function session(User $user): array
    {
        return ['token' => $user->createToken('web', ['*'], now()->addDays(7))->plainTextToken, 'user' => $user->fresh()];
    }

    public function register(Request $r)
    {
        $data = $r->validate(['name' => 'required|max:80', 'email' => 'required|email|unique:users', 'password' => 'required|min:8']);
        return $this->session(User::create($data));
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', $data['email'])->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 422, 'ইমেইল বা পাসওয়ার্ড ভুল।');
        return $this->session($user);
    }

    public function adminLogin(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required']);
        $user = User::where('email', $data['email'])->where('is_admin', true)->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 422, 'অ্যাডমিন ইমেইল বা পাসওয়ার্ড ভুল।');
        return $this->session($user);
    }

    public function logout(Request $r)
    {
        $r->user()->currentAccessToken()->delete();
        return response()->noContent();
    }

    public function products()
    {
        return Product::where('active', true)->withCount(['orders as sold' => fn ($q) => $q->where('status', 'approved')])->get();
    }

    public function product(Product $product)
    {
        abort_unless($product->active, 404);
        $related = Product::where('active', true)
            ->where('id', '!=', $product->id)
            ->when($product->category, fn ($q) => $q->where('category', $product->category))
            ->take(4)
            ->get();

        if ($related->count() < 4) {
            $extra = Product::where('active', true)
                ->where('id', '!=', $product->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->take(4 - $related->count())
                ->get();
            $related = $related->concat($extra);
        }

        return ['product' => $product, 'related' => $related];
    }

    public function order(Request $r)
    {
        $data = $r->validate([
            'product_ids' => 'required|array|min:1|max:20',
            'product_ids.*' => 'integer|distinct',
            'method' => 'required|in:bKash,Nagad,Rocket,Upay',
            'trx_id' => 'required|alpha_num|max:30|unique:orders',
        ]);
        $products = Product::where('active', true)->findMany($data['product_ids']);
        abort_unless($products->count() === count($data['product_ids']), 422, 'কার্টের কোনো প্রোডাক্ট এখন আর নেই।');
        $products->each(fn ($p) => Order::create([
            'user_id' => $r->user()->id,
            'product_id' => $p->id,
            'amount' => $p->price,
            'method' => $data['method'],
            'trx_id' => $data['trx_id'],
        ]));
        return response()->noContent();
    }

    public function orders(Request $r)
    {
        return Order::with('product')->where('user_id', $r->user()->id)->latest()->get();
    }

    public function downloadOrderFile(Request $r, Order $order)
    {
        abort_unless($order->user_id === $r->user()->id || $r->user()->is_admin, 403);
        abort_unless($order->status === 'approved' || $r->user()->is_admin, 403, 'Order is not approved yet.');
        abort_unless($order->access_file && Storage::disk('local')->exists($order->access_file), 404, 'File not found.');

        return Storage::disk('local')->download(
            $order->access_file,
            $order->access_file_name ?: basename($order->access_file)
        );
    }

    private function admin(): void
    {
        abort_unless(request()->user()->is_admin, 403);
    }

    public function categories()
    {
        return Category::with(['children' => fn ($q) => $q->where('active', true)])
            ->whereNull('parent_id')
            ->where('active', true)
            ->orderBy('id')
            ->get();
    }

    public function saveCategory(Request $r)
    {
        $this->admin();
        $data = $r->validate([
            'id' => 'nullable|integer',
            'name' => 'required|string|max:60',
            'parent_id' => 'nullable|integer|exists:categories,id',
            'icon' => 'nullable|string|max:60',
            'active' => 'boolean',
        ]);

        if (!empty($data['id']) && !empty($data['parent_id']) && (int) $data['id'] === (int) $data['parent_id']) {
            abort(422, 'Category cannot be its own parent.');
        }

        return Category::updateOrCreate(
            ['id' => $data['id'] ?? null],
            collect($data)->except('id')->all()
        );
    }

    public function deleteCategory(Category $category)
    {
        $this->admin();
        $category->delete();
        return ['deleted' => true];
    }

    private function defaultSettings(): array
    {
        $saved = Setting::pluck('value', 'key')->all();
        $defaultGateways = [
            ['name' => 'bKash', 'enabled' => true, 'number' => '01790647979', 'type' => 'Personal', 'note' => 'Send Money to this bKash number'],
            ['name' => 'Nagad', 'enabled' => true, 'number' => '01790647979', 'type' => 'Personal', 'note' => 'Send Money to this Nagad number'],
            ['name' => 'Rocket', 'enabled' => true, 'number' => '01790647979', 'type' => 'Personal', 'note' => 'Send Money to this Rocket number'],
            ['name' => 'Upay', 'enabled' => true, 'number' => '01790647979', 'type' => 'Personal', 'note' => 'Send Money to this Upay number'],
        ];

        return [
            'site_name' => $saved['site_name'] ?? 'ToolVault',
            'support_phone' => $saved['support_phone'] ?? '01790647979',
            'support_email' => $saved['support_email'] ?? 'support@toolvault.store',
            'address' => $saved['address'] ?? 'Uttara Sec 12, Dhaka 1230, Bangladesh',
            'payment_gateways' => isset($saved['payment_gateways'])
                ? json_decode($saved['payment_gateways'], true)
                : $defaultGateways,
        ];
    }

    public function settings()
    {
        return $this->defaultSettings();
    }

    public function saveSettings(Request $r)
    {
        $this->admin();
        $data = $r->validate([
            'site_name' => 'required|string|max:60',
            'support_phone' => 'required|string|max:30',
            'support_email' => 'required|email|max:100',
            'address' => 'required|string|max:200',
            'payment_gateways' => 'required|array|min:1',
            'payment_gateways.*.name' => 'required|string|max:30',
            'payment_gateways.*.enabled' => 'boolean',
            'payment_gateways.*.number' => 'nullable|string|max:30',
            'payment_gateways.*.type' => 'nullable|string|max:30',
            'payment_gateways.*.note' => 'nullable|string|max:200',
        ]);

        foreach (['site_name', 'support_phone', 'support_email', 'address'] as $k) {
            Setting::updateOrCreate(['key' => $k], ['value' => $data[$k]]);
        }
        Setting::updateOrCreate(['key' => 'payment_gateways'], ['value' => json_encode($data['payment_gateways'])]);

        return $this->defaultSettings();
    }

    public function dashboard()
    {
        $this->admin();
        $products = Product::latest()->get()->each->makeVisible([
            'default_access_email',
            'default_access_password',
            'default_access_note',
        ]);
        $orders = Order::with('user', 'product')->latest()->take(200)->get();
        $orders->each(function ($o) {
            if ($o->product) {
                $o->product->makeVisible(['default_access_email', 'default_access_password', 'default_access_note']);
            }
        });

        $customers = User::where('is_admin', false)
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn ($q) => $q->where('status', 'approved')], 'amount')
            ->latest()
            ->take(100)
            ->get();

        return [
            'orders' => $orders,
            'products' => $products,
            'categories' => Category::with('children')->whereNull('parent_id')->orderBy('id')->get(),
            'customers' => $customers,
            'pending' => Order::where('status', 'pending')->count(),
            'approved' => Order::where('status', 'approved')->count(),
            'rejected' => Order::where('status', 'rejected')->count(),
            'sales' => (int) Order::where('status', 'approved')->sum('amount'),
            'settings' => $this->defaultSettings(),
        ];
    }

    public function updateOrder(Request $r, Order $order)
    {
        $this->admin();
        $data = $r->validate([
            'status' => 'required|in:approved,rejected',
            'access_note' => 'nullable|string|max:2000',
            'access_email' => 'nullable|string|max:255',
            'access_password' => 'nullable|string|max:255',
            'access_file' => 'nullable|file|max:20480',
        ]);

        $product = $order->product;
        $email = $data['access_email'] ?? $order->access_email ?? $product?->default_access_email;
        $password = $data['access_password'] ?? $order->access_password ?? $product?->default_access_password;
        $note = $data['access_note'] ?? $order->access_note ?? $product?->default_access_note;
        $filePath = $order->access_file;
        $fileName = $order->access_file_name;

        if ($r->hasFile('access_file')) {
            if ($order->access_file && Storage::disk('local')->exists($order->access_file)) {
                Storage::disk('local')->delete($order->access_file);
            }
            $file = $r->file('access_file');
            $filePath = $file->store("order-files/{$order->id}", 'local');
            $fileName = $file->getClientOriginalName();
        } elseif (!$filePath && $product?->default_access_file) {
            $filePath = $product->default_access_file;
            $fileName = $product->default_access_file_name;
        }

        if ($data['status'] === 'approved') {
            $hasAnyAccess = !empty($note) || !empty($email) || !empty($password) || !empty($filePath);
            abort_unless($hasAnyAccess, 422, 'অনুমোদন করতে ইমেইল/পাসওয়ার্ড, ফাইল অথবা অ্যাক্সেস নোট দিন।');
        }

        $order->update([
            'status' => $data['status'],
            'access_email' => $email,
            'access_password' => $password,
            'access_note' => $note,
            'access_file' => $filePath,
            'access_file_name' => $fileName,
        ]);

        return $order->fresh('user', 'product');
    }

    public function saveProduct(Request $r)
    {
        $this->admin();
        $data = $r->validate([
            'id' => 'nullable|integer',
            'name' => 'required|max:80',
            'description' => 'nullable|max:500',
            'price' => 'required|integer|min:1',
            'days' => 'required|integer|min:1',
            'active' => 'boolean',
            'category' => 'nullable|max:50',
            'image' => 'nullable|string|max:255',
            'image_file' => 'nullable|image|max:5120',
            'old_price' => 'nullable|integer|min:1',
            'badge' => 'nullable|max:40',
            'is_featured' => 'boolean',
            'is_flash_deal' => 'boolean',
            'rating' => 'nullable|integer|min:1|max:5',
            'reviews_count' => 'nullable|integer|min:0',
            'default_access_email' => 'nullable|string|max:255',
            'default_access_password' => 'nullable|string|max:255',
            'default_access_note' => 'nullable|string|max:2000',
            'default_access_file' => 'nullable|file|max:20480',
        ]);

        if ($r->hasFile('image_file')) {
            $dir = public_path('uploads/products');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $r->file('image_file');
            $filename = uniqid('tool_', true) . '.' . $file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $data['image'] = '/uploads/products/' . $filename;
        }

        if ($r->hasFile('default_access_file')) {
            $accFile = $r->file('default_access_file');
            $data['default_access_file'] = $accFile->store('product-files', 'local');
            $data['default_access_file_name'] = $accFile->getClientOriginalName();
        } else {
            unset($data['default_access_file']);
        }

        $product = Product::updateOrCreate(
            ['id' => $data['id'] ?? null],
            collect($data)->except(['id', 'image_file'])->all()
        );

        return $product->makeVisible(['default_access_email', 'default_access_password', 'default_access_note']);
    }

    public function deleteProduct(Product $product)
    {
        $this->admin();
        if ($product->orders()->exists()) {
            $product->update(['active' => false]);
            return ['archived' => true];
        }
        $product->delete();
        return ['deleted' => true];
    }
}
