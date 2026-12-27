<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$process = new \JDZ\Utils\Process();

// Start the main process
$process->startSection("Main Process");

// Start a subsection
$process->startSubsection("Loading Data");
// Simulate loading data with a delay
sleep(1);
$process->endSubsection();

// Start another subsection
$process->startSubsection("Processing Data");
// Simulate processing with a delay
sleep(2);
$process->endSubsection();

// End the main section
$process->endSection();

// Get the formatted time for the entire process
echo 'Total execution time ' . $process->getTime() . "\n\n"; // Example output: "3 s 4 ms"

// Export the sections and subsections in a hierarchical format
echo 'Export :' . "\n";
print_r($process->toArray());
