export const num = (n: number, digits = 2) => n.toFixed(digits).replace(".", ",");
export const azn = (n: number) => `${num(n)} ₼`;
