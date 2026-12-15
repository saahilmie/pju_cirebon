<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use App\Models\PjuData;

if (!function_exists('pjuNormalizeAreaKey')) {
    function pjuNormalizeAreaKey(?string $value): string
    {
        if (!$value) {
            return '';
        }
        $v = strtoupper(trim($value));
        $v = preg_replace('/^(KABUPATEN|KAB\.?|KOTA|KECAMATAN|KEC\.?|KELURAHAN|KEL\.?|DESA|DS\.?)\s+/', '', $v);
        return preg_replace('/[^A-Z0-9]/', '', $v);
    }
}

if (!function_exists('pjuApplyRegionFilter')) {
    function pjuApplyRegionFilter($query, ?string $region): void
    {
        if (!$region || $region === 'null') {
            return;
        }
        $upper = strtoupper(trim($region));
        if ($upper === 'MAJALENGKA' || $upper === 'KAB. MAJALENGKA') {
            $query->where(function ($q) {
                $q->where('nama_kabupaten', 'ILIKE', '%MAJALENGKA%');
            });
        } elseif ($upper === 'KAB. CIREBON') {
            $query->where(function ($q) {
                $q->where('nama_kabupaten', 'ILIKE', 'KAB%CIREBON%')
                    ->orWhere('nama_kabupaten', 'ILIKE', '%CILIMUS%');
            });
        } elseif ($upper === 'KOTA CIREBON') {
            $query->where('nama_kabupaten', 'ILIKE', 'KOTA%CIREBON%');
        } elseif ($upper === 'KAB. INDRAMAYU') {
            $query->where('nama_kabupaten', 'ILIKE', '%INDRAMAYU%');
        } elseif ($upper === 'KAB. KUNINGAN') {
            $query->where('nama_kabupaten', 'ILIKE', '%KUNINGAN%');
        } else {
            $query->where('nama_kabupaten', $region);
        }
    }
}

if (!function_exists('pjuApplyStatusFilter')) {
    function pjuApplyStatusFilter($query, ?string $status): void
    {
        if (!$status || $status === 'null') {
            return;
        }
        if ($status === 'unclear') {
            $query->where(function ($q) {
                $q->whereNull('kdam')
                    ->orWhere('kdam', '')
                    ->orWhereNotIn('kdam', ['M', 'A']);
            });
        } else {
            $query->where('kdam', $status);
        }
    }
}

// Fast, compact marker list for the redesigned Map page (loads once per filter)
Route::get('/pju-markers-lite', function (Request $request) {
    $withPhoto = $request->get('withPhoto', '0');
    $region = $request->get('region');
    $kecamatan = $request->get('kecamatan');
    $desa = $request->get('desa');
    $status = $request->get('status');
    $search = trim((string) $request->get('search', ''));
    $daya = $request->get('daya');

    $cacheKey = 'pju_markers_lite_v2:' . md5(json_encode([
        $withPhoto, $region, $kecamatan, $desa, $status, $search, $daya
    ]));

    $payload = Cache::remember($cacheKey, 60, function () use ($withPhoto, $region, $kecamatan, $desa, $status, $search, $daya) {
        $query = PjuData::whereNotNull('koordinat_x')
            ->whereNotNull('koordinat_y')
            ->where('koordinat_x', '!=', 0)
            ->where('koordinat_y', '!=', 0);

        if ($withPhoto === '1') {
            $query->whereNotNull('photo')->where('photo', '!=', '');
        }

        pjuApplyRegionFilter($query, $region);
        pjuApplyStatusFilter($query, $status);

        if ($kecamatan && $kecamatan !== 'null') {
            $normKec = pjuNormalizeAreaKey($kecamatan);
            $query->whereRaw("REGEXP_REPLACE(UPPER(COALESCE(nama_kecamatan, '')), '[^A-Z0-9]', '', 'g') LIKE ?", ["%{$normKec}%"]);
        }

        if ($desa && $desa !== 'null') {
            $normDesa = pjuNormalizeAreaKey($desa);
            $query->whereRaw("REGEXP_REPLACE(UPPER(COALESCE(nama_kelurahan, '')), '[^A-Z0-9]', '', 'g') LIKE ?", ["%{$normDesa}%"]);
        }

        if ($daya && $daya !== 'null') {
            $query->where('daya', $daya);
        }

        if ($search !== '') {
            $query->where('idpel', 'ILIKE', "%{$search}%");
        }

        $rows = $query->select([
            'id',
            'koordinat_x',
            'koordinat_y',
            'kdam',
            'is_idpel_main',
            'update_color_marker',
        ])
            ->orderByRaw("CASE WHEN kdam IN ('M', 'A') THEN 1 ELSE 2 END")
            ->orderBy('id', 'desc')
            ->limit(45000)
            ->get();

        $points = [];
        $stats = ['total' => 0, 'M' => 0, 'A' => 0, 'U' => 0];

        foreach ($rows as $r) {
            $lat = (float) $r->koordinat_x;
            $lng = (float) $r->koordinat_y;
            if (!is_finite($lat) || !is_finite($lng) || ($lat == 0.0 && $lng == 0.0)) {
                continue;
            }
            $kdam = ($r->kdam === 'M' || $r->kdam === 'A') ? $r->kdam : 'U';
            $stats['total']++;
            $stats[$kdam]++;

            $colorCode = $r->update_color_marker === 'orange' ? 1 : ($r->update_color_marker === 'purple' ? 2 : 0);
            $isMain = $r->is_idpel_main ? 1 : 0;

            // Ultra-compact tuple: [id, lat, lng, kdam, isMain, colorCode]
            $points[] = [
                (int) $r->id,
                round($lat, 5),
                round($lng, 5),
                $kdam,
                $isMain,
                $colorCode,
            ];
        }

        return json_encode([
            'stats' => $stats,
            'points' => $points,
        ]);
    });

    if (function_exists('gzencode') && str_contains((string) $request->header('Accept-Encoding', ''), 'gzip')) {
        return response(gzencode($payload, 6), 200, [
            'Content-Type' => 'application/json',
            'Content-Encoding' => 'gzip',
            'Vary' => 'Accept-Encoding',
        ]);
    }

    return response($payload, 200, ['Content-Type' => 'application/json']);
});

