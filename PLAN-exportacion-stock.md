# Plan: exportación de stock a Excel (sjboverrides 2.5.0)

Rama de trabajo: `exportacion-datos-stock` (sale de `main` en `3ea2c8d`, 2.4.4).
Creado: 2026-12-15.

## Objetivo

Opción nueva en la configuración del módulo, **Exportación de stock**, con un interruptor On/Off.
Con el interruptor activo aparece en Catálogo > Productos (menú del engranaje) una opción que descarga
un `.xlsx` con el stock valorado de la tienda. Pueden usarla los empleados con acceso a Productos,
aunque no tengan acceso a la configuración del módulo.

## Especificación del Excel (primera versión)

- **Formato:** `.xlsx` generado con PhpSpreadsheet 1.12, que ya trae el núcleo de PrestaShop 1.7.8
  (`vendor/phpoffice/phpspreadsheet`, presente en ps17 y en pdv17). No se añade ninguna dependencia al módulo.
- **Hojas, en este orden:** `totales`, `simples` y `combinaciones`.
- **Columnas de `simples` y `combinaciones` (en este orden):**
  `name`, `id_product`, `id_product_attribute`, `cantidad`, `coste`, `coste total`, `precio`, `total`, `% iva`.
- **Nombre:** `product_lang.name` en el idioma del contexto, en UTF-8 tal cual: sin `utf8_decode`,
  `iconv`, `htmlentities` ni `htmlspecialchars`. Debe conservar tildes, eñes y caracteres especiales.
- **Importes netos (sin IVA):**
  - coste = `wholesale_price` (coste neto); precio = `price` (venta neto, sin rebajas ni precios específicos).
  - Combinaciones: precio = `product_shop.price + product_attribute_shop.price` (impacto);
    coste = `product_attribute_shop.wholesale_price` y, si es 0, el del producto.
- **Calculadas:** `coste total = cantidad × coste` y `total = cantidad × precio`.
- **`% iva`:** solo informativo. Regla del producto (`product_shop.id_tax_rules_group`) → `tax_rule` del país
  por defecto de la tienda (`PS_COUNTRY_DEFAULT`) con `id_state = 0` (evita duplicados por Canarias, Ceuta
  y Melilla) → `tax.rate`. Sin regla, 0. Las combinaciones usan la del producto.
  No se calcula cuota ni precio con IVA: si alguien lo necesita, añade su columna en Excel.
  Tampoco hay desglose por tipo de IVA en la hoja `totales` (descartado): se saca en Excel con una
  tabla dinámica o `SUMAR.SI` sobre la columna `% iva`.
- **Simples:** producto sin ninguna fila en `product_attribute` (`NOT EXISTS`); `id_product_attribute` = 0;
  stock de `stock_available` con `id_product_attribute = 0`.
- **Combinaciones:** una fila por combinación, con su stock de `stock_available`.
- **Se incluyen todos**, también con stock 0 o negativo.
- **Stock negativo:** la fila completa en rojo; resta en los totales.
- **Fila de totales** al final de `simples` y `combinaciones`: suma de `cantidad`, `coste total` y `total`.
  Las celdas de `coste`, `precio` y `% iva` quedan vacías.
- **Hoja `totales`:** columnas `concepto`, `referencias`, `cantidad`, `coste total`, `total`;
  filas «Productos simples», «Productos con combinaciones» y «Total». `referencias` = número de filas
  de cada hoja. Valores numéricos calculados en PHP (sin fórmulas entre hojas); cuadran con las filas
  de totales de cada hoja.
- **Orden:** `id_product`, y en combinaciones `id_product_attribute`.
- **Tienda e idioma:** del contexto. Prefijo con `_DB_PREFIX_`. Restricción de tienda en `product_shop`,
  `product_lang` y `product_attribute_shop`; en `stock_available` con `StockAvailable::addSqlShopRestriction()`.

Referencia: consultas 2 (combinaciones) y 3 (simples) de
`pdv17.lan/prestashop-query-valoracion-inventario-PS17.sql`, con las correcciones anteriores.
La consulta 1 (combinaciones agrupadas por producto) no se usa.

## Decisiones

- La configuración va en el JSON `SJBOVERRIDE_general_config`, clave `hook_exportacion_stock`
  (se guarda como `hookexportacionstock`). Si falta, vale 0, como `hookmaintenance200`.
- **Ubicación:** menú del engranaje del listado de productos, junto a «Exportar» e «Importar» nativos,
  mediante el hook `displayDashboardToolbarIcons` (`CatalogPage/Blocks/tools.html.twig`).
  Solo se pinta en `AdminProducts` y con el interruptor activo.
  Se descarta Catálogo > Stock: es una aplicación Vue sin hooks; habría que inyectar JS.
- **Permisos:** la descarga es una ruta Symfony del módulo (`config/routes.yml`, ruta `sjboverrides_exportar_stock`)
  con `_legacy_controller: AdminProducts` y protegida con el permiso de lectura de Productos.
  Mismo patrón que pdvonline (`config/routes.yml` y `src/Controller/Admin/`). La ruta también comprueba
  que el interruptor esté activo. Se descartan: acción en `AdminSjboverridesConfig` (exige acceso al módulo)
  y tab oculto (exige dar permisos a mano por perfil).
