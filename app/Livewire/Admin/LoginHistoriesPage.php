<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\LoginHistory;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class LoginHistoriesPage extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('login_histories.view') || auth()->user()?->can('audit_logs.view'), 403);
    }

    public function render(): View
    {
        $query = LoginHistory::query()->with('user')->latest('id');

        if ($this->search !== '') {
            $term = '%' . trim($this->search) . '%';
            $query->where(fn ($q) => $q->where('ip_address', 'like', $term)
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term)));
        }

        return view('livewire.admin.login-histories-page', [
            'histories' => $query->paginate(20),
        ]);
    }
}
