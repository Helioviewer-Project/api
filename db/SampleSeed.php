<?php
declare(strict_types=1);

use Phinx\Seed\AbstractSeed;

/**
 * One sample data source for a fresh install: its jp2 files, kept as a tar under
 * db/sample/, go into jp2_dir (settings/Config.ini), its `data` rows go into the
 * database as the old installer indexed them, and the source is enabled.
 * Every Sample* seed in db/seeds extends this class with its tar name and rows.
 * Safe to run again: files are written in place, rows already there are skipped.
 */
abstract class SampleSeed extends AbstractSeed
{
    /** File name under db/sample without .tar, for example AIA_171 */
    protected string $tar;

    /** Column names of `data` without id, in the order the rows use */
    protected array $columns;

    /** One list per jp2 file, values in $columns order */
    protected array $rows;

    public function getDependencies(): array
    {
        return ['Datasources'];
    }

    public function run(): void
    {
        $jp2Dir = $this->jp2Dir();
        $tar = new PharData(__DIR__ . '/sample/' . $this->tar . '.tar');
        $tar->extractTo($jp2Dir, null, true);

        $rows = array_map(fn (array $values) => array_combine($this->columns, $values), $this->rows);
        $pdo = $this->getAdapter()->getConnection();
        $quoted = implode(', ', array_map(fn (array $row) => $pdo->quote($row['filename']), $rows));
        $have = array_column($this->fetchAll("SELECT filename FROM data WHERE filename IN ($quoted)"), 'filename');
        $new = array_values(array_filter($rows, fn (array $row) => !in_array($row['filename'], $have, true)));
        if ($new !== []) {
            $this->table('data')->insert($new)->saveData();
        }

        $sources = array_unique(array_column($rows, 'sourceId'));
        sort($sources);
        $this->execute('UPDATE datasources SET enabled = 1 WHERE id IN (' . implode(', ', $sources) . ')');

        $this->output->writeln(sprintf('%s: %d files into %s, %d new rows, source %s enabled',
            $this->tar, count($tar), $jp2Dir, count($new), implode(', ', $sources)));
    }

    private function jp2Dir(): string
    {
        $config = parse_ini_file(__DIR__ . '/../settings/Config.ini', true);
        foreach ($config as $section) {
            if (is_array($section) && isset($section['jp2_dir'])) {
                return rtrim($section['jp2_dir'], '/');
            }
        }
        throw new RuntimeException('jp2_dir not found in settings/Config.ini');
    }
}