- La lógica de consulta y generación va en una clase nueva, `src/ExportacionStock.php`
  (namespace `Sjboverrides\`, autoload PSR-4 ya configurado).
- La versión sube una sola vez al final, a **2.5.0** (función nueva), con `upgrade-2.5.0.php`.
- Al desplegar hay que vaciar la caché (Symfony carga las rutas nuevas al reconstruirla).

## Funciones nuevas previstas

- `AdminSjboverridesConfigController::getFormExportacionStock()`: sección del formulario.
- `sjboverrides::hookDisplayDashboardToolbarIcons()`: opción en el menú del engranaje.
- `Sjboverrides\Controller\Admin\ExportacionStockController::exportarAction()`: descarga del `.xlsx`.
- Clase `Sjboverrides\ExportacionStock`: consulta de simples, consulta de combinaciones y generación del libro
  (una función que escribe una hoja de detalle, reutilizada para las dos, y la hoja `totales`).
- `upgrade_module_2_5_0()` (la exige PrestaShop).

## [x] Fase 1: Interruptor «Exportación de stock»

- [x] **F1-1:** Clave `hook_exportacion_stock` en `$default_config` y valor 0 si falta (`postProcess` y `renderForm`). (2026-12-15, 481a53c)
- [x] **F1-2:** Método `getFormExportacionStock()` con su sección y el switch, añadido a `renderForm()`. (2026-12-15, 481a53c)
- [x] **F1-3:** Prueba: el switch se guarda y se recupera On/Off. (2026-12-15, 481a53c)

## [x] Fase 2: Opción en el listado de productos y ruta de descarga

- [x] **F2-1:** Hook `displayDashboardToolbarIcons` en `$_hooks` y método que pinta el enlace
  (solo en `AdminProducts` y con el interruptor activo). (2026-12-15, cb19457)
- [x] **F2-2:** `config/routes.yml` y `ExportacionStockController::exportarAction()` con permiso de lectura
  de Productos y comprobación del interruptor (de momento puede devolver un `.xlsx` vacío, para probar el circuito). (2026-12-15, cb19457)
- [x] **F2-3:** Prueba: con el switch Off no aparece y la ruta se niega; con On aparece y descarga;
  un empleado sin acceso a Productos no puede descargar. (2026-12-15, cb19457)
- [x] **F2-4:** Extra: la opción «Vaciar la cache de Prestashop» del módulo vacía también la caché de Symfony (rutas). (2026-12-15, e373acd)

## [x] Fase 3: Generación del Excel

- [x] **F3-1:** Clase `src/ExportacionStock.php`: consulta de simples (con `% iva`). (2026-12-15, 960045d)
- [x] **F3-2:** Consulta de combinaciones (con `% iva`). (2026-12-15, 960045d)
- [x] **F3-3:** Generación del `.xlsx`: hojas `totales`, `simples` y `combinaciones`; cabeceras,
  filas en rojo con stock negativo, fila de totales en cada hoja de detalle. (2026-12-15, 960045d)
- [x] **F3-4:** Prueba con datos reales: totales que cuadran entre hojas, nombres con tildes y eñes,
  stock 0 y negativo, combinaciones con coste propio y con coste 0, productos al 21 %, 10 % y sin regla. Probado en remoto (exportaciones 11:43, 11:47 y 11:48). (2026-12-15, 960045d)

## [~] Fase 4: Cierre de la 2.5.0

- [~] **F4-1:** `upgrade-2.5.0.php`: registra `displayDashboardToolbarIcons`, añade la clave al JSON si falta y vacía la caché de Symfony (`Tools::clearSf2Cache()`) para que la ruta quede lista sin paso manual. _Hecho y commiteado (6d0dfc9), pendiente de probar en F4-3._
- [x] **F4-2:** Versión 2.5.0 en `sjboverrides.php`, CHANGELOG e «Info de módulo». (2026-12-15, 6d0dfc9)
- [~] **F4-4:** Aviso de confirmación antes de exportar: «se exporta todo el stock de la tienda, sin tener
  en cuenta los filtros del listado». Línea en el CHANGELOG 2.5.0, sin cambiar la versión.
  _Hecho y probado (Cancelar no exporta; Aceptar descarga el Excel), pendiente de commit._
- [ ] **F4-3:** Prueba de actualización desde la 2.4.4 (menú con «2.4.4 ⟳ 2.5.0» y, tras actualizar, 2.5.0),
  incluido el aviso de F4-4.

## [ ] Fase posterior

- [ ] **FP-1:** Descripción de las combinaciones, configurable.
  - [ ] Segundo switch en la sección «Exportación de stock», justo debajo del principal: «Incluir
    descripción de las combinaciones». Solo se puede cambiar con la exportación activada (a decidir:
    `disabled` con nota explicativa, como `hayOverrideAjeno()`, o JS que lo muestre u oculte).
  - [ ] Clave nueva en el JSON de configuración, 0 por defecto, con su script `upgrade` en la versión
    en que se haga.
  - [ ] Columna en la hoja combinaciones, junto al nombre: «Color: Rojo, Talla: M» (`GROUP_CONCAT` de
    `attribute_group_lang` y `attribute_lang` en el idioma del contexto, con orden de grupos estable).
  - [ ] El `GROUP_CONCAT` solo se ejecuta si el switch está activado.
