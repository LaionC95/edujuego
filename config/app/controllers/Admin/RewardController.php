<?php
/** Tienda: recompensas y gestion de canjes. */
namespace App\Controllers\Admin;

use App\Core\AppException;
use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Core\Auth;
use App\Repositories\RewardRepository;
use App\Services\AuditService;
use App\Services\RewardService;

class RewardController extends Controller
{
    public function index(Request $request)
    {
        $this->view('admin/rewards', array(
            'title'   => 'Tienda',
            'rewards' => (new RewardRepository())->listAll(),
        ));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all())
            ->required('name', 'El nombre')
            ->maxLength('name', 120, 'El nombre')
            ->integer('price_points', 'El precio en puntos', 1, 1000000)
            ->integer('stock', 'El stock', 0, 100000)
            ->integer('max_per_student', 'El maximo por estudiante', 0, 1000);

        if ($validator->fails()) {
            $this->error($validator->firstError(), '/admin/tienda');
            return;
        }

        try {
            $image = Uploader::image($request->file('image'), 'rewards');
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/admin/tienda');
            return;
        }

        $id = (new RewardRepository())->insert(array(
            'name'            => $request->input('name'),
            'description'     => $request->input('description'),
            'image_path'      => $image,
            'price_points'    => $request->int('price_points'),
            'stock'           => $request->int('stock'),
            'unlimited_stock' => $request->bool('unlimited_stock') ? 1 : 0,
            'max_per_student' => $request->int('max_per_student'),
            'status'          => 'activo',
            'created_by'      => Auth::id(),
        ));

        AuditService::log('crear', 'tienda', 'Recompensa ' . $request->input('name'), 'reward', $id);
        $this->success('Recompensa creada.', '/admin/tienda');
    }

    public function update(Request $request)
    {
        $id = $request->paramInt('id');
        $repo = new RewardRepository();
        $reward = $repo->find($id);
        $this->authorize($reward !== null, 'La recompensa no existe.');

        $data = array(
            'name'            => $request->input('name', $reward['name']),
            'description'     => $request->input('description'),
            'price_points'    => $request->int('price_points', (int) $reward['price_points']),
            'stock'           => $request->int('stock'),
            'unlimited_stock' => $request->bool('unlimited_stock') ? 1 : 0,
            'max_per_student' => $request->int('max_per_student'),
            'status'          => $request->input('status', $reward['status']),
        );

        try {
            $image = Uploader::image($request->file('image'), 'rewards');
            if ($image) {
                $data['image_path'] = $image;
            }
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/admin/tienda');
            return;
        }

        $repo->update($id, $data);
        AuditService::log('editar', 'tienda', 'Recompensa #' . $id, 'reward', $id);
        $this->success('Recompensa actualizada.', '/admin/tienda');
    }

    public function destroy(Request $request)
    {
        $id = $request->paramInt('id');
        (new RewardRepository())->softDelete($id);
        AuditService::log('eliminar', 'tienda', 'Recompensa #' . $id, 'reward', $id);
        $this->success('Recompensa eliminada.', '/admin/tienda');
    }

    public function redemptions(Request $request)
    {
        $filters = array(
            'status' => $request->query('estado'),
            'search' => $request->query('q'),
        );
        $page = Paginator::resolve($request);
        $perPage = 25;
        $result = (new RewardRepository())->paginateRedemptions($filters, $perPage, ($page - 1) * $perPage);

        $this->view('admin/redemptions', array(
            'title'     => 'Canjes',
            'paginator' => new Paginator($result['rows'], $result['total'], $page, $perPage, $_GET),
            'filters'   => $filters,
        ));
    }

    public function updateRedemption(Request $request)
    {
        $id = $request->paramInt('id');
        try {
            (new RewardService())->updateStatus($id, $request->input('status'), $request->input('notes'));
            $this->success('Canje actualizado.', '/admin/canjes');
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/admin/canjes');
        }
    }
}
