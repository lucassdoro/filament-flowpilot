@php
    use LucasDoro\FlowPilot\Diagram;

    $svg = $getState();
@endphp

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    <div {{ $getExtraAttributeBag()->class(['fi-flowpilot-preview']) }}>
        @if (Diagram::isValid($svg))
            <img
                src="{{ Diagram::toDataUri($svg) }}"
                alt="{{ __('flowpilot::flowpilot.preview_alt') }}"
                class="fi-flowpilot-preview-image"
                style="max-height: {{ $getPreviewHeight() }}px"
            />
        @else
            <p class="fi-flowpilot-empty">{{ __('flowpilot::flowpilot.empty') }}</p>
        @endif
    </div>
</x-dynamic-component>