// Lazy-load full PJU detail + related photos + connected IDPEL branch coordinates on click
Route::get('/pju-markers/detail/{id}', function ($id) {
    $point = PjuData::select([
        'id',
        'idpel',
        'nama',
        'namapnj',
        'rt',
        'rw',
        'tarif',
        'daya',
        'kdam',
        'nama_kabupaten',
        'nama_kecamatan',
        'nama_kelurahan',
        'jenislayanan',
        'nomor_meter_kwh',
        'nomor_meter_prepaid',
        'nomor_gardu',
        'nama_gardu',
        'nomor_jurusan_tiang',
        'koordinat_x',
        'koordinat_y',
        'photo',
        'is_idpel_main',
        'update_color_marker',
    ])->find($id);

    if (!$point) {
        return response()->json(['error' => 'Not found'], 404);
    }

    $jumlahLampu = 1;
    $relatedPhotos = [];
    $connectedPoints = [];

    if (!empty($point->idpel)) {
        $siblings = PjuData::where('idpel', $point->idpel)
            ->select(['id', 'koordinat_x', 'koordinat_y', 'photo', 'is_idpel_main', 'kdam'])
            ->limit(200)
            ->get();

        $jumlahLampu = $siblings->count();

        if ($point->is_idpel_main) {
            $seen = [];
            foreach ($siblings as $s) {
                if (!empty($s->photo) && !isset($seen[$s->photo])) {
                    $seen[$s->photo] = true;
                    $relatedPhotos[] = [
                        'photo' => $s->photo,
                        'koordinat_x' => (float) $s->koordinat_x,
                        'koordinat_y' => (float) $s->koordinat_y,
                        'is_idpel_main' => (bool) $s->is_idpel_main,
                    ];
                }
            }
        } elseif (!empty($point->photo)) {
            $relatedPhotos[] = [
                'photo' => $point->photo,
                'koordinat_x' => (float) $point->koordinat_x,
                'koordinat_y' => (float) $point->koordinat_y,
                'is_idpel_main' => false,
            ];
        }

        foreach ($siblings as $s) {
            $lat = (float) $s->koordinat_x;
            $lng = (float) $s->koordinat_y;
            if ($lat != 0.0 && $lng != 0.0) {
                $connectedPoints[] = [
                    'id' => (int) $s->id,
                    'lat' => $lat,
                    'lng' => $lng,
                    'is_idpel_main' => (bool) $s->is_idpel_main,
                    'kdam' => $s->kdam,
                ];
            }
        }
    } elseif (!empty($point->photo)) {
        $relatedPhotos[] = [
            'photo' => $point->photo,
            'koordinat_x' => (float) $point->koordinat_x,
            'koordinat_y' => (float) $point->koordinat_y,
            'is_idpel_main' => (bool) $point->is_idpel_main,
        ];
    }

    return response()->json([
        'point' => $point,
        'jumlah_lampu' => $jumlahLampu,
        'related_photos' => $relatedPhotos,
        'connected_points' => $connectedPoints,
    ]);
});

