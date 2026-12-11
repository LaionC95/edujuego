<?php
/**
 * Paginacion simple basada en LIMIT/OFFSET con conteo separado.
 * Evita cargar miles de registros en el navegador.
 */
namespace App\Core;

class Paginator
{
    public $items;
    public $total;
    public $page;
    public $perPage;
    public $lastPage;
    public $queryParams;

    public function __construct(array $items, $total, $page, $perPage, array $queryParams = array())
    {
        $this->items       = $items;
        $this->total       = (int) $total;
        $this->perPage     = max(1, (int) $perPage);
        $this->page        = max(1, (int) $page);
        $this->lastPage    = max(1, (int) ceil($this->total / $this->perPage));
        $this->queryParams = $queryParams;
    }

    public static function resolve(Request $request, $perPage = 25)
    {
        $page = (int) $request->query('page', 1);
        return max(1, $page);
    }

    public function offset()
    {
        return ($this->page - 1) * $this->perPage;
    }

    public function url($page)
    {
        $params = array_merge($this->queryParams, array('page' => $page));
        return '?' . http_build_query($params);
    }

    public function hasPages()
    {
        return $this->lastPage > 1;
    }

    public function from()
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    public function to()
    {
        return min($this->total, $this->offset() + count($this->items));
    }
}
