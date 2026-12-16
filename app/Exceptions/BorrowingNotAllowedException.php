<?php

namespace App\Exceptions;

use RuntimeException;

class BorrowingNotAllowedException extends RuntimeException
{
    public static function limitReached(int $limit): self
    {
        return new self("Siswa sudah mencapai batas peminjaman {$limit} buku.");
    }

    public static function overdueBooks(): self
    {
        return new self('Siswa masih punya buku terlambat dan harus mengembalikannya sebelum meminjam lagi.');
    }

    public static function requestNotPending(): self
    {
        return new self('Permintaan peminjaman ini sudah tidak menunggu.');
    }

    public static function noCopiesSelected(): self
    {
        return new self('Pilih minimal satu eksemplar fisik untuk dipinjamkan.');
    }

    public static function multipleCopiesSameBook(): self
    {
        return new self('Aturan perpustakaan hanya mengizinkan satu eksemplar dari judul yang sama per transaksi peminjaman.');
    }
}
