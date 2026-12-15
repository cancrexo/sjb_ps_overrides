<?php
/**
 * Excel de stock valorado: hojas totales, simples y combinaciones.
 *
 * @author Daniel "Cancrexo" Prol <cancrexo@gmail.com>
 */

namespace Sjboverrides;

use Configuration;
use Context;
use Db;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PrestaShopException;
use StockAvailable;

class ExportacionStock {

    /**
     * Libro con las hojas totales, simples y combinaciones. La primera queda activa.
     *
     * @return Spreadsheet
     */
    public function generarLibro() {
        $libro = new Spreadsheet();

        $hojaTotales = $libro->getActiveSheet();
        $hojaTotales->setTitle('totales');

        $hojaSimples = $libro->createSheet();
        $hojaSimples->setTitle('simples');

        $hojaCombinaciones = $libro->createSheet();
        $hojaCombinaciones->setTitle('combinaciones');

        $totSimples = $this->escribirHojaDetalle($hojaSimples, $this->getSimples());
        $totCombinaciones = $this->escribirHojaDetalle($hojaCombinaciones, $this->getCombinaciones());
        $this->escribirHojaTotales($hojaTotales, $totSimples, $totCombinaciones);

        // getStyle() activa la hoja que está pintando; al abrir tiene que salir «totales».
        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    /**
     * Productos sin combinaciones. id_product_attribute va a 0 en todas las filas.
     *
     * @return array
     */
    private function getSimples() {
        $idShop = (int) Context::getContext()->shop->id;
        $idLang = (int) Context::getContext()->language->id;
        $idCountry = (int) Configuration::get('PS_COUNTRY_DEFAULT');
        // Con $sql = null devuelve « AND ...»; va en el ON para no perder productos sin fila de stock.
        $restriccionTienda = StockAvailable::addSqlShopRestriction(null, $idShop, 'sa');

        $sql = 'SELECT p.id_product, pl.name, sa.quantity, ps.wholesale_price AS coste, ps.price AS precio,'
            . ' (SELECT t.rate FROM ' . _DB_PREFIX_ . 'tax_rule tr'
            . ' JOIN ' . _DB_PREFIX_ . 'tax t ON t.id_tax = tr.id_tax'
            . ' WHERE tr.id_tax_rules_group = ps.id_tax_rules_group'
            . ' AND tr.id_country = ' . $idCountry
            . ' AND tr.id_state = 0'
            . ' ORDER BY tr.id_tax_rule ASC LIMIT 1) AS iva'
            . ' FROM ' . _DB_PREFIX_ . 'product p'
            . ' JOIN ' . _DB_PREFIX_ . 'product_shop ps ON ps.id_product = p.id_product AND ps.id_shop = ' . $idShop
            . ' JOIN ' . _DB_PREFIX_ . 'product_lang pl ON pl.id_product = p.id_product'
            . ' AND pl.id_lang = ' . $idLang . ' AND pl.id_shop = ' . $idShop
            . ' LEFT JOIN ' . _DB_PREFIX_ . 'stock_available sa ON sa.id_product = p.id_product'
            . ' AND sa.id_product_attribute = 0' . $restriccionTienda
            . ' WHERE NOT EXISTS (SELECT 1 FROM ' . _DB_PREFIX_ . 'product_attribute pa WHERE pa.id_product = p.id_product)'
            . ' ORDER BY p.id_product ASC';

        $rows = Db::getInstance()->executeS($sql);
        if (!is_array($rows)) {
            throw new PrestaShopException('No se ha podido consultar el stock de los productos simples.');
        }

        $filas = [];
        foreach ($rows as $row) {
            $filas[] = [
                'name' => (string) $row['name'],
                'id_product' => (int) $row['id_product'],
                'id_product_attribute' => 0,
                'cantidad' => (int) $row['quantity'],
                'coste' => (float) $row['coste'],
                'precio' => (float) $row['precio'],
                'iva' => $row['iva'] === null ? 0.0 : (float) $row['iva'],
            ];
        }

        return $filas;
    }

    /**
     * Una fila por combinación, con su stock. El coste de la combinación solo si es mayor que 0.
     *
     * @return array
     */
    private function getCombinaciones() {
        $idShop = (int) Context::getContext()->shop->id;
        $idLang = (int) Context::getContext()->language->id;
        $idCountry = (int) Configuration::get('PS_COUNTRY_DEFAULT');
        $restriccionTienda = StockAvailable::addSqlShopRestriction(null, $idShop, 'sa');

        $sql = 'SELECT pa.id_product, pa.id_product_attribute, pl.name, sa.quantity,'
            . ' IF(pas.wholesale_price > 0, pas.wholesale_price, ps.wholesale_price) AS coste,'
            . ' (ps.price + pas.price) AS precio,'
            . ' (SELECT t.rate FROM ' . _DB_PREFIX_ . 'tax_rule tr'
            . ' JOIN ' . _DB_PREFIX_ . 'tax t ON t.id_tax = tr.id_tax'
            . ' WHERE tr.id_tax_rules_group = ps.id_tax_rules_group'
            . ' AND tr.id_country = ' . $idCountry
            . ' AND tr.id_state = 0'
            . ' ORDER BY tr.id_tax_rule ASC LIMIT 1) AS iva'
            . ' FROM ' . _DB_PREFIX_ . 'product_attribute pa'
            . ' JOIN ' . _DB_PREFIX_ . 'product_attribute_shop pas'
            . ' ON pas.id_product_attribute = pa.id_product_attribute AND pas.id_shop = ' . $idShop
            . ' JOIN ' . _DB_PREFIX_ . 'product_shop ps ON ps.id_product = pa.id_product AND ps.id_shop = ' . $idShop
            . ' JOIN ' . _DB_PREFIX_ . 'product_lang pl ON pl.id_product = pa.id_product'
            . ' AND pl.id_lang = ' . $idLang . ' AND pl.id_shop = ' . $idShop
            . ' LEFT JOIN ' . _DB_PREFIX_ . 'stock_available sa ON sa.id_product = pa.id_product'
            . ' AND sa.id_product_attribute = pa.id_product_attribute' . $restriccionTienda
            . ' ORDER BY pa.id_product ASC, pa.id_product_attribute ASC';

        $rows = Db::getInstance()->executeS($sql);
        if (!is_array($rows)) {
            throw new PrestaShopException('No se ha podido consultar el stock de las combinaciones.');
        }

        $filas = [];
        foreach ($rows as $row) {
            $filas[] = [
                'name' => (string) $row['name'],
                'id_product' => (int) $row['id_product'],
                'id_product_attribute' => (int) $row['id_product_attribute'],
                'cantidad' => (int) $row['quantity'],
                'coste' => (float) $row['coste'],
                'precio' => (float) $row['precio'],
                'iva' => $row['iva'] === null ? 0.0 : (float) $row['iva'],
            ];
        }

        return $filas;
    }

    /**
     * Cabeceras, filas y totales de una hoja de detalle (simples o combinaciones).
     *
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $hoja
     * @param array $filas
     *
     * @return array referencias, cantidad, coste_total y total
     */
    private function escribirHojaDetalle($hoja, array $filas) {
        $cabeceras = [
            'A' => 'name',
            'B' => 'id_product',
            'C' => 'id_product_attribute',
            'D' => 'cantidad',
            'E' => 'coste',
            'F' => 'coste total',
            'G' => 'precio',
            'H' => 'total',
            'I' => '% iva',
        ];
        foreach ($cabeceras as $columna => $titulo) {
            $hoja->setCellValue($columna . '1', $titulo);
        }
        $hoja->getStyle('A1:I1')->getFont()->setBold(true);

        $sumaCantidad = 0;
        $sumaCosteTotal = 0.0;
        $sumaTotal = 0.0;
        $fila = 2;

        foreach ($filas as $datos) {
            $cantidad = (int) $datos['cantidad'];
            $coste = (float) $datos['coste'];
            $precio = (float) $datos['precio'];
            $costeTotal = $cantidad * $coste;
            $total = $cantidad * $precio;

            $hoja->setCellValueExplicit('A' . $fila, (string) $datos['name'], DataType::TYPE_STRING);
            $hoja->setCellValue('B' . $fila, (int) $datos['id_product']);
            $hoja->setCellValue('C' . $fila, (int) $datos['id_product_attribute']);
            $hoja->setCellValue('D' . $fila, $cantidad);
            $hoja->setCellValue('E' . $fila, $coste);
            $hoja->setCellValue('F' . $fila, $costeTotal);
            $hoja->setCellValue('G' . $fila, $precio);
            $hoja->setCellValue('H' . $fila, $total);
            $hoja->setCellValue('I' . $fila, (float) $datos['iva']);

            if ($cantidad < 0) {
                // ARGB de 8 dígitos: alfa FF + rojo FF0000. Con 6 dígitos Excel no lo pinta.
                $hoja->getStyle('A' . $fila . ':I' . $fila)->getFont()->getColor()->setARGB('FFFF0000');
            }

            $sumaCantidad += $cantidad;
            $sumaCosteTotal += $costeTotal;
            $sumaTotal += $total;
            ++$fila;
        }

        $hoja->setCellValue('A' . $fila, 'TOTAL');
        $hoja->setCellValue('D' . $fila, $sumaCantidad);
        $hoja->setCellValue('F' . $fila, $sumaCosteTotal);
        $hoja->setCellValue('H' . $fila, $sumaTotal);
        $hoja->getStyle('A' . $fila . ':I' . $fila)->getFont()->setBold(true);

        $hoja->getStyle('D2:D' . $fila)->getNumberFormat()->setFormatCode('0');
        $hoja->getStyle('E2:H' . $fila)->getNumberFormat()->setFormatCode('#,##0.00');
        $hoja->getStyle('I2:I' . $fila)->getNumberFormat()->setFormatCode('0.00');

        $hoja->freezePane('A2');
        foreach (array_keys($cabeceras) as $columna) {
            $hoja->getColumnDimension($columna)->setAutoSize(true);
        }

        return [
            'referencias' => count($filas),
            'cantidad' => $sumaCantidad,
            'coste_total' => $sumaCosteTotal,
            'total' => $sumaTotal,
        ];
    }

    /**
     * Resumen de las dos hojas de detalle. Los números se calculan en PHP, sin fórmulas.
     *
     * @param \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $hoja
     * @param array $totSimples
     * @param array $totCombinaciones
     */
    private function escribirHojaTotales($hoja, array $totSimples, array $totCombinaciones) {
        $cabeceras = [
            'A' => 'concepto',
            'B' => 'referencias',
            'C' => 'cantidad',
            'D' => 'coste total',
            'E' => 'total',
        ];
        foreach ($cabeceras as $columna => $titulo) {
            $hoja->setCellValue($columna . '1', $titulo);
        }
        $hoja->getStyle('A1:E1')->getFont()->setBold(true);

        $bloques = [
            2 => ['Productos simples', $totSimples],
            3 => ['Productos con combinaciones', $totCombinaciones],
        ];
        foreach ($bloques as $fila => $bloque) {
            $hoja->setCellValue('A' . $fila, $bloque[0]);
            $hoja->setCellValue('B' . $fila, (int) $bloque[1]['referencias']);
            $hoja->setCellValue('C' . $fila, (int) $bloque[1]['cantidad']);
            $hoja->setCellValue('D' . $fila, (float) $bloque[1]['coste_total']);
            $hoja->setCellValue('E' . $fila, (float) $bloque[1]['total']);
        }

        $hoja->setCellValue('A4', 'Total');
        $hoja->setCellValue('B4', (int) $totSimples['referencias'] + (int) $totCombinaciones['referencias']);
        $hoja->setCellValue('C4', (int) $totSimples['cantidad'] + (int) $totCombinaciones['cantidad']);
        $hoja->setCellValue('D4', (float) $totSimples['coste_total'] + (float) $totCombinaciones['coste_total']);
        $hoja->setCellValue('E4', (float) $totSimples['total'] + (float) $totCombinaciones['total']);
        $hoja->getStyle('A4:E4')->getFont()->setBold(true);

        $hoja->getStyle('B2:C4')->getNumberFormat()->setFormatCode('0');
        $hoja->getStyle('D2:E4')->getNumberFormat()->setFormatCode('#,##0.00');

        foreach (array_keys($cabeceras) as $columna) {
            $hoja->getColumnDimension($columna)->setAutoSize(true);
        }
    }
}
