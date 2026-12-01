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
            clearConfirmation: @js(__('flowpilot::flowpilot.clear_confirmation')),
            closeLabel: @js(__('flowpilot::flowpilot.close')),
        })"
        {{ $getExtraAttributeBag()->class(['fi-flowpilot-diagram-editor']) }}
    >
        <div class="fi-flowpilot-preview">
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
                        aria-haspopup="dialog"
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
    </div>
</x-dynamic-component>
