<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Windows' => ['icon' => 'fa-brands fa-windows', 'subs' => ['Windows 11', 'Windows 10']],
            'Software' => ['icon' => 'fa-solid fa-laptop-code', 'subs' => ['Microsoft Office', 'Utilities']],
            'Subscription' => ['icon' => 'fa-solid fa-circle-check', 'subs' => ['AI Tools', 'Video & Audio']],
            'Antivirus' => ['icon' => 'fa-solid fa-shield-virus', 'subs' => ['Kaspersky', 'Bitdefender']],
            'VPN' => ['icon' => 'fa-solid fa-globe', 'subs' => ['NordVPN', 'ExpressVPN']],
            'Graphic Services' => ['icon' => 'fa-solid fa-pen-nib', 'subs' => ['Canva', 'Adobe CC', 'Stock Assets']],
            'Education' => ['icon' => 'fa-solid fa-graduation-cap', 'subs' => ['Writing Tools', 'Learning Platforms']],
        ];

        foreach ($categories as $name => $meta) {
            $parent = Category::firstOrCreate(
                ['name' => $name, 'parent_id' => null],
                ['icon' => $meta['icon'], 'active' => true]
            );
            foreach ($meta['subs'] as $sub) {
                Category::firstOrCreate(
                    ['name' => $sub, 'parent_id' => $parent->id],
                    ['icon' => 'fa-solid fa-tag', 'active' => true]
                );
            }
        }

        $items = [
            ['Bundle Offer 3 in one', 'Graphic Services', 699, 1200, 'Hot Deal', true, true, 27, 'Envato Elements + Storyblocks + Motion Array 3-in-1 bundle access.'],
            ['Freepik + Envato Elements Bundle Offer', 'Graphic Services', 650, 1100, 'Hot Deal', true, true, 28, 'Combined Freepik Premium & Envato Elements monthly access.'],
            ['Magnific (Freepik) + Flaticon + AI', 'Graphic Services', 399, 500, '25% Discount', true, false, 20, 'Freepik Premium, Flaticon & AI tools shared/private access.'],
            ['Adobe Creative Cloud Subscription', 'Graphic Services', 750, 1200, 'Mega Offer', true, false, 38, 'All Adobe apps (Photoshop, Illustrator, Premiere Pro, After Effects) on your email.'],
            ['Storyblocks Subscription', 'Subscription', 399, 800, 'Hot Sale', true, false, 12, 'Unlimited stock videos, audio, and templates from Storyblocks.'],
            ['Envato Elements Subscription', 'Graphic Services', 199, 350, 'Hot Sale', true, false, 32, 'Unlimited creative assets, templates, fonts, and stock footage.'],
            ['Canva Pro Subscription', 'Graphic Services', 150, 350, 'Mega Discount!', true, false, 21, 'Canva Pro team invite or email/password access with all premium templates.'],
            ['Canva Pro Admin Account', 'Graphic Services', 1550, 3000, 'Admin Account', true, false, 11, 'Dedicated Canva Pro Admin panel account with full team management.'],
            ['PNG Tree Premium', 'Graphic Services', 350, 750, null, true, false, 166, 'Unlimited PNG, vector, and background downloads from PNGTree.'],
            ['Grammarly Premium', 'Education', 250, 300, 'Limited Stock', true, false, 14, 'Grammarly Premium writing assistant email & password access.'],
            ['Invideo AI Subscription', 'Subscription', 350, 550, null, true, false, 9, 'Create AI-powered videos effortlessly with Invideo Studio & AI.'],
            ['Epidemic Sound Subscription', 'Subscription', 399, 700, 'Hot Sale', true, false, 7, 'Royalty-free music & sound effects for YouTube and commercial videos.'],
            ['Motion Array Subscription', 'Graphic Services', 399, 900, null, true, false, 5, 'Premiere Pro, After Effects & DaVinci templates and plugins.'],
            ['QuillBot Premium', 'Education', 350, 450, null, true, false, 18, 'Unlimited paraphraser, summarizer, and grammar checker access.'],
            ['ChatGPT Plus Subscription', 'Subscription', 1299, 1600, 'Stock Limited', true, false, 15, 'ChatGPT Plus GPT-4o & o1 access with login credentials.'],
            ['Windows 10 Official Licence Key', 'Windows', 499, 1800, 'Discount 55%', true, false, 10, 'Genuine Windows 10 Pro retail activation key & setup guide file.'],
            ['Windows 11 Official Licence Key', 'Windows', 499, 1400, '55% Off!', true, false, 3, 'Genuine Windows 11 Pro activation key delivered with guide file.'],
            ['NordVPN Subscription', 'VPN', 1050, 1990, null, true, false, 8, 'High-speed NordVPN premium account credentials for multiple devices.'],
            ['Scribd Subscription', 'Education', 299, 350, null, true, false, 6, 'Unlimited ebooks, audiobooks, and documents on Scribd.'],
            ['Kaspersky Total Security', 'Antivirus', 450, 900, 'Hot Sale', true, false, 11, 'Official Kaspersky Total Security license key & installer file.'],
            ['Microsoft Office 365', 'Software', 399, 1200, 'Mega Offer', true, false, 19, 'Microsoft 365 ProPlus account email & password with 1TB OneDrive.'],
        ];

        foreach ($items as [$name, $category, $price, $old, $badge, $featured, $flash, $reviews, $desc]) {
            Product::updateOrCreate(
                ['name' => $name],
                [
                    'category' => $category,
                    'price' => $price,
                    'old_price' => $old,
                    'days' => 30,
                    'badge' => $badge,
                    'is_featured' => $featured,
                    'is_flash_deal' => $flash,
                    'rating' => 5,
                    'reviews_count' => $reviews,
                    'description' => $desc,
                    'active' => true,
                ]
            );
        }
    }
}
