<?php

namespace App\DTOs;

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
        public ?string $className = null,
        public bool $isActive = true,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            uuid: (string) $data['uuid'],
            name: (string) $data['name'],
            studentNumber: isset($data['student_number']) ? (string) $data['student_number'] : null,
            className: isset($data['class']) ? (string) $data['class'] : null,
            isActive: (bool) ($data['is_active'] ?? true),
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

    public function toArray(): array
    {
        return [
            'uuid' => $this->uuid,
            'name' => $this->name,
            'student_number' => $this->studentNumber,
            'class' => $this->className,
            'is_active' => $this->isActive,
        ];
    }
}
