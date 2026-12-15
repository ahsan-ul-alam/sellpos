export type PaymentMethod = 'cash' | 'card' | 'mobile' | 'bank';

export type StoreSettings = {
    store_name: string;
    store_address: string;
    store_phone: string;
    currency: string;
    tax_rate: string;
    receipt_footer: string;
    theme: string;
    store_logo: string;
    logo_url: string;
};

export type Flash = {
    success: string | null;
    error: string | null;
    customer_id: number | null;
};

export type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

export type Category = {
    id: number;
    name: string;
    products_count?: number;
};

export type Product = {
    id: number;
    category_id: number | null;
    category?: Category | null;
    name: string;
    sku: string | null;
    image_url: string | null;
    unit: string;
    cost_price: number;
    sell_price: number;
    stock: number;
    alert_quantity: number;
    is_active: boolean;
};

export type Customer = {
    id: number;
    name: string;
    phone: string | null;
    email?: string | null;
    address?: string | null;
    note?: string | null;
    sales_count?: number;
    total_spent?: number | null;
    due?: number | null;
    due_invoices?: number;
    oldest_due_at?: string | null;
};

export type LineItem = {
    id?: number;
    product_id: number | null;
    name: string;
    unit: string;
    quantity: number;
    unit_price: number;
    cost_price?: number;
    total: number;
};

export type Payment = {
    id: number;
    sale_id: number;
    sale?: { id: number; invoice_no: string } | null;
    amount: number;
    method: PaymentMethod;
    note: string | null;
    paid_at: string;
};

export type Sale = {
    id: number;
    invoice_no: string;
    customer_id: number | null;
    customer?: Customer | null;
    user?: { id: number; name: string } | null;
    order?: { id: number; order_no: string } | null;
    subtotal: number;
    discount: number;
    tax: number;
    total: number;
    received: number;
    paid: number;
    due: number;
    status: 'paid' | 'partial' | 'due';
    payment_method: PaymentMethod;
    note: string | null;
    sold_at: string;
    items?: LineItem[];
    payments?: Payment[];
};

export type OrderStatus =
    | 'pending'
    | 'confirmed'
    | 'ready'
    | 'completed'
    | 'cancelled';

export type Order = {
    id: number;
    order_no: string;
    customer_id: number;
    customer?: Customer | null;
    user?: { id: number; name: string } | null;
    sale?: { id: number; invoice_no: string } | null;
    sale_id: number | null;
    status: OrderStatus;
    delivery_date: string | null;
    subtotal: number;
    discount: number;
    total: number;
    advance: number;
    advance_method: PaymentMethod;
    note: string | null;
    items?: LineItem[];
    items_count?: number;
    created_at: string;
};

export type Purchase = {
    id: number;
    reference_no: string | null;
    supplier: string | null;
    total: number;
    note: string | null;
    purchased_at: string;
    items_count?: number;
    items?: {
        id: number;
        name: string;
        quantity: number;
        unit_cost: number;
        total: number;
    }[];
    user?: { id: number; name: string } | null;
};

export type Expense = {
    id: number;
    category: string;
    amount: number;
    note: string | null;
    spent_at: string;
};
