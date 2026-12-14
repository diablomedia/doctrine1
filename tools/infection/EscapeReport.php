<?php

declare(strict_types=1);

use Infection\Event\Events\MutationAnalysis\MutationEvaluation\MutantProcessWasFinished;
use Infection\Event\Events\MutationAnalysis\MutationEvaluation\MutantProcessWasFinishedSubscriber;
use Infection\Event\Events\MutationAnalysis\MutationTestingWasFinished;
use Infection\Event\Events\MutationAnalysis\MutationTestingWasFinishedSubscriber;
use Infection\Mutant\DetectionStatus;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;

use function Safe\fwrite;
use function Safe\rewind;
use function Safe\tmpfile;

/** Keep only counts in memory and publish the report when Infection finishes. */
final class EscapeReport implements MutantProcessWasFinishedSubscriber, MutationTestingWasFinishedSubscriber
{
    private array $files    = array();
    private array $mutators = array();
    /** @var resource */
    private $details;
    private readonly string $prefix;

    public function __construct(private readonly string $root, bool $focused, private readonly OutputInterface $output)
    {
        $this->prefix  = $focused ? 'infection-focused-escaped' : 'infection-escaped';
        $this->details = tmpfile();
    }

    public function onMutantProcessWasFinished(MutantProcessWasFinished $event): void
    {
        $result = $event->executionResult;
        if ($result->getDetectionStatus() !== DetectionStatus::ESCAPED) {
            return;
        }

        $file                     = Path::makeRelative($result->getOriginalFilePath(), $this->root);
        $mutator                  = $result->getMutatorName();
        $this->files[$file]       = ($this->files[$file] ?? 0)       + 1;
        $this->mutators[$mutator] = ($this->mutators[$mutator] ?? 0) + 1;

        $row = json_encode(array(
            'file'    => $file,
            'line'    => $result->getOriginalStartingLine(),
            'mutator' => $mutator,
            'id'      => $result->getMutantHash(),
            'diff'    => $result->getMutantDiff(),
        ), JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        if (fwrite($this->details, $row . "\n") !== strlen($row) + 1) {
            throw new RuntimeException('Incomplete write to the Infection escape report.');
        }
    }

    public function onMutationTestingWasFinished(MutationTestingWasFinished $event): void
    {
        $total  = array_sum($this->files);
        $report = "# Escaped mutations\n\nEscaped mutants — $total  \nAffected files — " . count($this->files) . "\n";
        $report .= "\n[Individual mutations and diffs]($this->prefix.jsonl)\n";
        foreach (array('Source file' => $this->files, 'Mutator' => $this->mutators) as $label => $counts) {
            arsort($counts);
            $report .= "\n| $label | Escaped |\n| --- | ---: |\n";
            foreach ($counts as $name => $count) {
                $report .= "| `$name` | $count |\n";
            }
        }

        $path       = $this->root . '/tests/coverage/' . $this->prefix;
        $filesystem = new Filesystem();
        rewind($this->details);
        $filesystem->dumpFile($path . '.jsonl', $this->details);
        $filesystem->dumpFile($path . '.md', $report);
        $this->output->writeln("\nEscape report saved to $path.md");
    }
}
