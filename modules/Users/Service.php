<?php

namespace App\Modules\Users;

use App\Core\Service as BaseService;
use App\Modules\Users\Model;
use App\Core\App;

class Service extends BaseService
{
    /** Sample users used while the database is off (DATABASE_ENABLED=false). */
    public const SAMPLE_FILE = 'database/data/users.json';

    private const READ_ONLY_MESSAGE = 'The database is off, so users cannot be changed. Set DATABASE_ENABLED=true in config/.env and run: php app/scripts/palm.php setup';

    /** True when users come from the sample JSON file instead of the database. */
    public static function usesSampleData(): bool
    {
        return !App::databaseEnabled();
    }

    /** Users from database/data/users.json (empty list if the file is missing or invalid). */
    protected function sampleUsers(): array
    {
        $file = dirname(__DIR__, 2) . '/' . self::SAMPLE_FILE;
        $rows = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    public function getAll(): array
    {
        $request = App::request();
        $page = max(1, (int)($request->get('page') ?? 1));
        $perPage = min(100, max(1, (int)($request->get('per_page') ?? 10)));
        $search = $request->get('search') ?? null;

        if (self::usesSampleData()) {
            $rows = $this->sampleUsers();
            if ($search !== null && $search !== '') {
                $needle = mb_strtolower((string)$search);
                $rows = array_values(array_filter($rows, function (array $row) use ($needle) {
                    foreach (['role', 'name', 'email', 'phone_number', 'address', 'note'] as $field) {
                        if (str_contains(mb_strtolower((string)($row[$field] ?? '')), $needle)) {
                            return true;
                        }
                    }
                    return false;
                }));
            }
            $role = (string)($request->get('role') ?? '');
            if ($role !== '') {
                $rows = array_values(array_filter($rows, fn (array $row) => ($row['role'] ?? '') === $role));
            }
            $sort = (string)($request->get('sort') ?? '');
            if (in_array($sort, ['name', 'email', 'role', 'id'], true)) {
                $desc = strtolower((string)($request->get('order') ?? 'asc')) === 'desc';
                usort($rows, function (array $a, array $b) use ($sort, $desc) {
                    $cmp = $sort === 'id'
                        ? (int)($a['id'] ?? 0) <=> (int)($b['id'] ?? 0)
                        : strcasecmp((string)($a[$sort] ?? ''), (string)($b[$sort] ?? ''));
                    return $desc ? -$cmp : $cmp;
                });
            }
            $total = count($rows);
            return [
                'meta' => [
                    'total' => $total,
                    'page' => $page,
                    'per_page' => $perPage,
                    'last_page' => max(1, (int)ceil($total / $perPage)),
                    'from' => $total ? ($page - 1) * $perPage + 1 : null,
                    'to' => $total ? min($total, $page * $perPage) : null,
                ],
                'data' => array_slice($rows, ($page - 1) * $perPage, $perPage),
            ];
        }

        $query = Model::where()
            ->search($search, ['role', 'name', 'email', 'phone_number', 'address', 'note'])
            ->autoFilter(['role', 'name', 'email', 'phone_number', 'gender', 'created_at'])
            ->sort();

        $total = $query->count();
        $records = $query->paginate($page, $perPage)->all();
        
        $lastPage = max(1, (int)ceil($total / $perPage));
        
        return [
            'meta' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'last_page' => $lastPage,
                'from' => $total ? ($page - 1) * $perPage + 1 : null,
                'to' => $total ? min($total, $page * $perPage) : null,
            ],
            'data' => $records
        ];
    }

    public function getById(int $id): ?array
    {
        if (self::usesSampleData()) {
            foreach ($this->sampleUsers() as $row) {
                if ((int)($row['id'] ?? 0) === $id) {
                    return $row;
                }
            }
            return null;
        }
        $model = Model::find($id);
        return $model ? $model->toArray() : null;
    }

    public function create(array $data): array
    {
        if (self::usesSampleData()) {
            return ['success' => false, 'message' => self::READ_ONLY_MESSAGE];
        }
        $model = Model::create($data);
        if ($model) {
            return ['success' => true, 'data' => $model->toArray()];
        }
        return ['success' => false, 'message' => 'Failed to create'];
    }

    public function update(int $id, array $data): array
    {
        if (self::usesSampleData()) {
            return ['success' => false, 'message' => self::READ_ONLY_MESSAGE];
        }
        $model = Model::find($id);
        if (!$model) return ['success' => false, 'message' => 'Not found'];

        $allowed = ['role', 'name', 'email', 'phone_number', 'gender', 'address', 'note'];
        foreach ($data as $key => $val) {
            if (in_array($key, $allowed)) $model->$key = $val;
        }

        if ($model->save()) {
            return ['success' => true, 'data' => $model->toArray()];
        }
        return ['success' => false, 'message' => 'Failed to update'];
    }

    public function delete(int $id): array
    {
        if (self::usesSampleData()) {
            return ['success' => false, 'message' => self::READ_ONLY_MESSAGE];
        }
        $model = Model::find($id);
        if (!$model) return ['success' => false, 'message' => 'Not found'];
        
        if ($model->delete()) return ['success' => true];
        return ['success' => false, 'message' => 'Failed to delete'];
    }
}