// Nearest PJU lookup + IDPEL cross-check for field coordinate verification
Route::get('/pju-markers/nearest', function (Request $request) {
    $lat = (float) $request->get('lat');
    $lng = (float) $request->get('lng');
    $idpel = trim((string) $request->get('idpel', ''));
    $radiusMeters = min(max((int) $request->get('radius', 250), 25), 2000);

    if (!is_finite($lat) || !is_finite($lng) || ($lat == 0.0 && $lng == 0.0)) {
        return response()->json(['error' => 'Invalid coordinates'], 422);
    }

    // Bounding box in degrees (~111.32 km per degree latitude)
    $latDelta = $radiusMeters / 111320.0;
    $cosLat = max(abs(cos(deg2rad($lat))), 0.01);
    $lngDelta = $radiusMeters / (111320.0 * $cosLat);

    $candidates = PjuData::whereNotNull('koordinat_x')
        ->whereNotNull('koordinat_y')
        ->whereBetween('koordinat_x', [$lat - $latDelta, $lat + $latDelta])
        ->whereBetween('koordinat_y', [$lng - $lngDelta, $lng + $lngDelta])
        ->select([
            'id', 'idpel', 'nama', 'kdam', 'daya',
            'nama_kabupaten', 'nama_kecamatan', 'nama_kelurahan',
            'koordinat_x', 'koordinat_y', 'is_idpel_main',
        ])
        ->limit(300)
        ->get();

    $haversine = function (float $lat1, float $lng1, float $lat2, float $lng2): float {
        $R = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $R * asin(min(1.0, sqrt($a)));
    };

    $nearby = [];
    $idpelMatchNearby = null;
    $normSearchIdpel = strtoupper($idpel);

    foreach ($candidates as $c) {
        $dist = $haversine($lat, $lng, (float) $c->koordinat_x, (float) $c->koordinat_y);
        if ($dist <= $radiusMeters) {
            $item = [
                'id' => (int) $c->id,
                'idpel' => (string) ($c->idpel ?? ''),
                'nama' => (string) ($c->nama ?? ''),
                'kdam' => $c->kdam,
                'daya' => $c->daya,
                'nama_kabupaten' => $c->nama_kabupaten,
                'nama_kecamatan' => $c->nama_kecamatan,
                'nama_kelurahan' => $c->nama_kelurahan,
                'koordinat_x' => (float) $c->koordinat_x,
                'koordinat_y' => (float) $c->koordinat_y,
                'distance_m' => round($dist, 1),
            ];
            $nearby[] = $item;
            if ($normSearchIdpel !== '' && strtoupper((string) $c->idpel) === $normSearchIdpel) {
                if ($idpelMatchNearby === null || $dist < $idpelMatchNearby['distance_m']) {
                    $idpelMatchNearby = $item;
                }
            }
        }
    }

    usort($nearby, fn($a, $b) => $a['distance_m'] <=> $b['distance_m']);
    $nearbyTop = array_slice($nearby, 0, 5);

    // If an IDPEL was requested and NOT matched nearby, check where it actually is in DB
    $idpelInDb = [];
    if ($normSearchIdpel !== '' && $idpelMatchNearby === null) {
        $dbMatches = PjuData::where('idpel', 'ILIKE', $idpel)
            ->orWhere('idpel', 'ILIKE', "%{$idpel}%")
            ->select([
                'id', 'idpel', 'nama', 'kdam', 'nama_kabupaten',
                'nama_kecamatan', 'nama_kelurahan', 'koordinat_x', 'koordinat_y',
            ])
            ->limit(5)
            ->get();

        foreach ($dbMatches as $m) {
            $mLat = (float) $m->koordinat_x;
            $mLng = (float) $m->koordinat_y;
            $dist = ($mLat != 0.0 && $mLng != 0.0) ? round($haversine($lat, $lng, $mLat, $mLng), 1) : null;
            $idpelInDb[] = [
                'id' => (int) $m->id,
                'idpel' => (string) $m->idpel,
                'nama' => (string) ($m->nama ?? ''),
                'kdam' => $m->kdam,
                'nama_kabupaten' => $m->nama_kabupaten,
                'nama_kecamatan' => $m->nama_kecamatan,
                'nama_kelurahan' => $m->nama_kelurahan,
                'koordinat_x' => $mLat,
                'koordinat_y' => $mLng,
                'distance_m' => $dist,
            ];
        }
    }

    return response()->json([
        'radius_m' => $radiusMeters,
        'nearby_count' => count($nearby),
        'nearby' => $nearbyTop,
        'idpel_searched' => $idpel,
        'idpel_match_nearby' => $idpelMatchNearby,
        'idpel_in_db' => $idpelInDb,
    ]);
});

