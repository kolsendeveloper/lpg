<?php

namespace App\Services\Documents;

interface DocumentProcessRunner
{
    /**
     * @param  list<string>  $command
     */
    public function run(array $command, int $timeout): string;
}
