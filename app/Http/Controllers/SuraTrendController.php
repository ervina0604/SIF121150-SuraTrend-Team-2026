<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuraTrendController extends Controller
{
    /** Periode hasil SAW yang ditampilkan di web (hasil tersimpan di river_priority_scores). */
    private const PERIODE_SAW = 'Semua';

    /**
     * Teks kategori prioritas SAW untuk orang awam.
     * $pendek = true  -> "Sedang"; false -> "Prioritas sedang".
     */
    public static function labelPrioritas(?string $kategori, bool $pendek = false): ?string
    {
        return match ($kategori) {
            'Tinggi', 'Sedang', 'Rendah' => $pendek ? $kategori : 'Prioritas ' . strtolower($kategori),
            'Data tidak lengkap'         => 'Data belum cukup',
            default                      => null,
        };
    }

    /**
     * Halaman utama dashboard SuraTrend.
     */
    public function home()
    {
        // 5 lokasi sungai dengan jumlah postingan terbanyak.
        $locations = DB::table('river_locations')
            ->leftJoin('posts', 'posts.location_id', '=', 'river_locations.id')
            ->leftJoin('river_priority_scores as rps', function ($join) {
                $join->on('rps.river_location_id', '=', 'river_locations.id')
                     ->where('rps.period', '=', self::PERIODE_SAW);
            })
            ->select(
                'river_locations.*',
                'rps.priority_category',
                DB::raw('COUNT(posts.id) as posts_count')
            )
            ->groupBy('river_locations.id', 'rps.priority_category')
            ->orderByDesc('posts_count')
            ->limit(5)
            ->get();

        // Hasil SAW per sungai (periode Semua), sudah tersimpan: tidak dihitung ulang di sini.
        // negative_share = nilai awal kriteria C1 (proporsi dokumentasi bernada keluhan).
        $saw = DB::table('river_priority_scores as s')
            ->join('river_locations as r', 'r.id', '=', 's.river_location_id')
            ->leftJoin('river_priority_details as d', function ($join) {
                $join->on('d.river_location_id', '=', 's.river_location_id')
                     ->on('d.period', '=', 's.period')
                     ->where('d.criteria_code', '=', 'C1');
            })
            ->where('s.period', self::PERIODE_SAW)
            ->orderByRaw('s.rank IS NULL')
            ->orderBy('s.rank')
            ->select(
                'r.id as river_id', 'r.river_name', 's.rank', 's.preference_value',
                's.priority_category', 's.document_count', 'd.raw_value as negative_share'
            )
            ->get();

        $topPriority = $saw->whereNotNull('rank')->take(3)->values();

        // Statistik postingan yang teridentifikasi sebagai terkait sungai.
        $latestDate = DB::table('posts')
            ->where('is_river_related', true)
            ->max('upload_date');

        $metrics = [
            'locations'   => DB::table('river_locations')->count(),
            'posts'       => DB::table('posts')->where('is_river_related', true)->count(),
            'priority'    => $saw->whereIn('priority_category', ['Tinggi', 'Sedang'])->count(),
            'ranked'      => $saw->whereNotNull('rank')->count(),
            'latest_date' => $latestDate ? Carbon::parse($latestDate) : null,
        ];

        // Nada dokumentasi (hasil IndoBERT) untuk postingan terkait sungai.
        $nadaRows = DB::table('sentiment_analyses')
            ->join('posts', 'sentiment_analyses.post_id', '=', 'posts.id')
            ->where('posts.is_river_related', true)
            ->select('sentiment_analyses.sentiment_label', DB::raw('COUNT(*) as total'))
            ->groupBy('sentiment_analyses.sentiment_label')
            ->pluck('total', 'sentiment_label');

        $nada = [];
        foreach (['negative', 'neutral', 'positive'] as $label) {
            $nada[$label] = (int) ($nadaRows[$label] ?? 0);
        }
        $nadaTotal = array_sum($nada);

        // 5 postingan terbaru beserta nada, foto pertama, dan prioritas sungainya.
        $latest = DB::table('posts')
            ->leftJoin('river_locations', 'posts.location_id', '=', 'river_locations.id')
            ->leftJoin('river_priority_scores as rps', function ($join) {
                $join->on('rps.river_location_id', '=', 'posts.location_id')
                     ->where('rps.period', '=', self::PERIODE_SAW);
            })
            ->leftJoin('sentiment_analyses', 'sentiment_analyses.post_id', '=', 'posts.id')
            ->where('posts.is_river_related', true)
            ->whereNotNull('posts.upload_date')
            ->select(
                'posts.*',
                'river_locations.river_name',
                'river_locations.district',
                'rps.priority_category',
                'sentiment_analyses.sentiment_label',
                DB::raw('(SELECT local_image_path FROM post_images
                          WHERE post_images.post_id = posts.id
                          ORDER BY image_order LIMIT 1) as image_path')
            )
            ->orderByDesc('posts.upload_date')
            ->limit(5)
            ->get();

        // Grafik jumlah dokumentasi terkait sungai per tahun (SQLite: strftime).
        $chart = DB::table('posts')
            ->where('is_river_related', true)
            ->whereNotNull('upload_date')
            ->selectRaw("strftime('%Y', upload_date) as year, COUNT(*) as total")
            ->groupBy('year')
            ->orderBy('year')
            ->get();

        // Titik peta: semua sungai beserta kategori prioritasnya.
        $mapPoints = DB::table('river_locations')
            ->leftJoin('river_priority_scores as rps', function ($join) {
                $join->on('rps.river_location_id', '=', 'river_locations.id')
                     ->where('rps.period', '=', self::PERIODE_SAW);
            })
            ->select('river_locations.id', 'river_locations.river_name',
                     'river_locations.latitude', 'river_locations.longitude', 'rps.priority_category')
            ->get();

        return view('home', compact(
            'locations', 'metrics', 'latest', 'chart',
            'nada', 'nadaTotal', 'topPriority', 'mapPoints'
        ));
    }

    public function map(Request $request)
    {
        // Prioritas per sungai dari hasil SAW yang tersimpan.
        $query = DB::table('river_locations')
            ->leftJoin('river_priority_scores as rps', function ($join) {
                $join->on('rps.river_location_id', '=', 'river_locations.id')
                     ->where('rps.period', '=', self::PERIODE_SAW);
            })
            ->select('river_locations.*', 'rps.priority_category as priority_level');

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
            ->get()
            ->map(function ($row) {
                $row->priority_level = self::labelPrioritas($row->priority_level, true);
                return $row;
            });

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

        // Skor CLIP per gambar dirata-ratakan per postingan agar satu postingan
        // dengan banyak gambar tidak tampil berulang.
        $clip = DB::table('image_caption_analyses')
            ->select('post_id', DB::raw('AVG(relevance_score) as relevance_score'))
            ->groupBy('post_id');

        $posts = DB::table('posts')
            ->leftJoin('sentiment_analyses', 'sentiment_analyses.post_id', '=', 'posts.id')
            ->leftJoinSub($clip, 'clip', 'clip.post_id', '=', 'posts.id')
            ->leftJoin('river_priority_scores as rps', function ($join) {
                $join->on('rps.river_location_id', '=', 'posts.location_id')
                     ->where('rps.period', '=', self::PERIODE_SAW);
            })
            ->where('posts.location_id', $id)
            ->select(
                'posts.*',
                'sentiment_analyses.sentiment_label',
                'clip.relevance_score',
                'rps.priority_category as priority_level',
                'rps.preference_value as priority_value'
            )
            ->orderByDesc('posts.upload_date')
            ->limit(30)
            ->get()
            ->map(function ($row) {
                $row->priority_level = self::labelPrioritas($row->priority_level, true);
                return $row;
            });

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

        // 12 bulan terakhir dihitung dari tanggal dokumentasi terbaru di data,
        // bukan dari hari ini, supaya grafik tidak kosong bila data belum diperbarui.
        $akhir = DB::table('posts')->where('is_river_related', true)->max('upload_date');
        $mulai = ($akhir ? Carbon::parse($akhir) : now())->copy()->subMonths(11)->startOfMonth();

        // Mengelompokkan data sentimen berdasarkan bulan.
        $query = DB::table('posts')
            ->leftJoin('sentiment_analyses', 'sentiment_analyses.post_id', '=', 'posts.id')
            ->selectRaw("
                strftime('%Y-%m', posts.upload_date) as month,
                COUNT(DISTINCT posts.id) as total,
                SUM(CASE WHEN sentiment_analyses.sentiment_label = 'positive' THEN 1 ELSE 0 END) as positive,
                SUM(CASE WHEN sentiment_analyses.sentiment_label = 'negative' THEN 1 ELSE 0 END) as negative,
                SUM(CASE WHEN sentiment_analyses.sentiment_label = 'neutral' THEN 1 ELSE 0 END) as neutral
            ")
            ->where('posts.is_river_related', true)
            ->where('posts.upload_date', '>=', $mulai);

        if ($selected) {
            $query->where('posts.location_id', $selected);
        }

        $trendRows = $query
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return view('trends', compact('locations', 'selected', 'trendRows'));
    }

    public function documentation(Request $request)
    {
        $locations = DB::table('river_locations')
            ->orderBy('river_name')
            ->get();

        $query = DB::table('river_galleries')
            ->join('river_locations', 'river_galleries.location_id', '=', 'river_locations.id')
            ->select(
                'river_galleries.*',
                'river_locations.river_name',
                'river_locations.district',
                'river_locations.city'
            );

        if ($request->filled('location_id')) {
            $query->where('river_galleries.location_id', $request->input('location_id'));
        }

        $gallery = $query
            ->orderByDesc('river_galleries.created_at')
            ->paginate(9)
            ->withQueryString();

        return view('documentation', compact('locations', 'gallery'));
    }
}