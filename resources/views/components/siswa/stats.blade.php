@props(['items' => [], 'inverse' => false])

{{-- A plain row of figures. Each item: label, value and an optional `alert` flag. --}}
<dl {{ $attributes->merge(['class' => 'flex flex-wrap gap-x-10 gap-y-4']) }}>
    @foreach ($items as $item)
        <div class="flex flex-col-reverse">
            <dt @class(['text-sm', 'text-brand-100' => $inverse, 'text-muted' => ! $inverse])>{{ $item['label'] }}</dt>
            <dd @class(['text-3xl font-semibold tracking-tight tabular-nums', 'text-rose-700' => ! $inverse && ($item['alert'] ?? false), 'text-blush' => $inverse && ($item['alert'] ?? false), 'text-spine-mustard' => $inverse && ! ($item['alert'] ?? false)])>{{ $item['value'] }}</dd>
        </div>
    @endforeach
</dl>
