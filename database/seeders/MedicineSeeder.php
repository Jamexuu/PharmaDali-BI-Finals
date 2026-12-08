<?php

namespace Database\Seeders;

use App\Actions\Inventory\SyncMedicineStockAction;
use App\Repositories\MedicineBatchRepository;
use App\Repositories\MedicineRepository;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    public function __construct(
        private readonly MedicineRepository $medicineRepository,
        private readonly MedicineBatchRepository $batchRepository,
        private readonly SyncMedicineStockAction $syncMedicineStock,
    ) {}

    /**
     * Seed initial PharmaDali medicine inventory with multi-batch expiry lots.
     */
    public function run(): void
    {
        $medicines = [
            [
                'sku' => 'PD-BIO-500',
                'name' => 'Biogesic',
                'generic_name' => 'Paracetamol',
                'dosage' => '500mg',
                'category' => 'Pain Relief',
                'unit' => 'tab',
                'price' => 5.50,
                'reorder_level' => 25,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'BIO-2026-A', 'quantity' => 70, 'expiry_date' => '2027-02-15', 'received_at' => '2026-08-10'],
                    ['batch_number' => 'BIO-2026-B', 'quantity' => 110, 'expiry_date' => '2027-10-30', 'received_at' => '2026-11-18'],
                ],
            ],
            [
                'sku' => 'PD-ALX-200',
                'name' => 'Alaxan FR',
                'generic_name' => 'Ibuprofen + Paracetamol',
                'dosage' => '200mg / 325mg',
                'category' => 'Pain Relief',
                'unit' => 'cap',
                'price' => 11.25,
                'reorder_level' => 20,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'ALX-2026-A', 'quantity' => 36, 'expiry_date' => '2027-01-25', 'received_at' => '2026-07-05'],
                    ['batch_number' => 'ALX-2026-B', 'quantity' => 60, 'expiry_date' => '2027-09-15', 'received_at' => '2026-10-20'],
                ],
            ],
            [
                'sku' => 'PD-NEO-001',
                'name' => 'Neozep Forte',
                'generic_name' => 'Phenylephrine + Chlorphenamine + Paracetamol',
                'dosage' => '10mg / 2mg / 500mg',
                'category' => 'Cold & Flu',
                'unit' => 'tab',
                'price' => 8.50,
                'reorder_level' => 25,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'NEO-2026-A', 'quantity' => 50, 'expiry_date' => '2027-03-10', 'received_at' => '2026-09-01'],
                    ['batch_number' => 'NEO-2026-B', 'quantity' => 90, 'expiry_date' => '2027-11-20', 'received_at' => '2026-11-22'],
                ],
            ],
            [
                'sku' => 'PD-BFL-002',
                'name' => 'Bioflu',
                'generic_name' => 'Phenylephrine + Chlorphenamine + Paracetamol',
                'dosage' => '10mg / 2mg / 500mg',
                'category' => 'Cold & Flu',
                'unit' => 'tab',
                'price' => 10.00,
                'reorder_level' => 20,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'BFL-2026-A', 'quantity' => 112, 'expiry_date' => '2027-11-10', 'received_at' => '2026-11-01'],
                ],
            ],
            [
                'sku' => 'PD-SLM-500',
                'name' => 'Solmux',
                'generic_name' => 'Carbocisteine',
                'dosage' => '500mg',
                'category' => 'Cold & Flu',
                'unit' => 'cap',
                'price' => 14.75,
                'reorder_level' => 15,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'SLM-2026-A', 'quantity' => 24, 'expiry_date' => '2027-02-28', 'received_at' => '2026-06-15'],
                    ['batch_number' => 'SLM-2026-B', 'quantity' => 40, 'expiry_date' => '2027-08-18', 'received_at' => '2026-10-12'],
                ],
            ],
            [
                'sku' => 'PD-AMX-500',
                'name' => 'Amoxil',
                'generic_name' => 'Amoxicillin Trihydrate',
                'dosage' => '500mg',
                'category' => 'Antibiotics',
                'unit' => 'cap',
                'price' => 18.50,
                'reorder_level' => 15,
                'requires_prescription' => true,
                'batches' => [
                    ['batch_number' => 'AMX-2026-A', 'quantity' => 18, 'expiry_date' => '2027-01-30', 'received_at' => '2026-07-12'],
                    ['batch_number' => 'AMX-2026-B', 'quantity' => 30, 'expiry_date' => '2027-07-20', 'received_at' => '2026-11-04'],
                ],
            ],
            [
                'sku' => 'PD-AZM-500',
                'name' => 'Zithromax',
                'generic_name' => 'Azithromycin',
                'dosage' => '500mg',
                'category' => 'Antibiotics',
                'unit' => 'tab',
                'price' => 89.00,
                'reorder_level' => 15,
                'requires_prescription' => true,
                'batches' => [
                    ['batch_number' => 'AZM-2026-A', 'quantity' => 14, 'expiry_date' => '2027-03-25', 'received_at' => '2026-09-14'],
                ],
            ],
            [
                'sku' => 'PD-VTC-500',
                'name' => 'Enervon-C',
                'generic_name' => 'Multivitamins + Vitamin C',
                'dosage' => '500mg',
                'category' => 'Vitamins',
                'unit' => 'tab',
                'price' => 9.75,
                'reorder_level' => 30,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'VTC-2026-A', 'quantity' => 50, 'expiry_date' => '2027-04-10', 'received_at' => '2026-06-01'],
                    ['batch_number' => 'VTC-2026-B', 'quantity' => 70, 'expiry_date' => '2027-10-15', 'received_at' => '2026-09-19'],
                    ['batch_number' => 'VTC-2026-C', 'quantity' => 90, 'expiry_date' => '2028-02-28', 'received_at' => '2026-11-28'],
                ],
            ],
            [
                'sku' => 'PD-CTR-010',
                'name' => 'Virlix',
                'generic_name' => 'Cetirizine Dihydrochloride',
                'dosage' => '10mg',
                'category' => 'Cold & Flu',
                'unit' => 'tab',
                'price' => 16.00,
                'reorder_level' => 15,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'CTR-2026-A', 'quantity' => 72, 'expiry_date' => '2027-10-05', 'received_at' => '2026-10-15'],
                ],
            ],
            [
                'sku' => 'PD-LSR-050',
                'name' => 'Lifezar',
                'generic_name' => 'Losartan Potassium',
                'dosage' => '50mg',
                'category' => 'Maintenance',
                'unit' => 'tab',
                'price' => 22.50,
                'reorder_level' => 20,
                'requires_prescription' => true,
                'batches' => [
                    ['batch_number' => 'LSR-2026-A', 'quantity' => 35, 'expiry_date' => '2027-05-15', 'received_at' => '2026-08-20'],
                    ['batch_number' => 'LSR-2026-B', 'quantity' => 50, 'expiry_date' => '2028-01-19', 'received_at' => '2026-11-25'],
                ],
            ],
            [
                'sku' => 'PD-MTF-500',
                'name' => 'Glucophage',
                'generic_name' => 'Metformin Hydrochloride',
                'dosage' => '500mg',
                'category' => 'Maintenance',
                'unit' => 'tab',
                'price' => 12.00,
                'reorder_level' => 20,
                'requires_prescription' => true,
                'batches' => [
                    ['batch_number' => 'MTF-2026-A', 'quantity' => 12, 'expiry_date' => '2027-07-08', 'received_at' => '2026-09-08'],
                ],
            ],
            [
                'sku' => 'PD-BTD-060',
                'name' => 'Betadine Solution',
                'generic_name' => 'Povidone-Iodine 10%',
                'dosage' => '60mL',
                'category' => 'First Aid',
                'unit' => 'bottle',
                'price' => 125.00,
                'reorder_level' => 10,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'BTD-2026-A', 'quantity' => 28, 'expiry_date' => '2028-02-28', 'received_at' => '2026-11-02'],
                ],
            ],
            [
                'sku' => 'PD-MDC-400',
                'name' => 'Medicol Advance',
                'generic_name' => 'Ibuprofen',
                'dosage' => '400mg',
                'category' => 'Pain Relief',
                'unit' => 'softgel',
                'price' => 13.50,
                'reorder_level' => 20,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'MDC-2026-A', 'quantity' => 40, 'expiry_date' => '2027-04-12', 'received_at' => '2026-08-02'],
                    ['batch_number' => 'MDC-2026-B', 'quantity' => 50, 'expiry_date' => '2027-12-01', 'received_at' => '2026-11-15'],
                ],
            ],
            [
                'sku' => 'PD-KRM-001',
                'name' => 'Kremil-S',
                'generic_name' => 'Aluminum Hydroxide + Magnesium Hydroxide + Simeticone',
                'dosage' => '178mg / 233mg / 30mg',
                'category' => 'First Aid',
                'unit' => 'tab',
                'price' => 7.25,
                'reorder_level' => 25,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'KRM-2026-A', 'quantity' => 130, 'expiry_date' => '2027-08-22', 'received_at' => '2026-10-05'],
                ],
            ],
            [
                'sku' => 'PD-AML-005',
                'name' => 'Norvasc',
                'generic_name' => 'Amlodipine Besilate',
                'dosage' => '5mg',
                'category' => 'Maintenance',
                'unit' => 'tab',
                'price' => 26.00,
                'reorder_level' => 15,
                'requires_prescription' => true,
                'batches' => [
                    ['batch_number' => 'AML-2026-A', 'quantity' => 60, 'expiry_date' => '2027-11-30', 'received_at' => '2026-11-10'],
                ],
            ],
            [
                'sku' => 'PD-CFX-500',
                'name' => 'Cefalexin',
                'generic_name' => 'Cefalexin Monohydrate',
                'dosage' => '500mg',
                'category' => 'Antibiotics',
                'unit' => 'cap',
                'price' => 21.00,
                'reorder_level' => 15,
                'requires_prescription' => true,
                'batches' => [
                    ['batch_number' => 'CFX-2026-A', 'quantity' => 54, 'expiry_date' => '2027-05-09', 'received_at' => '2026-09-25'],
                ],
            ],
            [
                'sku' => 'PD-CLN-500',
                'name' => 'ImmunPro',
                'generic_name' => 'Sodium Ascorbate + Zinc',
                'dosage' => '500mg / 10mg',
                'category' => 'Vitamins',
                'unit' => 'tab',
                'price' => 11.50,
                'reorder_level' => 25,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'CLN-2026-A', 'quantity' => 65, 'expiry_date' => '2027-06-15', 'received_at' => '2026-09-12'],
                    ['batch_number' => 'CLN-2026-B', 'quantity' => 100, 'expiry_date' => '2028-04-20', 'received_at' => '2026-11-30'],
                ],
            ],
            [
                'sku' => 'PD-ALC-250',
                'name' => 'Green Cross Alcohol',
                'generic_name' => 'Isopropyl Alcohol 70%',
                'dosage' => '250mL',
                'category' => 'First Aid',
                'unit' => 'bottle',
                'price' => 68.00,
                'reorder_level' => 12,
                'requires_prescription' => false,
                'batches' => [
                    ['batch_number' => 'ALC-2026-A', 'quantity' => 42, 'expiry_date' => '2028-06-01', 'received_at' => '2026-11-11'],
                ],
            ],
        ];

        foreach ($medicines as $entry) {
            $batches = $entry['batches'];
            unset($entry['batches']);

            $medicine = $this->medicineRepository->updateOrCreateBySku(
                $entry['sku'],
                array_merge($entry, [
                    'stock' => 0,
                    'expiry_date' => $batches[0]['expiry_date'],
                ])
            );

            // Replace placeholder auto-backfilled batch if present
            $this->batchRepository->deleteByBatchNumber($medicine, sprintf('%s-B01', $medicine->sku));

            foreach ($batches as $batch) {
                $this->batchRepository->updateOrCreateByNumber(
                    $medicine,
                    $batch['batch_number'],
                    [
                        'quantity' => $batch['quantity'],
                        'expiry_date' => $batch['expiry_date'],
                        'received_at' => $batch['received_at'],
                    ]
                );
            }

            $this->syncMedicineStock->execute($medicine);
        }
    }
}
