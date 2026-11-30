<?php

namespace App\Services\Support;

use Illuminate\Http\UploadedFile;

interface SupportAttachmentScanner
{
    /** Reject the upload unless a trusted scanner confirms that it is clean. */
    public function assertClean(UploadedFile $file): void;
}