// Aggregated PJU counts per Kabupaten, Kecamatan, and Desa for instant GeoJSON hover tooltips
Route::get('/map/area-counts', function (Request $request) {
    $status = $request->get('status');
    $daya = $request->get('daya');
    $withPhoto = $request->get('withPhoto', '0');

    $cacheKey = 'pju_map_area_counts:' . md5(json_encode([$status, $daya, $withPhoto]));

    $counts = Cache::remember($cacheKey, 180, function () use ($status, $daya, $withPhoto) {
        $query = PjuData::whereNotNull('koordinat_x')
            ->whereNotNull('koordinat_y')
            ->where('koordinat_x', '!=', 0)
            ->where('koordinat_y', '!=', 0);

        if ($withPhoto === '1') {
            $query->whereNotNull('photo')->where('photo', '!=', '');
        }
        pjuApplyStatusFilter($query, $status);
        if ($daya && $daya !== 'null') {
            $query->where('daya', $daya);
        }

        $rows = $query->select(
            'nama_kabupaten',
            'nama_kecamatan',
            'nama_kelurahan',
            DB::raw('COUNT(*) as cnt')
        )
            ->groupBy('nama_kabupaten', 'nama_kecamatan', 'nama_kelurahan')
            ->get();

        $kab = [];
        $kec = [];
        $desa = [];

        foreach ($rows as $row) {
            $c = (int) $row->cnt;
            $rawKab = strtoupper(trim((string) $row->nama_kabupaten));
            if (str_contains($rawKab, 'CILIMUS') || (str_contains($rawKab, 'KAB') && str_contains($rawKab, 'CIREBON'))) {
                $kKey = 'KAB. CIREBON';
            } elseif (str_contains($rawKab, 'KOTA') && str_contains($rawKab, 'CIREBON')) {
                $kKey = 'KOTA CIREBON';
            } elseif (str_contains($rawKab, 'INDRAMAYU')) {
                $kKey = 'KAB. INDRAMAYU';
            } elseif (str_contains($rawKab, 'MAJALENGKA')) {
                $kKey = 'MAJALENGKA';
            } elseif (str_contains($rawKab, 'KUNINGAN')) {
                $kKey = 'KAB. KUNINGAN';
            } else {
                $kKey = $rawKab;
            }

            if ($kKey !== '') {
                $kab[$kKey] = ($kab[$kKey] ?? 0) + $c;
            }
            $dNorm = pjuNormalizeAreaKey($row->nama_kecamatan);
            if ($kKey !== '' && $dNorm !== '') {
                $dk = "{$kKey}|{$dNorm}";
                $kec[$dk] = ($kec[$dk] ?? 0) + $c;
            }
            $vNorm = pjuNormalizeAreaKey($row->nama_kelurahan);
            if ($kKey !== '' && $dNorm !== '' && $vNorm !== '') {
                $vk = "{$kKey}|{$dNorm}|{$vNorm}";
                $desa[$vk] = ($desa[$vk] ?? 0) + $c;
            }
        }

        return [
            'kabupaten' => $kab,
            'kecamatan' => $kec,
            'desa' => $desa,
        ];
    });

    return response()->json($counts);
});

