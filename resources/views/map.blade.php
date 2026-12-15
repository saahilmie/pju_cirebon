@extends('layouts.app')

@section('title', 'Map')
@section('page-title', 'Map')
@section('main-class', 'p-0')

@section('content')
    <div id="sipju-map-root" x-data="mapPage()" x-init="init()"
        class="relative h-[calc(100vh-56px)] flex overflow-hidden bg-gray-100 select-none">

        <!-- Print-Only Header -->
        <div class="hidden print-only-header w-full bg-white border-b-2 border-[#29AAE1] px-6 py-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/pln-sipju-logo.png') }}" alt="PLN SIPJU" class="h-10 w-auto">
                    <div>
                        <h1 class="text-base font-bold text-gray-900">PLN SIPJU UP3 Cirebon — Peta Verifikasi PJU</h1>
                        <p class="text-xs text-gray-600" x-text="getPrintSubtitle()"></p>
                    </div>
                </div>
                <div class="text-right text-xs text-gray-500">
                    <div>Dicetak: <span x-text="printTimestamp"></span></div>
                    <div>Total Titik Ditampilkan: <strong class="text-gray-800" x-text="stats.total.toLocaleString('id-ID')"></strong></div>
                </div>
            </div>
        </div>

        <!-- Main Map Area -->
        <div class="flex-1 relative min-w-0 h-full">

            <!-- Top Floating Filter Bar (Clean GIS Toolbar) -->
            <div class="no-print absolute top-3 left-14 right-14 z-[1000] pointer-events-none flex justify-center">
                <div class="pointer-events-auto bg-white/95 backdrop-blur-sm border border-gray-200/90 rounded-xl shadow-md px-2.5 py-1.5 flex flex-wrap items-center gap-1.5 max-w-full">

                    <!-- Search by IDPEL -->
                    <div class="flex items-center bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 w-48 focus-within:border-[#29AAE1] focus-within:bg-white transition-colors">
                        <input type="text" placeholder="Cari IDPEL..." x-model="searchQuery"
                            @keyup.enter="searchIdpel()"
                            class="flex-1 min-w-0 bg-transparent outline-none text-xs text-gray-700 placeholder-gray-400">
                        <button x-show="searchQuery" @click="searchQuery = ''; reloadMarkers()" type="button"
                            class="text-gray-400 hover:text-gray-600 mr-1" title="Hapus pencarian">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                        <button @click="searchIdpel()" type="button" class="text-[#29AAE1] hover:text-[#1E8CC0]" title="Cari IDPEL">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </button>
                    </div>

                    <div class="h-5 w-px bg-gray-200 hidden md:block"></div>

                    <!-- Filter: Regional (5 Wilayah) -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" type="button"
                            class="border rounded-lg px-2.5 py-1.5 flex items-center gap-1.5 text-xs font-medium transition-colors"
                            :class="filterRegionAPI ? 'bg-[#29AAE1]/10 border-[#29AAE1] text-[#1E8CC0]' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50'">
                            <span class="truncate max-w-[105px]" x-text="selectedRegion || 'Regional'"></span>
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak @click.away="open = false" x-transition
                            class="absolute left-0 top-full mt-1.5 bg-white border border-gray-200 rounded-lg shadow-xl py-1.5 w-52 z-[1100]">
                            <button @click="filterByRegion(null); open = false" type="button"
                                class="w-full flex items-center justify-between px-3 py-1.5 hover:bg-gray-50 text-left text-xs font-medium text-gray-700">
                                <span>Semua Regional (5 Wilayah)</span>
                            </button>
                            <div class="border-t my-1 border-gray-100"></div>
                            <template x-for="region in regions" :key="region.name">
                                <button @click="filterByRegion(region.name); open = false" type="button"
                                    class="w-full flex items-center justify-between gap-2 px-3 py-1.5 hover:bg-gray-50 text-left text-xs"
                                    :class="filterRegionAPI === region.name ? 'bg-[#29AAE1]/10 font-semibold text-[#1E8CC0]' : 'text-gray-700'">
                                    <span class="flex items-center gap-2">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background-color:' + region.color"></span>
                                        <span x-text="region.label"></span>
                                    </span>
                                    <span class="text-[11px] text-gray-400 font-mono"
                                        x-text="getKabCount(region.name).toLocaleString('id-ID')"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- Filter: Kecamatan -->
                    <div class="relative" x-data="{ open: false, q: '' }">
                        <button @click="open = !open; if(open) $nextTick(() => $refs.kecInput?.focus())" type="button"
                            class="border rounded-lg px-2.5 py-1.5 flex items-center gap-1.5 text-xs font-medium transition-colors"
                            :class="selectedKecamatan ? 'bg-[#29AAE1]/10 border-[#29AAE1] text-[#1E8CC0]' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50'">
                            <span class="truncate max-w-[105px]" x-text="selectedKecamatan || 'Kecamatan'"></span>
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak @click.away="open = false" x-transition
                            class="absolute left-0 top-full mt-1.5 bg-white border border-gray-200 rounded-lg shadow-xl p-1.5 w-60 z-[1100]">
                            <input x-ref="kecInput" type="text" x-model="q" placeholder="Cari kecamatan..."
                                class="w-full px-2.5 py-1.5 text-xs border border-gray-200 rounded-md outline-none focus:border-[#29AAE1] mb-1">
                            <div class="max-h-56 overflow-y-auto">
                                <button @click="filterByKecamatan(null, null); q=''; open = false" type="button"
                                    class="w-full text-left px-2.5 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded">
                                    Semua Kecamatan
                                </button>
                                <template x-for="item in filteredKecamatanList(q)" :key="item.r + '|' + item.d">
                                    <button @click="filterByKecamatan(item.d, item.r); q=''; open = false" type="button"
                                        class="w-full flex items-center justify-between px-2.5 py-1.5 text-xs hover:bg-gray-50 rounded text-left"
                                        :class="selectedKecamatan === item.d && filterRegionAPI === item.r ? 'bg-[#29AAE1]/10 font-semibold text-[#1E8CC0]' : 'text-gray-700'">
                                        <span class="truncate">
                                            <span x-text="item.d"></span>
                                            <span class="text-[10px] text-gray-400" x-show="!filterRegionAPI" x-text="' (' + item.rl + ')'"></span>
                                        </span>
                                        <span class="text-[10px] text-gray-400 font-mono ml-2 shrink-0"
                                            x-text="getKecCount(item.r, item.d)"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Filter: Desa / Kelurahan -->
                    <div class="relative" x-data="{ open: false, q: '' }">
                        <button @click="if(selectedKecamatan) { open = !open; if(open) $nextTick(() => $refs.desaInput?.focus()) }"
                            type="button" :disabled="!selectedKecamatan"
                            class="border rounded-lg px-2.5 py-1.5 flex items-center gap-1.5 text-xs font-medium transition-colors"
                            :class="!selectedKecamatan
                                ? 'bg-gray-50 border-gray-200 text-gray-400 cursor-not-allowed'
                                : (selectedDesa ? 'bg-[#29AAE1]/10 border-[#29AAE1] text-[#1E8CC0]' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50')">
                            <span class="truncate max-w-[105px]" x-text="selectedDesa || 'Desa / Kel'"></span>
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak @click.away="open = false" x-transition
                            class="absolute left-0 top-full mt-1.5 bg-white border border-gray-200 rounded-lg shadow-xl p-1.5 w-60 z-[1100]">
                            <input x-ref="desaInput" type="text" x-model="q" placeholder="Cari desa/kelurahan..."
                                class="w-full px-2.5 py-1.5 text-xs border border-gray-200 rounded-md outline-none focus:border-[#29AAE1] mb-1">
                            <div class="max-h-56 overflow-y-auto">
                                <button @click="filterByDesa(null); q=''; open = false" type="button"
                                    class="w-full text-left px-2.5 py-1.5 text-xs text-gray-600 hover:bg-gray-50 rounded">
                                    Semua Desa di <span x-text="selectedKecamatan"></span>
                                </button>
                                <template x-for="v in filteredDesaList(q)" :key="v.n">
                                    <button @click="filterByDesa(v.n); q=''; open = false" type="button"
                                        class="w-full flex items-center justify-between px-2.5 py-1.5 text-xs hover:bg-gray-50 rounded text-left"
                                        :class="selectedDesa === v.n ? 'bg-[#29AAE1]/10 font-semibold text-[#1E8CC0]' : 'text-gray-700'">
                                        <span class="truncate" x-text="v.n"></span>
                                        <span class="text-[10px] text-gray-400 font-mono ml-2 shrink-0"
                                            x-text="getDesaCount(filterRegionAPI, selectedKecamatan, v.n)"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="h-5 w-px bg-gray-200 hidden md:block"></div>

                    <!-- Filter: Status -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" type="button"
                            class="border rounded-lg px-2.5 py-1.5 flex items-center gap-1.5 text-xs font-medium transition-colors"
                            :class="filterStatusAPI ? 'bg-[#29AAE1]/10 border-[#29AAE1] text-[#1E8CC0]' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50'">
                            <span x-show="filterStatusAPI === 'M'" class="w-2.5 h-2.5 rounded-full bg-[#17C353]"></span>
                            <span x-show="filterStatusAPI === 'A'" class="w-2.5 h-2.5 rounded-full bg-[#FBED21] border border-yellow-500"></span>
                            <span x-show="filterStatusAPI === 'unclear'" class="w-2.5 h-2.5 rounded-full bg-[#EB2027]"></span>
                            <span x-text="selectedStatus || 'Status'"></span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak @click.away="open = false" x-transition
                            class="absolute left-0 top-full mt-1.5 bg-white border border-gray-200 rounded-lg shadow-xl py-1.5 w-44 z-[1100]">
                            <button @click="filterByStatus(null); open = false" type="button"
                                class="w-full flex items-center gap-2 px-3 py-1.5 hover:bg-gray-50 text-left text-xs text-gray-700">
                                All Status
                            </button>
                            <button @click="filterByStatus('M'); open = false" type="button"
                                class="w-full flex items-center gap-2 px-3 py-1.5 hover:bg-gray-50 text-left text-xs text-gray-700">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#17C353]"></span> Meterisasi
                            </button>
                            <button @click="filterByStatus('A'); open = false" type="button"
                                class="w-full flex items-center gap-2 px-3 py-1.5 hover:bg-gray-50 text-left text-xs text-gray-700">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#FBED21] border border-yellow-500"></span> Abonemen
                            </button>
                            <button @click="filterByStatus('unclear'); open = false" type="button"
                                class="w-full flex items-center gap-2 px-3 py-1.5 hover:bg-gray-50 text-left text-xs text-gray-700">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#EB2027]"></span> Unclear
                            </button>
                        </div>
                    </div>

                    <!-- Filter: Daya -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" type="button"
                            class="border rounded-lg px-2.5 py-1.5 flex items-center gap-1.5 text-xs font-medium transition-colors"
                            :class="filterDayaAPI ? 'bg-[#29AAE1]/10 border-[#29AAE1] text-[#1E8CC0]' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50'">
                            <span x-text="selectedDaya ? selectedDaya + ' VA' : 'Daya'"></span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="open" x-cloak @click.away="open = false" x-transition
                            class="absolute left-0 top-full mt-1.5 bg-white border border-gray-200 rounded-lg shadow-xl py-1.5 w-48 z-[1100]">
                            <button @click="filterByDaya(null); open = false" type="button"
                                class="w-full flex items-center gap-2 px-3 py-1.5 hover:bg-gray-50 text-left text-xs text-gray-700">
                                All Daya
                            </button>
                            <button @click="filterByDaya(10); open = false" type="button"
                                class="w-full flex items-center gap-2 px-3 py-1.5 hover:bg-gray-50 text-left text-xs text-gray-700">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#3B82F6]"></span> 10 VA
                            </button>
                            <button @click="filterByDaya(20); open = false" type="button"
                                class="w-full flex items-center gap-2 px-3 py-1.5 hover:bg-gray-50 text-left text-xs text-gray-700">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#EF4444]"></span> 20 VA (Potensi Ilegal)
                            </button>
                        </div>
                    </div>

                    <!-- Photo Filter Toggle -->
                    <button @click="togglePhotoFilter()" type="button"
                        class="border rounded-lg px-2.5 py-1.5 flex items-center gap-1.5 text-xs font-medium transition-colors"
                        :class="showOnlyWithPhoto ? 'bg-[#29AAE1] border-[#29AAE1] text-white' : 'bg-white border-green-500 text-green-600 hover:bg-green-50'">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        <span x-text="showOnlyWithPhoto ? 'With Photo' : 'All Data'"></span>
                    </button>

                    <!-- Verification Pins Filter Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" type="button"
                            class="border rounded-lg px-2.5 py-1.5 flex items-center gap-1.5 text-xs font-medium transition-colors"
                            :class="showPinsOnly
                                ? 'bg-[#29AAE1] border-[#29AAE1] text-white'
                                : (verificationPins.length > 0 ? 'bg-[#29AAE1]/10 border-[#29AAE1] text-[#1E8CC0]' : 'bg-white border-gray-200 text-gray-700 hover:bg-gray-50')">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Pin</span>
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold"
                                :class="showPinsOnly ? 'bg-white text-[#29AAE1]' : 'bg-[#29AAE1] text-white'"
                                x-text="verificationPins.length"></span>
                        </button>

                        <div x-show="open" x-cloak @click.away="open = false" x-transition
                            class="absolute right-0 top-full mt-1.5 bg-white border border-gray-200 rounded-xl shadow-xl p-3 w-80 z-[1100]">
                            <div class="flex items-center justify-between pb-2 mb-2 border-b border-gray-100">
                                <div>
                                    <h4 class="text-xs font-bold text-gray-800">Daftar Pin Verifikasi</h4>
                                    <p class="text-[11px] text-gray-500">Tersimpan di browser perangkat ini</p>
                                </div>
                                <button @click="togglePinsOnly()" type="button"
                                    class="px-2 py-1 rounded-md text-[11px] font-semibold border transition-colors"
                                    :class="showPinsOnly ? 'bg-[#29AAE1] text-white border-[#29AAE1]' : 'bg-white text-[#1E8CC0] border-[#29AAE1] hover:bg-[#29AAE1]/10'">
                                    <span x-text="showPinsOnly ? 'Mode Pin Saja: ON' : 'Tampilkan Pin Saja'"></span>
                                </button>
                            </div>

                            <template x-if="verificationPins.length === 0">
                                <div class="py-5 text-center text-xs text-gray-400">
                                    Belum ada pin yang ditancapkan.<br>
                                    Gunakan kotak <strong>Cek Koordinat</strong> di kiri bawah untuk menandai titik.
                                </div>
                            </template>

                            <div class="max-h-64 overflow-y-auto space-y-2" x-show="verificationPins.length > 0">
                                <template x-for="pin in verificationPins" :key="pin.id">
                                    <div class="p-2 rounded-lg border border-gray-200 hover:border-[#29AAE1] bg-gray-50/70 transition-colors">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5 mb-0.5">
                                                    <span class="w-2 h-2 rounded-full shrink-0"
                                                        :class="pin.status === 'anomaly' ? 'bg-[#EB2027]' : (pin.status === 'outside' ? 'bg-[#F97316]' : 'bg-[#29AAE1]')"></span>
                                                    <p class="text-xs font-semibold text-gray-800 break-words" x-text="pin.note"></p>
                                                </div>
                                                <p class="text-[11px] text-gray-500 truncate" x-text="pin.areaLabel"></p>
                                                <p class="text-[10px] font-mono text-gray-400" x-text="pin.lat.toFixed(6) + ', ' + pin.lng.toFixed(6)"></p>
                                            </div>
                                            <div class="flex flex-col gap-1 shrink-0">
                                                <button @click="focusPin(pin); open = false" type="button"
                                                    class="px-2 py-0.5 bg-[#29AAE1] hover:bg-[#1E8CC0] text-white rounded text-[10px] font-medium">
                                                    Lihat
                                                </button>
                                                <button @click="removePin(pin.id)" type="button"
                                                    class="px-2 py-0.5 bg-white hover:bg-red-50 text-[#EB2027] border border-red-200 rounded text-[10px] font-medium">
                                                    Hapus
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div x-show="verificationPins.length > 0" class="mt-2 pt-2 border-t border-gray-100 flex items-center justify-between">
                                <button @click="fitAllPins(); open = false" type="button"
                                    class="text-[11px] font-medium text-[#29AAE1] hover:underline">
                                    Zoom ke Semua Pin
                                </button>
                                <button @click="clearAllPins()" type="button"
                                    class="text-[11px] font-medium text-[#EB2027] hover:underline">
                                    Hapus Semua
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Loading Spinner & Point Count Pill -->
                    <div class="flex items-center gap-1.5 pl-1.5 text-[11px] text-gray-500">
                        <svg x-show="isLoading" class="w-3.5 h-3.5 animate-spin text-[#29AAE1]" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <span class="font-mono font-semibold text-gray-700"
                            x-text="showPinsOnly ? (verificationPins.length + ' pin') : (stats.total.toLocaleString('id-ID') + ' titik')"></span>
                    </div>
                </div>
            </div>

            <!-- Left Vertical GIS Control Toolbar (SIMANTAB-inspired, crisp white + SIPJU blue) -->
            <div class="no-print absolute top-3 left-3 z-[1000] flex flex-col gap-1.5">
                <div class="bg-white border border-gray-200 rounded-lg shadow-md overflow-hidden flex flex-col divide-y divide-gray-200">
                    <button @click="zoomIn()" type="button" title="Perbesar (Zoom In)"
                        class="w-9 h-9 flex items-center justify-center text-gray-700 hover:bg-[#29AAE1]/10 hover:text-[#29AAE1] transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 5v14m-7-7h14" />
                        </svg>
                    </button>
                    <button @click="resetView()" type="button" title="Reset View — Tampilkan Seluruh 5 Wilayah"
                        class="w-9 h-9 flex items-center justify-center text-gray-700 hover:bg-[#29AAE1]/10 hover:text-[#29AAE1] transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                        </svg>
                    </button>
                    <button @click="zoomOut()" type="button" title="Perkecil (Zoom Out)"
                        class="w-9 h-9 flex items-center justify-center text-gray-700 hover:bg-[#29AAE1]/10 hover:text-[#29AAE1] transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 12h14" />
                        </svg>
                    </button>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg shadow-md overflow-hidden flex flex-col divide-y divide-gray-200">
                    <button @click="toggleFullscreen()" type="button"
                        :title="isFullscreen ? 'Keluar Layar Penuh' : 'Layar Penuh (Fullscreen)'"
                        class="w-9 h-9 flex items-center justify-center transition-colors"
                        :class="isFullscreen ? 'bg-[#29AAE1] text-white' : 'text-gray-700 hover:bg-[#29AAE1]/10 hover:text-[#29AAE1]'">
                        <svg x-show="!isFullscreen" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 8V4h4M20 8V4h-4M4 16v4h4M20 16v4h-4" />
                        </svg>
                        <svg x-show="isFullscreen" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 9H4V4m11 5h5V4M9 15H4v5m11-5h5v5" />
                        </svg>
                    </button>

                    <button @click="showCoordTool = !showCoordTool" type="button"
                        title="Cek Koordinat Latitude/Longitude & Pin Verifikasi"
                        class="w-9 h-9 flex items-center justify-center transition-colors"
                        :class="showCoordTool ? 'bg-[#29AAE1] text-white' : 'text-gray-700 hover:bg-[#29AAE1]/10 hover:text-[#29AAE1]'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </button>

                    <button @click="showLegend = !showLegend" type="button" title="Tampilkan / Sembunyikan Legend"
                        class="w-9 h-9 flex items-center justify-center transition-colors"
                        :class="showLegend ? 'bg-[#29AAE1]/15 text-[#1E8CC0]' : 'text-gray-700 hover:bg-[#29AAE1]/10 hover:text-[#29AAE1]'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h10" />
                        </svg>
                    </button>

                    <button @click="printMap()" type="button" title="Cetak / Simpan Peta Verifikasi (PDF)"
                        class="w-9 h-9 flex items-center justify-center text-gray-700 hover:bg-[#29AAE1]/10 hover:text-[#29AAE1] transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Top-Right Basemap & Layer Switcher -->
            <div class="no-print absolute top-3 right-3 z-[1000]" x-data="{ open: false }">
                <button @click="open = !open" type="button" title="Ganti Basemap & Layer Peta"
                    class="w-9 h-9 bg-[#29AAE1] hover:bg-[#1E8CC0] text-white rounded-lg shadow-md flex items-center justify-center transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                </button>
                <div x-show="open" x-cloak @click.away="open = false" x-transition
                    class="absolute right-0 top-full mt-1.5 bg-white border border-gray-200 rounded-xl shadow-xl p-3 w-56 z-[1100]">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2">Basemap (Latar Peta)</p>
                    <div class="space-y-1 mb-3">
                        <button @click="setBasemap('osm'); open = false" type="button"
                            class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs transition-colors"
                            :class="activeBasemap === 'osm' ? 'bg-[#29AAE1]/15 text-[#1E8CC0] font-semibold' : 'text-gray-700 hover:bg-gray-50'">
                            <span>Peta Jalan (Standar)</span>
                            <span x-show="activeBasemap === 'osm'" class="w-2 h-2 rounded-full bg-[#29AAE1]"></span>
                        </button>
                        <button @click="setBasemap('satellite'); open = false" type="button"
                            class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs transition-colors"
                            :class="activeBasemap === 'satellite' ? 'bg-[#29AAE1]/15 text-[#1E8CC0] font-semibold' : 'text-gray-700 hover:bg-gray-50'">
                            <span>Citra Satelit</span>
                            <span x-show="activeBasemap === 'satellite'" class="w-2 h-2 rounded-full bg-[#29AAE1]"></span>
                        </button>
                        <button @click="setBasemap('light'); open = false" type="button"
                            class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs transition-colors"
                            :class="activeBasemap === 'light' ? 'bg-[#29AAE1]/15 text-[#1E8CC0] font-semibold' : 'text-gray-700 hover:bg-gray-50'">
                            <span>Peta Polos Terang</span>
                            <span x-show="activeBasemap === 'light'" class="w-2 h-2 rounded-full bg-[#29AAE1]"></span>
                        </button>
                    </div>

                    <div class="border-t border-gray-100 pt-2.5 space-y-2">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Layer Overlay</p>
                        <label class="flex items-center justify-between text-xs text-gray-700 cursor-pointer">
                            <span>Batas Wilayah (GeoJSON)</span>
                            <input type="checkbox" x-model="showBoundaries" @change="toggleBoundaries()"
                                class="rounded text-[#29AAE1] focus:ring-[#29AAE1]">
                        </label>
                        <label class="flex items-center justify-between text-xs text-gray-700 cursor-pointer">
                            <span>Tampilkan MiniMap</span>
                            <input type="checkbox" x-model="showMiniMap"
                                class="rounded text-[#29AAE1] focus:ring-[#29AAE1]">
                        </label>
                    </div>
                </div>
            </div>

            <!-- Main Leaflet Canvas -->
            <div id="main-map" class="w-full h-full"></div>

            <!-- Collapsible Legend Panel (Left Side — Exact Original Colors Preserved) -->
            <div x-show="showLegend" x-cloak x-transition
                class="no-print absolute left-14 top-16 bg-white/95 backdrop-blur-sm border border-gray-200 rounded-xl shadow-lg p-3.5 z-[999] w-48 max-h-[calc(100%-175px)] overflow-y-auto">
                <div class="flex items-center justify-between mb-2.5">
                    <h4 class="font-bold text-gray-800 text-xs uppercase tracking-wide">Legend</h4>
                    <button @click="showLegend = false" type="button" class="text-gray-400 hover:text-gray-600">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Shapes -->
                <div class="space-y-1.5 text-xs">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-3.5 h-3.5 text-gray-700 shrink-0" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z" />
                        </svg>
                        <span class="text-gray-600">Unclear</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-3.5 h-3.5 border-2 border-gray-700 rounded-full shrink-0"></div>
                        <span class="text-gray-600">IDPEL Main</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-3.5 h-3.5 bg-gray-700 rounded-full shrink-0"></div>
                        <span class="text-gray-600">Meterisasi</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-0 h-0 border-l-[6px] border-r-[6px] border-b-[11px] border-l-transparent border-r-transparent border-b-gray-700 shrink-0"></div>
                        <span class="text-gray-600">Abonemen</span>
                    </div>
                </div>

                <!-- Status -->
                <div class="border-t border-gray-100 mt-2.5 pt-2.5 space-y-1.5 text-xs">
                    <p class="text-gray-500 font-semibold text-[11px]">Status</p>
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-full bg-[#17C353] shrink-0"></div>
                        <span class="text-gray-600">Meterisasi</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-full bg-[#FBED21] border border-yellow-400 shrink-0"></div>
                        <span class="text-gray-600">Abonemen</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-full bg-[#EB2027] shrink-0"></div>
                        <span class="text-gray-600">Unclear</span>
                    </div>
                </div>

                <!-- Bulk Edit Status -->
                <div class="border-t border-gray-100 mt-2.5 pt-2.5 space-y-1.5 text-xs">
                    <p class="text-gray-500 font-semibold text-[11px]">Bulk Edit Status</p>
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-full bg-[#F97316] shrink-0"></div>
                        <span class="text-gray-600">Unclear -&gt; Meterisasi</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-full bg-[#A855F7] shrink-0"></div>
                        <span class="text-gray-600">Abodemen -&gt; Meterisasi</span>
                    </div>
                </div>

                <!-- Regional -->
                <div class="border-t border-gray-100 mt-2.5 pt-2.5 space-y-1.5 text-xs">
                    <p class="text-gray-500 font-semibold text-[11px]">Regional</p>
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-sm bg-[#B51CEC] opacity-75 shrink-0"></div>
                        <span class="text-gray-600">KAB. CIREBON</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-sm bg-[#29AAE1] opacity-75 shrink-0"></div>
                        <span class="text-gray-600">KOTA CIREBON</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-sm bg-[#17C353] opacity-75 shrink-0"></div>
                        <span class="text-gray-600">KAB. KUNINGAN</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-sm bg-[#FBED21] border border-yellow-400 opacity-85 shrink-0"></div>
                        <span class="text-gray-600">KAB. MAJALENGKA</span>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <div class="w-2.5 h-2.5 rounded-sm bg-[#EB2027] opacity-75 shrink-0"></div>
                        <span class="text-gray-600">KAB. INDRAMAYU</span>
                    </div>
                </div>
            </div>

            <!-- Bottom-Left Coordinate Verification & Pin Tool (SIMANTAB-inspired) -->
            <div x-show="showCoordTool" x-cloak x-transition
                class="no-print absolute bottom-9 left-3 z-[1000] w-[390px] max-w-[calc(100%-24px)]">

                <!-- Verification Result Card (Appears after clicking Cek & Zoom) -->
                <div x-show="coordResult" x-cloak x-transition
                    class="mb-2 bg-white border border-gray-200 rounded-xl shadow-xl p-3 text-xs">
                    <div class="flex items-start justify-between gap-2 mb-2">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                :class="coordResult?.verdict === 'match' ? 'bg-[#17C353]' : (coordResult?.verdict === 'outside' ? 'bg-[#F97316]' : (coordResult?.verdict === 'anomaly' ? 'bg-[#EB2027]' : 'bg-[#29AAE1]'))"></span>
                            <span class="font-bold text-gray-800" x-text="coordResult?.title"></span>
                        </div>
                        <button @click="clearCoordCheck()" type="button" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Region Check -->
                    <div class="px-2.5 py-1.5 rounded-lg mb-2"
                        :class="coordResult?.insideRegion ? 'bg-green-50 text-green-800 border border-green-200' : 'bg-red-50 text-[#EB2027] border border-red-200'">
                        <span class="font-semibold" x-text="coordResult?.insideRegion ? 'Wilayah: ' : 'Peringatan: '"></span>
                        <span x-text="coordResult?.areaLabel"></span>
                    </div>

                    <!-- Nearest PJU & IDPEL Cross-check -->
                    <div class="text-gray-600 space-y-1.5 mb-2.5">
                        <p x-text="coordResult?.summary"></p>

                        <!-- Nearby PJU list -->
                        <template x-if="coordResult?.nearby && coordResult.nearby.length > 0">
                            <div class="bg-gray-50 border border-gray-200 rounded-lg p-2 space-y-1 max-h-28 overflow-y-auto">
                                <p class="text-[10px] font-bold uppercase text-gray-400">PJU Terdekat (Radius 250 m)</p>
                                <template x-for="n in coordResult.nearby" :key="n.id">
                                    <div class="flex items-center justify-between gap-2 text-[11px]">
                                        <span class="truncate">
                                            <strong class="text-gray-800" x-text="n.idpel || '(Tanpa IDPEL)'"></strong>
                                            <span class="text-gray-400" x-text="' — ' + n.distance_m + ' m'"></span>
                                        </span>
                                        <button @click="openDetailById(n.id, n.koordinat_x, n.koordinat_y)" type="button"
                                            class="text-[#29AAE1] hover:underline font-medium shrink-0">
                                            Buka
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <!-- If searched IDPEL exists elsewhere in DB -->
                        <template x-if="coordResult?.idpelInDb && coordResult.idpelInDb.length > 0">
                            <div class="bg-amber-50 border border-amber-200 rounded-lg p-2 space-y-1">
                                <p class="text-[10px] font-bold uppercase text-amber-700">Lokasi IDPEL di Database</p>
                                <template x-for="dbItem in coordResult.idpelInDb.slice(0, 2)" :key="dbItem.id">
                                    <div class="flex items-center justify-between gap-2 text-[11px] text-amber-900">
                                        <span class="truncate">
                                            <strong x-text="dbItem.idpel"></strong>
                                            <span x-text="dbItem.distance_m !== null ? (' (jarak ' + formatDistance(dbItem.distance_m) + ')') : ' (tanpa koordinat)'"></span>
                                        </span>
                                        <button x-show="dbItem.koordinat_x && dbItem.koordinat_y"
                                            @click="openDetailById(dbItem.id, dbItem.koordinat_x, dbItem.koordinat_y, true)" type="button"
                                            class="text-[#29AAE1] hover:underline font-semibold shrink-0">
                                            Lihat Titik DB
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <!-- Pin Button / Inline Note Form -->
                    <div x-show="!showPinForm" class="flex items-center gap-2">
                        <button @click="openPinForm()" type="button"
                            class="flex-1 bg-[#29AAE1] hover:bg-[#1E8CC0] text-white font-semibold py-1.5 px-3 rounded-lg transition-colors flex items-center justify-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            </svg>
                            <span>Tancapkan Pin</span>
                        </button>
                    </div>

                    <div x-show="showPinForm" x-cloak class="space-y-2 pt-2 border-t border-gray-100">
                        <label class="block text-[11px] font-semibold text-gray-700">Deskripsi / Catatan Pin:</label>
                        <textarea x-model="pinNoteInput" rows="2"
                            placeholder="Contoh: IDPEL 53301 - Tidak sesuai dengan data Dishub"
                            class="w-full px-2.5 py-1.5 text-xs border border-gray-300 rounded-lg outline-none focus:border-[#29AAE1] resize-none"></textarea>
                        <div class="flex items-center justify-end gap-1.5">
                            <button @click="showPinForm = false" type="button"
                                class="px-2.5 py-1 text-xs text-gray-600 border border-gray-200 rounded-lg hover:bg-gray-50">
                                Batal
                            </button>
                            <button @click="saveVerificationPin()" type="button"
                                class="px-3 py-1 text-xs font-semibold bg-[#29AAE1] hover:bg-[#1E8CC0] text-white rounded-lg">
                                Simpan Pin
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Compact Lat / Lng / IDPEL Input Row -->
                <div class="bg-white/95 backdrop-blur-sm border border-gray-200 rounded-xl shadow-md p-2">
                    <div class="flex items-center gap-1.5">
                        <input type="text" x-model="coordLat" @keyup.enter="checkCoordinate()"
                            placeholder="Latitude (-6.73...)"
                            class="w-[106px] px-2 py-1.5 text-xs bg-gray-50 border border-gray-200 rounded-lg outline-none focus:border-[#29AAE1] focus:bg-white font-mono">
                        <input type="text" x-model="coordLng" @keyup.enter="checkCoordinate()"
                            placeholder="Longitude (108.55...)"
                            class="w-[110px] px-2 py-1.5 text-xs bg-gray-50 border border-gray-200 rounded-lg outline-none focus:border-[#29AAE1] focus:bg-white font-mono">
                        <input type="text" x-model="coordIdpel" @keyup.enter="checkCoordinate()"
                            placeholder="IDPEL (opsional)"
                            class="flex-1 min-w-0 px-2 py-1.5 text-xs bg-gray-50 border border-gray-200 rounded-lg outline-none focus:border-[#29AAE1] focus:bg-white">
                        <button @click="checkCoordinate()" :disabled="isCheckingCoord" type="button"
                            class="px-2.5 py-1.5 bg-[#29AAE1] hover:bg-[#1E8CC0] disabled:opacity-60 text-white text-xs font-semibold rounded-lg shrink-0 transition-colors">
                            <span x-text="isCheckingCoord ? '...' : 'Cek'"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bottom-Right Synchronized MiniMap Inset (SIMANTAB-inspired) -->
            <div x-show="showMiniMap" x-cloak
                class="no-print absolute bottom-6 right-3 z-[999] bg-white border-2 border-white rounded-lg shadow-lg overflow-hidden transition-all"
                :class="miniMapCollapsed ? 'w-8 h-8' : 'w-[172px] h-[122px]'">
                <div id="sipju-minimap" class="w-full h-full" x-show="!miniMapCollapsed"></div>
                <button @click="miniMapCollapsed = !miniMapCollapsed; if(!miniMapCollapsed) $nextTick(() => invalidateMiniMap())"
                    type="button" :title="miniMapCollapsed ? 'Buka MiniMap' : 'Kecilkan MiniMap'"
                    class="absolute bottom-1 right-1 z-[1005] w-6 h-6 bg-white/95 hover:bg-gray-100 border border-gray-300 rounded flex items-center justify-center text-gray-700 shadow-sm">
                    <svg class="w-3.5 h-3.5 transition-transform" :class="miniMapCollapsed ? 'rotate-180' : ''"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17l5-5-5-5M6 17l5-5-5-5" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Right Detail Sidebar (Google Maps Style — Clean Slide-In Without Darkening Map) -->
        <div x-show="selectedPoint || isLoadingDetail" x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-150"
            class="no-print w-[335px] shrink-0 bg-white shadow-2xl z-[1002] flex flex-col overflow-hidden border-l border-gray-200">

            <!-- Header: View IDPEL -->
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-200 bg-white">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="font-bold text-gray-800 text-sm truncate">
                        View <span x-text="selectedPoint?.idpel || '...'"></span>
                    </span>
                    <span x-show="selectedPoint?.is_idpel_main"
                        class="px-2 py-0.5 bg-green-100 text-green-800 text-[11px] font-bold rounded-full flex items-center gap-1 shrink-0">
                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd" />
                        </svg>
                        MAIN
                    </span>
                </div>
                <button @click="closeDetail()" type="button"
                    class="w-7 h-7 rounded-lg flex items-center justify-center text-gray-400 hover:text-[#EB2027] hover:bg-red-50 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Loading State -->
            <div x-show="isLoadingDetail && !selectedPoint" class="flex-1 flex items-center justify-center p-8 text-xs text-gray-400">
                <svg class="w-5 h-5 animate-spin text-[#29AAE1] mr-2" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                Memuat detail titik PJU...
            </div>

            <!-- Detail Content -->
            <template x-if="selectedPoint">
                <div class="flex-1 flex flex-col overflow-hidden">
                    <!-- Photo / Carousel Section -->
                    <div class="relative h-44 bg-gray-100 flex items-center justify-center overflow-hidden shrink-0">
                        <template x-if="relatedPhotos.length > 0">
                            <div class="relative w-full h-full">
                                <img :src="getPhotoUrl(relatedPhotos[currentPhotoIndex]?.photo)"
                                    class="w-full h-full object-cover"
                                    :alt="'Photo ' + selectedPoint.idpel">
                                <template x-if="relatedPhotos.length > 1">
                                    <div>
                                        <button @click="prevPhoto()" type="button"
                                            class="absolute left-2 top-1/2 -translate-y-1/2 w-7 h-7 bg-white/85 hover:bg-white rounded-full flex items-center justify-center shadow">
                                            <svg class="w-4 h-4 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                            </svg>
                                        </button>
                                        <button @click="nextPhoto()" type="button"
                                            class="absolute right-2 top-1/2 -translate-y-1/2 w-7 h-7 bg-white/85 hover:bg-white rounded-full flex items-center justify-center shadow">
                                            <svg class="w-4 h-4 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                            </svg>
                                        </button>
                                        <div class="absolute bottom-2 left-1/2 -translate-x-1/2 bg-black/55 text-white text-[11px] px-2 py-0.5 rounded-full">
                                            <span x-text="(currentPhotoIndex + 1) + ' / ' + relatedPhotos.length"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="relatedPhotos.length === 0">
                            <div class="flex flex-col items-center gap-1.5 text-gray-400 p-4 text-center">
                                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-xs font-medium">Not Visually Identified</span>
                                <span class="text-[11px] text-gray-400">Belum ada foto dokumentasi</span>
                            </div>
                        </template>
                    </div>

                    <!-- Info Table -->
                    <div class="flex-1 overflow-y-auto p-4 text-sm relative">
                        <img src="{{ asset('images/pln-sipju-logo.png') }}"
                            class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 w-44 opacity-20 pointer-events-none">

                        <table class="w-full relative z-10 text-[13px]">
                            <tr class="h-8 border-b border-gray-100/80">
                                <td class="text-gray-500 w-28 py-1">No ID Pel</td>
                                <td class="w-3 text-gray-400">:</td>
                                <td class="text-gray-800 font-semibold py-1" x-text="selectedPoint?.idpel || '-'"></td>
                            </tr>
                            <tr class="h-8 border-b border-gray-100/80">
                                <td class="text-gray-500 py-1">Nama</td>
                                <td class="text-gray-400">:</td>
                                <td class="text-gray-800 py-1" x-text="selectedPoint?.nama || '-'"></td>
                            </tr>
                            <tr class="h-8 border-b border-gray-100/80">
                                <td class="text-gray-500 py-1">Tarif / Daya</td>
                                <td class="text-gray-400">:</td>
                                <td class="text-[#29AAE1] font-medium py-1"
                                    x-text="(selectedPoint?.tarif || '-') + ' / ' + (selectedPoint?.daya || '-') + ' VA'"></td>
                            </tr>
                            <tr class="h-8 border-b border-gray-100/80">
                                <td class="text-gray-500 py-1">Dishub Regional</td>
                                <td class="text-gray-400">:</td>
                                <td class="text-[#29AAE1] font-medium py-1" x-text="getWilayahDishub(selectedPoint)"></td>
                            </tr>
                            <tr class="h-8 border-b border-gray-100/80">
                                <td class="text-gray-500 py-1 align-top">Alamat</td>
                                <td class="text-gray-400 align-top pt-1">:</td>
                                <td class="text-[#29AAE1] py-1" x-text="getAlamat(selectedPoint)"></td>
                            </tr>
                            <tr class="h-8 border-b border-gray-100/80">
                                <td class="text-gray-500 py-1">Status Meter</td>
                                <td class="text-gray-400">:</td>
                                <td class="font-bold py-1"
                                    :class="selectedPoint?.kdam === 'M' ? 'text-[#17C353]' : selectedPoint?.kdam === 'A' ? 'text-yellow-500' : 'text-[#EB2027]'"
                                    x-text="selectedPoint?.kdam === 'M' ? 'Meterisasi' : selectedPoint?.kdam === 'A' ? 'Abonemen' : 'Unclear'">
                                </td>
                            </tr>
                            <tr class="h-8 border-b border-gray-100/80">
                                <td class="text-gray-500 py-1">No Meter</td>
                                <td class="text-gray-400">:</td>
                                <td class="text-[#29AAE1] py-1" x-text="getNoMeter(selectedPoint)"></td>
                            </tr>
                            <tr class="h-8 border-b border-gray-100/80">
                                <td class="text-gray-500 py-1">Jumlah Lampu</td>
                                <td class="text-gray-400">:</td>
                                <td class="text-[#EB2027] font-bold py-1" x-text="selectedJumlahLampu"></td>
                            </tr>
                            <tr class="h-8 border-b border-gray-100/80">
                                <td class="text-gray-500 py-1">Data Gardu</td>
                                <td class="text-gray-400">:</td>
                                <td class="text-[#29AAE1] py-1" x-text="getGardu(selectedPoint)"></td>
                            </tr>
                            <tr class="h-8">
                                <td class="text-gray-500 py-1">Titik Koordinat</td>
                                <td class="text-gray-400">:</td>
                                <td class="py-1">
                                    <a :href="'https://www.google.com/maps?q=' + selectedPoint?.koordinat_x + ',' + selectedPoint?.koordinat_y"
                                        target="_blank" rel="noopener noreferrer"
                                        class="font-mono text-xs text-[#29AAE1] hover:underline"
                                        x-text="Number(selectedPoint?.koordinat_x || 0).toFixed(6) + ', ' + Number(selectedPoint?.koordinat_y || 0).toFixed(6)">
                                    </a>
                                </td>
                            </tr>
                        </table>

                        <!-- Action Buttons -->
                        <div class="mt-4 pt-3 border-t border-gray-100 space-y-2 relative z-10">
                            <a :href="'https://www.google.com/maps/place/' + selectedPoint?.koordinat_x + ',' + selectedPoint?.koordinat_y + '/@' + selectedPoint?.koordinat_x + ',' + selectedPoint?.koordinat_y + ',18z'"
                                target="_blank" rel="noopener noreferrer"
                                class="flex items-center justify-center gap-2 w-full bg-[#29AAE1] hover:bg-[#1E8CC0] text-white text-xs font-semibold py-2.5 px-4 rounded-lg transition-colors">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>View in Google Maps</span>
                            </a>
                            <button @click="prefillCoordCheckFromSelected()" type="button"
                                class="flex items-center justify-center gap-1.5 w-full bg-white hover:bg-[#29AAE1]/10 text-[#1E8CC0] border border-[#29AAE1] text-xs font-semibold py-2 px-4 rounded-lg transition-colors">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 4v16m8-8H4" />
                                </svg>
                                <span>Tandai Koordinat Ini dengan Pin</span>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- Print-Only Verification Pins Table -->
        <div class="hidden print-only-footer w-full bg-white border-t border-gray-300 px-6 py-3"
            x-show="verificationPins.length > 0">
            <h3 class="text-xs font-bold text-gray-800 mb-2">Daftar Pin Verifikasi Koordinat</h3>
            <table class="w-full text-[11px] border-collapse border border-gray-300">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="border border-gray-300 px-2 py-1 text-left w-8">No</th>
                        <th class="border border-gray-300 px-2 py-1 text-left">Catatan / Deskripsi</th>
                        <th class="border border-gray-300 px-2 py-1 text-left">Wilayah</th>
                        <th class="border border-gray-300 px-2 py-1 text-left">Koordinat (Lat, Lng)</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(pin, idx) in verificationPins" :key="pin.id">
                        <tr>
                            <td class="border border-gray-300 px-2 py-1" x-text="idx + 1"></td>
                            <td class="border border-gray-300 px-2 py-1 font-medium" x-text="pin.note"></td>
                            <td class="border border-gray-300 px-2 py-1" x-text="pin.areaLabel"></td>
                            <td class="border border-gray-300 px-2 py-1 font-mono"
                                x-text="pin.lat.toFixed(6) + ', ' + pin.lng.toFixed(6)"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    @push('scripts')
        <script>
            // Keep Leaflet instances outside Alpine's reactive Proxy for 60fps performance
            const _sipjuMap = {
                map: null,
                miniMap: null,
                miniRect: null,
                baseLayers: {},
                activeTileLayer: null,
                clusterGroup: null,
                lineLayer: null,
                pinLayer: null,
                checkMarker: null,
                checkCircle: null,
                kabLayer: null,
                kecLayer: null,
                desaGroup: null,
                desaCache: {},        // slug -> FeatureCollection
                desaLayers: {},       // slug -> L.GeoJSON
                kabGeo: null,
                kecGeo: null,
                fullBounds: null,
                activeHighlightLayer: null,
                allPointsRaw: [],
            };

            function normalizeAreaKey(val) {
                if (!val) return '';
                let v = String(val).toUpperCase().trim();
                v = v.replace(/^(KABUPATEN|KAB\.?|KOTA|KECAMATAN|KEC\.?|KELURAHAN|KEL\.?|DESA|DS\.?)\s+/, '');
                return v.replace(/[^A-Z0-9]/g, '');
            }

            // Ray-casting point-in-polygon for GeoJSON Polygon / MultiPolygon
            function pointInRing(lng, lat, ring) {
                let inside = false;
                for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
                    const xi = ring[i][0], yi = ring[i][1];
                    const xj = ring[j][0], yj = ring[j][1];
                    const intersect = ((yi > lat) !== (yj > lat)) &&
                        (lng < ((xj - xi) * (lat - yi)) / ((yj - yi) || 1e-12) + xi);
                    if (intersect) inside = !inside;
                }
                return inside;
            }

            function pointInGeometry(lng, lat, geom) {
                if (!geom) return false;
                if (geom.type === 'Polygon') {
                    if (!pointInRing(lng, lat, geom.coordinates[0])) return false;
                    for (let h = 1; h < geom.coordinates.length; h++) {
                        if (pointInRing(lng, lat, geom.coordinates[h])) return false;
                    }
                    return true;
                }
                if (geom.type === 'MultiPolygon') {
                    for (const poly of geom.coordinates) {
                        if (pointInRing(lng, lat, poly[0])) {
                            let inHole = false;
                            for (let h = 1; h < poly.length; h++) {
                                if (pointInRing(lng, lat, poly[h])) {
                                    inHole = true;
                                    break;
                                }
                            }
                            if (!inHole) return true;
                        }
                    }
                }
                return false;
            }

            function mapPage() {
                return {
                    // Filters & UI state
                    isLoading: false,
                    isLoadingDetail: false,
                    searchQuery: '',
                    selectedRegion: null,
                    selectedKecamatan: null,
                    selectedDesa: null,
                    selectedStatus: null,
                    selectedDaya: null,
                    filterRegionAPI: null,
                    filterStatusAPI: null,
                    filterDayaAPI: null,
                    showOnlyWithPhoto: false,
                    showPinsOnly: false,
                    showLegend: true,
                    showCoordTool: true,
                    showBoundaries: true,
                    showMiniMap: true,
                    miniMapCollapsed: false,
                    activeBasemap: 'osm',
                    isFullscreen: false,
                    printTimestamp: '',

                    // Data state
                    stats: { total: 0, M: 0, A: 0, U: 0 },
                    wilayahIndex: [],
                    areaCounts: { kabupaten: {}, kecamatan: {}, desa: {} },

                    // Selected point detail
                    selectedPoint: null,
                    selectedJumlahLampu: 1,
                    relatedPhotos: [],
                    currentPhotoIndex: 0,

                    // Coordinate verifier & Verification pins
                    coordLat: '',
                    coordLng: '',
                    coordIdpel: '',
                    isCheckingCoord: false,
                    coordResult: null,
                    showPinForm: false,
                    pinNoteInput: '',
                    verificationPins: [],

                    // Exact original SIPJU region colors (unchanged)
                    regions: [
                        { name: 'KAB. CIREBON', label: 'Kab. Cirebon', slug: 'kab_cirebon', color: '#B51CEC' },
                        { name: 'KOTA CIREBON', label: 'Kota Cirebon', slug: 'kota_cirebon', color: '#29AAE1' },
                        { name: 'KAB. INDRAMAYU', label: 'Indramayu', slug: 'kab_indramayu', color: '#EB2027' },
                        { name: 'MAJALENGKA', label: 'Majalengka', slug: 'kab_majalengka', color: '#FBED21' },
                        { name: 'KAB. KUNINGAN', label: 'Kuningan', slug: 'kab_kuningan', color: '#17C353' }
                    ],

                    async init() {
                        if (_sipjuMap.map) return;
                        const container = document.getElementById('main-map');
                        if (!container || container._leaflet_id) return;

                        // Restore saved verification pins
                        this.loadSavedPins();

                        // Create Leaflet Map (custom left toolbar replaces default zoomControl)
                        const map = L.map('main-map', {
                            zoomControl: false,
                            preferCanvas: true,
                            minZoom: 5,
                            maxZoom: 19,
                        }).setView([-6.7320, 108.45], 10);
                        _sipjuMap.map = map;

                        // Basemap Tile Layers (100% free, zero API keys)
                        _sipjuMap.baseLayers = {
                            osm: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                attribution: '&copy; OpenStreetMap contributors',
                                maxZoom: 19,
                            }),
                            satellite: L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                                attribution: 'Tiles &copy; Esri',
                                maxZoom: 19,
                            }),
                            light: L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                                attribution: '&copy; OpenStreetMap &copy; CARTO',
                                maxZoom: 19,
                            }),
                        };
                        _sipjuMap.activeTileLayer = _sipjuMap.baseLayers.osm.addTo(map);

                        // Scale Bar (bottom-left like SIMANTAB)
                        L.control.scale({ position: 'bottomleft', imperial: false, maxWidth: 130 }).addTo(map);

                        // Dedicated panes so administrative borders stay cleanly below markers/pins
                        map.createPane('boundariesPane');
                        map.getPane('boundariesPane').style.zIndex = 360;
                        map.createPane('desaPane');
                        map.getPane('desaPane').style.zIndex = 370;
                        map.createPane('kabBorderPane');
                        map.getPane('kabBorderPane').style.zIndex = 380;
                        map.getPane('kabBorderPane').style.pointerEvents = 'none';
                        map.createPane('linesPane');
                        map.getPane('linesPane').style.zIndex = 410;
                        map.createPane('pinsPane');
                        map.getPane('pinsPane').style.zIndex = 650;

                        _sipjuMap.desaGroup = L.layerGroup().addTo(map);
                        _sipjuMap.lineLayer = L.layerGroup().addTo(map);
                        _sipjuMap.pinLayer = L.layerGroup().addTo(map);

                        this.initClusterGroup();
                        this.initMiniMap();
                        this.renderSavedPins();

                        // Track fullscreen state
                        document.addEventListener('fullscreenchange', () => {
                            this.isFullscreen = !!document.fullscreenElement;
                            setTimeout(() => {
                                _sipjuMap.map?.invalidateSize();
                                this.invalidateMiniMap();
                            }, 150);
                        });

                        // Auto show/hide Desa boundaries based on zoom level (>= 12)
                        map.on('zoomend moveend', () => {
                            this.syncDesaLayerVisibility();
                            this.syncMiniMap();
                        });

                        // Load GeoJSON boundaries, area counts, and compact markers in parallel
                        await Promise.all([
                            this.loadBoundaries(),
                            this.loadAreaCounts(),
                            this.reloadMarkers(),
                        ]);
                    },

                    initClusterGroup() {
                        const self = this;
                        if (_sipjuMap.clusterGroup && _sipjuMap.map) {
                            _sipjuMap.map.removeLayer(_sipjuMap.clusterGroup);
                        }

                        _sipjuMap.clusterGroup = L.markerClusterGroup({
                            chunkedLoading: true,
                            chunkInterval: 40,
                            chunkDelay: 10,
                            maxClusterRadius: 54,
                            showCoverageOnHover: true,
                            spiderfyOnMaxZoom: true,
                            disableClusteringAtZoom: 16,
                            polygonOptions: {
                                color: '#29AAE1',
                                weight: 1.5,
                                fillColor: '#29AAE1',
                                fillOpacity: 0.14,
                            },
                            iconCreateFunction(cluster) {
                                const count = cluster.getChildCount();
                                let size = 34;
                                if (count >= 500) size = 50;
                                else if (count >= 100) size = 44;
                                else if (count >= 20) size = 38;

                                // Default (no status filter): Orange; with Status filter: match SIPJU status color
                                let themeClass = 'sipju-cluster-orange';
                                if (self.filterStatusAPI === 'M') themeClass = 'sipju-cluster-green';
                                else if (self.filterStatusAPI === 'A') themeClass = 'sipju-cluster-yellow';
                                else if (self.filterStatusAPI === 'unclear') themeClass = 'sipju-cluster-red';

                                return L.divIcon({
                                    html: `<div class="sipju-cluster-wrap ${themeClass}" style="width:${size}px;height:${size}px;">
                                        <span class="sipju-cluster-pulse"></span>
                                        <span class="sipju-cluster-core">${count >= 1000 ? (count / 1000).toFixed(1) + 'k' : count}</span>
                                    </div>`,
                                    className: 'sipju-cluster-icon',
                                    iconSize: L.point(size, size),
                                });
                            },
                        });

                        if (!this.showPinsOnly) {
                            _sipjuMap.clusterGroup.addTo(_sipjuMap.map);
                        }
                    },

                    initMiniMap() {
                        const miniEl = document.getElementById('sipju-minimap');
                        if (!miniEl || _sipjuMap.miniMap) return;
                        const mini = L.map('sipju-minimap', {
                            attributionControl: false,
                            zoomControl: false,
                            dragging: false,
                            touchZoom: false,
                            scrollWheelZoom: false,
                            doubleClickZoom: false,
                            boxZoom: false,
                            keyboard: false,
                        }).setView([-6.7320, 108.45], 6);

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 12,
                        }).addTo(mini);

                        _sipjuMap.miniMap = mini;
                        _sipjuMap.miniRect = L.rectangle(_sipjuMap.map.getBounds(), {
                            color: '#EB2027',
                            weight: 1.5,
                            fillColor: '#29AAE1',
                            fillOpacity: 0.18,
                        }).addTo(mini);

                        mini.on('click', (e) => {
                            _sipjuMap.map?.panTo(e.latlng);
                        });
                    },

                    syncMiniMap() {
                        if (!_sipjuMap.miniMap || !_sipjuMap.map || this.miniMapCollapsed) return;
                        const bounds = _sipjuMap.map.getBounds();
                        _sipjuMap.miniRect?.setBounds(bounds);
                        const z = Math.max(5, Math.min(9, _sipjuMap.map.getZoom() - 4));
                        _sipjuMap.miniMap.setView(_sipjuMap.map.getCenter(), z, { animate: false });
                    },

                    invalidateMiniMap() {
                        if (_sipjuMap.miniMap) {
                            _sipjuMap.miniMap.invalidateSize();
                            this.syncMiniMap();
                        }
                    },

                    async loadBoundaries() {
                        try {
                            const [kabRes, kecRes, idxRes] = await Promise.all([
                                fetch('/geojson/kabupaten.geojson'),
                                fetch('/geojson/kecamatan.geojson'),
                                fetch('/geojson/wilayah_index.json'),
                            ]);

                            if (!kabRes.ok || !kecRes.ok || !idxRes.ok) return;

                            const [kabGeo, kecGeo, idxData] = await Promise.all([
                                kabRes.json(),
                                kecRes.json(),
                                idxRes.json(),
                            ]);

                            _sipjuMap.kabGeo = kabGeo;
                            _sipjuMap.kecGeo = kecGeo;
                            this.wilayahIndex = idxData;

                            // Outer Kabupaten/Kota borders (thick GIS dashed line like SIMANTAB)
                            _sipjuMap.kabLayer = L.geoJSON(kabGeo, {
                                pane: 'kabBorderPane',
                                interactive: false,
                                style: {
                                    color: '#1F2937',
                                    weight: 2.2,
                                    dashArray: '8, 4, 2, 4',
                                    fillColor: '#F8FAFC',
                                    fillOpacity: 0.14,
                                },
                            }).addTo(_sipjuMap.map);

                            _sipjuMap.fullBounds = _sipjuMap.kabLayer.getBounds();
                            if (_sipjuMap.fullBounds && _sipjuMap.fullBounds.isValid()) {
                                _sipjuMap.map.fitBounds(_sipjuMap.fullBounds, { padding: [24, 24] });
                            }

                            // Kecamatan polygons with SIPJU light-blue (#29AAE1) hover highlight + PJU count tooltip
                            const self = this;
                            _sipjuMap.kecLayer = L.geoJSON(kecGeo, {
                                pane: 'boundariesPane',
                                style: {
                                    color: '#4B5563',
                                    weight: 1.0,
                                    dashArray: '4, 4',
                                    fillColor: '#FFFFFF',
                                    fillOpacity: 0.05,
                                },
                                onEachFeature(feature, layer) {
                                    const p = feature.properties;
                                    layer.on({
                                        mouseover(e) {
                                            if (_sipjuMap.map.getZoom() >= 12 && self.showBoundaries) return;
                                            const cnt = self.getKecCount(p.r, p.d);
                                            e.target.setStyle({
                                                color: '#29AAE1',
                                                weight: 2.6,
                                                dashArray: '',
                                                fillColor: '#29AAE1',
                                                fillOpacity: 0.16,
                                            });
                                            e.target.bringToFront();
                                            e.target.bindTooltip(
                                                `<div class="sipju-area-tip"><strong>Kec. ${p.d}</strong><br><span class="text-gray-500">${p.rl}</span> · <span style="color:#29AAE1;font-weight:700">${cnt.toLocaleString('id-ID')} PJU</span></div>`,
                                                { sticky: true, direction: 'top', opacity: 0.96 }
                                            ).openTooltip(e.latlng);
                                        },
                                        mouseout(e) {
                                            if (_sipjuMap.activeHighlightLayer !== e.target) {
                                                _sipjuMap.kecLayer.resetStyle(e.target);
                                            }
                                            e.target.closeTooltip();
                                        },
                                        click() {
                                            if (_sipjuMap.map.getZoom() < 12) {
                                                self.filterByKecamatan(p.d, p.r);
                                            }
                                        },
                                    });
                                },
                            }).addTo(_sipjuMap.map);
                        } catch (e) {
                            console.error('Error loading GeoJSON boundaries:', e);
                        }
                    },

                    async ensureDesaLoaded(slug) {
                        if (!slug) return null;
                        if (_sipjuMap.desaCache[slug]) return _sipjuMap.desaCache[slug];
                        try {
                            const res = await fetch(`/geojson/desa/${slug}.geojson`);
                            if (!res.ok) return null;
                            const gj = await res.json();
                            _sipjuMap.desaCache[slug] = gj;
                            return gj;
                        } catch (e) {
                            console.error('Failed loading desa geojson:', slug, e);
                            return null;
                        }
                    },

                    async syncDesaLayerVisibility() {
                        if (!_sipjuMap.map || !_sipjuMap.desaGroup) return;
                        if (!this.showBoundaries) {
                            _sipjuMap.desaGroup.clearLayers();
                            return;
                        }

                        const zoom = _sipjuMap.map.getZoom();
                        const shouldShowDesa = zoom >= 12 || !!this.selectedKecamatan || !!this.selectedDesa;

                        if (!shouldShowDesa) {
                            _sipjuMap.desaGroup.clearLayers();
                            return;
                        }

                        // Determine which kabupaten slugs intersect the current viewport (or selected region)
                        const mapBounds = _sipjuMap.map.getBounds();
                        const targetSlugs = [];
                        for (const reg of this.wilayahIndex) {
                            if (this.filterRegionAPI && reg.r !== this.filterRegionAPI) continue;
                            const b = reg.b; // [minLat, minLng, maxLat, maxLng]
                            const regBounds = L.latLngBounds([b[0], b[1]], [b[2], b[3]]);
                            if (mapBounds.intersects(regBounds) || reg.r === this.filterRegionAPI) {
                                targetSlugs.push(reg.s);
                            }
                        }

                        // Remove layers for slugs no longer in view
                        for (const [slug, layer] of Object.entries(_sipjuMap.desaLayers)) {
                            if (!targetSlugs.includes(slug) && _sipjuMap.desaGroup.hasLayer(layer)) {
                                _sipjuMap.desaGroup.removeLayer(layer);
                            }
                        }

                        const self = this;
                        for (const slug of targetSlugs) {
                            if (!_sipjuMap.desaLayers[slug]) {
                                const gj = await this.ensureDesaLoaded(slug);
                                if (!gj) continue;
                                _sipjuMap.desaLayers[slug] = L.geoJSON(gj, {
                                    pane: 'desaPane',
                                    style: {
                                        color: '#6B7280',
                                        weight: 0.85,
                                        dashArray: '2, 3',
                                        fillColor: '#FFFFFF',
                                        fillOpacity: 0.03,
                                    },
                                    onEachFeature(feature, layer) {
                                        const p = feature.properties;
                                        layer.on({
                                            mouseover(e) {
                                                const cnt = self.getDesaCount(p.r, p.d, p.v);
                                                e.target.setStyle({
                                                    color: '#29AAE1',
                                                    weight: 2.3,
                                                    dashArray: '',
                                                    fillColor: '#29AAE1',
                                                    fillOpacity: 0.18,
                                                });
                                                e.target.bringToFront();
                                                e.target.bindTooltip(
                                                    `<div class="sipju-area-tip"><strong>Desa ${p.v}</strong><br><span class="text-gray-500">Kec. ${p.d}, ${p.rl}</span><br><span style="color:#29AAE1;font-weight:700">${cnt.toLocaleString('id-ID')} titik PJU</span></div>`,
                                                    { sticky: true, direction: 'top', opacity: 0.97 }
                                                ).openTooltip(e.latlng);
                                            },
                                            mouseout(e) {
                                                if (_sipjuMap.activeHighlightLayer !== e.target) {
                                                    _sipjuMap.desaLayers[slug]?.resetStyle(e.target);
                                                }
                                                e.target.closeTooltip();
                                            },
                                        });
                                    },
                                });
                            }
                            if (!_sipjuMap.desaGroup.hasLayer(_sipjuMap.desaLayers[slug])) {
                                _sipjuMap.desaGroup.addLayer(_sipjuMap.desaLayers[slug]);
                            }
                        }
                    },

                    toggleBoundaries() {
                        if (!_sipjuMap.map) return;
                        if (this.showBoundaries) {
                            if (_sipjuMap.kabLayer && !_sipjuMap.map.hasLayer(_sipjuMap.kabLayer)) _sipjuMap.kabLayer.addTo(_sipjuMap.map);
                            if (_sipjuMap.kecLayer && !_sipjuMap.map.hasLayer(_sipjuMap.kecLayer)) _sipjuMap.kecLayer.addTo(_sipjuMap.map);
                            this.syncDesaLayerVisibility();
                        } else {
                            if (_sipjuMap.kabLayer) _sipjuMap.map.removeLayer(_sipjuMap.kabLayer);
                            if (_sipjuMap.kecLayer) _sipjuMap.map.removeLayer(_sipjuMap.kecLayer);
                            _sipjuMap.desaGroup?.clearLayers();
                        }
                    },

                    async loadAreaCounts() {
                        try {
                            const params = new URLSearchParams({
                                status: this.filterStatusAPI || '',
                                daya: this.filterDayaAPI || '',
                                withPhoto: this.showOnlyWithPhoto ? '1' : '0',
                            });
                            const res = await fetch(`/api/map/area-counts?${params.toString()}`);
                            if (res.ok) {
                                this.areaCounts = await res.json();
                            }
                        } catch (e) {
                            console.error('Area counts error:', e);
                        }
                    },

                    getKabCount(regKey) {
                        return (this.areaCounts.kabupaten && this.areaCounts.kabupaten[regKey]) || 0;
                    },

                    getKecCount(regKey, distName) {
                        const k = `${regKey}|${normalizeAreaKey(distName)}`;
                        return (this.areaCounts.kecamatan && this.areaCounts.kecamatan[k]) || 0;
                    },

                    getDesaCount(regKey, distName, villName) {
                        const k = `${regKey}|${normalizeAreaKey(distName)}|${normalizeAreaKey(villName)}`;
                        return (this.areaCounts.desa && this.areaCounts.desa[k]) || 0;
                    },

                    filteredKecamatanList(q) {
                        const query = (q || '').trim().toLowerCase();
                        const list = [];
                        for (const reg of this.wilayahIndex) {
                            if (this.filterRegionAPI && reg.r !== this.filterRegionAPI) continue;
                            for (const dist of reg.districts) {
                                if (!query || dist.d.toLowerCase().includes(query) || reg.rl.toLowerCase().includes(query)) {
                                    list.push({ r: reg.r, rl: reg.rl, s: reg.s, d: dist.d, b: dist.b });
                                }
                            }
                        }
                        return list;
                    },

                    filteredDesaList(q) {
                        if (!this.selectedKecamatan) return [];
                        const query = (q || '').trim().toLowerCase();
                        for (const reg of this.wilayahIndex) {
                            if (this.filterRegionAPI && reg.r !== this.filterRegionAPI) continue;
                            const dist = reg.districts.find(x => x.d === this.selectedKecamatan);
                            if (dist) {
                                return dist.v.filter(v => !query || v.n.toLowerCase().includes(query));
                            }
                        }
                        return [];
                    },

                    async reloadMarkers() {
                        this.isLoading = true;
                        try {
                            const params = new URLSearchParams({
                                withPhoto: this.showOnlyWithPhoto ? '1' : '0',
                                region: this.filterRegionAPI || '',
                                kecamatan: this.selectedKecamatan || '',
                                desa: this.selectedDesa || '',
                                status: this.filterStatusAPI || '',
                                search: this.searchQuery || '',
                                daya: this.filterDayaAPI || '',
                            });

                            const res = await fetch(`/api/pju-markers-lite?${params.toString()}`);
                            if (!res.ok) throw new Error('HTTP ' + res.status);
                            const payload = await res.json();

                            this.stats = payload.stats || { total: 0, M: 0, A: 0, U: 0 };
                            _sipjuMap.allPointsRaw = payload.points || [];

                            this.renderMarkers();
                        } catch (e) {
                            console.error('Error loading markers:', e);
                        } finally {
                            this.isLoading = false;
                        }
                    },

                    buildMarkerIcon(kdam, isMain, colorCode) {
                        let color = kdam === 'M' ? '#17C353' : (kdam === 'A' ? '#FBED21' : '#EB2027');
                        if (colorCode === 1) color = '#F97316';
                        else if (colorCode === 2) color = '#A855F7';

                        let html;
                        if (isMain) {
                            html = `<div style="width:14px;height:14px;background:#fff;border-radius:50%;border:3px solid ${color};box-shadow:0 0 0 2px ${color};"></div>`;
                        } else if (kdam === 'U') {
                            html = `<svg width="15" height="15" viewBox="0 0 24 24" fill="${color}" stroke="#ffffff" stroke-width="1.2"><path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"/></svg>`;
                        } else if (kdam === 'A') {
                            html = `<div style="width:0;height:0;border-left:7px solid transparent;border-right:7px solid transparent;border-bottom:13px solid ${color};filter:drop-shadow(0 0 1px rgba(0,0,0,0.45));"></div>`;
                        } else {
                            html = `<div style="width:12px;height:12px;background:${color};border-radius:50%;border:2px solid #ffffff;box-shadow:0 1px 3px rgba(0,0,0,0.35);"></div>`;
                        }
                        return L.divIcon({
                            html,
                            className: 'custom-marker',
                            iconSize: [15, 15],
                            iconAnchor: [7, 7],
                        });
                    },

                    renderMarkers() {
                        // Recreate cluster group so cluster colors immediately match filterStatusAPI
                        this.initClusterGroup();
                        _sipjuMap.lineLayer?.clearLayers();

                        const iconCache = {};
                        const markersToAdd = [];
                        const self = this;

                        for (const pt of _sipjuMap.allPointsRaw) {
                            // [id, lat, lng, kdam, isMain, colorCode, hasPhoto, idpel]
                            const [id, lat, lng, kdam, isMain, colorCode, hasPhoto, idpel] = pt;
                            const iconKey = `${kdam}_${isMain}_${colorCode}`;
                            if (!iconCache[iconKey]) {
                                iconCache[iconKey] = this.buildMarkerIcon(kdam, isMain, colorCode);
                            }

                            const m = L.marker([lat, lng], { icon: iconCache[iconKey] });
                            m._pjuId = id;
                            m._pjuIdpel = idpel;
                            m.on('click', () => {
                                self.openDetailById(id, lat, lng, false);
                            });
                            markersToAdd.push(m);
                        }

                        if (markersToAdd.length > 0) {
                            _sipjuMap.clusterGroup.addLayers(markersToAdd);
                        }
                    },

                    async openDetailById(id, lat, lng, flyToPoint = false) {
                        this.isLoadingDetail = true;
                        _sipjuMap.lineLayer?.clearLayers();

                        if (flyToPoint && lat && lng) {
                            _sipjuMap.map?.setView([lat, lng], Math.max(_sipjuMap.map.getZoom(), 16));
                        }

                        try {
                            const res = await fetch(`/api/pju-markers/detail/${id}`);
                            if (!res.ok) throw new Error('Detail load failed');
                            const data = await res.json();

                            this.selectedPoint = data.point;
                            this.selectedJumlahLampu = data.jumlah_lampu || 1;
                            this.relatedPhotos = data.related_photos || [];
                            this.currentPhotoIndex = 0;

                            // Draw connecting lines for same IDPEL (Main -> branches)
                            this.drawIdpelConnections(data.connected_points || []);

                            // Show crisp non-blocking Google-Maps-style mini popup on the marker
                            const p = data.point;
                            const pLat = parseFloat(p.koordinat_x);
                            const pLng = parseFloat(p.koordinat_y);
                            if (!isNaN(pLat) && !isNaN(pLng)) {
                                const statusLabel = p.kdam === 'M' ? 'Meterisasi' : (p.kdam === 'A' ? 'Abonemen' : 'Unclear');
                                const statusColor = p.kdam === 'M' ? '#17C353' : (p.kdam === 'A' ? '#CA8A04' : '#EB2027');
                                const areaText = [p.nama_kelurahan, p.nama_kecamatan, p.nama_kabupaten].filter(Boolean).join(', ') || '-';
                                const popupHtml = `
                                    <div style="min-width:205px;font-family:inherit;">
                                        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:4px;">
                                            <strong style="font-size:12px;color:#1F2937;">IDPEL ${p.idpel || '-'}</strong>
                                            <span style="font-size:10px;font-weight:700;color:${statusColor};background:#F3F4F6;padding:1px 6px;border-radius:999px;">${statusLabel}</span>
                                        </div>
                                        <div style="font-size:11px;color:#6B7280;margin-bottom:6px;">${areaText}</div>
                                        <div style="display:flex;justify-content:space-between;font-size:11px;border-top:1px solid #F3F4F6;padding-top:5px;">
                                            <span style="color:#6B7280;">Lampu: <strong style="color:#1F2937;">${this.selectedJumlahLampu}</strong></span>
                                            <span style="color:#29AAE1;font-weight:600;">${p.daya ? p.daya + ' VA' : '-'}</span>
                                        </div>
                                    </div>`;
                                L.popup({ closeButton: true, offset: [0, -8], maxWidth: 260 })
                                    .setLatLng([pLat, pLng])
                                    .setContent(popupHtml)
                                    .openOn(_sipjuMap.map);
                            }
                        } catch (e) {
                            console.error('Error loading detail:', e);
                        } finally {
                            this.isLoadingDetail = false;
                        }
                    },

                    drawIdpelConnections(points) {
                        if (!_sipjuMap.lineLayer || !points || points.length < 2) return;
                        const kdam = points[0]?.kdam;
                        const lineColor = kdam === 'M' ? '#17C353' : (kdam === 'A' ? '#FBED21' : '#EB2027');
                        const mainPt = points.find(p => p.is_idpel_main);
                        const branches = points.filter(p => !p.is_idpel_main);

                        if (mainPt && branches.length > 0) {
                            branches.forEach(b => {
                                L.polyline([[mainPt.lat, mainPt.lng], [b.lat, b.lng]], {
                                    pane: 'linesPane',
                                    color: lineColor,
                                    weight: 2.5,
                                    opacity: 0.85,
                                    dashArray: '5, 4',
                                }).addTo(_sipjuMap.lineLayer);
                            });
                        } else {
                            L.polyline(points.map(p => [p.lat, p.lng]), {
                                pane: 'linesPane',
                                color: lineColor,
                                weight: 2.5,
                                opacity: 0.85,
                                dashArray: '5, 4',
                            }).addTo(_sipjuMap.lineLayer);
                        }
                    },

                    closeDetail() {
                        this.selectedPoint = null;
                        this.relatedPhotos = [];
                        _sipjuMap.lineLayer?.clearLayers();
                        _sipjuMap.map?.closePopup();
                    },

                    nextPhoto() {
                        if (this.relatedPhotos.length > 0) {
                            this.currentPhotoIndex = (this.currentPhotoIndex + 1) % this.relatedPhotos.length;
                        }
                    },

                    prevPhoto() {
                        if (this.relatedPhotos.length > 0) {
                            this.currentPhotoIndex = (this.currentPhotoIndex - 1 + this.relatedPhotos.length) % this.relatedPhotos.length;
                        }
                    },

                    // --- Search & Filters ---
                    async searchIdpel() {
                        const q = (this.searchQuery || '').trim();
                        if (!q) {
                            await this.reloadMarkers();
                            return;
                        }

                        // Check in loaded points first
                        const localHit = _sipjuMap.allPointsRaw.find(p => p[7] === q) ||
                            _sipjuMap.allPointsRaw.find(p => p[7] && p[7].toLowerCase().includes(q.toLowerCase()));

                        if (localHit) {
                            this.openDetailById(localHit[0], localHit[1], localHit[2], true);
                            return;
                        }

                        // Fallback to server search
                        try {
                            const res = await fetch(`/api/pju-markers/search?q=${encodeURIComponent(q)}`);
                            const data = await res.json();
                            if (data && data.length > 0) {
                                const first = data[0];
                                const lat = parseFloat(first.koordinat_x);
                                const lng = parseFloat(first.koordinat_y);
                                if (!isNaN(lat) && !isNaN(lng)) {
                                    // Look up full detail via nearest or reload with search filter
                                    await this.reloadMarkers();
                                    const afterHit = _sipjuMap.allPointsRaw[0];
                                    if (afterHit) {
                                        this.openDetailById(afterHit[0], afterHit[1], afterHit[2], true);
                                    } else {
                                        _sipjuMap.map?.setView([lat, lng], 16);
                                    }
                                }
                            } else {
                                alert('IDPEL tidak ditemukan: ' + q);
                            }
                        } catch (e) {
                            console.error('Search error:', e);
                        }
                    },

                    async filterByRegion(regionName) {
                        this.filterRegionAPI = regionName || null;
                        this.selectedRegion = regionName ? (this.regions.find(r => r.name === regionName)?.label || regionName) : null;
                        this.selectedKecamatan = null;
                        this.selectedDesa = null;
                        this.clearActiveBoundaryHighlight();

                        if (regionName) {
                            const entry = this.wilayahIndex.find(w => w.r === regionName);
                            if (entry && entry.b) {
                                _sipjuMap.map?.fitBounds([[entry.b[0], entry.b[1]], [entry.b[2], entry.b[3]]], { padding: [30, 30] });
                            }
                        } else {
                            this.resetView();
                        }

                        await this.reloadMarkers();
                        await this.syncDesaLayerVisibility();
                    },

                    async filterByKecamatan(kecName, regKey) {
                        if (regKey && regKey !== this.filterRegionAPI) {
                            this.filterRegionAPI = regKey;
                            this.selectedRegion = this.regions.find(r => r.name === regKey)?.label || regKey;
                        }
                        this.selectedKecamatan = kecName || null;
                        this.selectedDesa = null;
                        this.clearActiveBoundaryHighlight();

                        if (kecName) {
                            const reg = this.wilayahIndex.find(w => w.r === this.filterRegionAPI);
                            const dist = reg?.districts.find(d => d.d === kecName);
                            if (dist && dist.b) {
                                _sipjuMap.map?.fitBounds([[dist.b[0], dist.b[1]], [dist.b[2], dist.b[3]]], { padding: [40, 40] });
                            }
                        }

                        await this.reloadMarkers();
                        await this.syncDesaLayerVisibility();
                        if (kecName) {
                            this.highlightKecamatan(this.filterRegionAPI, kecName);
                        }
                    },

                    async filterByDesa(desaName) {
                        this.selectedDesa = desaName || null;
                        this.clearActiveBoundaryHighlight();

                        if (desaName && this.selectedKecamatan) {
                            const reg = this.wilayahIndex.find(w => w.r === this.filterRegionAPI);
                            const dist = reg?.districts.find(d => d.d === this.selectedKecamatan);
                            const vill = dist?.v.find(x => x.n === desaName);
                            if (vill && vill.b) {
                                _sipjuMap.map?.fitBounds([[vill.b[0], vill.b[1]], [vill.b[2], vill.b[3]]], { padding: [50, 50] });
                            }
                        }

                        await this.reloadMarkers();
                        await this.syncDesaLayerVisibility();
                        if (desaName) {
                            this.highlightDesa(this.filterRegionAPI, this.selectedKecamatan, desaName);
                        }
                    },

                    clearActiveBoundaryHighlight() {
                        if (_sipjuMap.activeHighlightLayer) {
                            if (_sipjuMap.kecLayer && _sipjuMap.kecLayer.hasLayer(_sipjuMap.activeHighlightLayer)) {
                                _sipjuMap.kecLayer.resetStyle(_sipjuMap.activeHighlightLayer);
                            }
                            for (const layer of Object.values(_sipjuMap.desaLayers)) {
                                if (layer && layer.hasLayer(_sipjuMap.activeHighlightLayer)) {
                                    layer.resetStyle(_sipjuMap.activeHighlightLayer);
                                }
                            }
                            _sipjuMap.activeHighlightLayer = null;
                        }
                    },

                    highlightKecamatan(regKey, kecName) {
                        if (!_sipjuMap.kecLayer) return;
                        _sipjuMap.kecLayer.eachLayer(layer => {
                            const p = layer.feature?.properties;
                            if (p && p.r === regKey && p.d === kecName) {
                                layer.setStyle({
                                    color: '#29AAE1',
                                    weight: 2.8,
                                    dashArray: '',
                                    fillColor: '#29AAE1',
                                    fillOpacity: 0.14,
                                });
                                _sipjuMap.activeHighlightLayer = layer;
                            }
                        });
                    },

                    highlightDesa(regKey, kecName, desaName) {
                        const reg = this.wilayahIndex.find(w => w.r === regKey);
                        const layerGroup = reg ? _sipjuMap.desaLayers[reg.s] : null;
                        if (!layerGroup) return;
                        layerGroup.eachLayer(layer => {
                            const p = layer.feature?.properties;
                            if (p && p.d === kecName && p.v === desaName) {
                                layer.setStyle({
                                    color: '#29AAE1',
                                    weight: 2.8,
                                    dashArray: '',
                                    fillColor: '#29AAE1',
                                    fillOpacity: 0.2,
                                });
                                _sipjuMap.activeHighlightLayer = layer;
                            }
                        });
                    },

                    async filterByStatus(status) {
                        this.filterStatusAPI = status || null;
                        this.selectedStatus = status === 'M' ? 'Meterisasi' : (status === 'A' ? 'Abonemen' : (status === 'unclear' ? 'Unclear' : null));
                        await Promise.all([this.reloadMarkers(), this.loadAreaCounts()]);
                    },

                    async filterByDaya(daya) {
                        this.filterDayaAPI = daya || null;
                        this.selectedDaya = daya || null;
                        await Promise.all([this.reloadMarkers(), this.loadAreaCounts()]);
                    },

                    async togglePhotoFilter() {
                        this.showOnlyWithPhoto = !this.showOnlyWithPhoto;
                        await Promise.all([this.reloadMarkers(), this.loadAreaCounts()]);
                    },

                    // --- Basemap & Map Controls ---
                    setBasemap(key) {
                        if (!_sipjuMap.map || !_sipjuMap.baseLayers[key]) return;
                        if (_sipjuMap.activeTileLayer) {
                            _sipjuMap.map.removeLayer(_sipjuMap.activeTileLayer);
                        }
                        _sipjuMap.activeTileLayer = _sipjuMap.baseLayers[key].addTo(_sipjuMap.map);
                        this.activeBasemap = key;
                    },

                    zoomIn() {
                        _sipjuMap.map?.zoomIn();
                    },

                    zoomOut() {
                        _sipjuMap.map?.zoomOut();
                    },

                    resetView() {
                        if (_sipjuMap.fullBounds && _sipjuMap.fullBounds.isValid()) {
                            _sipjuMap.map?.fitBounds(_sipjuMap.fullBounds, { padding: [24, 24] });
                        } else {
                            _sipjuMap.map?.setView([-6.7320, 108.45], 10);
                        }
                    },

                    toggleFullscreen() {
                        const root = document.getElementById('sipju-map-root');
                        if (!document.fullscreenElement) {
                            root?.requestFullscreen?.().catch(() => {});
                        } else {
                            document.exitFullscreen?.().catch(() => {});
                        }
                    },

                    printMap() {
                        this.printTimestamp = new Date().toLocaleString('id-ID', {
                            dateStyle: 'medium',
                            timeStyle: 'short',
                        });
                        this.$nextTick(() => {
                            _sipjuMap.map?.invalidateSize();
                            setTimeout(() => window.print(), 200);
                        });
                    },

                    getPrintSubtitle() {
                        const parts = [];
                        if (this.selectedRegion) parts.push('Regional: ' + this.selectedRegion);
                        else parts.push('Semua 5 Wilayah UP3 Cirebon');
                        if (this.selectedKecamatan) parts.push('Kec. ' + this.selectedKecamatan);
                        if (this.selectedDesa) parts.push('Desa ' + this.selectedDesa);
                        if (this.selectedStatus) parts.push('Status: ' + this.selectedStatus);
                        if (this.selectedDaya) parts.push('Daya: ' + this.selectedDaya + ' VA');
                        if (this.showPinsOnly) parts.push('Mode: Pin Verifikasi Saja');
                        return parts.join(' | ');
                    },

                    // --- Coordinate Verification & Pin Management ---
                    async detectAdminArea(lat, lng) {
                        if (!_sipjuMap.kabGeo) {
                            return { inside: false, label: 'Data batas wilayah belum dimuat' };
                        }

                        // Step 1: Check 5 Kabupaten polygons
                        let matchedKab = null;
                        for (const f of _sipjuMap.kabGeo.features) {
                            if (pointInGeometry(lng, lat, f.geometry)) {
                                matchedKab = f.properties;
                                break;
                            }
                        }

                        if (!matchedKab) {
                            return {
                                inside: false,
                                label: 'Koordinat berada di LUAR 5 wilayah UP3 Cirebon (kemungkinan salah/melenceng)',
                            };
                        }

                        // Step 2: Check Kecamatan
                        let matchedKec = null;
                        if (_sipjuMap.kecGeo) {
                            for (const f of _sipjuMap.kecGeo.features) {
                                if (f.properties.r === matchedKab.r && pointInGeometry(lng, lat, f.geometry)) {
                                    matchedKec = f.properties;
                                    break;
                                }
                            }
                        }

                        // Step 3: Lazy-load Desa GeoJSON for this Kabupaten and check Desa
                        let matchedDesa = null;
                        const desaGeo = await this.ensureDesaLoaded(matchedKab.s);
                        if (desaGeo) {
                            for (const f of desaGeo.features) {
                                if (pointInGeometry(lng, lat, f.geometry)) {
                                    matchedDesa = f.properties;
                                    break;
                                }
                            }
                        }

                        const parts = [];
                        if (matchedDesa?.v) parts.push('Desa ' + matchedDesa.v);
                        if (matchedDesa?.d || matchedKec?.d) parts.push('Kec. ' + (matchedDesa?.d || matchedKec?.d));
                        parts.push(matchedKab.rl);

                        return {
                            inside: true,
                            label: parts.join(', '),
                            kab: matchedKab.rl,
                            kec: matchedDesa?.d || matchedKec?.d || null,
                            desa: matchedDesa?.v || null,
                        };
                    },

                    async checkCoordinate() {
                        // Support pasting "lat, lng" into the Latitude input too
                        let latStr = (this.coordLat || '').trim();
                        let lngStr = (this.coordLng || '').trim();
                        if (latStr.includes(',') && !lngStr) {
                            const parts = latStr.split(',').map(s => s.trim());
                            latStr = parts[0];
                            lngStr = parts[1] || '';
                            this.coordLat = latStr;
                            this.coordLng = lngStr;
                        }

                        const lat = parseFloat(latStr.replace(',', '.'));
                        const lng = parseFloat(lngStr.replace(',', '.'));

                        if (isNaN(lat) || isNaN(lng) || lat < -90 || lat > 90 || lng < -180 || lng > 180) {
                            alert('Masukkan Latitude (-90 s.d. 90) dan Longitude (-180 s.d. 180) yang valid.');
                            return;
                        }

                        this.isCheckingCoord = true;
                        this.showPinForm = false;

                        try {
                            // Remove previous temporary check marker
                            if (_sipjuMap.checkMarker) _sipjuMap.map.removeLayer(_sipjuMap.checkMarker);
                            if (_sipjuMap.checkCircle) _sipjuMap.map.removeLayer(_sipjuMap.checkCircle);

                            const area = await this.detectAdminArea(lat, lng);

                            // Zoom smoothly to the checked point
                            _sipjuMap.map.setView([lat, lng], area.inside ? 17 : 12);

                            // Draw temporary verification target crosshair + 250m search radius circle
                            _sipjuMap.checkCircle = L.circle([lat, lng], {
                                radius: 250,
                                color: '#29AAE1',
                                weight: 1.5,
                                dashArray: '4, 4',
                                fillColor: '#29AAE1',
                                fillOpacity: 0.08,
                                interactive: false,
                            }).addTo(_sipjuMap.map);

                            const targetIcon = L.divIcon({
                                html: `<div class="sipju-target-pin"><span class="sipju-target-ring"></span><span class="sipju-target-dot"></span></div>`,
                                className: 'custom-marker',
                                iconSize: [28, 28],
                                iconAnchor: [14, 14],
                            });
                            _sipjuMap.checkMarker = L.marker([lat, lng], { icon: targetIcon, pane: 'pinsPane' }).addTo(_sipjuMap.map);

                            // Query backend for nearest PJU & IDPEL verification
                            const idpel = (this.coordIdpel || '').trim();
                            const params = new URLSearchParams({ lat, lng, idpel, radius: 250 });
                            const res = await fetch(`/api/pju-markers/nearest?${params.toString()}`);
                            const nearData = res.ok ? await res.json() : { nearby: [], nearby_count: 0, idpel_match_nearby: null, idpel_in_db: [] };

                            let verdict = 'info';
                            let title = 'Hasil Cek Koordinat';
                            let summary = '';
                            let defaultNote = '';

                            if (!area.inside) {
                                verdict = 'outside';
                                title = 'Koordinat Di Luar Wilayah UP3 Cirebon';
                                summary = idpel
                                    ? `IDPEL ${idpel} berada di luar 5 wilayah UP3 Cirebon dan tidak ditemukan PJU di sekitar titik ini.`
                                    : 'Titik ini melenceng ke luar wilayah 5 Kab/Kota UP3 Cirebon.';
                                defaultNote = idpel
                                    ? `IDPEL ${idpel} - Koordinat melenceng ke luar wilayah UP3 Cirebon`
                                    : `Koordinat di luar wilayah UP3 Cirebon (${lat.toFixed(5)}, ${lng.toFixed(5)})`;
                            } else if (idpel) {
                                if (nearData.idpel_match_nearby) {
                                    const d = nearData.idpel_match_nearby.distance_m;
                                    verdict = 'match';
                                    title = 'IDPEL Cocok di Sekitar Titik';
                                    summary = d <= 15
                                        ? `IDPEL ${idpel} ditemukan tepat di titik ini (jarak ${d} m).`
                                        : `IDPEL ${idpel} ditemukan berjarak ${d} m — titik valid, koordinat sedikit bergeser.`;
                                    defaultNote = `IDPEL ${idpel} - Koordinat sedikit bergeser (${d} m)`;
                                } else {
                                    verdict = 'anomaly';
                                    title = 'Indikasi Tidak Sesuai / Anomali';
                                    if (nearData.nearby_count > 0) {
                                        summary = `Ditemukan ${nearData.nearby_count} PJU di radius 250 m, namun semuanya milik IDPEL lain (bukan ${idpel}).`;
                                    } else {
                                        summary = `Tidak ada PJU terdaftar dalam radius 250 m untuk IDPEL ${idpel}.`;
                                    }
                                    defaultNote = `IDPEL ${idpel} - Tidak sesuai dengan data lapangan / anomali`;
                                }
                            } else {
                                verdict = nearData.nearby_count > 0 ? 'info' : 'anomaly';
                                title = nearData.nearby_count > 0
                                    ? `Ditemukan ${nearData.nearby_count} PJU Terdekat`
                                    : 'Tidak Ada PJU di Sekitar Titik';
                                summary = nearData.nearby_count > 0
                                    ? `PJU terdekat berjarak ${nearData.nearby[0].distance_m} m (${nearData.nearby[0].idpel || 'Tanpa IDPEL'}).`
                                    : 'Tidak ada titik PJU terdaftar dalam radius 250 m dari koordinat ini.';
                                defaultNote = nearData.nearby_count === 0
                                    ? `Titik kosong — tidak ada PJU terdaftar di ${area.label}`
                                    : `Catatan verifikasi titik di ${area.label}`;
                            }

                            this.coordResult = {
                                lat,
                                lng,
                                idpel,
                                insideRegion: area.inside,
                                areaLabel: area.label,
                                verdict,
                                title,
                                summary,
                                defaultNote,
                                nearby: nearData.nearby || [],
                                idpelInDb: nearData.idpel_in_db || [],
                            };
                        } catch (e) {
                            console.error('Coordinate check error:', e);
                        } finally {
                            this.isCheckingCoord = false;
                        }
                    },

                    clearCoordCheck() {
                        this.coordResult = null;
                        this.showPinForm = false;
                        if (_sipjuMap.checkMarker) {
                            _sipjuMap.map?.removeLayer(_sipjuMap.checkMarker);
                            _sipjuMap.checkMarker = null;
                        }
                        if (_sipjuMap.checkCircle) {
                            _sipjuMap.map?.removeLayer(_sipjuMap.checkCircle);
                            _sipjuMap.checkCircle = null;
                        }
                    },

                    openPinForm() {
                        this.pinNoteInput = this.coordResult?.defaultNote || '';
                        this.showPinForm = true;
                    },

                    prefillCoordCheckFromSelected() {
                        if (!this.selectedPoint) return;
                        this.showCoordTool = true;
                        this.coordLat = String(this.selectedPoint.koordinat_x || '');
                        this.coordLng = String(this.selectedPoint.koordinat_y || '');
                        this.coordIdpel = String(this.selectedPoint.idpel || '');
                        this.checkCoordinate();
                    },

                    saveVerificationPin() {
                        if (!this.coordResult) return;
                        const note = (this.pinNoteInput || '').trim() || this.coordResult.defaultNote || 'Pin Verifikasi';
                        const pin = {
                            id: 'pin_' + Date.now(),
                            lat: this.coordResult.lat,
                            lng: this.coordResult.lng,
                            idpel: this.coordResult.idpel || '',
                            note,
                            areaLabel: this.coordResult.areaLabel,
                            status: this.coordResult.verdict,
                            createdAt: new Date().toISOString(),
                        };
                        this.verificationPins.unshift(pin);
                        this.persistPins();
                        this.renderSavedPins();
                        this.showPinForm = false;
                        this.clearCoordCheck();
                        this.focusPin(pin);
                    },

                    loadSavedPins() {
                        try {
                            const raw = localStorage.getItem('sipju_map_verification_pins_v1');
                            this.verificationPins = raw ? JSON.parse(raw) : [];
                        } catch {
                            this.verificationPins = [];
                        }
                    },

                    persistPins() {
                        try {
                            localStorage.setItem('sipju_map_verification_pins_v1', JSON.stringify(this.verificationPins));
                        } catch (e) {
                            console.error('Failed saving pins:', e);
                        }
                    },

                    renderSavedPins() {
                        if (!_sipjuMap.pinLayer) return;
                        _sipjuMap.pinLayer.clearLayers();
                        const self = this;

                        this.verificationPins.forEach((pin, idx) => {
                            const fill = pin.status === 'anomaly' ? '#EB2027' : (pin.status === 'outside' ? '#F97316' : '#29AAE1');
                            const icon = L.divIcon({
                                html: `<div class="sipju-saved-pin" style="--pin-color:${fill};">
                                    <svg width="26" height="34" viewBox="0 0 28 36" fill="none">
                                        <path d="M14 1C6.82 1 1 6.82 1 14C1 23.75 14 35 14 35C14 35 27 23.75 27 14C27 6.82 21.18 1 14 1Z" fill="${fill}" stroke="#FFFFFF" stroke-width="2"/>
                                        <circle cx="14" cy="13.5" r="5" fill="#FFFFFF"/>
                                    </svg>
                                </div>`,
                                className: 'custom-marker',
                                iconSize: [26, 34],
                                iconAnchor: [13, 33],
                                popupAnchor: [0, -30],
                            });

                            const m = L.marker([pin.lat, pin.lng], { icon, pane: 'pinsPane' });
                            m.bindTooltip(
                                `<div class="sipju-area-tip"><strong>Pin #${idx + 1}:</strong> ${this.escapeHtml(pin.note)}</div>`,
                                { direction: 'top', offset: [0, -30], opacity: 0.96 }
                            );
                            m.bindPopup(`
                                <div style="min-width:210px;">
                                    <div style="font-size:11px;font-weight:700;color:${fill};margin-bottom:2px;">PIN VERIFIKASI #${idx + 1}</div>
                                    <div style="font-size:12px;font-weight:600;color:#1F2937;margin-bottom:4px;">${this.escapeHtml(pin.note)}</div>
                                    <div style="font-size:11px;color:#6B7280;margin-bottom:4px;">${this.escapeHtml(pin.areaLabel)}</div>
                                    <div style="font-size:10px;font-family:monospace;color:#9CA3AF;margin-bottom:8px;">${pin.lat.toFixed(6)}, ${pin.lng.toFixed(6)}</div>
                                    <a href="https://www.google.com/maps?q=${pin.lat},${pin.lng}" target="_blank" rel="noopener noreferrer"
                                        style="display:inline-block;background:#29AAE1;color:#fff;font-size:11px;font-weight:600;padding:4px 10px;border-radius:6px;text-decoration:none;">
                                        Buka di Google Maps
                                    </a>
                                </div>
                            `);
                            m._pinId = pin.id;
                            m.addTo(_sipjuMap.pinLayer);
                        });
                    },

                    focusPin(pin) {
                        if (!pin || !_sipjuMap.map) return;
                        _sipjuMap.map.setView([pin.lat, pin.lng], 17);
                        _sipjuMap.pinLayer?.eachLayer(layer => {
                            if (layer._pinId === pin.id) {
                                layer.openPopup();
                            }
                        });
                    },

                    removePin(pinId) {
                        this.verificationPins = this.verificationPins.filter(p => p.id !== pinId);
                        this.persistPins();
                        this.renderSavedPins();
                    },

                    clearAllPins() {
                        if (!confirm('Hapus semua pin verifikasi yang tersimpan?')) return;
                        this.verificationPins = [];
                        this.persistPins();
                        this.renderSavedPins();
                        if (this.showPinsOnly) this.togglePinsOnly();
                    },

                    togglePinsOnly() {
                        this.showPinsOnly = !this.showPinsOnly;
                        if (this.showPinsOnly) {
                            if (_sipjuMap.clusterGroup) _sipjuMap.map?.removeLayer(_sipjuMap.clusterGroup);
                            _sipjuMap.lineLayer?.clearLayers();
                            this.fitAllPins();
                        } else {
                            if (_sipjuMap.clusterGroup && !_sipjuMap.map?.hasLayer(_sipjuMap.clusterGroup)) {
                                _sipjuMap.clusterGroup.addTo(_sipjuMap.map);
                            }
                        }
                    },

                    fitAllPins() {
                        if (this.verificationPins.length === 0 || !_sipjuMap.map) return;
                        if (this.verificationPins.length === 1) {
                            this.focusPin(this.verificationPins[0]);
                            return;
                        }
                        const bounds = L.latLngBounds(this.verificationPins.map(p => [p.lat, p.lng]));
                        _sipjuMap.map.fitBounds(bounds, { padding: [60, 60], maxZoom: 16 });
                    },

                    // --- Helper Formatters (Preserved from original SIPJU) ---
                    formatDistance(meters) {
                        if (meters === null || meters === undefined) return '-';
                        return meters >= 1000 ? (meters / 1000).toFixed(2) + ' km' : Math.round(meters) + ' m';
                    },

                    escapeHtml(str) {
                        return String(str || '')
                            .replace(/&/g, '&amp;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;')
                            .replace(/"/g, '&quot;');
                    },

                    getAlamat(point) {
                        if (!point) return '-';
                        const parts = [point.namapnj, point.rt ? `RT ${point.rt}` : null, point.rw ? `RW ${point.rw}` : null, point.nama_kecamatan, point.nama_kelurahan].filter(Boolean);
                        return parts.length ? parts.join(', ') : '-';
                    },

                    getNoMeter(point) {
                        if (!point) return '-';
                        const jenis = point.jenislayanan || '';
                        const kwh = point.nomor_meter_kwh || '';
                        const prepaid = point.nomor_meter_prepaid || '';
                        if (prepaid) return `PRABAYAR (${prepaid})`;
                        if (kwh) return `PASKABAYAR (${kwh})`;
                        if (jenis) return jenis;
                        return '-';
                    },

                    getGardu(point) {
                        if (!point) return '-';
                        const parts = [point.nomor_gardu, point.nama_gardu, point.nomor_jurusan_tiang].filter(Boolean);
                        return parts.length ? parts.join(' / ') : '-';
                    },

                    getWilayahDishub(point) {
                        if (!point || !point.nama_kabupaten) return '-';
                        const wilayah = point.nama_kabupaten.toUpperCase();
                        if (wilayah.includes('CILIMUS')) return 'KAB. CIREBON';
                        return wilayah;
                    },

                    getPhotoUrl(photo) {
                        if (!photo) return '';
                        if (photo.startsWith('/') || photo.startsWith('http')) return photo;
                        return '/storage/' + photo;
                    },
                };
            }
        </script>

        <style>
            .custom-marker,
            .sipju-cluster-icon {
                background: transparent !important;
                border: none !important;
            }

            #main-map,
            .leaflet-container {
                z-index: 1 !important;
                font-family: inherit;
            }

            /* Breathing ("Bernapas") Cluster Marker Animation */
            .sipju-cluster-wrap {
                position: relative;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 9999px;
            }

            .sipju-cluster-pulse {
                position: absolute;
                inset: -5px;
                border-radius: 9999px;
                background: var(--cluster-halo);
                animation: sipju-breathe 2.6s ease-in-out infinite;
                pointer-events: none;
            }

            .sipju-cluster-core {
                position: relative;
                z-index: 2;
                width: 100%;
                height: 100%;
                border-radius: 9999px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: var(--cluster-bg);
                color: var(--cluster-text, #ffffff);
                font-size: 12px;
                font-weight: 700;
                border: 2.5px solid rgba(255, 255, 255, 0.92);
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.24);
                font-variant-numeric: tabular-nums;
            }

            /* Default (no filter): Orange */
            .sipju-cluster-orange {
                --cluster-bg: rgba(249, 115, 22, 0.92);
                --cluster-halo: rgba(249, 115, 22, 0.34);
                --cluster-text: #ffffff;
            }

            /* Filter Meterisasi (#17C353) */
            .sipju-cluster-green {
                --cluster-bg: rgba(23, 195, 83, 0.92);
                --cluster-halo: rgba(23, 195, 83, 0.34);
                --cluster-text: #ffffff;
            }

            /* Filter Abonemen (#FBED21) */
            .sipju-cluster-yellow {
                --cluster-bg: rgba(251, 237, 33, 0.95);
                --cluster-halo: rgba(251, 237, 33, 0.42);
                --cluster-text: #1F2937;
            }

            /* Filter Unclear (#EB2027) */
            .sipju-cluster-red {
                --cluster-bg: rgba(235, 32, 39, 0.92);
                --cluster-halo: rgba(235, 32, 39, 0.34);
                --cluster-text: #ffffff;
            }

            @keyframes sipju-breathe {
                0%, 100% {
                    transform: scale(0.95);
                    opacity: 0.72;
                }
                50% {
                    transform: scale(1.22);
                    opacity: 0.22;
                }
            }

            /* Coordinate Check Target Pin */
            .sipju-target-pin {
                position: relative;
                width: 28px;
                height: 28px;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .sipju-target-ring {
                position: absolute;
                inset: 0;
                border-radius: 9999px;
                border: 2.5px solid #29AAE1;
                background: rgba(41, 170, 225, 0.22);
                animation: sipju-breathe 1.6s ease-in-out infinite;
            }

            .sipju-target-dot {
                position: relative;
                z-index: 2;
                width: 10px;
                height: 10px;
                border-radius: 9999px;
                background: #29AAE1;
                border: 2px solid #ffffff;
                box-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
            }

            .sipju-saved-pin {
                filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.35));
                transition: transform 0.15s ease;
            }

            .sipju-saved-pin:hover {
                transform: scale(1.12);
            }

            /* Clean GIS Area Hover Tooltip */
            .leaflet-tooltip {
                border-radius: 8px !important;
                border: 1px solid #E5E7EB !important;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12) !important;
                padding: 5px 9px !important;
                font-size: 11px !important;
                line-height: 1.35 !important;
            }

            /* Scale bar styling */
            .leaflet-control-scale-line {
                border-color: #4B5563 !important;
                background: rgba(255, 255, 255, 0.88) !important;
                color: #1F2937 !important;
                font-size: 10px !important;
                font-weight: 600;
                border-radius: 2px;
            }

            /* Clean Print / PDF Export Layout */
            @media print {
                header, nav, aside, .no-print {
                    display: none !important;
                }
                body, main {
                    margin: 0 !important;
                    padding: 0 !important;
                    background: #ffffff !important;
                }
                #sipju-map-root {
                    display: block !important;
                    height: auto !important;
                    overflow: visible !important;
                }
                .print-only-header,
                .print-only-footer {
                    display: block !important;
                }
                #main-map {
                    height: 620px !important;
                    width: 100% !important;
                }
            }
        </style>
    @endpush
@endsection
