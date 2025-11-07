export interface Product {
    id: number;
    name: string;
    price: string;
    stock_quantity: number;
}

export interface CartItem {
    id: number;
    product_id: number;
    quantity: number;
    product: Product;
}

export interface ProductsIndexProps {
    products: Product[];
}

export interface CartIndexProps {
    cartItems: CartItem[];
    total: string;
}