Route::get('/pju-markers', function (Request $request) {
    $limit = $request->get('limit', 1000);

    // Viewport bounds for optimized loading
    $minLat = $request->get('minLat');
    $maxLat = $request->get('maxLat');
    $minLng = $request->get('minLng');
    $maxLng = $request->get('maxLng');

    // Photo filter - default to only with photos for performance
    $withPhoto = $request->get('withPhoto', '1');

    // Additional filters
    $region = $request->get('region');
    $status = $request->get('status');
    $search = $request->get('search');
    $daya = $request->get('daya');

    $query = PjuData::whereNotNull('koordinat_x')
        ->whereNotNull('koordinat_y');

    // Only filter by photo if withPhoto=1
    if ($withPhoto === '1') {
        $query->whereNotNull('photo')
            ->where('photo', '!=', '');
    }

    // Filter by region (nama_kabupaten)
    if ($region && $region !== 'null') {
        $query->where('nama_kabupaten', $region);
    }

    // Filter by status (kdam)
    if ($status && $status !== 'null') {
        if ($status === 'unclear') {
            $query->where(function ($q) {
                $q->whereNull('kdam')
                    ->orWhere('kdam', '')
                    ->orWhereNotIn('kdam', ['M', 'A']);
            });
        } else {
            $query->where('kdam', $status);
        }
    }

    // Filter by daya
    if ($daya && $daya !== 'null') {
        $query->where('daya', $daya);
    }

    // Filter by IDPEL search
    if ($search && $search !== '') {
        $query->where('idpel', 'LIKE', "%{$search}%");
    }

    // Filter by viewport if bounds are provided
    if ($minLat && $maxLat && $minLng && $maxLng) {
        $query->whereBetween('koordinat_x', [(float) $minLat, (float) $maxLat])
            ->whereBetween('koordinat_y', [(float) $minLng, (float) $maxLng]);
    }

    // --- PRIORITIZATION & LIMIT FIX ---
    // Ensure Meterisasi (M) and Abonemen (A) are returned FIRST
    $query->orderByRaw("CASE WHEN kdam IN ('M', 'A') THEN 1 ELSE 2 END");

    // Secondary sort by ID desc
    $query->orderBy('id', 'desc');

    // Override limit if it's the default frontend request (5000)
    // Increase to 25000 to show more data
    if ($limit == 5000) {
        $limit = 25000;
    }

    $points = $query->select([
        'idpel',
        'nama',
        'namapnj',
        'rt',
        'rw',
        'tarif',
        'daya',
        'kdam',
        'nama_kabupaten',
        'nama_kecamatan',
        'nama_kelurahan',
        'jenislayanan',
        'nomor_meter_kwh',
        'nomor_meter_prepaid',
        'nomor_gardu',
        'nama_gardu',
        'nomor_jurusan_tiang',
        'koordinat_x',
        'koordinat_y',
        'photo',
        'is_idpel_main',
        'update_color_marker'
    ])
        ->limit($limit)
        ->get();

    return response()->json($points);
});

// Server-side search for map markers by IDPEL
Route::get('/pju-markers/search', function (Request $request) {
    $search = $request->get('q', '');

    if (empty($search)) {
        return response()->json([]);
    }

    $points = PjuData::whereNotNull('koordinat_x')
        ->whereNotNull('koordinat_y')
        ->where('idpel', 'ILIKE', "%{$search}%")
        ->select([
            'id',
            'idpel',
            'nama',
            'namapnj',
            'rt',
            'rw',
            'tarif',
            'daya',
            'kdam',
            'nama_kabupaten',
            'nama_kecamatan',
            'nama_kelurahan',
            'jenislayanan',
            'nomor_meter_kwh',
            'nomor_meter_prepaid',
            'nomor_gardu',
            'nama_gardu',
            'nomor_jurusan_tiang',
            'koordinat_x',
            'koordinat_y',
            'photo',
            'is_idpel_main',
            'update_color_marker'
        ])
        ->limit(100)
        ->get();

    return response()->json($points);
});

Route::get('/pju-data', function (Request $request) {
    $limit = $request->get('limit', 100);

    $data = PjuData::select('id', 'idpel', 'nama', 'namapnj', 'rt', 'rw', 'tarif', 'daya', 'kdam', 'nama_kabupaten', 'no_meter')
        ->limit($limit)
        ->get()
        ->map(function ($item) {
            $item->jenis_layanan = $item->no_meter ? 'PRABAYAR' : 'PASKABAYAR';
            return $item;
        });

    return response()->json(['data' => $data]);
});

// Get region boundaries based on marker coordinates for dynamic polygons
Route::get('/region-bounds', function () {
    // Define valid coordinate bounds for Cirebon area
    // Latitude: -8 to -6 (Jawa Barat region)
    // Longitude: 106 to 110 (area sekitar Cirebon-Indramayu-Kuningan)
    $minLat = -8.5;
    $maxLat = -5.5;
    $minLng = 106;
    $maxLng = 110;

    $regions = PjuData::whereNotNull('nama_kabupaten')
        ->whereNotNull('koordinat_x')
        ->whereNotNull('koordinat_y')
        ->where('koordinat_x', '!=', 0)
        ->where('koordinat_y', '!=', 0)
        // Filter valid coordinates within Cirebon area bounds
        ->whereBetween('koordinat_x', [$minLat, $maxLat])
        ->whereBetween('koordinat_y', [$minLng, $maxLng])
        ->select('nama_kabupaten', 'koordinat_x', 'koordinat_y')
        ->get()
        ->groupBy('nama_kabupaten')
        ->map(function ($points, $region) {
            $coords = $points->map(function ($p) {
                return [(float) $p->koordinat_x, (float) $p->koordinat_y];
            })->values()->toArray();

            return [
                'name' => $region,
                'points' => $coords,
                'count' => count($coords)
            ];
        })
        ->values();

    return response()->json($regions);
});
