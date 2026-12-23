@extends('layouts.admin')
@section('title', 'Dashboard — MyKlinik911')
@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Dashboard</h1>
        @if(auth()->user()?->isSuperAdmin())
            <button type="button" onclick="openResetModal()"
                class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                Tutup Klinik & Reset Harian
            </button>
        @endif
    </div>

    @if(auth()->user()?->isSuperAdmin())
        {{-- Modal Konfirmasi Reset Harian --}}
        <div id="reset-modal" onclick="if (event.target === this) { closeResetModal(); }"
            class="hidden fixed inset-0 bg-black/50 backdrop-blur-sm flex items-center justify-center z-50 p-4">
            <div class="bg-white dark:bg-[#1c2622] border border-[#e2efe7] dark:border-[#283731] rounded-2xl p-6 max-w-md w-full shadow-2xl">
                <div class="flex items-start gap-3 mb-4">
                    <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">Tutup Klinik & Reset Harian?</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                            Tindakan ini akan mengubah semua status dokter menjadi <strong>Tidak Tersedia</strong> dan membatalkan seluruh booking <strong>PENDING</strong> maupun <strong>CONFIRMED</strong> untuk hari ini.
                        </p>
                    </div>
                </div>
                <div class="flex gap-3 mt-6">
                    <button type="button" id="confirm-reset-btn" onclick="resetDaily()"
                        class="flex-1 rounded-xl bg-red-600 hover:bg-red-700 text-white font-semibold py-2.5 px-4 text-sm transition cursor-pointer">
                        Ya, Reset Harian
                    </button>
                    <button type="button" onclick="closeResetModal()" class="btn-outline flex-1 py-2.5">
                        Batal
                    </button>
                </div>
            </div>
        </div>

        @push('scripts')
            <script>
                function openResetModal() {
                    document.getElementById('reset-modal').classList.remove('hidden');
                }

                function closeResetModal() {
                    document.getElementById('reset-modal').classList.add('hidden');
                }

                async function resetDaily() {
                    const csrf = document.querySelector('meta[name="csrf-token"]').content;
                    const confirmBtn = document.getElementById('confirm-reset-btn');
                    const originalText = confirmBtn.textContent;

                    confirmBtn.disabled = true;
                    confirmBtn.textContent = 'Memproses...';

                    try {
                        const response = await fetch('{{ route('admin.reset-daily', [], false) }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrf,
                                'Accept': 'application/json'
                            },
                            credentials: 'same-origin'
                        });

                        const data = await response.json().catch(() => ({}));

                        if (!response.ok || !data.success) {
                            throw new Error(data.message || 'Gagal mereset harian.');
                        }

                        closeResetModal();
                        alert(data.message);
                        window.location.reload();
                    } catch (error) {
                        alert(error.message || 'Gagal mereset.');
                        confirmBtn.disabled = false;
                        confirmBtn.textContent = originalText;
                    }
                }
            </script>
        @endpush
    @endif
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div
            class="bg-white dark:bg-[#1c2622] rounded-xl shadow-sm p-6 border-l-4 border-yellow-400 border border-[#e2efe7] dark:border-[#283731] transition-colors duration-200">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Pending</p>
            <p class="text-3xl font-bold text-yellow-600">{{ $metrics['pending'] }}</p>
        </div>
        <div
            class="bg-white dark:bg-[#1c2622] rounded-xl shadow-sm p-6 border-l-4 border-green-400 border border-[#e2efe7] dark:border-[#283731] transition-colors duration-200">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Confirmed</p>
            <p class="text-3xl font-bold text-green-600">{{ $metrics['confirmed'] }}</p>
        </div>
        <div
            class="bg-white dark:bg-[#1c2622] rounded-xl shadow-sm p-6 border-l-4 border-red-400 border border-[#e2efe7] dark:border-[#283731] transition-colors duration-200">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Rejected</p>
            <p class="text-3xl font-bold text-red-600">{{ $metrics['rejected'] }}</p>
        </div>
        <div
            class="bg-white dark:bg-[#1c2622] rounded-xl shadow-sm p-6 border-l-4 border-gray-400 border border-[#e2efe7] dark:border-[#283731] transition-colors duration-200">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Done</p>
            <p class="text-3xl font-bold text-[#6B9080] dark:text-[#A8D5BA]">{{ $metrics['done'] }}</p>
        </div>
    </div>
    <div
        class="bg-white dark:bg-[#1c2622] rounded-xl shadow-sm overflow-hidden border border-[#e2efe7] dark:border-[#283731] transition-colors duration-200">
        <div class="px-6 py-4 border-b border-[#e2efe7] dark:border-[#283731]">
            <h2 class="font-semibold text-gray-900 dark:text-white">Booking Terbaru</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-[#F6FBF8] dark:bg-[#141b18] text-[#6B9080] dark:text-[#A8D5BA] text-xs uppercase">
                    <tr>
                        <th class="px-4 py-3 text-left">Kode</th>
                        <th class="px-4 py-3 text-left">Nama</th>
                        <th class="px-4 py-3 text-left">Dokter</th>
                        <th class="px-4 py-3 text-left">Tanggal</th>
                        <th class="px-4 py-3 text-left">Antrian</th>
                        <th class="px-4 py-3 text-left">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e2efe7] dark:divide-[#283731]">
                    @forelse($recentBookings as $b)
                        <tr class="hover:bg-[#F6FBF8] dark:hover:bg-[#1c2622]/50">
                            <td class="px-4 py-3 font-mono font-semibold text-brand dark:text-brand-dark">{{ $b->booking_code }}
                            </td>
                            <td class="px-4 py-3">{{ $b->patient_name }}</td>
                            <td class="px-4 py-3">{{ $b->doctor->name ?? '-' }}</td>
                            <td class="px-4 py-3">{{ $b->exam_date->format('d/m/Y') }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $b->queue_number }}</td>
                            <td class="px-4 py-3"><span
                                    class="text-xs font-semibold px-2 py-1 rounded-full {{ $b->status_badge_class }}">{{ $b->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-gray-400">Belum ada booking</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection