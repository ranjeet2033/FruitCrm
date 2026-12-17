<?php

namespace App\Livewire\Components;

use Livewire\Attributes\Modelable;
use Livewire\Component;

class SearchableSelect extends Component
{
    #[Modelable]
    public int|string|null $value = null;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $options = [];

    public string $label = '';

    public string $placeholder = '';

    public string $shortcut = 'party-search';

    public string $mode = 'party';

    public string $search = '';

    public function getFilteredOptionsProperty(): array
    {
        $term = mb_strtolower(trim($this->search));
        if ($term === '') {
            return array_slice($this->options, 0, 20);
        }

        $filtered = array_filter($this->options, function (array $option) use ($term): bool {
            $haystack = mb_strtolower(implode(' ', [
                (string) ($option['name'] ?? ''),
                (string) ($option['name_hi'] ?? ''),
                (string) ($option['code'] ?? ''),
                (string) ($option['mobile'] ?? ''),
            ]));

            return str_contains($haystack, $term);
        });

        return array_values(array_slice($filtered, 0, 20));
    }

    public function getSelectedOptionProperty(): ?array
    {
        if ($this->value === null || $this->value === '') {
            return null;
        }

        foreach ($this->options as $option) {
            if ((string) ($option['id'] ?? '') === (string) $this->value) {
                return $option;
            }
        }

        return null;
    }

    public function selectOption(int|string $id): void
    {
        $this->value = $id;
        $this->search = '';
        $this->dispatch('searchable-select-changed', id: $id, mode: $this->mode);
    }

    public function clearSelection(): void
    {
        $this->value = null;
        $this->search = '';
        $this->dispatch('searchable-select-changed', id: null, mode: $this->mode);
    }

    public function render()
    {
        return view('livewire.components.searchable-select');
    }
}
