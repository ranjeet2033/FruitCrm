@props([
    'options' => [],
    'label' => '',
    'placeholder' => '',
    'shortcut' => 'party-search',
    'mode' => 'party',
])

<livewire:components.searchable-select
    :options="$options"
    :label="$label"
    :placeholder="$placeholder"
    :shortcut="$shortcut"
    :mode="$mode"
    {{ $attributes }}
/>
