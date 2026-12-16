<?php

namespace Database\Factories;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Publisher;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    protected $model = Book::class;

    public function definition(): array
    {
        return [
            'isbn' => fake()->unique()->isbn13(),
            'title' => fake()->sentence(4),
            'category_id' => Category::factory(),
            'author_id' => Author::factory(),
            'publisher_id' => Publisher::factory(),
            'publication_year' => fake()->numberBetween(1990, (int) date('Y')),
            'description' => fake()->paragraph(),
            'language' => 'id',
            'page_count' => fake()->numberBetween(50, 900),
        ];
    }

    /**
     * Buku paket for the given classes, or for every class.
     *
     * @param  list<string>|null  $classes
     */
    public function textbook(?array $classes = null): static
    {
        return $this->state(fn () => ['is_textbook' => true, 'textbook_classes' => $classes]);
    }
}
