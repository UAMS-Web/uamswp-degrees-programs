<?php

declare(strict_types=1);

// Dependencies and version for view.js, which needs nothing from WordPress. Written by hand: there is no build step. The version is the file time, for cache busting.
return [
    'dependencies' => [],
    'version' => (string) filemtime(__DIR__.'/view.js'),
];
