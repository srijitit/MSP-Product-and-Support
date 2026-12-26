export type CartLine = {
  price: number;
  quantity: number;
};

export type CartLineWithKey = CartLine & {
  configurationKey?: string;
  id: number;
};

export const getCartItemKey = (item: {
  id: number;
  configurationKey?: string;
}): string => item.configurationKey ?? String(item.id);

export const calculateCartSubtotal = (
  items: readonly CartLine[]
): number =>
  items.reduce(
    (total, item) => total + item.price * item.quantity,
    0
  );

export const calculateCartItemCount = (
  items: readonly CartLine[]
): number =>
  items.reduce((total, item) => total + item.quantity, 0);

export const incrementCartItem = <T extends CartLineWithKey>(
  items: readonly T[],
  key: number | string
): T[] =>
  items.map((item) =>
    getCartItemKey(item) === String(key)
      ? ({ ...item, quantity: item.quantity + 1 } as T)
      : item
  );

export const decrementCartItem = <T extends CartLineWithKey>(
  items: readonly T[],
  key: number | string
): T[] =>
  items
    .map((item) =>
      getCartItemKey(item) === String(key)
        ? ({ ...item, quantity: item.quantity - 1 } as T)
        : item
    )
    .filter((item) => item.quantity > 0);

export const removeCartItem = <T extends CartLineWithKey>(
  items: readonly T[],
  key: number | string
): T[] =>
  items.filter((item) => getCartItemKey(item) !== String(key));
