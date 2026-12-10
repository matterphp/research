<?php

declare(strict_types=1);

// Runs inside every server. Reports everything PHP was handed for the request.

require_once __DIR__ . '/../../lib/http/probe.php';

header('Content-Type: application/json');

echo Matter\Research\Http\report();
