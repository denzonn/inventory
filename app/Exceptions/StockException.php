<?php

namespace App\Exceptions;

use RuntimeException;

/** Pelanggaran aturan stok (stok tidak cukup, batch wajib, batch expired, dll.). Pesan siap tampil ke user. */
class StockException extends RuntimeException {}
