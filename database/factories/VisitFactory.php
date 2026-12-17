<?php

namespace Database\Factories;

use App\Models\BorrowingRequest;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class VisitFactory extends Factory
{
    protected $model = Visit::class;

    public function definition(): array
    {
        return [
            'student_uuid' => (string) Str::uuid(),
            'student_name_snapshot' => fake()->name(),
            'student_number_snapshot' => fake()->numerify('005#######'),
            'student_class_snapshot' => 'XI PPLG A',
            'visit_date' => today(),
            'visited_at' => now(),
        ];
    }

    public function on(Carbon $moment): static
    {
        return $this->state(fn () => [
            'visit_date' => $moment->toDateString(),
            'visited_at' => $moment,
        ]);
    }

    public function borrowing(): static
    {
        return $this->state(fn () => ['borrowing_request_id' => BorrowingRequest::factory()]);
    }
}
