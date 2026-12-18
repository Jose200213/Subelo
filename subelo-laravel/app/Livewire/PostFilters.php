<?php

namespace App\Livewire;

use App\Models\Category;
use App\Support\ParaTi;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class PostFilters extends Component
{
    #[Url(except: '')]
    public $search = '';

    #[Url(except: '')]
    public $category = '';

    #[Url(except: '')]
    public $dateFrom = '';

    #[Url(except: '')]
    public $dateTo = '';

    // 'votes' (más votados) o 'recent' (más recientes)
    #[Url(except: 'votes')]
    public $sort = 'votes';

    // «Qué buscas»: '' (todos los tipos) o una clave de Post::KINDS
    #[Url(except: '')]
    public $kind = '';

    // Pestaña: '' (todos), 'para-ti', 'cerca' o 'following' (solo con sesión). No es un filtro:
    // «Limpiar filtros» la respeta
    #[Url(except: '')]
    public $feed = '';

    public function mount(): void
    {
        $this->feed = ParaTi::normalizarFeed($this->feed, Auth::check());
    }

    // Cada vez que cambia cualquier propiedad, avisamos a la lista de posts
    public function updated()
    {
        $this->dispatchFilters();
    }

    public function setFeed(string $feed): void
    {
        $this->feed = ParaTi::normalizarFeed($feed, Auth::check());

        $this->dispatchFilters();
    }

    #[On('reset-feed-filters')]
    public function resetFilters()
    {
        $this->reset(['search', 'category', 'dateFrom', 'dateTo', 'sort', 'kind']);

        $this->dispatchFilters();
    }

    private function dispatchFilters(): void
    {
        $this->dispatch('filter-changed', filters: [
            'search' => $this->search,
            'category' => $this->category,
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'sort' => $this->sort,
        ], feed: $this->feed, kind: $this->kind);
    }

    public function render()
    {
        // Por nombre y «Otros deportes» al final
        $categories = Category::ordenadas()->get();

        return view('livewire.post-filters', [
            'categories' => $categories,
        ]);
    }
}
