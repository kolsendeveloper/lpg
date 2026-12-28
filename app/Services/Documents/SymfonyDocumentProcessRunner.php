<?php

namespace App\Services\Documents;

use RuntimeException;
use Symfony\Component\Process\Process;

class SymfonyDocumentProcessRunner implements DocumentProcessRunner
{
    public function run(array $command, int $timeout): string
    {
        $process = new Process($command);
        $process->setTimeout($timeout);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Document processing tool failed: '.trim($process->getErrorOutput()));
        }

        return $process->getOutput();
    }
}
