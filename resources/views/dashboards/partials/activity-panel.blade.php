@php
    $roleLabel = $role ?? (auth()->user()->role ?? 'super_admin');
@endphp

<div class="bg-white border border-simincas-mist rounded-2xl p-5 h-full">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-sm font-bold text-simincas-forest">Aktivitas Terbaru</h2>
        <span class="px-2 py-0.5 text-[11px] rounded-full bg-simincas-mist text-simincas-forest font-semibold">
            {{ str($roleLabel)->replace('_', ' ')->title() }}
        </span>
    </div>

    <ul class="space-y-3 text-xs text-slate-600">
        @forelse (($activities ?? []) as $item)
            @php
                $data = is_object($item) ? (array) $item : (array) $item;

                $title = $data['title']
                    ?? trim(
                        ($data['unit'] ?? '')
                        . (isset($data['nama']) ? ' — '.$data['nama'] : '')
                        . (isset($data['status']) ? ' ('.$data['status'].')' : '')
                    );
                $title = $title !== '' ? $title : 'Aktivitas berkas';

                $time = $data['time']
                    ?? trim(
                        (isset($data['rm']) ? 'RM '.$data['rm'] : '')
                        . (isset($data['tanggal']) ? ' • '.$data['tanggal'] : '')
                    );
                $time = $time !== '' ? $time : '-';
            @endphp

            <li class="flex items-start gap-2.5">
                <span class="mt-1.5 w-2 h-2 rounded-full bg-simincas-sprout shrink-0"></span>
                <div class="min-w-0">
                    <div class="font-medium text-slate-800 truncate">{{ $title }}</div>
                    <div class="text-[11px] text-slate-400">{{ $time }}</div>
                </div>
            </li>
        @empty
            <li class="text-slate-400 py-4 text-center">Belum ada aktivitas terbaru.</li>
        @endforelse
    </ul>
</div>
