export type MedicineCategory = 'Pain Relief' | 'Cold & Flu' | 'Antibiotics' | 'Vitamins' | 'Maintenance' | 'First Aid';

export type PaymentMethod = 'cash' | 'gcash' | 'card';

export type CustomerDiscountType = 'regular' | 'senior_pwd';

export interface MedicineBatch {
    id: number;
    medicineId: number;
    batchNumber: string;
    quantity: number;
    expiryDate: string;
    receivedAt?: string | null;
}

export interface MedicineProduct {
    id: number;
    sku: string;
    name: string;
    genericName: string;
    dosage: string;
    category: MedicineCategory;
    unit: string;
    price: number;
    stock: number;
    reorderLevel?: number;
    expiryDate?: string | null;
    requiresPrescription: boolean;
    batches?: MedicineBatch[];
}

export interface CartItem {
    product: MedicineProduct;
    quantity: number;
}

export interface CompletedSale {
    referenceNo: string;
    completedAt: string;
    cashierName: string;
    cashierAdminId: string;
    discountType: CustomerDiscountType;
    paymentMethod: PaymentMethod;
    items: Array<{
        id: number;
        sku: string;
        name: string;
        dosage: string;
        unit: string;
        price: number;
        quantity: number;
        lineTotal: number;
    }>;
    subtotal: number;
    vatableSales: number;
    vatAmount: number;
    discountAmount: number;
    total: number;
    cashTendered: number;
    changeAmount: number;
}
