<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuraTrendController extends Controller
{
    /**
     * Halaman utama dashboard SuraTrend.
     */
    public function home()
    {
        // Mengambil 5 lokasi sungai dengan jumlah postingan terbanyak.
        $locations = DB::table('river_locations')
            ->leftJoin('posts', 'posts.location_id', '=', 'river_locations.id')
            ->select(
                'river_locations.*',
                DB::raw('COUNT(posts.id) as posts_count')
            )
            ->groupBy(
                'river_locations.id',
                'river_locations.river_name',
                'river_locations.latitude',
                'river_locations.longitude',
                'river_locations.district',
                'river_locations.city',
                'river_locations.main_image_path',
                'river_locations.created_at',
                'river_locations.updated_at'
            )
            ->orderByDesc('posts_count')
            ->limit(5)
            ->get();

        // Menghitung statistik postingan yang sudah teridentifikasi sebagai
        // postingan terkait sungai.
        $metrics = [
            'locations' => DB::table('river_locations')->count(),

            'posts' => DB::table('posts')
                ->where('is_river_related', true)
                ->count(),

            'priority' => DB::table('priority_scores')
                ->where('priority_level', 'Prioritas Tinggi')
                ->count(),

            'recent' => DB::table('posts')
                ->where('is_river_related', true)
                ->where('upload_date', '>=', now()->subDays(7))
                ->count(),

            // Statistik hasil analisis sentimen IndoBERT.
            'negative' => DB::table('sentiment_analyses')
                ->join(
                    'posts',
                    'sentiment_analyses.post_id',
                    '=',
                    'posts.id'
                )
                ->where('posts.is_river_related', true)
                ->where('sentiment_analyses.sentiment_label', 'negative')
                ->count(),

            'neutral' => DB::table('sentiment_analyses')
                ->join(
                    'posts',
                    'sentiment_analyses.post_id',
                    '=',
                    'posts.id'
                )
                ->where('posts.is_river_related', true)
                ->where('sentiment_analyses.sentiment_label', 'neutral')
                ->count(),

            'positive' => DB::table('sentiment_analyses')
                ->join(
                    'posts',
                    'sentiment_analyses.post_id',
                    '=',
                    'posts.id'
                )
                ->where('posts.is_river_related', true)
                ->where('sentiment_analyses.sentiment_label', 'positive')
                ->count(),
        ];

        // Mengambil 5 postingan terbaru beserta hasil analisisnya.
        $latest = DB::table('posts')
            ->leftJoin(
                'river_locations',
                'posts.location_id',
                '=',
                'river_locations.id'
            )
            ->leftJoin(
                'priority_scores',
                'priority_scores.post_id',
                '=',
                'posts.id'
            )
            ->leftJoin(
                'sentiment_analyses',
                'sentiment_analyses.post_id',
                '=',
                'posts.id'
            )
            ->where('posts.is_river_related', true)
            ->select(
                'posts.*',
                'river_locations.river_name',
                'river_locations.district',
                'priority_scores.priority_level',
                'priority_scores.priority_value',
                'sentiment_analyses.sentiment_label',
                'sentiment_analyses.sentiment_score'
            )
            ->orderByDesc('posts.upload_date')
            ->limit(5)
            ->get();

        // Grafik jumlah postingan terkait sungai berdasarkan tahun.
        // Menggunakan strftime karena database yang digunakan adalah SQLite.
        $chart = DB::table('posts')
            ->where('is_river_related', true)
            ->selectRaw("
                strftime('%Y', upload_date) as year,
                COUNT(*) as total
            ")
            ->groupBy('year')
            ->orderBy('year')
            ->get();

        // Data grafik distribusi sentimen IndoBERT.
        $sentimentChart = DB::table('sentiment_analyses')
            ->join(
                'posts',
                'sentiment_analyses.post_id',
                '=',
                'posts.id'
            )
            ->where('posts.is_river_related', true)
            ->select(
                'sentiment_analyses.sentiment_label',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('sentiment_analyses.sentiment_label')
            ->get();

        return view('home', compact(
            'locations',
            'metrics',
            'latest',
            'chart',
            'sentimentChart'
        ));
    }

    public function map(Request $request)
    {
        $query = DB::table('river_locations')
            ->leftJoin(
                'priority_scores',
                'priority_scores.post_id',
                '=',
                DB::raw('(
                    SELECT p.id
                    FROM posts p
                    WHERE p.location_id = river_locations.id
                    ORDER BY p.upload_date DESC, p.id DESC
                    LIMIT 1
                )')
            )
            ->select('river_locations.*', 'priority_scores.priority_level');

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($builder) use ($search) {
                $builder->where('river_locations.river_name', 'like', "%{$search}%")
                    ->orWhere('river_locations.district', 'like', "%{$search}%")
                    ->orWhere('river_locations.city', 'like', "%{$search}%");
            });
        }

        if ($request->filled('district')) {
            $query->where('river_locations.district', $request->input('district'));
        }

        $locations = $query
            ->orderBy('river_locations.river_name')
            ->get();

        $districts = DB::table('river_locations')
            ->whereNotNull('district')
            ->where('district', '!=', '')
            ->distinct()
            ->orderBy('district')
            ->pluck('district');

        return view('map', compact('locations', 'districts'));
    }

    public function detail($id)
    {
        $location = DB::table('river_locations')
            ->where('id', $id)
            ->first();

        abort_if(!$location, 404);

        $posts = DB::table('posts')
            ->leftJoin(
                'sentiment_analyses',
                'sentiment_analyses.post_id',
                '=',
                'posts.id'
            )
            ->leftJoin(
                'image_caption_analyses',
                'image_caption_analyses.post_id',
                '=',
                'posts.id'
            )
            ->leftJoin(
                'priority_scores',
                'priority_scores.post_id',
                '=',
                'posts.id'
            )
            ->where('posts.location_id', $id)
            ->select(
                'posts.*',
                'sentiment_analyses.sentiment_label',
                'image_caption_analyses.relevance_score',
                'priority_scores.priority_level',
                'priority_scores.priority_value'
            )
            ->orderByDesc('posts.upload_date')
            ->limit(30)
            ->get();

        $gallery = DB::table('river_galleries')
            ->where('location_id', $id)
            ->orderBy('display_order')
            ->get();

        return view('detail', compact('location', 'posts', 'gallery'));
    }

    public function trends(Request $request)
    {
        $locations = DB::table('river_locations')
            ->orderBy('river_name')
            ->get();

        $selected = $request->input('location_id');

        // Mengelompokkan data sentimen berdasarkan bulan.
        $query = DB::table('posts')
            ->leftJoin(
                'sentiment_analyses',
                'sentiment_analyses.post_id',
                '=',
                'posts.id'
            )
            ->selectRaw("
                strftime('%Y-%m', posts.upload_date) as month,
                COUNT(DISTINCT posts.id) as total,
                SUM(
                    CASE
                        WHEN sentiment_analyses.sentiment_label = 'positive'
                        THEN 1 ELSE 0
                    END
                ) as positive,
                SUM(
                    CASE
                        WHEN sentiment_analyses.sentiment_label = 'negative'
                        THEN 1 ELSE 0
                    END
                ) as negative,
                SUM(
                    CASE
                        WHEN sentiment_analyses.sentiment_label = 'neutral'
                        THEN 1 ELSE 0
                    END
                ) as neutral
            ")
            ->where('posts.is_river_related', true)
            ->where(
                'posts.upload_date',
                '>=',
                now()->subMonths(11)->startOfMonth()
            );

        if ($selected) {
            $query->where('posts.location_id', $selected);
        }

        $trendRows = $query
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view(
            'trends',
            compact('locations', 'selected', 'trendRows')
        );
    }

    public function documentation(Request $request)
    {
        $locations = DB::table('river_locations')
            ->orderBy('river_name')
            ->get();

        $query = DB::table('river_galleries')
            ->join(
                'river_locations',
                'river_galleries.location_id',
                '=',
                'river_locations.id'
            )
            ->select(
                'river_galleries.*',
                'river_locations.river_name',
                'river_locations.district',
                'river_locations.city'
            );

        if ($request->filled('location_id')) {
            $query->where(
                'river_galleries.location_id',
                $request->input('location_id')
            );
        }

        $gallery = $query
            ->orderByDesc('river_galleries.created_at')
            ->paginate(9)
            ->withQueryString();

        return view(
            'documentation',
            compact('locations', 'gallery')
        );
    }
}
