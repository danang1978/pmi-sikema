<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

class DataTableService
{
    public static function parseRequest(array $get, array $sortableCols = [], string $defaultOrder = 'id DESC'): array
    {
        $draw = max(1, (int) ($get['draw'] ?? 1));
        $start = max(0, (int) ($get['start'] ?? 0));
        $length = (int) ($get['length'] ?? 25);
        if ($length <= 0) {
            $length = 25;
        }
        $length = max(10, min(100, $length));
        $search = trim((string) ($get['search']['value'] ?? ''));

        $orderSql = $defaultOrder;
        if (!empty($sortableCols) && isset($get['order'][0]['column'])) {
            $colIdx = (int) $get['order'][0]['column'];
            $dir = strtolower((string) ($get['order'][0]['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
            if (isset($sortableCols[$colIdx]) && $sortableCols[$colIdx] !== '') {
                $orderSql = $sortableCols[$colIdx] . ' ' . $dir;
            }
        }

        return [
            'draw' => $draw,
            'start' => $start,
            'length' => $length,
            'search' => $search,
            'orderSql' => $orderSql,
        ];
    }

    public static function paginate(
        string $totalCountSql,
        array $totalParams,
        string $fromWhereSql,
        array $filterParams,
        string $selectSql,
        array $sortableCols,
        string $defaultOrder,
        array $get,
        ?string $filteredCountSql = null,
        string $groupBySql = ''
    ): array {
        $req = self::parseRequest($get, $sortableCols, $defaultOrder);
        $recordsTotal = (int) Database::fetchColumn($totalCountSql, $totalParams);

        $countSql = $filteredCountSql ?: "SELECT COUNT(*) {$fromWhereSql}";
        $recordsFiltered = ($filterParams === $totalParams && $filteredCountSql === null && $countSql === $totalCountSql)
            ? $recordsTotal
            : (int) Database::fetchColumn($countSql, $filterParams);

        $rows = Database::fetchAll(
            "SELECT {$selectSql}
             {$fromWhereSql}
             {$groupBySql}
             ORDER BY {$req['orderSql']}
             LIMIT {$req['length']} OFFSET {$req['start']}",
            $filterParams
        );

        return [
            'draw' => $req['draw'],
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ];
    }
}
