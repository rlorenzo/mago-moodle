<?php

declare(strict_types=1);

namespace Rlorenzo\MagoMoodle\Internal;

use RuntimeException;

/**
 * Thrown from the SIGALRM handler when a sniff runs past its time limit on a file.
 *
 * @internal
 */
final class SniffTimeout extends RuntimeException {}
