<?php
/**
 * Exportacion de reportes. Respeta SIEMPRE los permisos del usuario:
 * los filtros de alcance se aplican en la consulta, no en la vista.
 */
namespace App\Services;

class ReportService
{
    /** Genera un CSV compatible con Excel (BOM + separador ;). */
    public function toCsv(array $headers, array $rows, array $columns)
    {
        $output = "\xEF\xBB\xBF";
        $output .= implode(';', array_map(array($this, 'escapeCell'), $headers)) . "\r\n";

        foreach ($rows as $row) {
            $line = array();
            foreach ($columns as $column) {
                $value = isset($row[$column]) ? $row[$column] : '';
                $line[] = $this->escapeCell($value);
            }
            $output .= implode(';', $line) . "\r\n";
        }
        return $output;
    }

    /**
     * HTML listo para imprimir a PDF desde el navegador.
     * Se evita una dependencia externa manteniendo PHP 7.4 sin Composer.
     */
    public function toPrintableHtml($title, array $headers, array $rows, array $columns, $institution = '')
    {
        $html = '<!doctype html><html lang="es"><head><meta charset="utf-8">';
        $html .= '<title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>';
        $html .= '<style>
            body{font-family:Segoe UI,Arial,sans-serif;color:#12263f;margin:24px;}
            h1{font-size:18px;margin:0 0 4px;color:#0B5ED7;}
            .meta{font-size:12px;color:#64748b;margin-bottom:16px;}
            table{width:100%;border-collapse:collapse;font-size:12px;}
            th{background:#0B5ED7;color:#fff;text-align:left;padding:8px;}
            td{padding:6px 8px;border-bottom:1px solid #e2e8f0;}
            tr:nth-child(even) td{background:#f8fafc;}
            @media print{.no-print{display:none;}}
        </style></head><body>';
        $html .= '<h1>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h1>';
        $html .= '<div class="meta">' . htmlspecialchars($institution, ENT_QUOTES, 'UTF-8')
              . ' &middot; Generado el ' . date('d/m/Y H:i') . '</div>';
        $html .= '<button class="no-print" onclick="window.print()">Imprimir / Guardar como PDF</button><br><br>';
        $html .= '<table><thead><tr>';
        foreach ($headers as $header) {
            $html .= '<th>' . htmlspecialchars($header, ENT_QUOTES, 'UTF-8') . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($columns as $column) {
                $value = isset($row[$column]) ? $row[$column] : '';
                $html .= '<td>' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table></body></html>';
        return $html;
    }

    private function escapeCell($value)
    {
        $value = (string) $value;
        // Neutraliza formulas maliciosas al abrir el CSV en Excel.
        if ($value !== '' && in_array($value[0], array('=', '+', '-', '@'), true)) {
            $value = "'" . $value;
        }
        $value = str_replace(array("\r", "\n", ';', '"'), array(' ', ' ', ',', "'"), $value);
        return $value;
    }
}
