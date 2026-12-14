export const PRODUCTS = [];

export const getProductById = (id) => PRODUCTS.find((product) => product.id === Number(id));
