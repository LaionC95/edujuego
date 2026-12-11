<?php
/**
 * Rankings con politica de privacidad aplicada en el servidor:
 * la cedula nunca sale del backend hacia una vista publica.
 */
namespace App\Services;

use App\Repositories\RankingRepository;

class RankingService
{
    private $repo;

    public function __construct()
    {
        $this->repo = new RankingRepository();
    }

    /**
     * @param string $scope general|curso|materia|nivel|semanal|mensual|periodo
     */
    public function top($scope = 'general', array $filters = array(), $limit = null)
    {
        $limit = $limit ?: SettingsService::int('ranking_top_size', 5);

        switch ($scope) {
            case 'semanal':
                $filters['since'] = date('Y-m-d 00:00:00', strtotime('monday this week'));
                break;
            case 'mensual':
                $filters['since'] = date('Y-m-01 00:00:00');
                break;
        }

        $rows = $this->repo->top($filters, $limit);

        $mode = SettingsService::get('ranking_display_mode', 'nombre_inicial');
        $result = array();
        $position = 1;
        foreach ($rows as $row) {
            $result[] = array(
                'position'    => $position,
                'student_id'  => (int) $row['student_id'],
                'name'        => display_student_name($row['first_name'], $row['last_name'], $row['alias'], $mode),
                'course_name' => $row['course_name'],
                'points'      => (int) $row['points'],
            );
            $position++;
        }
        return $result;
    }

    public function enabled()
    {
        return SettingsService::bool('ranking_enabled', true);
    }

    public function positionInCourse($studentId, $courseId)
    {
        if (!$courseId) {
            return null;
        }
        return $this->repo->positionInCourse($studentId, $courseId);
    }
}
