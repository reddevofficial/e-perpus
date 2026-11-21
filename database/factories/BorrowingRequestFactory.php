<?php

namespace Database\Factories;

use App\Enums\BorrowingRequestStatus;
use App\Models\BorrowingRequest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BorrowingRequestFactory extends Factory
{
    protected $model = BorrowingRequest::class;

    public function definition(): array
    {
        return [
            'student_uuid' => (string) Str::uuid(),
            'student_name_snapshot' => fake()->name(),
            'student_number_snapshot' => fake()->numerify('005#######'),
            'student_class_snapshot' => 'XI PPLG A',
            'status' => BorrowingRequestStatus::Pending,
            'requested_at' => now(),
        ];
    }

    public function borrowed(): static
    {
        return $this->state(fn () => [
            'status' => BorrowingRequestStatus::Borrowed,
            'processed_at' => now(),
        ]);
    }
}
