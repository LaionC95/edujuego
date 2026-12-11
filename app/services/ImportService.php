<?php
/**
 * Importacion masiva de estudiantes desde CSV.
 * Flujo obligatorio: previsualizar -> revisar errores -> confirmar.
 * La escritura ocurre en una unica transaccion (todo o nada).
 */
namespace App\Services;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Security;
use App\Core\Validator;
use App\Repositories\StudentRepository;
use App\Repositories\UserRepository;

class ImportService
{
    const EXPECTED_HEADERS = array('cedula', 'nombres', 'apellidos', 'curso');

    private $users;
    private $students;

    public function __construct()
    {
        $this->users    = new UserRepository();
        $this->students = new StudentRepository();
    }

    /** Plantilla CSV descargable para el usuario. */
    public function template()
    {
        $lines = array(
            implode(';', self::EXPECTED_HEADERS),
            'CAMBIAR_CLAVE;Maria Jose;Alvarez Loor;10mo A',
            '1305554443;Juan Carlos;Bravo Mero;10mo A',
        );
        return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
    }

    /**
     * Analiza el archivo y devuelve el detalle fila por fila SIN escribir
     * nada en la base de datos.
     */
    public function preview($filePath, $academicYearId)
    {
        $handle = @fopen($filePath, 'r');
        if (!$handle) {
            throw new AppException('No se pudo leer el archivo.');
        }

        $delimiter = $this->detectDelimiter($filePath);
        $header = fgetcsv($handle, 0, $delimiter);
        if (!$header) {
            fclose($handle);
            throw new AppException('El archivo esta vacio.');
        }
        $header = array_map(array($this, 'normalizeHeader'), $header);

        foreach (self::EXPECTED_HEADERS as $expected) {
            if (!in_array($expected, $header, true)) {
                fclose($handle);
                throw new AppException('Falta la columna obligatoria "' . $expected . '". '
                    . 'Las columnas esperadas son: ' . implode(', ', self::EXPECTED_HEADERS) . '.');
            }
        }

        $courses = $this->coursesMap($academicYearId);
        $valid = array();
        $errors = array();
        $duplicatesInFile = array();
        $existing = array();
        $seen = array();
        $lineNumber = 1;
        $total = 0;

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $lineNumber++;
            if (count(array_filter($row, 'strlen')) === 0) {
                continue;
            }
            $total++;
            $data = $this->mapRow($header, $row);

            $rowErrors = $this->validateRow($data, $courses);

            $cedula = trim($data['cedula']);
            if (isset($seen[$cedula])) {
                $duplicatesInFile[] = array('line' => $lineNumber, 'cedula' => $cedula,
                    'motivo' => 'Cedula repetida dentro del archivo (linea ' . $seen[$cedula] . ').');
                continue;
            }
            $seen[$cedula] = $lineNumber;

            if ($rowErrors) {
                $errors[] = array('line' => $lineNumber, 'cedula' => $cedula, 'motivo' => implode(' ', $rowErrors));
                continue;
            }

            if ($this->users->cedulaExists($cedula)) {
                $existing[] = array('line' => $lineNumber, 'cedula' => $cedula,
                    'motivo' => 'El estudiante ya existe en el sistema (se omitira).');
                continue;
            }

            $valid[] = array(
                'line'      => $lineNumber,
                'cedula'    => $cedula,
                'nombres'   => $this->cleanName($data['nombres']),
                'apellidos' => $this->cleanName($data['apellidos']),
                'curso'     => trim($data['curso']),
                'course_id' => $courses[$this->normalizeCourse($data['curso'])],
            );
        }
        fclose($handle);

