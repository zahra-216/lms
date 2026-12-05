<?php

namespace App\Exceptions;

use RuntimeException;

/** Zoom refused to hand over a recording file (401 / 403). A fresh download address from Zoom usually fixes it. */
class ZoomDownloadDenied extends RuntimeException
{
}
