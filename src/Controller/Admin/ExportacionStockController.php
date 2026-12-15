<?php
/**
 * Descarga de la exportación de stock (Excel) desde Catálogo > Productos.
 *
 * @author Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

namespace Sjboverrides\Controller\Admin;

use Module;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PrestaShopBundle\Controller\Admin\FrameworkBundleAdminController;
use PrestaShopBundle\Security\Annotation\AdminSecurity;
use Sjboverrides\ExportacionStock;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportacionStockController extends FrameworkBundleAdminController {

    /**
     * Devuelve el Excel de stock.
     *
     * @AdminSecurity("is_granted('read', request.get('_legacy_controller'))", redirectRoute="admin_product_catalog")
     *
     * @return Response
     */
    public function exportarAction() {
        $module = Module::getInstanceByName('sjboverrides');
        $activo = $module && (bool) $module->getSingleData('general', 'hook_exportacion_stock');
        if (!$activo) {
            $this->addFlash('error', 'La exportación de stock está desactivada');

            return $this->redirectToRoute('admin_product_catalog');
        }

        $spreadsheet = (new ExportacionStock())->generarLibro();

        $filename = 'stock-' . date('Ymd-Hi') . '.xlsx';
        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

        return $response;
    }
}
