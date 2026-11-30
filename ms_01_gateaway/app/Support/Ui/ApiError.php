<?php

declare(strict_types=1);

namespace App\Support\Ui;

use RuntimeException;

/** A failure worth showing to the user: rejected input, denied access or an unreachable service. */
final class ApiError extends RuntimeException {}
