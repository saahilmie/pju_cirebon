@extends('layouts.app')

@section('title', 'Bulk Status Update')
@section('page-title', 'Bulk Status Update')

@section('content')
    <div x-data="bulkStatusUpdate()" class="space-y-5">

        <!-- Header -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-xl font-bold text-gray-900">Bulk Status Update</h1>
                <p class="text-gray-600 text-sm mt-0.5">Update KDAM status for multiple PJU records at once</p>
            </div>
            <a href="{{ route('pju-report') }}"
                class="px-4 py-2 text-xs font-medium bg-white border border-gray-300 text-gray-700 rounded-[4px] hover:bg-gray-50 transition">
                Back to Report
            </a>
        </div>

        <!-- Upload Area (Consistently at top, matching Photo Upload) -->
        <div class="drop-zone rounded-[4px] p-6 text-center cursor-pointer border-2 border-dashed border-[#29AAE1] bg-[#29AAE1]/5 hover:bg-[#29AAE1]/10 transition"
            :class="{ 'bg-[#29AAE1]/15': isDragging }"
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="handleDrop($event)"
            @click="$refs.statusFileInput.click()">

            <input type="file" x-ref="statusFileInput" @change="handleFileSelect($event)"
                accept=".csv,.xlsx,.xls" class="hidden">

            <div class="flex flex-col items-center">
                <svg class="w-10 h-10 text-[#29AAE1] mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                        d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                </svg>
                <p class="text-base font-semibold text-gray-800 mb-0.5">
                    Drop your Excel / CSV file here
                </p>
                <p class="text-gray-500 text-xs">
                    or click to browse — Supports CSV and Excel (.xlsx, .xls)
                </p>
            </div>
        </div>

        <!-- Analyzing State -->
        <div x-show="isAnalyzing" x-cloak class="text-center py-4">
            <div class="inline-flex items-center px-4 py-2 bg-[#29AAE1] text-white text-xs font-medium rounded-[4px]">
                <svg class="animate-spin -ml-1 mr-2.5 h-4 w-4" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                    </path>
                </svg>
                Analyzing file...
            </div>
        </div>

        <!-- Preview Section -->
        <div x-show="preview && !isAnalyzing" x-cloak class="space-y-4">
            <div class="bg-white rounded-[4px] shadow-sm border border-gray-200 p-5">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-gray-800">File Preview</h3>
                    <button @click="clearFile()" type="button" class="text-xs font-medium text-gray-500 hover:text-red-600 transition">Clear</button>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
                    <div class="bg-gray-50 border border-gray-200 rounded-[4px] p-3 text-center">
                        <p class="text-2xl font-bold text-gray-800" x-text="preview?.total || 0"></p>
                        <p class="text-xs text-gray-500 mt-1">Total Records</p>
                    </div>
                    <div class="bg-green-50 border border-green-200 rounded-[4px] p-3 text-center">
                        <p class="text-2xl font-bold text-green-600" x-text="preview?.will_update || 0"></p>
                        <p class="text-xs text-gray-500 mt-1">Will Update</p>
                    </div>
                    <div class="bg-gray-50 border border-gray-200 rounded-[4px] p-3 text-center">
                        <p class="text-2xl font-bold text-gray-400" x-text="preview?.already_same || 0"></p>
                        <p class="text-xs text-gray-500 mt-1">Already Same (Skip)</p>
                    </div>
                    <div class="bg-red-50 border border-red-200 rounded-[4px] p-3 text-center">
                        <p class="text-2xl font-bold text-red-500" x-text="preview?.not_found || 0"></p>
                        <p class="text-xs text-gray-500 mt-1">Not Found</p>
                    </div>
                </div>

                <!-- Not Found Warning -->
                <div x-show="preview?.not_found > 0" class="bg-[#FEF7E0] border border-[#E5B84B] border-l-4 border-l-[#D98218] rounded-[4px] p-3 mb-4">
                    <p class="text-xs text-[#7A4F01] font-bold mb-0.5">
                        <span x-text="preview?.not_found"></span> IDPEL tidak ditemukan di database
                    </p>
                    <p class="text-xs text-[#7A4F01]">Data tersebut akan dilewati saat proses update dan bisa Anda tinjau setelah selesai.</p>
                </div>

                <!-- Action Buttons -->
                <div class="flex justify-end gap-2">
                    <button @click="clearFile()" type="button"
                        class="px-4 py-2 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-[4px] hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button @click="processUpdate()" :disabled="isProcessing || (preview?.will_update === 0)" type="button"
                        class="px-4 py-2 text-xs font-medium text-white bg-[#29AAE1] rounded-[4px] hover:bg-[#1E8CC0] transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!isProcessing">Process Update (<span x-text="preview?.will_update || 0"></span> records)</span>
                        <span x-show="isProcessing" class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Processing...
                        </span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Compact Horizontal Process Chart Card (Dashboard-proportional height, hidden horizontal scrollbar) -->
        <div class="bg-white rounded-[4px] border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-1 h-4 bg-[#29AAE1] inline-block"></span>
                    <h2 class="text-sm font-bold text-gray-800">Alur Pembaruan Status Kolektif</h2>
                </div>
                <span class="text-[11px] text-gray-400">Support File Excel &amp; CSV</span>
            </div>

            <div class="px-5 py-5 overflow-x-auto no-scrollbar cursor-grab active:cursor-grabbing"
                x-on:mousedown="startDrag($event)" x-on:mousemove="onDrag($event)" x-on:mouseup="endDrag()" x-on:mouseleave="endDrag()">
                <div class="flex items-start min-w-[660px]">

                    <!-- STEP 1 -->
                    <div class="flex-1 min-w-[210px] flex flex-col items-center text-center">
                        <div class="mb-2.5 text-[#29AAE1]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div class="chevron-first w-full h-9 bg-[#29AAE1] text-white flex items-center justify-center text-xs font-bold tracking-wider">
                            STEP 1
                        </div>
                        <div class="px-4 pt-3">
                            <h4 class="text-xs font-bold text-gray-800">Upload File Excel / CSV</h4>
                            <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">Tarik file Excel PLN (misal: <code class="bg-gray-100 px-1 py-0.5 rounded-[3px] text-gray-700">Status sudah meter.xlsx</code>) ke area upload.</p>
                        </div>
                    </div>

                    <!-- STEP 2 -->
                    <div class="flex-1 min-w-[210px] flex flex-col items-center text-center -ml-2">
                        <div class="mb-2.5 text-[#1E8CC0]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                        </div>
                        <div class="chevron-mid w-full h-9 bg-[#1E8CC0] text-white flex items-center justify-center text-xs font-bold tracking-wider">
                            STEP 2
                        </div>
                        <div class="px-4 pt-3">
                            <h4 class="text-xs font-bold text-gray-800">Cek Pratinjau Pembaruan</h4>
                            <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">Sistem otomatis membaca kolom IDPEL &amp; KDAM serta menghitung total data yang akan diupdate.</p>
                        </div>
                    </div>

                    <!-- STEP 3 -->
                    <div class="flex-1 min-w-[210px] flex flex-col items-center text-center -ml-2">
                        <div class="mb-2.5 text-[#475569]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <div class="chevron-mid w-full h-9 bg-[#475569] text-white flex items-center justify-center text-xs font-bold tracking-wider">
                            STEP 3
                        </div>
                        <div class="px-4 pt-3">
                            <h4 class="text-xs font-bold text-gray-800">Klik 'Process Update'</h4>
                            <p class="text-[11px] text-gray-500 mt-1 leading-relaxed">Tekan tombol proses untuk memperbarui ribuan status KDAM sekaligus secara cepat dan aman.</p>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- Requirements, Example Table & Info Penting (Same page, below process chart, basic SIPJU blue + warm amber note) -->
        <div class="bg-white rounded-[4px] border border-gray-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-gray-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-1 h-4 bg-[#29AAE1] inline-block"></span>
                    <h2 class="text-sm font-bold text-gray-800">Ketentuan Format File Excel / CSV</h2>
                </div>
                <span class="text-xs text-gray-500">Panduan Resmi</span>
            </div>

            <div class="p-5 space-y-4">
                <ol class="list-decimal list-inside text-xs text-gray-700 space-y-1">
                    <li>File wajib memiliki kolom bernama <strong class="text-[#1E8CC0]">IDPEL</strong> dan kolom bernama <strong class="text-[#1E8CC0]">KDAM</strong> (atau Status).</li>
                    <li>Nilai KDAM berisi huruf <strong class="text-gray-900">M</strong> (Meterisasi) atau <strong class="text-gray-900">A</strong> (Abonemen).</li>
                    <li>Kolom lain seperti Nama, Alamat, Gardu, dll. akan diabaikan secara aman oleh sistem.</li>
                </ol>

                <div class="overflow-x-auto">
                    <table class="text-xs border border-gray-200 rounded-[4px] w-full">
                        <thead>
                            <tr class="bg-gray-50 text-gray-700 font-semibold border-b border-gray-200">
                                <th class="px-4 py-2 border-r border-gray-200 text-left bg-[#29AAE1]/10 text-[#1E8CC0]">IDPEL (Wajib)</th>
                                <th class="px-4 py-2 border-r border-gray-200 text-left bg-[#29AAE1]/10 text-[#1E8CC0]">KDAM (Wajib)</th>
                                <th class="px-4 py-2 border-r border-gray-200 text-left text-gray-500">NAMA (Opsional)</th>
                                <th class="px-4 py-2 text-left text-gray-500">KETERANGAN LAIN (Diabaikan)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr>
                                <td class="px-4 py-2 border-r border-gray-200 font-mono font-semibold text-gray-800">533512496332</td>
                                <td class="px-4 py-2 border-r border-gray-200 font-bold text-[#1E8CC0]">M</td>
                                <td class="px-4 py-2 border-r border-gray-200 text-gray-600">PJU CIHOE 1</td>
                                <td class="px-4 py-2 text-gray-400">... (Aman Diabaikan)</td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2 border-r border-gray-200 font-mono font-semibold text-gray-800">533512285169</td>
                                <td class="px-4 py-2 border-r border-gray-200 font-bold text-[#1E8CC0]">A</td>
                                <td class="px-4 py-2 border-r border-gray-200 text-gray-600">PJU CIGOBANG</td>
                                <td class="px-4 py-2 text-gray-400">... (Aman Diabaikan)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Catatan Penting (Basic warm yellow-orange, zero neon) -->
                <div class="px-4 py-3 bg-[#FEF7E0] border border-[#E5B84B] border-l-4 border-l-[#D98218] rounded-[4px] text-xs">
                    <p class="font-bold text-[#7A4F01] mb-0.5">Catatan Penting</p>
                    <p class="text-[#7A4F01]">Bisa langsung upload file Excel (.xlsx / .xls) atau CSV dari Laptop/PC. Petugas PLN tidak perlu lagi mencari IDPEL atau mengupdate status satu per satu secara manual — cukup pilih atau tarik file Excel PLN ke area upload di atas.</p>
                </div>
            </div>
        </div>

        <!-- Result Modal -->
        <div x-show="showResultModal" x-cloak class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" x-transition>
            <div class="bg-white rounded-[4px] shadow-2xl w-full max-w-lg border border-gray-200" @click.away="showResultModal = false">
                <!-- Header -->
                <div class="p-5 border-b border-gray-200">
                    <div class="w-12 h-12 rounded-[4px] mx-auto flex items-center justify-center mb-3"
                        :class="result?.not_found_idpels?.length > 0 ? 'bg-[#FEF7E0]' : 'bg-green-100'">
                        <svg x-show="result?.not_found_idpels?.length > 0" class="w-6 h-6 text-[#D98218]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <svg x-show="!result?.not_found_idpels?.length" class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-800 text-center">Update Complete</h3>
                </div>

                <!-- Stats -->
                <div class="p-5 space-y-4">
                    <div class="grid grid-cols-3 gap-3 text-center">
                        <div class="bg-green-50 border border-green-200 rounded-[4px] p-3">
                            <p class="text-2xl font-bold text-green-600" x-text="result?.updated || 0"></p>
                            <p class="text-xs text-gray-600">Updated</p>
                        </div>
                        <div class="bg-gray-50 border border-gray-200 rounded-[4px] p-3">
                            <p class="text-2xl font-bold text-gray-400" x-text="result?.skipped || 0"></p>
                            <p class="text-xs text-gray-600">Skipped</p>
                        </div>
                        <div class="bg-red-50 border border-red-200 rounded-[4px] p-3">
                            <p class="text-2xl font-bold text-red-500" x-text="result?.not_found_idpels?.length || 0"></p>
                            <p class="text-xs text-gray-600">Not Found</p>
                        </div>
                    </div>

                    <!-- Not Found IDPELs List -->
                    <div x-show="result?.not_found_idpels?.length > 0" class="border border-red-200 rounded-[4px] overflow-hidden">
                        <div class="bg-red-50 px-4 py-2 border-b border-red-200">
                            <p class="text-xs font-semibold text-red-800">IDPEL Not Found in Database:</p>
                        </div>
                        <div class="max-h-48 overflow-y-auto p-3">
                            <div class="space-y-1">
                                <template x-for="(idpel, index) in (result?.not_found_idpels || [])" :key="index">
                                    <div class="flex items-center gap-2 px-3 py-1.5 bg-gray-50 rounded-[4px] text-xs">
                                        <span class="text-gray-400" x-text="(index + 1) + '.'"></span>
                                        <span class="font-mono text-gray-800" x-text="idpel"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="p-5 border-t border-gray-200 flex justify-between items-center">
                    <a x-show="result?.not_found_idpels?.length > 0" href="{{ route('pju-report') }}"
                        class="px-4 py-2 text-xs font-medium text-[#29AAE1] border border-[#29AAE1] rounded-[4px] hover:bg-[#29AAE1]/10 transition flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Add New Data
                    </a>
                    <div x-show="!result?.not_found_idpels?.length"></div>
                    <button @click="showResultModal = false; clearFile()" type="button"
                        class="px-5 py-2 text-xs font-medium text-white bg-[#29AAE1] rounded-[4px] hover:bg-[#1E8CC0] transition">
                        OK
                    </button>
                </div>
            </div>
        </div>

        <!-- Toast Notification -->
        <div x-show="toast.show" x-cloak x-transition
            class="fixed bottom-4 right-4 px-4 py-2.5 rounded-[4px] shadow-lg text-white text-xs font-medium z-50"
            :class="toast.type === 'success' ? 'bg-green-600' : 'bg-red-600'">
            <span x-text="toast.message"></span>
        </div>

    </div>
@endsection

@push('styles')
    <style>
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .chevron-first {
            clip-path: polygon(0 0, calc(100% - 14px) 0, 100% 50%, calc(100% - 14px) 100%, 0 100%);
        }
        .chevron-mid {
            clip-path: polygon(0 0, calc(100% - 14px) 0, 100% 50%, calc(100% - 14px) 100%, 0 100%, 14px 50%);
        }
    </style>
@endpush

@push('scripts')
    <script>
        function bulkStatusUpdate() {
            return {
                isDragging: false,
                isAnalyzing: false,
                isProcessing: false,
                preview: null,
                result: null,
                showResultModal: false,
                fileData: null,
                toast: { show: false, message: '', type: 'success' },
                _drag: { active: false, startX: 0, scrollLeft: 0, el: null },

                startDrag(e) {
                    this._drag = { active: true, startX: e.pageX, scrollLeft: e.currentTarget.scrollLeft, el: e.currentTarget };
                },
                onDrag(e) {
                    if (!this._drag.active || !this._drag.el) return;
                    this._drag.el.scrollLeft = this._drag.scrollLeft - (e.pageX - this._drag.startX);
                },
                endDrag() {
                    this._drag.active = false;
                },

                handleDrop(event) {
                    this.isDragging = false;
                    const files = event.dataTransfer.files;
                    if (files.length > 0) this.analyzeFile(files[0]);
                },

                handleFileSelect(event) {
                    const files = event.target.files;
                    if (files.length > 0) this.analyzeFile(files[0]);
                    event.target.value = '';
                },

                async analyzeFile(file) {
                    const ext = file.name.split('.').pop().toLowerCase();
                    if (!['csv', 'xlsx', 'xls'].includes(ext)) {
                        this.showToast('Invalid file type. Please upload a CSV or Excel file.', 'error');
                        return;
                    }

                    this.isAnalyzing = true;
                    this.preview = null;
                    this.result = null;

                    const formData = new FormData();
                    formData.append('file', file);

                    try {
                        const response = await fetch('/api/bulk-status-update/analyze', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: formData
                        });

                        const data = await response.json();

                        if (data.success) {
                            this.preview = data.preview;
                            this.fileData = data.file_key;
                        } else {
                            this.showToast(data.message || 'Error analyzing file', 'error');
                        }
                    } catch (error) {
                        console.error('Analyze error:', error);
                        this.showToast('Failed to analyze file. Please try again.', 'error');
                    } finally {
                        this.isAnalyzing = false;
                    }
                },

                async processUpdate() {
                    if (!this.fileData) return;

                    this.isProcessing = true;

                    try {
                        const response = await fetch('/api/bulk-status-update/process', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: JSON.stringify({ file_key: this.fileData })
                        });

                        const data = await response.json();

                        if (data.success) {
                            this.result = data;
                            this.showResultModal = true;
                        } else {
                            this.showToast(data.message || 'Error processing update', 'error');
                        }
                    } catch (error) {
                        console.error('Process error:', error);
                        this.showToast('Failed to process update. Please try again.', 'error');
                    } finally {
                        this.isProcessing = false;
                    }
                },

                clearFile() {
                    this.preview = null;
                    this.fileData = null;
                    this.result = null;
                },

                showToast(message, type = 'success') {
                    this.toast = { show: true, message, type };
                    setTimeout(() => this.toast.show = false, 3000);
                }
            };
        }
    </script>
@endpush
