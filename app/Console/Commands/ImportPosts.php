<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;

class ImportPosts extends Command
{
    protected $signature = 'posts:import';
    protected $description = 'Import sample posts with meta data';

    public function handle(): int
    {
        $payloads = $this->sampleData();

        foreach ($payloads as $data) {
            $post = Post::create([
                'title' => $data['title'],
                'slug' => \Illuminate\Support\Str::slug($data['title']),
                'content' => $data['content'],
                'excerpt' => $data['excerpt'] ?? null,
                'status' => $data['status'] ?? 'published',
                'published_at' => $data['published_at'] ?? now(),
                'user_id' => $data['user_id'] ?? 1,
            ]);

            if (isset($data['meta']) && is_array($data['meta'])) {
                foreach ($data['meta'] as $key => $value) {
                    $post->setMeta($key, $value);
                }
            }

            $this->info("Imported: {$post->title}");
        }

        $this->info('Done.');
        return Command::SUCCESS;
    }

    private function sampleData(): array
    {
        return [
            [
                'title' => 'Getting Started with Laravel 11',
                'content' => 'Laravel 11 introduces a leaner application skeleton, streamlined configuration, and faster defaults...',
                'excerpt' => 'Explore the new features in Laravel 11.',
                'meta' => [
                    '_view_count' => 1240,
                    '_featured_image_url' => '/storage/images/placeholder-1.webp',
                    '_seo_title' => 'Laravel 11 Guide | Blog',
                    '_allow_comments' => '1',
                ],
            ],
            [
                'title' => 'Building REST APIs with Livewire v3',
                'content' => 'Livewire v3 brings full-page components, lazy loading, and a new JavaScript API...',
                'excerpt' => 'Learn how to build dynamic interfaces with Livewire.',
                'meta' => [
                    '_view_count' => 870,
                    '_featured_image_url' => '/storage/images/placeholder-2.webp',
                    '_seo_title' => 'Livewire v3 REST APIs',
                    '_allow_comments' => '1',
                ],
            ],
            [
                'title' => 'Tailwind CSS Best Practices in 2025',
                'content' => 'Tailwind CSS continues to evolve with new utilities, improved JIT compilation, and better DX...',
                'excerpt' => 'Modern Tailwind patterns for production projects.',
                'meta' => [
                    '_view_count' => 2100,
                    '_featured_image_url' => '/storage/images/placeholder-3.webp',
                    '_seo_title' => 'Tailwind CSS Best Practices',
                    '_allow_comments' => '0',
                ],
            ],
        ];
    }
}
