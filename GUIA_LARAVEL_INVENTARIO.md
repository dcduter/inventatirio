# 📚 Guía de Arquitectura y Desarrollo: Sistema de Inventario (DevStore)

¡Bienvenido/a al registro de arquitectura del **Sistema de Gestión de Inventario**! Este documento detalla la estructura completa del proyecto, cómo interactúan sus capas (MVC, Livewire, Eloquent, Base de Datos), los 5 CRUDs base completados y la hoja de ruta para los módulos de compras, ventas y movimientos de stock.

---

## 🗺️ 1. Mapa de Arquitectura General del Sistema

El proyecto sigue una arquitectura **MVC desacoplada** combinada con componentes reactivos **Livewire 3** para las tablas de datos, **WireUI** para componentes de interfaz, y **Dropzone + Axios** para la gestión multimedia asíncrona:

```mermaid
flowchart TD
    subgraph Cliente["🖥️ Capa de Presentación (Frontend / Navegador)"]
        UI["Blade Layout (x-admin-layout)"]
        Sidebar["Sidebar de Navegación (/admin)"]
        WireUI["WireUI (Inputs, Cards, Selects, Buttons)"]
        LW_Tables["Rappasoft Livewire Tables (Búsqueda, Ordenamiento, Paginación Reactiva)"]
        Dropzone["Dropzone JS (Subida Asíncrona de Fotos)"]
        Swal["SweetAlert2 (Notificaciones Flash y Modales de Confirmación)"]
    end

    subgraph Enrutamiento["🛣️ Capa de Enrutamiento (routes/admin.php y routes/api.php)"]
        R_Cat["Resource: /admin/categories"]
        R_Prod["Resource: /admin/products"]
        R_Drop["POST: /admin/products/{product}/dropzone"]
        R_Cust["Resource: /admin/customers"]
        R_Supp["Resource: /admin/suppliers"]
        R_Ware["Resource: /admin/warehouses"]
        R_PO["Resource: /admin/purchase-orders (index, create)"]
        R_Pur["Resource: /admin/purchases (index, create)"]
        R_Quo["Resource: /admin/quotes (index, create)"]
        R_Sale["Resource: /admin/sales (index, create)"]
        R_Mov["Resource: /admin/movements (index, create)"]
        R_Trans["Resource: /admin/transfers (index, create)"]
        R_Img["DELETE: /admin/images/{image}"]
        R_Api["APIs WireUI: /api/warehouses, /api/suppliers, /api/products, /api/customers, /api/reasons..."]
    end

    subgraph Controladores["🎮 Capa de Controladores (app/Http/Controllers/Admin/)"]
        C_Cat["CategoryController"]
        C_Prod["ProductController"]
        C_Cust["CustomerController"]
        C_Supp["SupplierController"]
        C_Ware["WarehouseController"]
        C_PO["PurchaseOrderController"]
        C_Pur["PurchaseController"]
        C_Quo["QuoteController"]
        C_Sale["SaleController"]
        C_Mov["MovementController"]
        C_Trans["TransferController"]
        C_Img["ImageController"]
    end

    subgraph Modelos["🗄️ Capa de Dominio y Datos (app/Models/ - Eloquent ORM)"]
        M_Cat[("Category")]
        M_Prod[("Product")]
        M_Cust[("Customer")]
        M_Supp[("Supplier")]
        M_Ware[("Warehouse")]
        M_Ident[("Identity")]
        M_Img[("Image (Polimórfico)")]
        M_PO[("PurchaseOrder")]
        M_Pur[("Purchase")]
        M_Quo[("Quote")]
        M_Sale[("Sale")]
        M_Mov[("Movement")]
        M_Reas[("Reason")]
        M_Trans[("Transfer")]
        M_Pable[("Productable (Pivote Polimórfico)")]
        M_Inv[("Inventory (Kardex)")]
    end

    subgraph Almacenamiento["💾 Base de Datos y Disco Físico"]
        MySQL[("MySQL Database (inventario)")]
        Disk[("Disco Público: storage/app/public/images")]
    end

    UI --> Sidebar
    UI --> WireUI
    UI --> LW_Tables
    UI --> Dropzone
    UI --> Swal

    Sidebar --> Enrutamiento
    Enrutamiento --> Controladores
    LW_Tables -.-> Controladores
    Dropzone --> R_Drop --> C_Prod
    Swal -.-> UI

    C_Cat <--> M_Cat
    C_Prod <--> M_Prod
    C_Cust <--> M_Cust
    C_Supp <--> M_Supp
    C_Ware <--> M_Ware
    C_Img <--> M_Img

    M_Cat <--> MySQL
    M_Prod <--> MySQL
    M_Cust <--> MySQL
    M_Supp <--> MySQL
    M_Ware <--> MySQL
    M_Ident <--> MySQL
    M_Img <--> MySQL
    M_Img -.-> Disk
    M_Pable <--> MySQL
    M_Inv <--> MySQL
```

