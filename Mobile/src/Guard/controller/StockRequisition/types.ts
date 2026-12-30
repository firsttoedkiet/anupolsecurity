/** ข้อมูลจาก GET stock-requisition/form-data */
export interface CatalogVariant {
  stock_item_id: number;
  equipment_code: string;
  size: string | null;
  unit_price: number;
  in_stock: boolean;
  /** ส่งมาเฉพาะผู้มีสิทธิ์จัดการคลัง */
  quantity?: number;
}

export interface CatalogGroup {
  group_key: string;
  warehouse_id: number;
  title: string;
  category_id: number | null;
  category_name: string | null;
  description: string | null;
  brand_model: string | null;
  item_condition: "new" | "second_hand";
  item_condition_label: string;
  image_url: string | null;
  price_min: number;
  price_max: number;
  variants: CatalogVariant[];
  is_contract_recommended: boolean;
  contract_equipment_item_id: number | null;
  contract_allowance_qty: number | null;
  remaining_allowance_qty: number | null;
  is_chargeable: boolean;
}

export interface CartLine {
  stock_item_id: number;
  quantity: number;
  unit: string;
  remark: string;
}

export interface ActiveContractInfo {
  id: number;
  contract_no: string;
  employer_company_name: string | null;
  has_personal_equipment_rules: boolean;
}

export interface PayrollCapPolicy {
  weekly_cap: number;
  monthly_cap: number;
}

export type PaymentMethod = "payroll_deduction" | "cash";

export interface DeductionRow {
  date: string;
  amount: number;
}

export type Translate = (th: string, en: string) => string;
