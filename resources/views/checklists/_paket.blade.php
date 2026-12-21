{{-- Pilihan paket pemeriksaan. Variabel: $packages (hasil SectionGroups::make), $checked (bool awal) --}}
@php $named = array_values(array_filter($packages, fn ($g) => $g['name'])); $checked = $checked ?? true; $selected = $selected ?? null; $init = $selected !== null ? array_map('strval', $selected) : ($checked ? array_map('strval', array_column($named, 'number')) : []); @endphp
@if ($named)
<div x-data="{ pilih: @json($init), semua: @json(array_map('strval', array_column($named, 'number'))) }">
    <div class="mb-2 flex items-center justify-between">
        <span class="text-sm font-medium">Paket pemeriksaan <span class="font-normal text-slate-500">(pilih sesuai jenis pekerjaan)</span></span>
        <span class="flex gap-3 text-xs"><button type="button" @click="pilih = [...semua]" class="font-medium text-navy-600 hover:underline"><i data-lucide="circle-check" class="ui-action-icon" aria-hidden="true"></i>Pilih semua</button><button type="button" @click="pilih = []" class="font-medium text-slate-500 hover:underline"><i data-lucide="rotate-ccw" class="ui-action-icon" aria-hidden="true"></i>Kosongkan</button></span>
    </div>
    <div class="grid gap-2 sm:grid-cols-2">
        @foreach ($named as $g)
            <label class="flex cursor-pointer items-start gap-2 rounded-lg border px-3 py-2 text-sm" :class="pilih.includes('{{ $g['number'] }}') ? 'border-navy-600 bg-navy-50' : 'border-slate-200'">
                <input type="checkbox" name="{{ $field ?? 'paket[]' }}" value="{{ $g['number'] }}" x-model="pilih" class="mt-0.5 rounded border-slate-300">
                <span><span class="font-semibold text-navy-800">{{ $g['number'] }}.</span> {{ $g['name'] }} <span class="text-xs text-slate-500">({{ count($g['rows']) }} item)</span></span>
            </label>
        @endforeach
    </div>
    <p class="mt-1 text-xs text-slate-500" x-text="pilih.length + ' dari ' + semua.length + ' paket dipilih'"></p>
</div>
@endif
