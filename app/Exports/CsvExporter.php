<?php
/**
 * CsvExporter — outputs data as a downloadable CSV file
 */
class CsvExporter
{
    /**
     * Stream a CSV download to the browser.
     *
     * @param array  $data     Array of associative arrays (rows)
     * @param array  $headers  Column headers (keys map to $data keys)
     * @param string $filename Download filename (without .csv)
     */
    public static function export(array $data, array $headers, string $filename): never
    {
        $filename = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $filename);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');

        // BOM for Excel UTF-8 compatibility
        fputs($out, "\xEF\xBB\xBF");

        // Header row
        fputcsv($out, array_values($headers));

        // Data rows
        foreach ($data as $row) {
            $line = [];
            foreach (array_keys($headers) as $key) {
                $line[] = $row[$key] ?? '';
            }
            fputcsv($out, $line);
        }

        fclose($out);
        exit;
    }
}