---

## 📊 2. Modelo de Base de Datos (Diagrama ERD)

El diseño de la base de datos centraliza la trazabilidad comercial y el control de inventario mediante relaciones 1:N y tablas pivote polimórficas.

### A. Diagrama Visual Oficial
![Diagrama de Base de Datos](<Captura de pantalla 2026-09-26 031124.png>)

### B. Mapa Relacional en Código (Mermaid ERD)

```mermaid
erDiagram
    IDENTITIES ||--o{ CUSTOMERS : "identifica a"
    IDENTITIES ||--o{ SUPPLIERS : "identifica a"
    CATEGORIES ||--o{ PRODUCTS : "clasifica a"
    PRODUCTS ||--o{ IMAGES : "tiene fotos (polimórfica)"
    PRODUCTS ||--o{ INVENTORIES : "kardex por producto"
    WAREHOUSES ||--o{ INVENTORIES : "stock por almacén"
    
    SUPPLIERS ||--o{ PURCHASE_ORDERS : "emite a"
    SUPPLIERS ||--o{ PURCHASES : "abastece"
    PURCHASE_ORDERS ||--o| PURCHASES : "origina"
    
    CUSTOMERS ||--o{ QUOTES : "solicita"
    CUSTOMERS ||--o{ SALES : "compra en"
    QUOTES ||--o| SALES : "se convierte en"
    
    WAREHOUSES ||--o{ PURCHASES : "recibe stock en"
    WAREHOUSES ||--o{ SALES : "despacha stock desde"
    WAREHOUSES ||--o{ MOVEMENTS : "registra movimientos en"
    REASONS ||--o{ MOVEMENTS : "motivo de movimiento"
    
    WAREHOUSES ||--o{ TRANSFERS : "almacén origen"
    WAREHOUSES ||--o{ TRANSFERS : "almacén destino"

    PRODUCTS ||--o{ PRODUCTABLES : "detalle de ítems"
    PURCHASE_ORDERS ||--o{ PRODUCTABLES : "ítems de orden"
    PURCHASES ||--o{ PRODUCTABLES : "ítems de compra"
    QUOTES ||--o{ PRODUCTABLES : "ítems de cotización"
    SALES ||--o{ PRODUCTABLES : "ítems de venta"

    IDENTITIES {
        int id PK
        string name
    }

    CUSTOMERS {
        int id PK
        int identity_id FK
        string document_number UK
        string name
        string address
        string email UK
        string phone
    }

    SUPPLIERS {
        int id PK
        int identity_id FK
        string document_number UK
        string name
        string address
        string email UK
        string phone
    }

    CATEGORIES {
        int id PK
        string name UK
        string description
    }

    PRODUCTS {
        int id PK
        int category_id FK
        string name UK
        text description
        string sku UK
        string barcode UK
        decimal price
    }

    WAREHOUSES {
        int id PK
        string name
        string location
    }

    IMAGES {
        int id PK
        string path
        int size
        int imageable_id
        string imageable_type
    }

    INVENTORIES {
        int id PK
        int product_id FK
        int warehouse_id FK
        string detail
        decimal quantity_in
        decimal cost_in
        decimal total_in
        decimal quantity_out
        decimal cost_out
        decimal total_out
        decimal quantity_balance
        decimal cost_balance
        decimal total_balance
    }

    PRODUCTABLES {
        int id PK
        int product_id FK
        int productable_id
        string productable_type
        decimal quantity
        decimal price
        decimal subtotal
    }
```

---

## 🗃️ 3. Resumen de Modelos y Relaciones Eloquent

