<?php
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Request;
use App\Repositories\AuditRepository;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $filters = array(
            'module'    => $request->query('modulo'),
            'action'    => $request->query('accion'),
            'user_id'   => (int) $request->query('usuario', 0),
            'date_from' => $request->query('desde'),
            'date_to'   => $request->query('hasta'),
        );
        $page = Paginator::resolve($request);
        $perPage = 40;

        $repo = new AuditRepository();
        $result = $repo->paginate($filters, $perPage, ($page - 1) * $perPage);

        $this->view('admin/audit', array(
            'title'     => 'Auditoria',
            'paginator' => new Paginator($result['rows'], $result['total'], $page, $perPage, $_GET),
            'filters'   => $filters,
            'modules'   => $repo->modules(),
        ));
    }
}
