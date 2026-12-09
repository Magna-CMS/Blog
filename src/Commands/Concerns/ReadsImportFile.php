<?php

declare(strict_types=1);

namespace MagnaCms\Blog\Commands\Concerns;

use Illuminate\Console\Command;

/**
 * The import commands' shared first step: read the file named by the `file`
 * argument, saying why on the console when it cannot be read.
 *
 * @phpstan-require-extends Command
 */
trait ReadsImportFile
{
    /** The file's contents, or null after reporting why there are none. */
    private function readImportFile(): ?string
    {
        $file = (string) $this->argument('file');

        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return null;
        }

        $contents = file_get_contents($file);
        if ($contents === false) {
            $this->error("Cannot read: {$file}");

            return null;
        }

        return $contents;
    }
}
