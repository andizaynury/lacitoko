export interface User { id: number; name: string; email: string; role: 'owner'|'admin'|'kasir' }
export interface Category { id: number; name: string; is_active: number }
export interface Unit { id: number; product_id: number; name: string; qty_in_base: number; price: number }
export interface Product {
  id: number; name: string; sku?: string; barcode?: string;
  base_unit: string; stock_base: number; min_stock_base: number;
  avg_cost_base: number; image_path?: string; category_id?: number;
  category_name?: string; is_active: number; units: Unit[]
}
export interface CartLine {
  product_id: number; unit_id: number;
  product_name: string; unit_name: string;
  qty: number; price: number; qty_in_base: number;
}
export interface Sale {
  id: number
  code: string
  total: number
  hpp_total: number
  profit_gross: number
  payment_method: string
  created_at?: string
  status?: string
  kasir_name?: string
}
export interface DashboardData {
  summary: { revenue:number; hpp:number; profit_gross:number; expenses:number; profit_net:number;
             transactions:number; items_sold:number; avg_transaction:number;
             top_products: {name:string; qty:number; revenue:number}[];
             low_stock: {id:number; name:string; stock_base:number; min_stock_base:number; base_unit:string}[];
             daily: {d:string; revenue:string; profit:string}[] }
  highlights: { today:any; week:any; month:any }
}
export interface Order {
  id: number; code: string; recipient_name: string; recipient_phone: string;
  total: number; payment_method: 'qris'|'cod';
  payment_status: string; status: string; created_at: string;
  items?: any[]; payment?: any
}