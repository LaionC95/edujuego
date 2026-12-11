<?php
/** Cartillas: contenedor visual de niveles dentro de un distributivo. */
namespace App\Repositories;

use App\Core\Database;

class CardRepository extends BaseRepository
{
    protected $table = 'subject_cards';

    public function forAssignment($assignmentId)
    {
        return Database::select(
            'SELECT sc.*,
                    (SELECT COUNT(*) FROM levels l WHERE l.subject_card_id = sc.id AND l.status <> "eliminado") AS total_levels
             FROM subject_cards sc
             WHERE sc.teacher_assignment_id = ? AND sc.status <> "eliminado"
             ORDER BY sc.sort_order, sc.name',
            array((int) $assignmentId)
        );
    }

    public function findDetailed($cardId)
    {
        return Database::selectOne(
            'SELECT sc.*, ta.teacher_id, ta.course_id, ta.subject_id, ta.academic_period_id,
                    c.display_name AS course_name, s.name AS subject_name, s.color AS subject_color
             FROM subject_cards sc
             INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             INNER JOIN courses c  ON c.id = ta.course_id
             INNER JOIN subjects s ON s.id = ta.subject_id
             WHERE sc.id = ? LIMIT 1',
            array((int) $cardId)
        );
    }

    public function forTeacher($teacherId)
    {
        return Database::select(
            'SELECT sc.*, c.display_name AS course_name, s.name AS subject_name, s.color AS subject_color,
                    p.name AS period_name, ta.course_id, ta.subject_id, ta.academic_period_id,
                    (SELECT COUNT(*) FROM levels l WHERE l.subject_card_id = sc.id
                        AND l.status <> "eliminado") AS level_count
             FROM subject_cards sc
             INNER JOIN teacher_assignments ta ON ta.id = sc.teacher_assignment_id
             INNER JOIN courses c  ON c.id = ta.course_id
             INNER JOIN subjects s ON s.id = ta.subject_id
             LEFT  JOIN academic_periods p ON p.id = ta.academic_period_id
             WHERE ta.teacher_id = ? AND sc.status <> "eliminado" AND ta.status = "activo"
             ORDER BY c.sort_order, s.sort_order, sc.sort_order',
            array((int) $teacherId)
        );
    }
}
