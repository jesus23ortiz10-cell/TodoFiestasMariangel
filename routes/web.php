<?php

use App\Http\Controllers\SistemaController;
use Illuminate\Support\Facades\Route;

// Autenticación y gestión de sesión / cuenta / configuración
Route::get('/login', [SistemaController::class, 'showLogin'])->name('auth.login.form');
Route::post('/login', [SistemaController::class, 'login'])->name('auth.login');
Route::post('/logout', [SistemaController::class, 'logout'])->name('auth.logout');
Route::post('/cuenta/cambiar', [SistemaController::class, 'switchAccount'])->name('account.switch');
Route::post('/cuenta/configuracion', [SistemaController::class, 'saveSettings'])->name('account.settings');

// Módulo 1: Inicio (Dashboard)
Route::get('/', [SistemaController::class, 'dashboard'])->name('dashboard');

// Módulo 2: Inventario
Route::get('/inventario', [SistemaController::class, 'inventory'])->name('inventory');
Route::post('/inventario/guardar', [SistemaController::class, 'saveProduct'])->name('inventory.save');
Route::post('/inventario/eliminar', [SistemaController::class, 'deleteProduct'])->name('inventory.delete');
Route::post('/inventario/categoria/guardar', [SistemaController::class, 'saveCategory'])->name('inventory.category.save');

// Módulo 3: Ventas (POS + Historial)
Route::get('/ventas', [SistemaController::class, 'sales'])->name('sales');
Route::post('/ventas/carrito/agregar', [SistemaController::class, 'cartAdd'])->name('sales.cart.add');
Route::post('/ventas/carrito/cantidad', [SistemaController::class, 'cartQty'])->name('sales.cart.qty');
Route::post('/ventas/carrito/quitar', [SistemaController::class, 'cartRemove'])->name('sales.cart.remove');
Route::post('/ventas/carrito/vaciar', [SistemaController::class, 'cartClear'])->name('sales.cart.clear');
Route::post('/ventas/carrito/opciones', [SistemaController::class, 'cartOptions'])->name('sales.cart.options');
Route::post('/ventas/registrar', [SistemaController::class, 'registerSale'])->name('sales.register');
Route::post('/ventas/abono', [SistemaController::class, 'saveSaleAbono'])->name('sales.abono');
Route::get('/ventas/factura/{id}', [SistemaController::class, 'saleInvoice'])->name('sales.invoice');

// Módulo 4: Clientes
Route::get('/clientes', [SistemaController::class, 'customers'])->name('customers');
Route::post('/clientes/guardar', [SistemaController::class, 'saveCustomer'])->name('customers.save');
Route::post('/clientes/eliminar', [SistemaController::class, 'deleteCustomer'])->name('customers.delete');

// Módulo 5: Proveedores
Route::get('/proveedores', [SistemaController::class, 'suppliers'])->name('suppliers');
Route::post('/proveedores/guardar', [SistemaController::class, 'saveSupplier'])->name('suppliers.save');
Route::post('/proveedores/pagar', [SistemaController::class, 'paySupplier'])->name('suppliers.pay');
Route::post('/proveedores/abono', [SistemaController::class, 'saveSupplierAbono'])->name('suppliers.abono');

// Módulo 6: Gastos operativos
Route::get('/gastos', [SistemaController::class, 'expenses'])->name('expenses');
Route::post('/gastos/guardar', [SistemaController::class, 'saveExpense'])->name('expenses.save');

// Módulo 7: Reportes
Route::get('/reportes', [SistemaController::class, 'reports'])->name('reports');
Route::get('/reportes/exportar', [SistemaController::class, 'exportCsv'])->name('reports.export');

// Módulo 8: Usuarios
Route::get('/usuarios', [SistemaController::class, 'users'])->name('users');
Route::post('/usuarios/guardar', [SistemaController::class, 'saveUser'])->name('users.save');
Route::post('/usuarios/eliminar', [SistemaController::class, 'deleteUser'])->name('users.delete');