A continuación se muestra el mapa de los modelos implementados en [app/Models/](file:///c:/wamp64/www/laravel/inventatirio/app/Models):

| Modelo | Tabla | Relaciones Definidas | Propósito en el Sistema |
| :--- | :--- | :--- | :--- |
| [`Identity`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Identity.php) | `identities` | `hasMany(Customer)`, `hasMany(Supplier)` | Tipos de documento oficiales (DNI, Pasaporte, RUC, etc.). |
| [`Category`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Category.php) | `categories` | `hasMany(Product)` | Clasificación lógica de productos en el catálogo. |
| [`Product`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Product.php) | `products` | `belongsTo(Category)`, `morphMany(Image)`, `hasMany(Inventory)`, `hasMany(Productable)`, `morphedByMany(PurchaseOrder)`, `morphedByMany(Quote)`, `morphedByMany(Purchase)`, `morphedByMany(Sale)`, `morphedByMany(Movement)`, `morphedByMany(Transfer)` | Ítem comercial con control de precio, SKU, barcode e imágenes. |
| [`Customer`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Customer.php) | `customers` | `belongsTo(Identity)`, `hasMany(Quote)`, `hasMany(Sale)` | Clientes destinatarios de cotizaciones y ventas. |
| [`Supplier`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Supplier.php) | `suppliers` | `belongsTo(Identity)`, `hasMany(PurchaseOrder)`, `hasMany(Purchase)` | Proveedores emisores de órdenes de compra y compras. |
| [`Warehouse`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Warehouse.php) | `warehouses` | `hasMany(Inventory)`, `hasMany(Movement)`, `hasMany(Transfer)` | Almacenes físicos donde se custodia y distribuye la mercancía. |
| [`Image`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Image.php) | `images` | `morphTo(imageable)` | Fotos subidas al disco `public` vinculadas polimórficamente a productos. |
| [`PurchaseOrder`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/PurchaseOrder.php) | `purchase_orders` | `belongsTo(Supplier)`, `morphToMany(Product)` | Órdenes de compra generadas para abastecimiento previo. |
| [`Purchase`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Purchase.php) | `purchases` | `belongsTo(Supplier)`, `belongsTo(Warehouse)`, `morphToMany(Product)` | Facturas/compras directas que ingresan mercancía a un almacén. |
| [`Quote`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Quote.php) | `quotes` | `belongsTo(Customer)`, `morphToMany(Product)` | Cotizaciones comerciales para clientes. |
| [`Sale`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Sale.php) | `sales` | `belongsTo(Customer)`, `belongsTo(Warehouse)`, `morphToMany(Product)` | Ventas efectuadas y despacho de mercancía desde almacén. |
| [`Movement`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Movement.php) | `movements` | `belongsTo(Warehouse)`, `belongsTo(Reason)`, `morphToMany(Product)` | Movimientos manuales de ingreso (1) o salida (2) por motivos. |
| [`Reason`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Reason.php) | `reasons` | `hasMany(Movement)` | Motivos catalogados para entradas o salidas de inventario. |
| [`Transfer`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Transfer.php) | `transfers` | `belongsTo(Warehouse, origin)`, `belongsTo(Warehouse, destination)`, `morphToMany(Product)` | Transferencias directas de mercancía entre dos almacenes. |
| [`Productable`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Productable.php) | `productables` | `belongsTo(Product)`, `morphTo(productable)` | Tabla pivote polimórfica que guarda ítems, cantidades y precios. |
| [`Inventory`](file:///c:/wamp64/www/laravel/inventatirio/app/Models/Inventory.php) | `inventories` | `belongsTo(Product)`, `belongsTo(Warehouse)` | Libro Kardex: trazabilidad de entradas, salidas y saldos físicos/valorizados. |

---

## 📦 4. Detalle de los Módulos del Sistema

Todos los módulos se gestionan desde el panel administrativo en [routes/admin.php](file:///c:/wamp64/www/laravel/inventatirio/routes/admin.php) y se apoyan en endpoints AJAX en [routes/api.php](file:///c:/wamp64/www/laravel/inventatirio/routes/api.php):

### A. Catálogos y Entidades Base
| Módulo | Controlador | Datatable Livewire | Formulario / Vistas | Reglas de Protección al Eliminar (`destroy`) |
| :--- | :--- | :--- | :--- | :--- |
| **Categorías** | [`CategoryController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/CategoryController.php) | [`CategoryTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/CategoryTable.php) | [`resources/views/admin/categories/`](file:///c:/wamp64/www/laravel/inventatirio/resources/views/admin/categories) | Bloquea el borrado si la categoría tiene productos asociados (`$category->products()->exists()`). |
| **Productos** | [`ProductController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/ProductController.php) | [`ProductTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/ProductTable.php) | [`resources/views/admin/products/`](file:///c:/wamp64/www/laravel/inventatirio/resources/views/admin/products) | Bloquea si tiene movimientos en inventario (`inventories`) o transacciones (`productables`). Elimina fotos en disco al borrar. |
| **Clientes** | [`CustomerController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/CustomerController.php) | [`CustomerTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/CustomerTable.php) | [`resources/views/admin/customers/`](file:///c:/wamp64/www/laravel/inventatirio/resources/views/admin/customers) | Bloquea si el cliente tiene cotizaciones (`quotes`) o ventas (`sales`) registradas. |
| **Proveedores** | [`SupplierController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/SupplierController.php) | [`SupplierTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/SupplierTable.php) | [`resources/views/admin/suppliers/`](file:///c:/wamp64/www/laravel/inventatirio/resources/views/admin/suppliers) | Bloquea si el proveedor tiene órdenes de compra (`purchaseOrders`) o compras (`purchases`) activas. |
| **Almacenes** | [`WarehouseController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/WarehouseController.php) | [`WarehouseTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/WarehouseTable.php) | [`resources/views/admin/warehouses/`](file:///c:/wamp64/www/laravel/inventatirio/resources/views/admin/warehouses) | Bloquea si el almacén tiene registros de stock en kardex (`inventories()->exists()`). |

### B. Módulos Transaccionales y Operativos (Livewire 3 + Alpine.js + WireUI)
| Módulo | Controlador | Datatable Livewire | Componente de Creación | Características Clave |
| :--- | :--- | :--- | :--- | :--- |
| **Órdenes de Compra** | [`PurchaseOrderController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/PurchaseOrderController.php) | [`PurchaseOrderTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/PurchaseOrderTable.php) | [`PurchaseOrderCreate`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/PurchaseOrderCreate.php) | Búsqueda asíncrona de proveedores y productos; correlativo automático; cálculo reactivo de subtotal y total con Alpine. |
| **Compras** | [`PurchaseController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/PurchaseController.php) | [`PurchaseTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/PurchaseTable.php) | [`PurchaseCreate`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/PurchaseCreate.php) | Entrada directa a almacén o desde orden de compra; genera automáticamente el registro de entrada en Kardex (`detail: compra`). |
| **Cotizaciones** | [`QuoteController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/QuoteController.php) | [`QuoteTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/QuoteTable.php) | [`QuoteCreate`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/QuoteCreate.php) | Emisión comercial con tipos de comprobante (factura/boleta), selección reactiva de cliente y detalles de productos. |
| **Ventas** | [`SaleController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/SaleController.php) | [`SaleTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/SaleTable.php) | [`SaleCreate`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/SaleCreate.php) | Venta directa o desde cotización; genera automáticamente la salida en Kardex (`detail: Venta`) al costo promedio actual. |
| **Movimientos** | [`MovementController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/MovementController.php) | [`MovementTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/MovementTable.php) | [`MovementCreate`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/MovementCreate.php) | Ajustes manuales (1: Ingreso, 2: Salida); registra en Kardex con motivo y bloquea almacén si ya hay productos agregados. |
| **Transferencias** | [`TransferController`](file:///c:/wamp64/www/laravel/inventatirio/app/Http/Controllers/Admin/TransferController.php) | [`TransferTable`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/Datatables/TransferTable.php) | [`TransferCreate`](file:///c:/wamp64/www/laravel/inventatirio/app/Livewire/Admin/TransferCreate.php) | Traslado entre dos almacenes con validación cruzada reactiva (`different:origin_warehouse_id`); descuenta stock en origen (`registerExit`) e ingresa en destino (`registerEntry`). |

### C. Arquitectura del Kardex Valorizado (`KardexService` + Facade `Kardex`)
La lógica de inventario está centralizada en [`KardexService`](file:///c:/wamp64/www/laravel/inventatirio/app/Services/KardexService.php), registrada en el contenedor desde [`AppServiceProvider`](file:///c:/wamp64/www/laravel/inventatirio/app/Providers/AppServiceProvider.php) y expuesta mediante el Facade [`App\Facades\Kardex`](file:///c:/wamp64/www/laravel/inventatirio/app/Facades/Kardex.php).

Cada transacción física (`Purchase`, `Sale`, `Movement`, `Transfer`) asienta su historial mediante la relación polimórfica `inventories()` (`morphMany(Inventory::class, 'inventoryable')`) usando el método de **costo promedio ponderado**:

1. **`Kardex::getLastRecord($productId, $warehouseId)`:**
   * Consulta el último registro de `inventories` por producto y almacén (`latest('id')->first()`).
   * Retorna `quantity`, `cost`, `total` y `date` (con fallback a `0` si no existen movimientos previos).
2. **`Kardex::registerEntry($model, $product, $warehouseId, $detail)` *(Compras, Ingresos y Destino de Transferencias)*:**
   * Cantidad: `$newQuantityBalance = $lastRecord['quantity'] + $product['quantity']`
   * Total: `$newTotalBalance = $lastRecord['total'] + ($product['quantity'] * $product['price'])`
   * Costo promedio ponderado: `$newCostBalance = $newTotalBalance / ($newQuantityBalance ?: 1)`
3. **`Kardex::registerExit($model, $product, $warehouseId, $detail)` *(Ventas, Egresos y Origen de Transferencias)*:**
   * Cantidad: `$newQuantityBalance = $lastRecord['quantity'] - $product['quantity']`
   * Total: `$newTotalBalance = $lastRecord['total'] - ($product['quantity'] * $lastRecord['cost'])`
   * Costo de salida: Se valúa al costo promedio vigente (`$lastRecord['cost']`).

---

## 🛡️ 5. Patrones de Seguridad y Buenas Prácticas Aplicadas

1. **Prevención de Inyección SQL (OWASP A03:2021):**
   - Uso 100% estricto de **Eloquent ORM** y **Prepared Statements**.
   - No existen consultas concatenadas con cadenas sin escapar.

2. **Validación de Unicidad con Exclusión de ID Actual:**
   - En las operaciones `update`, se utiliza `Rule::unique()->ignore($model->id)` para evitar falsos positivos cuando el usuario conserva su mismo código, correo o documento:
   ```php
   'document_number' => [
       'required',
       'string',
       'max:10',
       Rule::unique('customers', 'document_number')->ignore($customer->id),
   ],
   ```

3. **Protección de Asignación Masiva (*Mass Assignment*):**
   - Cada modelo define rigurosamente su propiedad `$fillable` para evitar que campos no autorizados (como permisos o IDs de auditoría) sean inyectados vía formulario HTTP.

4. **Integridad Referencial en Aplicación y Base de Datos:**
   - Antes de ejecutar `$model->delete()`, los controladores verifican relaciones existentes para no violar las claves foráneas de MySQL ni dejar registros huérfanos.

5. **Manejo de Almacenamiento Seguro para Imágenes:**
   - Las imágenes subidas por Dropzone se almacenan en `storage/app/public/images` mediante `store('images', 'public')` y se acceden con enlaces simbólicos generados por `php artisan storage:link`.
   - Al borrar fotos, se libera el espacio en disco llamando a `Storage::disk('public')->delete(...)`.

---

## 🚀 6. Próximos Pasos (Roadmap del Proyecto)

```mermaid
gantt
    title Plan de Desarrollo - Sistema de Inventario
    dateFormat  YYYY-MM-DD
    section Fase 1: Catálogos Base (Completada)
    Categorías & Productos       :done,    des1, 2026-08-25, 2026-09-20
    Clientes & Proveedores       :done,    des2, 2026-09-20, 2026-10-03
    Almacenes & Identidades      :done,    des3, 2026-10-03, 2026-10-04
    section Fase 2: Compras y Abastecimiento (Completada)
    Órdenes de Compra            :done,    des4, 2026-10-05, 2026-10-12
    Recepción de Compras         :done,    des5, 2026-10-12, 2026-10-19
    section Fase 3: Ventas y Clientes (Completada)
    Cotizaciones                 :done,    des6, 2026-10-19, 2026-10-26
    Ventas y Facturación         :done,    des7, 2026-10-26, 2026-11-02
    section Fase 4: Kardex e Inventario
    Movimientos (Entradas/Salidas):done,   des8, 2026-11-02, 2026-11-05
    Transferencias entre Almacenes:done,   des9, 2026-11-05, 2026-11-09
    Libro Kardex (En curso)       :active, des10, 2026-11-09, 2026-11-16
```

- [x] **Fase 1: Catálogos y Entidades Base**
  - [x] Categorías
  - [x] Productos con galería Dropzone
  - [x] Clientes con tipo de documento
  - [x] Proveedores con tipo de documento
  - [x] Almacenes físicos
- [x] **Fase 2: Gestión de Compras**
  - [x] Módulo de Órdenes de Compra (`purchase_orders` + tabla pivote `productables`)
  - [x] Recepción de Compras y asignación a almacén (`purchases`)
- [x] **Fase 3: Gestión de Ventas**
  - [x] Cotizaciones para clientes con exportación (`quotes`)
  - [x] Registro de Ventas desde cotización o directas (`sales`)
- [ ] **Fase 4: Control de Stock e Inventario Físico (Kardex)**
  - [x] Movimientos manuales de inventario por motivos (`movements` + `reasons`)
  - [x] Transferencias entre almacenes con control reactivo (`transfers`)
  - [x] Servicio centralizado `KardexService` + Facade `Kardex` integrado en Compras, Ventas, Movimientos y Transferencias
  - [ ] Consulta y visualización de Kardex valorizado (`inventories`)
