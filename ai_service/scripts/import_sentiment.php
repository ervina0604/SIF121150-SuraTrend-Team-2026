<?php

require __DIR__ . '/../../vendor/autoload.php';

$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$csvPath = __DIR__ . '/../../storage/app/ai_results/indobert_sentiment_predictions.csv';

if (!file_exists($csvPath)) {
    throw new RuntimeException('File hasil IndoBERT tidak ditemukan.');
}

$file = fopen($csvPath, 'r');
$headers = fgetcsv($file);

if (!$headers) {
    throw new RuntimeException('CSV kosong.');
}

$headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]);
$headers = array_map('trim', $headers);

$imported = 0;

DB::transaction(function () use ($file, $headers, &$imported) {
    while (($values = fgetcsv($file)) !== false) {
        if (count($values) !== count($headers)) {
            throw new RuntimeException('Format baris CSV tidak sesuai.');
        }

        $row = array_combine($headers, $values);

        $postId = (int) $row['post_id'];
        $label = $row['sentiment_label'];

        if (!in_array($label, ['negative', 'neutral', 'positive'], true)) {
            throw new RuntimeException("Label tidak valid untuk post_id {$postId}");
        }

        $score = max(
            (float) $row['negative_probability'],
            (float) $row['neutral_probability'],
            (float) $row['positive_probability']
        );

        $exists = DB::table('posts')->where('id', $postId)->exists();

        if (!$exists) {
            throw new RuntimeException("Post ID {$postId} tidak ditemukan.");
        }

        DB::table('sentiment_analyses')->updateOrInsert(
            ['post_id' => $postId],
            [
                'sentiment_label' => $label,
                'sentiment_score' => $score,
                'model_name' => $row['model_name'],
                'model_version' => $row['model_version'],
                'analyzed_at' => date('Y-m-d H:i:s', strtotime($row['analyzed_at'])),
            ]
        );

        $imported++;
    }
});

fclose($file);

echo "Berhasil mengimpor {$imported} hasil IndoBERT.\n";
