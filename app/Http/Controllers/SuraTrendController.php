<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SuraTrendController extends Controller
{
    /** Periode hasil SAW yang ditampilkan secara bawaan (hasil tersimpan di river_priority_scores). */
    private const PERIODE_SAW = 'Semua';

    /** Kategori prioritas SAW yang valid untuk filter. */
    public const PRIORITAS = ['Tinggi', 'Sedang', 'Rendah', 'Data tidak lengkap'];

    /** Kategori permasalahan (aturan kata kunci pada caption, tabel post_issues). */
    public const ISU = ['Sampah', 'Limbah', 'Sedimentasi', 'Penyumbatan', 'Kurang pemeliharaan'];

    /** Nada dokumentasi (hasil IndoBERT) dalam bahasa sehari-hari. */
    public const NADA = [
        'negative' => 'Bernada keluhan',
        'neutral'  => 'Bersifat informasi',
        'positive' => 'Bernada positif',
    ];

    /* ------------------------------------------------------------------ */
    /*  Helper                                                             */
    /* ------------------------------------------------------------------ */

    /** Teks kategori prioritas. $pendek=true -> "Sedang"; false -> "Prioritas sedang". */
    public static function labelPrioritas(?string $kategori, bool $pendek = false): ?string
    {
        return match ($kategori) {
            'Tinggi', 'Sedang', 'Rendah' => $pendek ? $kategori : 'Prioritas ' . strtolower($kategori),
            'Data tidak lengkap'         => 'Data belum cukup',
            default                      => null,
        };
    }

    /** Join ke hasil SAW per sungai. */
    private function rpsJoin(string $kolomSungai): \Closure
    {
        return function ($join) use ($kolomSungai) {
            $join->on('rps.river_location_id', '=', $kolomSungai)
                 ->where('rps.period', '=', self::PERIODE_SAW);
        };
    }

    /**
     * Validasi parameter pencarian/filter di sisi server (NFR-07).
     * Bila tidak valid, filter diabaikan dan pengguna diberi pesan.
     *
     * @return array{0: array, 1: ?string}
     */
    private function filterValid(Request $request, array $rules): array
    {
        $validator = Validator::make($request->query(), $rules);

        if ($validator->fails()) {
            return [[], 'Pilihan pencarian atau filter tidak valid, sehingga semua data ditampilkan.'];
        }

        return [$validator->validated(), null];
    }

    /** Tahun yang memiliki dokumentasi terkait sungai (dikelompokkan di PHP agar portabel MySQL/SQLite). */
    private function tahunTersedia()
    {
        return DB::table('posts')
            ->where('is_river_related', true)
            ->whereNotNull('upload_date')
            ->pluck('upload_date')
            ->map(fn ($t) => substr((string) $t, 0, 4))
            ->unique()->sortDesc()->values();
    }

    /* ------------------------------------------------------------------ */
    /*  UC-01 Dashboard / Beranda                                          */
    /* ------------------------------------------------------------------ */

    public function home()
    {
        // 5 lokasi sungai dengan jumlah dokumentasi terbanyak.
        $locations = DB::table('river_locations')
            ->leftJoin('posts', 'posts.location_id', '=', 'river_locations.id')
            ->leftJoin('river_priority_scores as rps', $this->rpsJoin('river_locations.id'))
            ->select('river_locations.*', 'rps.priority_category', DB::raw('COUNT(posts.id) as posts_count'))
            ->groupBy('river_locations.id', 'rps.priority_category')
            ->orderByDesc('posts_count')
            ->limit(5)
            ->get();

        // Hasil SAW tersimpan (tidak dihitung ulang). negative_share = nilai awal kriteria C1.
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
            ->select('r.id as river_id', 'r.river_name', 's.rank', 's.preference_value',
                     's.priority_category', 's.document_count', 'd.raw_value as negative_share')
            ->get();

        $topPriority = $saw->whereNotNull('rank')->take(3)->values();

        $latestDate = DB::table('posts')->where('is_river_related', true)->max('upload_date');

        $metrics = [
            'locations'   => DB::table('river_locations')->count(),
            'posts'       => DB::table('posts')->where('is_river_related', true)->count(),
            'priority'    => $saw->whereIn('priority_category', ['Tinggi', 'Sedang'])->count(),
            'ranked'      => $saw->whereNotNull('rank')->count(),
            'latest_date' => $latestDate ? Carbon::parse($latestDate) : null,
        ];

        // Nada dokumentasi (IndoBERT) untuk dokumentasi terkait sungai.
        $nadaRows = DB::table('sentiment_analyses')
            ->join('posts', 'sentiment_analyses.post_id', '=', 'posts.id')
            ->where('posts.is_river_related', true)
            ->select('sentiment_analyses.sentiment_label', DB::raw('COUNT(*) as total'))
            ->groupBy('sentiment_analyses.sentiment_label')
            ->pluck('total', 'sentiment_label');

        $nada = [];
        foreach (array_keys(self::NADA) as $label) {
            $nada[$label] = (int) ($nadaRows[$label] ?? 0);
        }
        $nadaTotal = array_sum($nada);

        // 5 dokumentasi terbaru + foto pertama + prioritas sungainya.
        $latest = DB::table('posts')
            ->leftJoin('river_locations', 'posts.location_id', '=', 'river_locations.id')
            ->leftJoin('river_priority_scores as rps', $this->rpsJoin('posts.location_id'))
            ->leftJoin('sentiment_analyses', 'sentiment_analyses.post_id', '=', 'posts.id')
            ->where('posts.is_river_related', true)
            ->whereNotNull('posts.upload_date')
            ->select('posts.*', 'river_locations.river_name', 'river_locations.district',
                'rps.priority_category', 'sentiment_analyses.sentiment_label',
                DB::raw('(SELECT local_image_path FROM post_images
                          WHERE post_images.post_id = posts.id ORDER BY image_order LIMIT 1) as image_path'))
            ->orderByDesc('posts.upload_date')
            ->limit(5)
            ->get();

        // Grafik per tahun (dikelompokkan di PHP agar portabel MySQL/SQLite).
        $chart = DB::table('posts')
            ->where('is_river_related', true)
            ->whereNotNull('upload_date')
            ->pluck('upload_date')
            ->map(fn ($t) => substr((string) $t, 0, 4))
            ->countBy()->sortKeys()
            ->map(fn ($total, $year) => (object) ['year' => (string) $year, 'total' => $total])
            ->values();

        $mapPoints = DB::table('river_locations')
            ->leftJoin('river_priority_scores as rps', $this->rpsJoin('river_locations.id'))
            ->select('river_locations.id', 'river_locations.river_name',
                     'river_locations.latitude', 'river_locations.longitude', 'rps.priority_category')
            ->get();

        return view('home', compact(
            'locations', 'metrics', 'latest', 'chart', 'nada', 'nadaTotal', 'topPriority', 'mapPoints'
        ));
    }

    /* ------------------------------------------------------------------ */
    /*  UC-02, 05, 06, 07 Peta interaktif, pencarian, filter               */
    /* ------------------------------------------------------------------ */

    public function map(Request $request)
    {
        [$f, $notice] = $this->filterValid($request, [
            'search'   => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'year'     => 'nullable|integer|between:2000,2100',
            'priority' => ['nullable', Rule::in(self::PRIORITAS)],
            'issue'    => ['nullable', Rule::in(self::ISU)],
        ]);

        $search   = trim((string) ($f['search'] ?? ''));
        $district = $f['district'] ?? null;
        $year     = $f['year'] ?? null;
        $priority = $f['priority'] ?? null;
        $issue    = $f['issue'] ?? null;

        $aktif = $search !== '' || $district || $year || $priority || $issue;

        // UC-06 E-1: form dikirim tanpa kata kunci maupun filter.
        if (!$notice && !$aktif && $request->query->count() > 0) {
            $notice = 'Masukkan nama sungai atau lokasi, atau pilih filter terlebih dahulu.';
        }

        $query = DB::table('river_locations')
            ->leftJoin('river_priority_scores as rps', $this->rpsJoin('river_locations.id'))
            ->select('river_locations.*', 'rps.priority_category', 'rps.rank',
                DB::raw('(SELECT COUNT(*) FROM posts WHERE posts.location_id = river_locations.id) as posts_count'));

        if ($search !== '') {
            $query->where(function ($b) use ($search) {
                $b->where('river_locations.river_name', 'like', "%{$search}%")
                  ->orWhere('river_locations.district', 'like', "%{$search}%")
                  ->orWhere('river_locations.city', 'like', "%{$search}%")
                  ->orWhere('river_locations.location_name', 'like', "%{$search}%")
                  ->orWhere('river_locations.description', 'like', "%{$search}%");
            });
        }

        if ($district) {
            $query->where('river_locations.district', $district);
        }

        if ($priority) {
            $query->where('rps.priority_category', $priority);
        }

        if ($year) {
            $query->whereExists(function ($q) use ($year) {
                $q->select(DB::raw(1))->from('posts')
                  ->whereColumn('posts.location_id', 'river_locations.id')
                  ->whereRaw('substr(posts.upload_date, 1, 4) = ?', [sprintf('%04d', $year)]);
            });
        }

        if ($issue) {
            $query->whereExists(function ($q) use ($issue) {
                $q->select(DB::raw(1))->from('post_issues')
                  ->join('posts', 'posts.id', '=', 'post_issues.post_id')
                  ->whereColumn('posts.location_id', 'river_locations.id')
                  ->where('post_issues.category', $issue);
            });
        }

        $locations = $query->orderBy('river_locations.river_name')->get();

        $districts = DB::table('river_locations')
            ->whereNotNull('district')->where('district', '!=', '')
            ->distinct()->orderBy('district')->pluck('district');

        $years  = $this->tahunTersedia();
        $issues = self::ISU;

        $filters = compact('search', 'district', 'year', 'priority', 'issue');

        return view('map', compact('locations', 'districts', 'years', 'issues', 'filters', 'aktif', 'notice'));
    }

    /* ------------------------------------------------------------------ */
    /*  UC-03, 08, 09, 10, 11, 12 Detail sungai                            */
    /* ------------------------------------------------------------------ */

    public function detail($id)
    {
        $id = (int) $id;
        abort_if($id <= 0, 404);

        $location = DB::table('river_locations')->where('id', $id)->first();
        abort_if(!$location, 404);

        // UC-12: hasil SAW tersimpan + rincian kriteria.
        $saw = DB::table('river_priority_scores')
            ->where('river_location_id', $id)->where('period', self::PERIODE_SAW)->first();
        $sawDetail = DB::table('river_priority_details')
            ->where('river_location_id', $id)->where('period', self::PERIODE_SAW)
            ->orderBy('criteria_code')->get();

        // Skor CLIP dirata-ratakan per dokumentasi agar tidak tampil berulang.
        $clipAvg = DB::table('image_caption_analyses')
            ->select('post_id', DB::raw('AVG(relevance_score) as clip_score'))
            ->groupBy('post_id');

        $posts = DB::table('posts')
            ->leftJoin('sentiment_analyses', 'sentiment_analyses.post_id', '=', 'posts.id')
            ->leftJoinSub($clipAvg, 'clip', 'clip.post_id', '=', 'posts.id')
            ->where('posts.location_id', $id)
            ->select('posts.*', 'sentiment_analyses.sentiment_label', 'sentiment_analyses.sentiment_score',
                'clip.clip_score',
                DB::raw('(SELECT prediction_label FROM image_caption_analyses a
                          WHERE a.post_id = posts.id ORDER BY a.id LIMIT 1) as clip_label'))
            ->orderByRaw('posts.upload_date IS NULL')
            ->orderByDesc('posts.upload_date')
            ->limit(30)
            ->get();

        $images = DB::table('post_images')
            ->whereIn('post_id', $posts->pluck('id'))
            ->orderBy('image_order')->get()->groupBy('post_id');

        // UC-09: dokumentasi visual = foto pertama tiap dokumentasi (maksimal 12).
        $gallery = $posts->filter(fn ($p) => $images->has($p->id))
            ->take(12)
            ->map(fn ($p) => (object) [
                'path'    => $images[$p->id]->first()->local_image_path,
                'caption' => $p->caption,
                'date'    => $p->upload_date,
                'source'  => $p->author_or_source_name,
                'url'     => $p->source_url,
            ])->values();

        // UC-10: sebaran nada. UC-11: sebaran kesesuaian. Kategori permasalahan.
        $nadaRows = DB::table('sentiment_analyses')
            ->join('posts', 'posts.id', '=', 'sentiment_analyses.post_id')
            ->where('posts.location_id', $id)
            ->select('sentiment_analyses.sentiment_label', DB::raw('COUNT(*) as total'))
            ->groupBy('sentiment_analyses.sentiment_label')
            ->pluck('total', 'sentiment_label');
        $nada = [];
        foreach (array_keys(self::NADA) as $l) {
            $nada[$l] = (int) ($nadaRows[$l] ?? 0);
        }

        $clipDist = DB::table('image_caption_analyses as a')
            ->join('posts', 'posts.id', '=', 'a.post_id')
            ->where('posts.location_id', $id)->whereNotNull('a.prediction_label')
            ->select('a.prediction_label', DB::raw('COUNT(*) as total'))
            ->groupBy('a.prediction_label')->pluck('total', 'prediction_label');

        $isu = DB::table('post_issues')
            ->join('posts', 'posts.id', '=', 'post_issues.post_id')
            ->where('posts.location_id', $id)
            ->select('post_issues.category', DB::raw('COUNT(DISTINCT post_issues.post_id) as total'))
            ->groupBy('post_issues.category')->orderByDesc('total')->pluck('total', 'category');

        $totalDok = DB::table('posts')->where('location_id', $id)->count();

        return view('detail', compact(
            'location', 'saw', 'sawDetail', 'posts', 'images', 'gallery',
            'nada', 'clipDist', 'isu', 'totalDok'
        ));
    }

    /* ------------------------------------------------------------------ */
    /*  UC-04 / FR-11 Perkembangan informasi                               */
    /* ------------------------------------------------------------------ */

    public function trends(Request $request)
    {
        [$f, $notice] = $this->filterValid($request, [
            'location_id' => 'nullable|integer|min:1',
            'year'        => 'nullable|integer|between:2000,2100',
            'month'       => 'nullable|integer|between:1,12',
        ]);

        $selected = $f['location_id'] ?? null;
        $year     = $f['year'] ?? null;
        $month    = $year ? ($f['month'] ?? null) : null;   // bulan hanya berlaku bila tahun dipilih

        $locations = DB::table('river_locations')->orderBy('river_name')->get();

        $base = DB::table('posts')
            ->leftJoin('sentiment_analyses', 'sentiment_analyses.post_id', '=', 'posts.id')
            ->where('posts.is_river_related', true);

        if ($selected) {
            $base->where('posts.location_id', $selected);
        }

        // Dokumentasi tanpa tanggal tidak dimasukkan ke pengelompokan periode (UC-04 E-1).
        $tanpaTanggal = (clone $base)->whereNull('posts.upload_date')->count();

        $q = (clone $base)->whereNotNull('posts.upload_date');
        if ($year) {
            $q->whereRaw('substr(posts.upload_date, 1, 4) = ?', [sprintf('%04d', $year)]);
        }
        if ($month) {
            $q->whereRaw('substr(posts.upload_date, 6, 2) = ?', [sprintf('%02d', $month)]);
        }

        // Kelompok: tahun (tanpa filter), bulan (tahun dipilih), hari (bulan dipilih).
        $len = $month ? 10 : ($year ? 7 : 4);
        $granularity = $month ? 'hari' : ($year ? 'bulan' : 'tahun');

        $rows = $q->get(['posts.upload_date', 'sentiment_analyses.sentiment_label'])
            ->groupBy(fn ($r) => substr((string) $r->upload_date, 0, $len))
            ->sortKeys()
            ->map(function ($grup, $key) use ($len) {
                $label = match ($len) {
                    7       => Carbon::createFromFormat('Y-m-d', $key . '-01')->locale('id')->translatedFormat('F Y'),
                    10      => Carbon::parse($key)->locale('id')->translatedFormat('d F Y'),
                    default => (string) $key,
                };

                return (object) [
                    'key'      => (string) $key,
                    'label'    => $label,
                    'total'    => $grup->count(),
                    'positive' => $grup->where('sentiment_label', 'positive')->count(),
                    'negative' => $grup->where('sentiment_label', 'negative')->count(),
                    'neutral'  => $grup->where('sentiment_label', 'neutral')->count(),
                ];
            })->values();

        $years = $this->tahunTersedia();

        return view('trends', compact(
            'locations', 'selected', 'year', 'month', 'rows', 'granularity', 'tanpaTanggal', 'years', 'notice'
        ));
    }

    /* ------------------------------------------------------------------ */
    /*  FR-05 Dokumentasi visual                                           */
    /* ------------------------------------------------------------------ */

    public function documentation(Request $request)
    {
        [$f, $notice] = $this->filterValid($request, [
            'location_id' => 'nullable|integer|min:1',
            'year'        => 'nullable|integer|between:2000,2100',
            'page'        => 'nullable|integer|min:1',
        ]);

        $locationId = $f['location_id'] ?? null;
        $year       = $f['year'] ?? null;

        $locations = DB::table('river_locations')->orderBy('river_name')->get();

        $query = DB::table('post_images as pi')
            ->join('posts as p', 'p.id', '=', 'pi.post_id')
            ->leftJoin('river_locations as r', 'r.id', '=', 'p.location_id')
            ->leftJoin('sentiment_analyses as sa', 'sa.post_id', '=', 'p.id')
            ->leftJoin('image_caption_analyses as ica', 'ica.image_id', '=', 'pi.id')
            ->where('p.is_river_related', true);

        if ($locationId) {
            $query->where('p.location_id', $locationId);
        }
        if ($year) {
            $query->whereRaw('substr(p.upload_date, 1, 4) = ?', [sprintf('%04d', $year)]);
        }

        $gallery = $query
            ->select('pi.id', 'pi.local_image_path', 'p.caption', 'p.upload_date', 'p.source_type',
                'p.author_or_source_name', 'p.source_url', 'r.id as river_id', 'r.river_name',
                'r.district', 'r.city', 'sa.sentiment_label', 'ica.prediction_label as clip_label')
            ->orderByRaw('p.upload_date IS NULL')
            ->orderByDesc('p.upload_date')
            ->orderBy('pi.id')
            ->paginate(12)
            ->withQueryString();

        $years = $this->tahunTersedia();

        return view('documentation', compact('locations', 'gallery', 'years', 'notice'));
    }

    /* ------------------------------------------------------------------ */
    /*  FR-12 Daftar sungai                                                */
    /* ------------------------------------------------------------------ */

    public function rivers()
    {
        $rivers = DB::table('river_locations as r')
            ->leftJoin('river_priority_scores as rps', $this->rpsJoin('r.id'))
            ->select('r.id', 'r.river_name', 'r.district', 'r.city', 'r.latitude', 'r.longitude',
                'rps.priority_category', 'rps.rank', 'rps.preference_value',
                DB::raw('(SELECT COUNT(*) FROM posts WHERE posts.location_id = r.id) as posts_count'),
                DB::raw('(SELECT MAX(upload_date) FROM posts WHERE posts.location_id = r.id) as last_date'))
            ->orderByRaw('rps.rank IS NULL')
            ->orderBy('rps.rank')
            ->orderBy('r.river_name')
            ->get();

        return view('rivers', compact('rivers'));
    }

    /* ------------------------------------------------------------------ */
    /*  FR-13 Hasil analisis (IndoBERT, CLIP, SAW)                         */
    /* ------------------------------------------------------------------ */

    public function analysis(Request $request)
    {
        $periods = DB::table('river_priority_scores')->distinct()->pluck('period')
            ->sortBy(fn ($p) => $p === self::PERIODE_SAW ? '0' : '1' . $p)->values();

        [$f, $notice] = $this->filterValid($request, [
            'period' => ['nullable', Rule::in($periods->all())],
        ]);
        $period = $f['period'] ?? self::PERIODE_SAW;

        $nadaRows = DB::table('sentiment_analyses')
            ->join('posts', 'posts.id', '=', 'sentiment_analyses.post_id')
            ->where('posts.is_river_related', true)
            ->select('sentiment_analyses.sentiment_label', DB::raw('COUNT(*) as total'))
            ->groupBy('sentiment_analyses.sentiment_label')->pluck('total', 'sentiment_label');
        $nada = [];
        foreach (array_keys(self::NADA) as $l) {
            $nada[$l] = (int) ($nadaRows[$l] ?? 0);
        }

        $clipDist = DB::table('image_caption_analyses as a')
            ->join('posts', 'posts.id', '=', 'a.post_id')
            ->where('posts.is_river_related', true)->whereNotNull('a.prediction_label')
            ->select('a.prediction_label', DB::raw('COUNT(*) as total'))
            ->groupBy('a.prediction_label')->pluck('total', 'prediction_label');

        $sawRows = DB::table('river_priority_scores as s')
            ->join('river_locations as r', 'r.id', '=', 's.river_location_id')
            ->where('s.period', $period)
            ->orderByRaw('s.rank IS NULL')->orderBy('s.rank')
            ->select('r.id as river_id', 'r.river_name', 's.rank', 's.preference_value',
                's.priority_category', 's.document_count', 's.data_status')
            ->get();

        $kriteria = DB::table('river_priority_details')
            ->where('period', $period)
            ->select('river_location_id', 'criteria_code', 'criteria_name', 'weight', 'normalized_value', 'raw_value')
            ->get();
        $kriteriaPerSungai = $kriteria->groupBy('river_location_id');
        $definisi = $kriteria->unique('criteria_code')->sortBy('criteria_code')->values();

        $isu = DB::table('post_issues')
            ->select('category', DB::raw('COUNT(DISTINCT post_id) as total'))
            ->groupBy('category')->orderByDesc('total')->pluck('total', 'category');

        return view('analysis', compact(
            'nada', 'clipDist', 'sawRows', 'kriteriaPerSungai', 'definisi', 'periods', 'period', 'isu', 'notice'
        ));
    }
}