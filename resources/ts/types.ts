export type PageKey =
  | 'login'
  | 'register'
  | 'dashboard'
  | 'items'
  | 'transactions'
  | 'reports'
  | 'profile'
  | 'categories'
  | 'suppliers'
  | 'users';

export type UserRole = 'admin' | 'staff';

export type ExpiryStatus = 'none' | 'expired' | 'expiring_soon' | 'safe';

export interface AuthUser {
  id: number;
  name: string;
  email?: string;
  role: UserRole;
  avatar_url?: string | null;
  created_at?: string;
}

export interface FlashData {
  success?: string | null;
  error?: string | null;
  errors?: string[];
}

export interface LowStockItem {
  id?: number;
  code: string;
  name: string;
  unit: string;
  stock: number | string;
  min_stock: number | string;
  expired_at?: string | null;
  expiry_status?: ExpiryStatus;
  days_until_expiry?: number | null;
  supplier_name: string;
  supplier_phone?: string | null;
}

export interface ExpiringItem {
  id?: number;
  code: string;
  name: string;
  unit: string;
  stock: number | string;
  min_stock: number | string;
  expired_at?: string | null;
  expiry_status?: ExpiryStatus;
  days_until_expiry?: number | null;
  supplier_name?: string;
}

export interface DashboardSummary {
  total_items: number;
  total_stock: number;
  low_stock_count: number;
  expired_count?: number;
  expiring_soon_count?: number;
  today_transactions: number;
  today_in?: number;
  today_out?: number;
  total_inventory_value?: number;
  total_potential_revenue?: number;
  low_stock_items: LowStockItem[];
  expiring_items?: ExpiringItem[];
}

export interface TrendDay {
  date: string;
  in: number;
  out: number;
}

export interface BootstrapData {
  baseUrl: string;
  page: PageKey;
  title: string;
  active: PageKey;
  user: AuthUser | null;
  flash: FlashData;
  dashboard: DashboardSummary | null;
  registrationOpen?: boolean;
}

export interface Pagination {
  page: number;
  per_page: number;
  total: number;
  page_count: number;
}

export interface OptionItem {
  id: number | string;
  name: string;
}

export interface ItemRecord {
  id: number;
  category_id: number;
  supplier_id: number;
  code: string;
  name: string;
  category_name: string;
  supplier_name: string;
  unit: string;
  stock: number;
  min_stock: number;
  purchase_price?: number | string;
  selling_price: number | string;
  expired_at?: string | null;
  expiry_status?: ExpiryStatus;
  days_until_expiry?: number | null;
}

export interface ItemAuditChange {
  old: string | number | null;
  new: string | number | null;
}

export interface ItemAuditLog {
  id: number;
  action: 'create' | 'update';
  user_name: string;
  created_at: string;
  changes: Record<string, ItemAuditChange>;
}

export interface TransactionItemOption {
  id: number;
  code: string;
  name: string;
  unit: string;
  stock: number;
}

export interface TransactionRecord {
  id: number;
  item_id: number;
  item_code: string;
  item_name: string;
  unit: string;
  type: 'in' | 'out';
  movement_kind?: 'regular' | 'opname';
  type_label: string;
  quantity: number;
  stock_before?: number | null;
  stock_after?: number | null;
  transaction_date: string;
  user_name: string;
  notes?: string | null;
}

export interface CategoryRecord {
  id: number;
  name: string;
  description?: string | null;
  item_count: number;
}

export interface SupplierRecord {
  id: number;
  name: string;
  phone?: string | null;
  address?: string | null;
  item_count: number;
}

export interface TransactionDraft {
  type?: 'in' | 'out';
  mode?: 'regular' | 'opname';
  itemId?: number;
  itemCode?: string;
}

export interface ApiResponse<T> {
  status: 'success' | 'error';
  message?: string;
  data: T;
  errors?: Record<string, string>;
}