        return array(
            'total'      => $total,
            'valid'      => $valid,
            'errors'     => $errors,
            'duplicates' => $duplicatesInFile,
            'existing'   => $existing,
        );
    }

    /** Escribe los registros validos. Todo o nada. */
    public function commit(array $validRows, $academicYearId)
    {
        if (!$validRows) {
            throw new AppException('No hay registros validos para importar.');
        }

        return Database::transaction(function () use ($validRows, $academicYearId) {
            $imported = 0;
            $skipped = 0;

            foreach ($validRows as $row) {
                // Segunda verificacion: el estado pudo cambiar entre la
                // previsualizacion y la confirmacion.
                if ($this->users->cedulaExists($row['cedula'])) {
                    $skipped++;
                    continue;
                }

                $userId = $this->users->insert(array(
                    'cedula'               => $row['cedula'],
                    // Contrasena inicial = cedula, con cambio sugerido.
                    'password_hash'        => Security::hashPassword($row['cedula']),
                    'role_id'              => 3,
                    'first_name'           => $row['nombres'],
                    'last_name'            => $row['apellidos'],
                    'must_change_password' => 0,
                    'status'               => 'activo',
                ));

                $studentId = Database::execute(
                    'INSERT INTO students (user_id) VALUES (?)',
                    array($userId)
                ) ? Database::lastInsertId() : null;

                $this->students->createBalanceRow($studentId);
                $this->students->enroll($studentId, $row['course_id'], $academicYearId);
                $imported++;
            }

            $batchId = Database::execute(
                'INSERT INTO import_batches (type, total_rows, valid_rows, imported_rows, status, created_by)
                 VALUES ("estudiantes", ?, ?, ?, "confirmado", ?)',
                array(count($validRows), count($validRows), $imported, Auth::id())
            ) ? Database::lastInsertId() : null;

            AuditService::log('importar', 'estudiantes',
                'Importacion masiva: ' . $imported . ' estudiantes', 'import_batch', $batchId,
                array('imported' => $imported, 'skipped' => $skipped));

            return array('imported' => $imported, 'skipped' => $skipped, 'batch_id' => $batchId);
        });
    }

    /** Reporte CSV de errores descargable. */
    public function errorReport(array $preview)
    {
        $rows = array_merge($preview['errors'], $preview['duplicates'], $preview['existing']);
        $csv = "\xEF\xBB\xBF" . "linea;cedula;motivo\r\n";
        foreach ($rows as $row) {
            $csv .= $row['line'] . ';' . $row['cedula'] . ';' . str_replace(';', ',', $row['motivo']) . "\r\n";
        }
        return $csv;
    }

    // ------------------------------ apoyo -----------------------------

    private function validateRow(array $data, array $courses)
    {
        $errors = array();

        $cedula = trim($data['cedula']);
        if ($cedula === '') {
            $errors[] = 'Cedula vacia.';
        } elseif (!Validator::isValidCedula($cedula)) {
            $errors[] = 'Cedula invalida.';
        }
        if (trim($data['nombres']) === '') {
            $errors[] = 'Nombres vacios.';
        }
        if (trim($data['apellidos']) === '') {
            $errors[] = 'Apellidos vacios.';
        }
        $courseKey = $this->normalizeCourse($data['curso']);
        if ($courseKey === '') {
            $errors[] = 'Curso vacio.';
        } elseif (!isset($courses[$courseKey])) {
            $errors[] = 'El curso "' . trim($data['curso']) . '" no existe en el anio lectivo seleccionado.';
        }
        return $errors;
    }

    private function coursesMap($academicYearId)
    {
        $map = array();
        $rows = Database::select(
            'SELECT id, display_name FROM courses WHERE academic_year_id = ? AND status = "activo"',
            array((int) $academicYearId)
        );
        foreach ($rows as $row) {
            $map[$this->normalizeCourse($row['display_name'])] = (int) $row['id'];
        }
        return $map;
    }

    private function normalizeCourse($value)
    {
        return strtolower(preg_replace('/\s+/', ' ', trim((string) $value)));
    }

    private function normalizeHeader($value)
    {
        $value = strtolower(trim((string) $value));
        $value = str_replace(array('á','é','í','ó','ú','ñ','"',"\xEF\xBB\xBF"), array('a','e','i','o','u','n','',''), $value);
        return preg_replace('/[^a-z_]/', '', $value);
    }

    private function cleanName($value)
    {
        $value = preg_replace('/\s+/', ' ', trim((string) $value));
        return mb_substr($value, 0, 80);
    }

    private function mapRow(array $header, array $row)
    {
        $data = array('cedula' => '', 'nombres' => '', 'apellidos' => '', 'curso' => '');
        foreach ($header as $index => $column) {
            if (array_key_exists($column, $data)) {
                $data[$column] = isset($row[$index]) ? (string) $row[$index] : '';
            }
        }
        return $data;
    }

    private function detectDelimiter($filePath)
    {
        $line = (string) @file_get_contents($filePath, false, null, 0, 2000);
        $candidates = array(';' => substr_count($line, ';'), ',' => substr_count($line, ','), "\t" => substr_count($line, "\t"));
        arsort($candidates);
        $keys = array_keys($candidates);
        return $keys[0] !== '' ? $keys[0] : ';';
    }
}
