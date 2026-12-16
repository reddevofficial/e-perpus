<?php

namespace Database\Factories;

use App\Enums\LoanKind;
use App\Enums\LoanStatus;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class LoanFactory extends Factory
{
    protected $model = Loan::class;

    public function definition(): array
    {
        return [
            'student_uuid' => (string) Str::uuid(),
            'student_name_snapshot' => fake()->name(),
            'student_number_snapshot' => fake()->numerify('005#######'),
            'student_class_snapshot' => 'XI PPLG A',
            'staff_id' => User::factory(),
            'borrowed_at' => now(),
            'due_date' => now()->addDays(7)->toDateString(),
            'status' => LoanStatus::Active,
        ];
    }

    public function textbook(): static
    {
        return $this->state(fn () => ['kind' => LoanKind::Textbook]);
    }

    public function overdue(): static
    {
        return $this->state(fn () => [
            'borrowed_at' => now()->subDays(14),
            'due_date' => now()->subDays(7)->toDateString(),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => LoanStatus::Completed,
            'returned_at' => now(),
        ]);
    }
}
