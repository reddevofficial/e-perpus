<?php

namespace Database\Factories;

use App\Enums\BookCondition;
use App\Enums\BookCopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookCopyFactory extends Factory
{
    protected $model = BookCopy::class;

    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'inventory_number' => 'INV-'.fake()->unique()->numerify('######'),
            'barcode' => null,
            'condition' => BookCondition::Good,
            'status' => BookCopyStatus::Available,
        ];
    }

    public function borrowed(): static
    {
        return $this->state(fn () => ['status' => BookCopyStatus::Borrowed]);
    }

    public function maintenance(): static
    {
        return $this->state(fn () => ['status' => BookCopyStatus::Maintenance]);
    }
}
