<?php

use App\Models\Book;
use App\Models\Category;
use App\Services\Student\BookmarkService;
use App\Support\Student\InteractsWithStudentArea;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * “Jelajah buku” — searchable catalogue with category filter, popularity sort,
 * covers, availability and bookmarks.
 */
new #[Layout('livewire.siswa.layouts.app')] class extends Component
{
    use InteractsWithStudentArea;
    use WithPagination;

    /** Kept in the URL so a search can be shared or bookmarked. */
    #[Url(as: 'q', except: '')]
    public string $search = '';

    /** Category id, or '' for every category. */
    #[Url(as: 'kategori', except: '')]
    public string $category = '';

    /** '', 'populer' (most borrowed) or 'terbaru' (newest). */
    #[Url(as: 'urut', except: '')]
    public string $sort = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'category', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function clearSearch(): void
    {
        $this->search = '';
        $this->resetPage();
    }

    public function setCategory(string $category = ''): void
    {
        $this->category = $category;
        $this->resetPage();
    }

    public function setSort(string $sort = ''): void
    {
        $this->sort = in_array($sort, ['populer', 'terbaru'], true) ? $sort : '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->category = '';
        $this->sort = '';
        $this->resetPage();
    }

    public function with(): array
    {
        return [
            'books' => $this->books(),
            'categories' => $this->categories(),
            'activeCategory' => collect($this->categories())->firstWhere('id', (int) $this->category),
            'bookmarked' => app(BookmarkService::class)->bookmarkedIds($this->studentUuid()),
            'hasFilters' => trim($this->search) !== '' || $this->category !== '' || $this->sort !== '',
        ];
    }

    /**
     * @return Collection<int, Category>
     */
    private function categories(): Collection
    {
        return Category::query()
            ->whereHas('books')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function books(): LengthAwarePaginator
    {
        $query = Book::query()
            ->search($this->search)
            ->with(['author', 'category'])
            ->withCount(['copies as available_copies_count' => fn ($builder) => $builder->available()])
            ->withCount('loanItems');

        if ($this->category !== '') {
            $query->where('category_id', (int) $this->category);
        }

        match ($this->sort) {
            'populer' => $query->orderByDesc('loan_items_count')->orderBy('title'),
            'terbaru' => $query->orderByDesc('id'),
            default => $query->orderBy('title'),
        };

        return $query->paginate(12);
    }
};
