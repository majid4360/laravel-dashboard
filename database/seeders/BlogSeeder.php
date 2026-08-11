<?php

namespace Database\Seeders;

use App\Models\Post;
use App\Models\PostComment;
use App\Models\User;
use Illuminate\Database\Seeder;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->first() ?? User::first();

        $posts = [
            [
                'title' => 'The Complete Guide to Choosing the Perfect Smartphone',
                'slug' => 'complete-guide-choosing-perfect-smartphone',
                'excerpt' => 'From display size to battery life and camera systems — everything you need to know before buying your next phone.',
                'content' => "Choosing a new smartphone can feel overwhelming with so many options on the market.\n\nStart with the display. A larger screen is great for media, but make sure it fits comfortably in your hand. AMOLED panels offer vibrant colors and deep blacks, while LCD panels are more budget friendly.\n\nBattery life matters more than most people think. Look for a capacity of at least 4000 mAh and support for fast charging so you are never stuck with a dead phone.\n\nThe camera is where brands differentiate. Megapixels are not everything — sensor size and software processing play a huge role in photo quality.\n\nFinally, consider how long the manufacturer promises software updates. A phone that receives security patches for five years will last much longer than one that does not.\n\nWhatever you choose, prioritize the features you actually use every day.",
                'status' => 'published',
                'published_at' => now()->subDays(2),
                'meta' => [
                    '_featured_image_url' => null,
                    '_seo_title' => 'Smartphone Buying Guide 2026',
                    '_view_count' => 1284,
                    '_allow_comments' => '1',
                ],
            ],
            [
                'title' => '10 Productivity Tips for a Cleaner Digital Workspace',
                'slug' => '10-productivity-tips-cleaner-digital-workspace',
                'excerpt' => 'Declutter your desktop, tame your notifications, and reclaim hours of focused work with these simple habits.',
                'content' => "A cluttered digital workspace quietly drains your focus. Here are ten practical tips to clean things up.\n\n1. Remove unused icons from your desktop. Every extra icon is visual noise.\n\n2. Turn off non-essential notifications. Schedule specific times to check email and messages.\n\n3. Use folders and consistent file naming. A file you cannot find is as good as lost.\n\n4. Close browser tabs you are not actively using. Keep the essential five.\n\n5. Adopt a single note-taking app and stick to it.\n\n6. Set up keyboard shortcuts for your most common actions.\n\n7. Clear out your downloads folder weekly.\n\n8. Unsubscribe from newsletters you never read.\n\n9. Use a second monitor wisely — one for research, one for writing.\n\n10. End each day by tidying your workspace so tomorrow starts clean.\n\nSmall habits compound. Start with three of these and build from there.",
                'status' => 'published',
                'published_at' => now()->subDays(5),
                'meta' => [
                    '_featured_image_url' => null,
                    '_seo_title' => 'Digital Workspace Productivity Tips',
                    '_view_count' => 843,
                    '_allow_comments' => '1',
                ],
            ],
            [
                'title' => 'Why Sustainable Fashion Is More Than a Trend',
                'slug' => 'why-sustainable-fashion-more-than-trend',
                'excerpt' => 'Sustainable fashion reduces waste, protects workers, and saves money in the long run. Here is how to shop smarter.',
                'content' => "Sustainable fashion is often dismissed as a passing trend, but the movement is built on lasting principles.\n\nIt starts with materials. Organic cotton, recycled polyester, and plant-based fibers dramatically reduce environmental impact compared to conventional alternatives.\n\nIt is also about production. Brands that pay fair wages and maintain safe factories create clothing that lasts, which means fewer items end up in landfills.\n\nFor shoppers, sustainability means buying fewer, better things. A quality jacket worn for ten years beats five cheap ones that fall apart after a season.\n\nLook for certifications, care for your garments properly, and repair instead of replace when possible.\n\nThe shift is not about perfection — it is about progress. Every thoughtful purchase is a vote for a better industry.",
                'status' => 'published',
                'published_at' => now()->subDays(9),
                'meta' => [
                    '_featured_image_url' => null,
                    '_seo_title' => 'Sustainable Fashion Explained',
                    '_view_count' => 1520,
                    '_allow_comments' => '1',
                ],
            ],
            [
                'title' => 'How to Set Up a Smart Home on a Budget',
                'slug' => 'how-to-set-up-smart-home-on-budget',
                'excerpt' => 'You do not need to spend a fortune to automate your home. Start with these affordable, high-impact devices.',
                'content' => "A smart home does not require a huge budget. Start small and scale over time.\n\nBegin with smart plugs. They are inexpensive, easy to install, and let you control lamps and appliances from your phone.\n\nNext, add a smart speaker or hub. It ties everything together with voice control and routines.\n\nSmart bulbs are a great upgrade — dim them from the couch, set schedules, and save energy.\n\nA video doorbell adds security without a subscription, and motion sensors can automate lighting in hallways and bathrooms.\n\nFinally, use routines to combine devices. A single 'good morning' command can turn on the lights, start the coffee maker, and adjust the thermostat.\n\nYou can build a genuinely useful smart home for a few hundred dollars — no professional install required.",
                'status' => 'published',
                'published_at' => now()->subDays(14),
                'meta' => [
                    '_featured_image_url' => null,
                    '_seo_title' => 'Budget Smart Home Setup Guide',
                    '_view_count' => 976,
                    '_allow_comments' => '1',
                ],
            ],
        ];

        foreach ($posts as $data) {
            $meta = $data['meta'];
            unset($data['meta']);

            $post = Post::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, ['user_id' => $admin?->id]),
            );

            foreach ($meta as $key => $value) {
                if ($value !== null) {
                    $post->setMeta($key, $value);
                }
            }
        }

        $this->seedComments($admin);
    }

    private function seedComments(?User $admin): void
    {
        $posts = Post::where('status', 'published')->get();

        $commenters = [
            ['name' => 'Aisha Khan', 'text' => 'Really helpful article, thanks for putting this together!'],
            ['name' => 'Marco Rossi', 'text' => 'I wish I had read this before buying my last phone. Great tips.'],
            ['name' => 'Emily Chen', 'text' => 'Clear, concise, and actually practical. Bookmarking this.'],
            ['name' => 'David Okafor', 'text' => 'Solid advice. Could you write a follow-up on accessories?'],
            ['name' => 'Sofia Martinez', 'text' => 'This saved me hours of research. Much appreciated!'],
        ];

        foreach ($posts as $index => $post) {
            $comments = array_slice($commenters, 0, ($index % 4) + 1);
            foreach ($comments as $c) {
                PostComment::updateOrCreate(
                    [
                        'post_id' => $post->id,
                        'name' => $c['name'],
                        'comment' => $c['text'],
                    ],
                    [
                        'user_id' => $admin?->id,
                        'approved' => true,
                    ],
                );
            }
        }
    }
}
