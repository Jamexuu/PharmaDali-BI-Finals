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

export interface CompletedSaleItem {
    id: number;
    itemId?: number;
    medicineId?: number | null;
    sku: string;
    name: string;
    genericName?: string;
    dosage: string;
    category?: string;
    unit: string;
    requiresPrescription?: boolean;
    price: number;
    quantity: number;
    lineTotal: number;
}

export interface CompletedSale {
    id?: number;
    referenceNo: string;
    completedAt: string;
    transactedAtIso?: string;
    transactedDate?: string;
    cashierName: string;
    cashierAdminId: string;
    discountType: CustomerDiscountType;
    paymentMethod: PaymentMethod;
    itemsCount?: number;
    items: CompletedSaleItem[];
    subtotal: number;
    vatableSales: number;
    vatAmount: number;
    discountAmount: number;
    total: number;
    cashTendered: number;
    changeAmount: number;
}

export interface TransactionRecord extends CompletedSale {
    id: number;
    transactedAtIso: string;
    transactedDate: string;
    itemsCount: number;
}

export interface TransactionSummary {
    totalTransactions: number;
    totalRevenue: number;
    todayTransactions: number;
    todayRevenue: number;
    averageOrderValue: number;
    totalItemsSold: number;
}
