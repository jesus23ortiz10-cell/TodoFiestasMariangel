<?php

namespace App\Services;

use App\Support\Icons;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TodoFiestasStore
{
    private string $settingsPath;

    public function __construct()
    {
        $this->settingsPath = storage_path('app/todofiestas_settings.json');
    }

    public function getSettings(): array
    {
        $defaults = [
            'business_name' => 'Todo Fiestas Mariangel',
            'location' => 'Salazar, Norte de Santander',
            'default_min_stock' => 10,
            'sale_methods' => [],
        ];

        if (!file_exists($this->settingsPath)) {
            return $defaults;
        }

        $decoded = json_decode((string) file_get_contents($this->settingsPath), true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        return array_merge($defaults, $decoded);
    }

    public function saveSettings(array $settings): void
    {
        $current = $this->getSettings();
        $merged = array_merge($current, $settings);
        $dir = dirname($this->settingsPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents(
            $this->settingsPath,
            json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    public function getUsers(): array
    {
        $rows = DB::table('usuarios')
            ->orderBy('id_usuario', 'asc')
            ->get();

        return $rows->map(fn ($u) => [
            'id' => (int) $u->id_usuario,
            'name' => (string) $u->nombre,
            'email' => (string) $u->correo,
            'username' => (string) $u->correo,
            'password' => (string) $u->contrasena,
            'role' => (string) $u->rol,
            'status' => 'Activo',
        ])->all();
    }

    public function findUserForLogin(string $identifier): ?array
    {
        $clean = mb_strtolower(trim($identifier));
        if ($clean === '') {
            return null;
        }

        $row = DB::table('usuarios')
            ->whereRaw('LOWER(correo) = ?', [$clean])
            ->orWhereRaw('LOWER(nombre) = ?', [$clean])
            ->first();

        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row->id_usuario,
            'name' => (string) $row->nombre,
            'email' => (string) $row->correo,
            'username' => (string) $row->correo,
            'password' => (string) $row->contrasena,
            'role' => (string) $row->rol,
            'status' => 'Activo',
        ];
    }

    public function findUserById(int $id): ?array
    {
        $row = DB::table('usuarios')->where('id_usuario', $id)->first();
        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row->id_usuario,
            'name' => (string) $row->nombre,
            'email' => (string) $row->correo,
            'username' => (string) $row->correo,
            'password' => (string) $row->contrasena,
            'role' => (string) $row->rol,
            'status' => 'Activo',
        ];
    }

    public function saveUser(array $payload): int
    {
        $id = (int) ($payload['id'] ?? 0);
        $data = [
            'nombre' => $payload['name'],
            'correo' => $payload['email'],
            'rol' => ($payload['role'] ?? 'Empleado') === 'Administrador' ? 'Administrador' : 'Empleado',
        ];

        $rawPass = (string) ($payload['password'] ?? '');
        $hashedPass = (strlen($rawPass) === 64 && ctype_xdigit($rawPass))
            ? strtolower($rawPass)
            : ($rawPass !== '' ? hash('sha256', $rawPass) : '');

        if ($id > 0) {
            if ($hashedPass !== '') {
                $data['contrasena'] = $hashedPass;
            }
            DB::table('usuarios')->where('id_usuario', $id)->update($data);
            return $id;
        }

        $data['contrasena'] = $hashedPass;
        return (int) DB::table('usuarios')->insertGetId($data);
    }

    public function deleteUser(int $id): void
    {
        DB::table('usuarios')->where('id_usuario', $id)->delete();
    }

    public function getCategoryNames(): array
    {
        return DB::table('categorias')
            ->orderBy('nombre', 'asc')
            ->pluck('nombre')
            ->map(fn ($c) => (string) $c)
            ->all();
    }

    public function saveCategory(string $name, ?string $description = null): array
    {
        $cleanName = trim($name);
        $cleanDesc = $description !== null && trim($description) !== '' ? mb_substr(trim($description), 0, 255) : null;

        $existing = DB::table('categorias')
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($cleanName)])
            ->first();

        if ($existing) {
            if ($cleanDesc !== null) {
                DB::table('categorias')
                    ->where('id_categoria', $existing->id_categoria)
                    ->update(['descripcion' => $cleanDesc]);
            }
            return ['id' => (int) $existing->id_categoria, 'created' => false, 'name' => (string) $existing->nombre];
        }

        $id = (int) DB::table('categorias')->insertGetId([
            'nombre' => mb_substr($cleanName, 0, 100),
            'descripcion' => $cleanDesc,
        ]);

        return ['id' => $id, 'created' => true, 'name' => $cleanName];
    }

    public function findProductByCode(string $code): ?array
    {
        $clean = trim($code);
        if ($clean === '') {
            return null;
        }

        $p = DB::table('productos as p')
            ->leftJoin('categorias as c', 'p.id_categoria', '=', 'c.id_categoria')
            ->select('p.*', 'c.nombre as categoria_nombre')
            ->where('p.codigo_barras', $clean)
            ->first();

        if (!$p) {
            return null;
        }

        return [
            'id' => (int) $p->id_producto,
            'code' => (string) ($p->codigo_barras ?? ''),
            'name' => (string) $p->nombre,
            'category' => (string) ($p->categoria_nombre ?? 'Sin categoría'),
            'id_categoria' => $p->id_categoria ? (int) $p->id_categoria : null,
            'price' => (float) $p->precio,
            'stock' => (int) $p->stock,
            'min_stock' => (int) $p->stock_minimo,
        ];
    }

    public function ensureCategory(string $name): ?int
    {
        $clean = trim($name);
        if ($clean === '') {
            return null;
        }

        $existing = DB::table('categorias')
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($clean)])
            ->first();

        if ($existing) {
            return (int) $existing->id_categoria;
        }

        return (int) DB::table('categorias')->insertGetId([
            'nombre' => $clean,
            'descripcion' => null,
        ]);
    }

    public function getProducts(): array
    {
        $rows = DB::table('productos as p')
            ->leftJoin('categorias as c', 'p.id_categoria', '=', 'c.id_categoria')
            ->select('p.*', 'c.nombre as categoria_nombre')
            ->orderBy('p.id_producto', 'desc')
            ->get();

        return $rows->map(fn ($p) => [
            'id' => (int) $p->id_producto,
            'code' => (string) ($p->codigo_barras ?? ''),
            'name' => (string) $p->nombre,
            'category' => (string) ($p->categoria_nombre ?? 'Sin categoría'),
            'id_categoria' => $p->id_categoria ? (int) $p->id_categoria : null,
            'price' => (float) $p->precio,
            'stock' => (int) $p->stock,
            'min_stock' => (int) $p->stock_minimo,
        ])->all();
    }

    public function saveProduct(array $payload, int $userId): int
    {
        return DB::transaction(function () use ($payload, $userId) {
            $id = (int) ($payload['id'] ?? 0);
            $catId = $this->ensureCategory((string) ($payload['category'] ?? ''));
            $newStock = max(0, (int) ($payload['stock'] ?? 0));
            $code = trim((string) ($payload['code'] ?? ''));

            $row = [
                'codigo_barras' => $code !== '' ? $code : null,
                'nombre' => $payload['name'],
                'id_categoria' => $catId,
                'precio' => (float) ($payload['price'] ?? 0),
                'stock' => $newStock,
                'stock_minimo' => max(0, (int) ($payload['min_stock'] ?? 0)),
            ];

            $validUserId = $this->resolveValidUserId($userId);
            $nowStr = Carbon::now('America/Bogota')->format('Y-m-d H:i:s');

            if ($id > 0) {
                $prev = DB::table('productos')->where('id_producto', $id)->first();
                DB::table('productos')->where('id_producto', $id)->update($row);

                if ($prev && $validUserId) {
                    $diff = $newStock - (int) $prev->stock;
                    if ($diff !== 0) {
                        DB::table('movimientos_inventario')->insert([
                            'id_producto' => $id,
                            'id_usuario' => $validUserId,
                            'tipo_movimiento' => $diff > 0 ? 'Entrada' : 'Salida',
                            'cantidad' => abs($diff),
                            'fecha' => $nowStr,
                            'observacion' => 'Ajuste desde inventario',
                        ]);
                    }
                }
                return $id;
            }

            $newId = (int) DB::table('productos')->insertGetId($row);
            if ($newStock > 0 && $validUserId) {
                DB::table('movimientos_inventario')->insert([
                    'id_producto' => $newId,
                    'id_usuario' => $validUserId,
                    'tipo_movimiento' => 'Entrada',
                    'cantidad' => $newStock,
                    'fecha' => $nowStr,
                    'observacion' => 'Inventario inicial',
                ]);
            }

            return $newId;
        });
    }

    public function deleteProduct(int $id): void
    {
        DB::transaction(function () use ($id) {
            DB::table('movimientos_inventario')->where('id_producto', $id)->delete();
            DB::table('productos')->where('id_producto', $id)->delete();
        });
    }

    public function getCustomers(): array
    {
        $rows = DB::table('clientes')
            ->orderBy('id_cliente', 'desc')
            ->get();

        return $rows->map(fn ($c) => [
            'id' => (int) $c->id_cliente,
            'name' => (string) $c->nombre,
            'phone' => (string) ($c->telefono ?? ''),
            'document' => (string) ($c->cedula ?? $c->correo ?? ''),
        ])->all();
    }

    public function saveCustomer(array $payload): int
    {
        $id = (int) ($payload['id'] ?? 0);
        $doc = trim((string) ($payload['document'] ?? ''));
        $row = [
            'nombre' => $payload['name'],
            'telefono' => $payload['phone'] !== '' ? $payload['phone'] : null,
            'cedula' => $doc !== '' ? $doc : null,
        ];

        if ($id > 0) {
            DB::table('clientes')->where('id_cliente', $id)->update($row);
            return $id;
        }

        return (int) DB::table('clientes')->insertGetId($row);
    }

    public function deleteCustomer(int $id): void
    {
        DB::transaction(function () use ($id) {
            DB::table('ventas')->where('id_cliente', $id)->update(['id_cliente' => null]);
            DB::table('clientes')->where('id_cliente', $id)->delete();
        });
    }

    public function getSales(): array
    {
        $settings = $this->getSettings();
        $methodsMap = is_array($settings['sale_methods'] ?? null) ? $settings['sale_methods'] : [];
        $todayIso = Carbon::now('America/Bogota')->toDateString();

        $rows = DB::table('ventas as v')
            ->leftJoin('clientes as c', 'v.id_cliente', '=', 'c.id_cliente')
            ->leftJoin('usuarios as u', 'v.id_usuario', '=', 'u.id_usuario')
            ->leftJoin('detalle_venta as dv', 'v.id_venta', '=', 'dv.id_venta')
            ->select(
                'v.id_venta',
                'v.id_cliente',
                'v.id_usuario',
                'v.fecha',
                'v.total',
                'c.nombre as cliente_nombre',
                'u.nombre as usuario_nombre',
                DB::raw('COALESCE(SUM(dv.cantidad), 0) as total_items')
            )
            ->groupBy('v.id_venta', 'v.id_cliente', 'v.id_usuario', 'v.fecha', 'v.total', 'c.nombre', 'u.nombre')
            ->orderBy('v.fecha', 'desc')
            ->orderBy('v.id_venta', 'desc')
            ->get();

        return $rows->map(function ($s) use ($methodsMap, $todayIso) {
            $dt = $s->fecha ? Carbon::parse($s->fecha, 'America/Bogota') : Carbon::now('America/Bogota');
            $shortDate = $dt->format('d') . ' ' . Icons::shortMonthName((int) $dt->month);
            $timeFormatted = $dt->format('h:i') . ($dt->format('A') === 'AM' ? ' a. m.' : ' p. m.');
            $code = 'V-' . str_pad((string) $s->id_venta, 4, '0', STR_PAD_LEFT);

            return [
                'raw_id' => (int) $s->id_venta,
                'id' => $code,
                'date' => $shortDate,
                'time' => $timeFormatted,
                'iso_date' => $dt->toDateString(),
                'month' => (int) $dt->month,
                'year' => (int) $dt->year,
                'day_of_week_iso' => (int) $dt->dayOfWeekIso,
                'day' => (int) $dt->day,
                'customer' => (string) ($s->cliente_nombre ?: 'Cliente general'),
                'seller' => (string) ($s->usuario_nombre ?: ''),
                'items_count' => (int) $s->total_items,
                'method' => (string) ($methodsMap[(string) $s->id_venta] ?? 'Efectivo'),
                'total' => (float) $s->total,
                'today' => $dt->toDateString() === $todayIso,
            ];
        })->all();
    }

    public function registerSale(array $cart, ?int $customerId, int $userId, float $total, string $method): array
    {
        $validUserId = $this->resolveValidUserId($userId);
        if (!$validUserId) {
            throw new \RuntimeException('No existe un usuario válido en la base de datos para registrar la venta.');
        }

        $now = Carbon::now('America/Bogota');
        $nowSql = $now->format('Y-m-d H:i:s');

        $result = DB::transaction(function () use ($cart, $customerId, $validUserId, $total, $nowSql) {
            $saleId = (int) DB::table('ventas')->insertGetId([
                'id_cliente' => $customerId ?: null,
                'id_usuario' => $validUserId,
                'fecha' => $nowSql,
                'total' => $total,
            ]);

            $saleCode = 'V-' . str_pad((string) $saleId, 4, '0', STR_PAD_LEFT);
            $itemsCount = 0;

            foreach ($cart as $item) {
                $prodId = (int) ($item['id'] ?? 0);
                if ($prodId <= 0 && !empty($item['code'])) {
                    $found = DB::table('productos')->where('codigo_barras', $item['code'])->first();
                    $prodId = $found ? (int) $found->id_producto : 0;
                }
                if ($prodId <= 0) {
                    continue;
                }

                $qty = max(1, (int) ($item['qty'] ?? 1));
                $unitPrice = (float) ($item['price'] ?? 0);
                $lineSubtotal = $unitPrice * $qty;
                $itemsCount += $qty;

                DB::table('detalle_venta')->insert([
                    'id_venta' => $saleId,
                    'id_producto' => $prodId,
                    'cantidad' => $qty,
                    'precio_unitario' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ]);

                DB::table('productos')
                    ->where('id_producto', $prodId)
                    ->update([
                        'stock' => DB::raw('GREATEST(0, stock - ' . $qty . ')'),
                    ]);

                DB::table('movimientos_inventario')->insert([
                    'id_producto' => $prodId,
                    'id_usuario' => $validUserId,
                    'tipo_movimiento' => 'Salida',
                    'cantidad' => $qty,
                    'fecha' => $nowSql,
                    'observacion' => 'Venta ' . $saleCode,
                ]);
            }

            return [
                'sale_id' => $saleId,
                'sale_code' => $saleCode,
                'items_count' => $itemsCount,
            ];
        });

        $settings = $this->getSettings();
        $methods = is_array($settings['sale_methods'] ?? null) ? $settings['sale_methods'] : [];
        $methods[(string) $result['sale_id']] = $method;
        $this->saveSettings(['sale_methods' => $methods]);

        $customerName = 'Cliente general';
        if ($customerId) {
            $cust = DB::table('clientes')->where('id_cliente', $customerId)->first();
            if ($cust) {
                $customerName = (string) $cust->nombre;
            }
        }

        return [
            'id' => $result['sale_code'],
            'date' => $now->format('d') . ' ' . Icons::shortMonthName((int) $now->month),
            'time' => $now->format('h:i') . ($now->format('A') === 'AM' ? ' a. m.' : ' p. m.'),
            'iso_date' => $now->toDateString(),
            'customer' => $customerName,
            'items_count' => $result['items_count'],
            'method' => $method,
            'total' => $total,
            'today' => true,
        ];
    }

    public function getTopProducts(int $limit = 5, string $dateFrom = '', string $dateTo = ''): array
    {
        $query = DB::table('detalle_venta as dv')
            ->join('productos as p', 'dv.id_producto', '=', 'p.id_producto')
            ->join('ventas as v', 'dv.id_venta', '=', 'v.id_venta');

        if ($dateFrom !== '') {
            $query->whereDate('v.fecha', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('v.fecha', '<=', $dateTo);
        }

        $rows = $query
            ->select(
                'p.id_producto',
                'p.nombre',
                DB::raw('SUM(dv.cantidad) as total_units'),
                DB::raw('SUM(dv.subtotal) as total_revenue')
            )
            ->groupBy('p.id_producto', 'p.nombre')
            ->orderByDesc('total_units')
            ->limit($limit)
            ->get();

        return $rows->map(fn ($r) => [
            'name' => (string) $r->nombre,
            'units' => (int) $r->total_units,
            'total' => (float) $r->total_revenue,
        ])->all();
    }

    public function getProveedoresCatalog(): array
    {
        return DB::table('proveedores')
            ->orderBy('nombre', 'asc')
            ->get()
            ->map(fn ($p) => [
                'id' => (int) $p->id_proveedor,
                'name' => (string) $p->nombre,
                'phone' => (string) ($p->telefono ?? ''),
                'email' => (string) ($p->correo ?? ''),
                'address' => (string) ($p->direccion ?? ''),
            ])->all();
    }

    public function getSupplierInvoices(): array
    {
        $rows = DB::table('facturas_proveedor as fp')
            ->join('proveedores as p', 'fp.id_proveedor', '=', 'p.id_proveedor')
            ->select(
                'fp.id_factura',
                'fp.id_proveedor',
                'fp.numero_factura',
                'fp.fecha',
                'fp.total',
                'fp.observacion',
                'p.nombre as proveedor_nombre',
                'p.telefono as proveedor_telefono',
                'p.correo as proveedor_correo',
                'p.direccion as proveedor_direccion'
            )
            ->orderBy('fp.fecha', 'desc')
            ->orderBy('fp.id_factura', 'desc')
            ->get();

        return $rows->map(function ($r) {
            $obs = (string) ($r->observacion ?? '');
            $isPending = stripos($obs, 'Pendiente') !== false;
            $isCredit = stripos($obs, 'Crédito') !== false || stripos($obs, 'Credito') !== false;

            $dueDate = '—';
            if (preg_match('/Vence:\s*([0-9]{4}-[0-9]{2}-[0-9]{2})/i', $obs, $m)) {
                $dueDate = $this->formatShortDate($m[1]);
            }

            $dt = $r->fecha ? Carbon::parse($r->fecha, 'America/Bogota') : Carbon::now('America/Bogota');
            $formattedDate = $dt->format('d') . ' ' . Icons::shortMonthName((int) $dt->month) . ' ' . $dt->year;

            $contactParts = array_filter([
                $r->proveedor_telefono ?: null,
                $r->proveedor_correo ?: null,
            ]);

            return [
                'id' => (int) $r->id_factura,
                'supplier_id' => (int) $r->id_proveedor,
                'supplier' => (string) $r->proveedor_nombre,
                'contact' => !empty($contactParts) ? implode(' · ', $contactParts) : ((string) ($r->proveedor_direccion ?: 'Proveedor registrado')),
                'phone' => (string) ($r->proveedor_telefono ?? ''),
                'email' => (string) ($r->proveedor_correo ?? ''),
                'address' => (string) ($r->proveedor_direccion ?? ''),
                'invoice' => (string) ($r->numero_factura ?: ('FP-' . $r->id_factura)),
                'date' => $formattedDate,
                'due_date' => $dueDate,
                'type' => $isCredit ? 'Crédito' : 'Contado',
                'status' => $isPending ? 'Pendiente' : 'Pagado',
                'amount' => (float) $r->total,
                'observation' => $obs,
            ];
        })->all();
    }

    public function saveSupplierInvoice(array $payload): int
    {
        return DB::transaction(function () use ($payload) {
            $supplierName = trim((string) ($payload['supplier'] ?? ''));
            $phone = trim((string) ($payload['phone'] ?? ''));
            $email = trim((string) ($payload['email'] ?? ''));
            $address = trim((string) ($payload['address'] ?? ''));

            $existing = DB::table('proveedores')
                ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($supplierName)])
                ->first();

            if ($existing) {
                $provId = (int) $existing->id_proveedor;
                $updates = [];
                if ($phone !== '') {
                    $updates['telefono'] = $phone;
                }
                if ($email !== '') {
                    $updates['correo'] = $email;
                }
                if ($address !== '') {
                    $updates['direccion'] = $address;
                }
                if (!empty($updates)) {
                    DB::table('proveedores')->where('id_proveedor', $provId)->update($updates);
                }
            } else {
                $provId = (int) DB::table('proveedores')->insertGetId([
                    'nombre' => $supplierName,
                    'telefono' => $phone !== '' ? $phone : null,
                    'correo' => $email !== '' ? $email : null,
                    'direccion' => $address !== '' ? $address : null,
                ]);
            }

            $type = ($payload['type'] ?? 'Contado') === 'Crédito' ? 'Crédito' : 'Contado';
            $status = $type === 'Contado' ? 'Pagado' : 'Pendiente';
            $obsParts = [$type, $status];
            if ($type === 'Crédito' && !empty($payload['due_date'])) {
                $obsParts[] = 'Vence: ' . $payload['due_date'];
            }
            if (!empty($payload['observation'])) {
                $obsParts[] = trim((string) $payload['observation']);
            }

            $dateSql = !empty($payload['date'])
                ? Carbon::parse($payload['date'], 'America/Bogota')->format('Y-m-d H:i:s')
                : Carbon::now('America/Bogota')->format('Y-m-d H:i:s');

            return (int) DB::table('facturas_proveedor')->insertGetId([
                'id_proveedor' => $provId,
                'numero_factura' => $payload['invoice'] !== '' ? $payload['invoice'] : null,
                'fecha' => $dateSql,
                'total' => (float) ($payload['amount'] ?? 0),
                'observacion' => mb_substr(implode(' | ', $obsParts), 0, 255),
            ]);
        });
    }

    public function markSupplierInvoicePaid(int $facturaId): string
    {
        $row = DB::table('facturas_proveedor')->where('id_factura', $facturaId)->first();
        if (!$row) {
            return '';
        }

        $obs = (string) ($row->observacion ?? '');
        if (stripos($obs, 'Pendiente') !== false) {
            $newObs = str_ireplace('Pendiente', 'Pagado', $obs);
        } else {
            $newObs = trim($obs . ' | Pagado', ' |');
        }

        DB::table('facturas_proveedor')
            ->where('id_factura', $facturaId)
            ->update(['observacion' => mb_substr($newObs, 0, 255)]);

        return (string) ($row->numero_factura ?: ('FP-' . $row->id_factura));
    }

    public function getExpenses(): array
    {
        $todayIso = Carbon::now('America/Bogota')->toDateString();

        $rows = DB::table('gastos_operativos as g')
            ->leftJoin('usuarios as u', 'g.id_usuario', '=', 'u.id_usuario')
            ->select('g.*', 'u.nombre as usuario_nombre')
            ->orderBy('g.fecha', 'desc')
            ->orderBy('g.id_gasto', 'desc')
            ->get();

        return $rows->map(function ($g) use ($todayIso) {
            $dt = $g->fecha ? Carbon::parse($g->fecha, 'America/Bogota') : Carbon::now('America/Bogota');
            $formattedDate = $dt->format('d') . ' ' . Icons::shortMonthName((int) $dt->month) . ' ' . $dt->year;

            return [
                'id' => (int) $g->id_gasto,
                'date' => $formattedDate,
                'iso_date' => $dt->toDateString(),
                'month' => (int) $dt->month,
                'year' => (int) $dt->year,
                'concept' => (string) $g->concepto,
                'description' => (string) ($g->descripcion ?? ''),
                'user_name' => (string) ($g->usuario_nombre ?? 'Sistema'),
                'total' => (float) $g->monto,
                'today' => $dt->toDateString() === $todayIso,
            ];
        })->all();
    }

    public function saveExpense(array $payload, int $userId): int
    {
        $validUserId = $this->resolveValidUserId($userId);
        if (!$validUserId) {
            throw new \RuntimeException('No existe un usuario válido en la base de datos.');
        }

        $dateSql = !empty($payload['date'])
            ? Carbon::parse($payload['date'], 'America/Bogota')->format('Y-m-d H:i:s')
            : Carbon::now('America/Bogota')->format('Y-m-d H:i:s');

        return (int) DB::table('gastos_operativos')->insertGetId([
            'id_usuario' => $validUserId,
            'concepto' => $payload['concept'],
            'descripcion' => $payload['description'] !== '' ? mb_substr($payload['description'], 0, 255) : null,
            'monto' => (float) ($payload['total'] ?? 0),
            'fecha' => $dateSql,
        ]);
    }

    private function resolveValidUserId(int $userId): ?int
    {
        if ($userId > 0 && DB::table('usuarios')->where('id_usuario', $userId)->exists()) {
            return $userId;
        }

        $first = DB::table('usuarios')->orderBy('id_usuario', 'asc')->value('id_usuario');
        return $first ? (int) $first : null;
    }

    private function formatShortDate(string $iso): string
    {
        $ts = strtotime($iso);
        if (!$ts) {
            return $iso;
        }
        $d = date('d', $ts);
        $m = Icons::shortMonthName((int) date('n', $ts));
        $y = date('Y', $ts);
        return "{$d} {$m} {$y}";
    }
}
