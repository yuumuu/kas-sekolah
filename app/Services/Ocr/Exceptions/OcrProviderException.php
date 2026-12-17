<?php

namespace App\Services\Ocr\Exceptions;

use RuntimeException;

/**
 * Exception aman untuk kegagalan penyedia OCR (pesan ramah pengguna, tanpa membocorkan API key).
 */
class OcrProviderException extends RuntimeException {}
