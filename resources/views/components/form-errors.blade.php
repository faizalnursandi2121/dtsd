@if ($errors->any())
    <div {{ $attributes->class(['mb-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700']) }} role="alert">
        <p class="font-semibold">Periksa kembali isian berikut:</p>
        <ul class="mt-1 list-inside list-disc space-y-0.5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
