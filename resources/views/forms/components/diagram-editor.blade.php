@php
    use Filament\Support\Facades\FilamentAsset;

    $statePath = $getStatePath();
    $isDisabled = $isDisabled();
    $height = $getPreviewHeight();
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        x-load
        x-load-src="{{ FilamentAsset::getAlpineComponentSrc('diagram-editor', 'lucassdoro/filament-flowpilot') }}"
        x-data="diagramEditorFormComponent({
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
            editorUrl: @js($getEditorUrl()),
            title: @js(__('flowpilot::flowpilot.editor_title')),
            fileName: @js(strip_tags((string) $getLabel())),
        })"
        {{ $getExtraAttributeBag()->class(['fi-flowpilot-diagram-editor']) }}
    >
        <div class="fi-flowpilot-preview" style="min-height: {{ min($height, 160) }}px">
            <img
                x-show="hasDiagram"
                x-bind:src="previewSrc"
                alt="{{ __('flowpilot::flowpilot.preview_alt') }}"
                class="fi-flowpilot-preview-image"
                style="max-height: {{ $height }}px"
            />

            <p x-show="! hasDiagram" class="fi-flowpilot-empty">
                {{ __('flowpilot::flowpilot.empty') }}
            </p>
        </div>

        @unless ($isDisabled)
            @if ($isEditorAvailable())
                <div class="fi-flowpilot-actions">
                    <x-filament::button
                        color="gray"
                        icon="heroicon-m-pencil-square"
                        size="sm"
                        x-on:click="open()"
                    >
                        <span x-text="hasDiagram ? @js(__('flowpilot::flowpilot.edit')) : @js(__('flowpilot::flowpilot.create'))"></span>
                    </x-filament::button>

                    <x-filament::link
                        x-show="hasDiagram"
                        x-on:click="clear()"
                        color="danger"
                        size="sm"
                        tag="button"
                    >
                        {{ __('flowpilot::flowpilot.clear') }}
                    </x-filament::link>
                </div>
            @else
                <p class="fi-flowpilot-missing">{{ __('flowpilot::flowpilot.not_installed') }}</p>
            @endif
        @endunless

        <template x-teleport="body">
            <div
                x-show="isOpen"
                x-ref="overlay"
                x-cloak
                class="fi-flowpilot-overlay"
                role="dialog"
                aria-modal="true"
                aria-label="{{ __('flowpilot::flowpilot.editor_title') }}"
            ></div>
        </template>
    </div>
</x-dynamic-component>
