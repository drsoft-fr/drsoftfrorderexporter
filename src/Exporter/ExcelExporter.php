<?php
/**
 * 2007-2025 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 *
 * @author    drSoft.fr <contact@drsoft.fr>
 * @copyright 2007-2025 drSoft.fr
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

namespace DrSoftFr\Module\OrderExporter\Exporter;

use Configuration;
use Exception;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PrestaShopLogger;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Excel exporter using the PhpSpreadsheet library
 * Note: Requires installation of PhpSpreadsheet via Composer
 * compositeur requiert phpoffice/phpspreadsheet
 */
final class ExcelExporter
{
    public function export(array $ordersData, string $filepath, array $options = []): bool
    {
        try {
            // Check if PhpSpreadsheet is available
            if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
                // Fallback: create a CSV file with the xlsx extension
                return $this->exportAsCsv($ordersData, $filepath, $options);
            }

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('drSoft.fr export');

            // Headers
            $headers = $this->getHeaders($options);
            $col = 'A';
            foreach ($headers as $header) {
                $sheet->setCellValue($col . '1', $header);
                $sheet->getStyle($col . '1')->getFont()->setBold(true);
                $sheet->getColumnDimension($col)->setAutoSize(true);
                $col++;
            }

            // Datas
            $row = 2;
            foreach ($ordersData as $orderData) {
                foreach ($orderData['products'] as $product) {
                    $rowData = $this->formatRow($orderData, $product, $options);
                    $col = 'A';
                    foreach ($rowData as $value) {
                        $sheet->setCellValue($col . $row, $value);
                        $col++;
                    }
                    $row++;
                }
            }

            // Auto-filter
            $sheet->setAutoFilter('A1:' . $sheet->getHighestColumn() . '1');

            // Save
            $writer = new Xlsx($spreadsheet);
            $writer->save($filepath);

            return true;

        } catch (Exception $e) {
            if (Configuration::get('DRSOFT_FR_ENABLE_LOGS')) {
                PrestaShopLogger::addLog(
                    'drSoft.fr ExcelExporter Error: ' . $e->getMessage(),
                    3,
                    $e->getCode(),
                    'ExcelExporter',
                    null,
                    true
                );
            }
            return false;
        }
    }

    /**
     * Fallback: Export to CSV if PhpSpreadsheet is not available
     */
    protected function exportAsCsv(array $ordersData, string $filepath, array $options = []): bool
    {
        $csvExporter = new CsvExporter();

        // Change the extension to .csv
        $csvFilepath = preg_replace('/\.xlsx$/', '.csv', $filepath);

        return $csvExporter->export($ordersData, $csvFilepath, $options);
    }

    protected function getHeaders(array $options = []): array
    {
        $headers = [
            'Numéro de commande',
            'Référence commande',
            'Date commande',
            'Statut commande',
            'Client - Email',
            'Client - Prénom',
            'Client - Nom',
            'Client - Société',
            'Livraison - Société',
            'Livraison - Prénom',
            'Livraison - Nom',
            'Livraison - Adresse 1',
            'Livraison - Adresse 2',
            'Livraison - Code postal',
            'Livraison - Ville',
            'Livraison - Pays',
            'Livraison - Téléphone',
            'Livraison - Mobile',
            'Facturation - Société',
            'Facturation - Prénom',
            'Facturation - Nom',
            'Facturation - Adresse 1',
            'Facturation - Adresse 2',
            'Facturation - Code postal',
            'Facturation - Ville',
            'Facturation - Pays',
            'Facturation - Téléphone',
            'Facturation - Mobile',
            'Produit - Référence',
            'Produit - EAN13',
            'Produit - Référence fournisseur',
            'Produit - Nom',
            'Produit - Quantité',
            'Produit - Prix unitaire HT',
            'Produit - Prix unitaire TTC',
            'Produit - Total HT',
            'Produit - Total TTC',
            'Produit - Taux TVA',
            'Transporteur',
            'Mode de paiement',
            'Montant total HT',
            'Montant total TTC',
            'Frais de port HT',
            'Frais de port TTC',
            'Remise totale',
            'Commentaire',
        ];

        if (isset($options['custom_headers']) && is_array($options['custom_headers'])) {
            $headers = $options['custom_headers'];
        }

        return $headers;
    }

    protected function formatRow(array $orderData, array $product, array $options = []): array
    {
        return [
            $orderData['order']['id'],
            $orderData['order']['reference'],
            $orderData['order']['date_add'],
            $orderData['order_state']['name'],
            $orderData['customer']['email'],
            $orderData['customer']['firstname'],
            $orderData['customer']['lastname'],
            $orderData['customer']['company'],
            $orderData['address_delivery']['company'],
            $orderData['address_delivery']['firstname'],
            $orderData['address_delivery']['lastname'],
            $orderData['address_delivery']['address1'],
            $orderData['address_delivery']['address2'],
            $orderData['address_delivery']['postcode'],
            $orderData['address_delivery']['city'],
            $orderData['address_delivery']['country'],
            $orderData['address_delivery']['phone'],
            $orderData['address_delivery']['phone_mobile'],
            $orderData['address_invoice']['company'],
            $orderData['address_invoice']['firstname'],
            $orderData['address_invoice']['lastname'],
            $orderData['address_invoice']['address1'],
            $orderData['address_invoice']['address2'],
            $orderData['address_invoice']['postcode'],
            $orderData['address_invoice']['city'],
            $orderData['address_invoice']['country'],
            $orderData['address_invoice']['phone'],
            $orderData['address_invoice']['phone_mobile'],
            $product['reference'],
            $product['ean13'],
            $product['supplier_reference'],
            $product['name'],
            $product['quantity'],
            $product['price_tax_excl'],
            $product['price_tax_incl'],
            $product['total_price_tax_excl'],
            $product['total_price_tax_incl'],
            $product['tax_rate'],
            $orderData['carrier']['name'],
            $orderData['order']['payment'],
            $orderData['order']['total_paid_tax_excl'],
            $orderData['order']['total_paid_tax_incl'],
            $orderData['order']['total_shipping_tax_excl'],
            $orderData['order']['total_shipping_tax_incl'],
            $orderData['order']['total_discounts'],
            $orderData['order']['note'],
        ];
    }
}
