<?php

namespace App\DTOs;

use Illuminate\Support\Carbon;
use Throwable;

/**
 * Normalised student identity returned by the attendance database.
 *
 * Attendance schemas differ between schools, so the lookup service maps
 * every configured column into this stable shape. The rest of the
 * application only ever consumes StudentData.
 */
final readonly class StudentData
{
    public function __construct(
        public string $uuid,
        public string $name,
        public ?string $studentNumber = null,
        public ?string $nipd = null,
        public ?string $className = null,
        public bool $isActive = true,
        public ?string $birthDate = null,
        public ?string $photoPath = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            uuid: (string) $data['uuid'],
            name: (string) $data['name'],
            studentNumber: isset($data['student_number']) ? (string) $data['student_number'] : null,
            nipd: isset($data['nipd']) ? (string) $data['nipd'] : null,
            className: isset($data['class']) ? (string) $data['class'] : null,
            isActive: (bool) ($data['is_active'] ?? true),
            birthDate: isset($data['birth_date']) ? (string) $data['birth_date'] : null,
            photoPath: filled($data['photo_path'] ?? null) ? (string) $data['photo_path'] : null,
        );
    }

    /**
     * Immutable identity snapshot stored on requests and loans so that
     * historical records stay readable even if the attendance database
     * changes later.
     */
    public function toSnapshot(): array
    {
        return [
            'student_uuid' => $this->uuid,
            'student_name_snapshot' => $this->name,
            'student_number_snapshot' => $this->studentNumber,
            'student_class_snapshot' => $this->className,
        ];
    }

    /**
     * Default password for the student's E-Perpus account.
     *
     * Derived from the date of birth read from the attendance database, never
     * from a card or from browser input.
     */
    public function defaultPassword(?string $format = null): ?string
    {
        if (blank($this->birthDate)) {
            return null;
        }

        try {
            return Carbon::parse($this->birthDate)
                ->format($format ?? (string) config('library.students.password_format', 'dmY'));
        } catch (Throwable) {
            return null;
        }
    }

    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'student_number' => $this->studentNumber,
            'nipd' => $this->nipd,
            'class' => $this->className,
            'is_active' => $this->isActive,
            'birth_date' => $this->birthDate,
            'photo_path' => $this->photoPath,
        ];
    }
}
