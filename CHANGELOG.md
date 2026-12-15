# Changelog

## 2.4.4
- Eliminado el hook actionOrderStatusPostUpdate: no se ejecutaba porque leía claves antiguas. La fecha de factura la asigna el override de OrderHistory.
- Eliminadas las claves sueltas SJBOVERRIDE_ORDERHISTORY y SJBOVERRIDE_ORDERHISTORYSTATE (se borran al actualizar).
- Textos de la configuración de pedidos corregidos.
- El menú muestra la versión instalada del módulo, no la del código subido, hasta que se ejecuta la actualización. Se guarda en SJBOVERRIDE_VERSION y solo se consulta la tabla module cuando no coincide. Si hay una actualización pendiente, muestra "instalada ⟳ nueva" en naranja.

## 2.4.3
- Override de FrontController: la página de mantenimiento puede responder 200 en lugar de 503, activable desde el back-office.
- El interruptor queda bloqueado si la tienda ya tiene otro override de FrontController.

## 2.4.2
- SJB clientes: filtro Sí/No en columna Direcciones (con / sin al menos una).
- SJB clientes y direcciones: invertir selección + menú de acciones agrupadas también arriba.

## 2.4.1
- Posición de recorte configurable en Image Manager (top center / center / bottom center).
- Se aplica a zoomCrop genérico y a la rama `_sjb`.

## 2.1.6
- Añadido control de visibilidad de fabricantes.
- Mejoras de rendimiento en hooks.

## 2.1.5
- Corrección de errores menores.