<?php

namespace App\Console\Commands;

use App\Models\Post;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Throwable;

class ImportInstagramPosts extends Command
{
    protected $signature = 'instagram:import';

    protected $description = 'Import hasil scraping Instagram ke tabel posts';

    public function handle(): int
    {
        $files = [
            'ecoton.json',
            'pedulisungaisurabaya.json',
        ];

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($files as $file) {
            $path = storage_path('app/datasets/raw/' . $file);

            if (!file_exists($path)) {
                $this->error("File tidak ditemukan: {$path}");
                return self::FAILURE;
            }

            try {
                $rows = json_decode(
                    file_get_contents($path),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } catch (Throwable $e) {
                $this->error("Gagal membaca {$file}: " . $e->getMessage());
                return self::FAILURE;
            }

            if (!is_array($rows) || !array_is_list($rows)) {
                $this->error("Format JSON bukan array: {$file}");
                return self::FAILURE;
            }

            $this->info("Memproses {$file} (" . count($rows) . " record)");

            foreach ($rows as $item) {
                $id = $item['id'] ?? null;
                $caption = trim((string) ($item['caption'] ?? ''));
                $url = trim((string) ($item['url'] ?? ''));
                $timestamp = $item['timestamp'] ?? null;

                if (!$id || $caption === '' || $url === '' || !$timestamp) {
                    $skipped++;
                    continue;
                }

                try {
                    $uploadDate = Carbon::parse($timestamp)
                        ->timezone(config('app.timezone'));
                } catch (Throwable $e) {
                    $skipped++;
                    continue;
                }

                $post = Post::firstOrNew([
                    'source_type' => 'instagram',
                    'source_post_id' => (string) $id,
                ]);

                $isNew = !$post->exists;

                $post->fill([
                    'caption' => $caption,
                    'source_url' => $url,
                    'author_or_source_name' =>
                        $item['ownerUsername']
                        ?? $item['ownerFullName']
                        ?? 'Instagram',
                    'likes_count' => $item['likesCount'] ?? null,
                    'comments_count' => $item['commentsCount'] ?? null,
                    'upload_date' => $uploadDate,
                ]);

                // Nilai awal hanya diberikan untuk postingan baru.
                // Jangan menimpa klasifikasi atau lokasi yang sudah divalidasi.
                if ($isNew) {
                    $post->location_id = null;
                    $post->detected_river = null;
                    $post->is_river_related = null;
                }

                $post->save();

                if ($isNew) {
                    $created++;
                } else {
                    $updated++;
                }
            }

            $this->info("Selesai memproses {$file}");
        }

        $this->newLine();
        $this->info('IMPORT SELESAI');
        $this->info("Data baru       : {$created}");
        $this->info("Data diperbarui : {$updated}");
        $this->info("Data dilewati   : {$skipped}");

        return self::SUCCESS;
    }
}
