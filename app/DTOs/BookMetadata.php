<?php

namespace App\DTOs;

/**
 * Bibliographic data of one ISBN, in the shape of the book form. Every field is
 * optional: public catalogues are rarely complete.
 */
final readonly class BookMetadata
{
    public function __construct(
        public ?string $title = null,
        public ?string $author = null,
        public ?string $publisher = null,
        public ?int $publicationYear = null,
        public ?int $pageCount = null,
        public ?string $language = null,
        public ?string $description = null,
        public ?string $coverUrl = null,
    ) {}

    /** This result, with its gaps filled from another catalogue. */
    public function mergedWith(?self $other): self
    {
        if ($other === null) {
            return $this;
        }

        $values = [];

        foreach ($this->toArray() as $field => $value) {
            $values[$field] = $value ?? $other->{$field};
        }

        return new self(...$values);
    }

    /**
     * @return array{title: ?string, author: ?string, publisher: ?string, publicationYear: ?int, pageCount: ?int, language: ?string, description: ?string, coverUrl: ?string}
     */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
