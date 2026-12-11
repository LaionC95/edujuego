<?php
namespace App\Controllers\Admin;

use App\Core\AppException;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Uploader;
use App\Core\Validator;
use App\Repositories\SubjectRepository;
use App\Services\AuditService;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $this->view('admin/subjects', array(
            'title'    => 'Materias',
            'subjects' => (new SubjectRepository())->listAll(),
        ));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all())
            ->required('name', 'El nombre')
            ->maxLength('name', 80, 'El nombre')
            ->maxLength('description', 255, 'La descripcion');

        if ($validator->fails()) {
            $this->error($validator->firstError(), '/admin/materias');
            return;
        }

        $repo = new SubjectRepository();
        if ($repo->nameExists($request->input('name'))) {
            $this->error('Ya existe una materia con ese nombre.', '/admin/materias');
            return;
        }

        try {
            $image = Uploader::image($request->file('image'), 'subjects');
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/admin/materias');
            return;
        }

        $id = $repo->insert(array(
            'name'        => $request->input('name'),
            'description' => $request->input('description'),
            'icon'        => $request->input('icon'),
            'color'       => $request->input('color') ?: null,
            'image_path'  => $image,
            'sort_order'  => $request->int('sort_order'),
            'status'      => 'activo',
        ));
        AuditService::log('crear', 'materias', 'Materia ' . $request->input('name'), 'subject', $id);
        $this->success('Materia creada.', '/admin/materias');
    }

    public function update(Request $request)
    {
        $id = $request->paramInt('id');
        $repo = new SubjectRepository();
        $subject = $repo->find($id);
        $this->authorize($subject !== null, 'La materia no existe.');

        if ($repo->nameExists($request->input('name', $subject['name']), $id)) {
            $this->error('Ya existe otra materia con ese nombre.', '/admin/materias');
            return;
        }

        $data = array(
            'name'        => $request->input('name', $subject['name']),
            'description' => $request->input('description'),
            'icon'        => $request->input('icon'),
            'color'       => $request->input('color') ?: null,
            'sort_order'  => $request->int('sort_order'),
            'status'      => $request->input('status', $subject['status']),
        );

        try {
            $image = Uploader::image($request->file('image'), 'subjects');
            if ($image) {
                $data['image_path'] = $image;
            }
        } catch (AppException $e) {
            $this->error($e->getMessage(), '/admin/materias');
            return;
        }

        $repo->update($id, $data);
        AuditService::log('editar', 'materias', 'Materia #' . $id, 'subject', $id);
        $this->success('Materia actualizada.', '/admin/materias');
    }

    public function destroy(Request $request)
    {
        $id = $request->paramInt('id');
        (new SubjectRepository())->softDelete($id);
        AuditService::log('eliminar', 'materias', 'Materia #' . $id, 'subject', $id);
        $this->success('Materia eliminada.', '/admin/materias');
    }
}
