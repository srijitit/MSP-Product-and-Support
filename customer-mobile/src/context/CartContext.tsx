import {
  createContext,
  ReactNode,
  useCallback,
  useEffect,
  useRef,
  useState,
} from "react";
import { fetchCartSession, saveCartSession } from "../services/cart";
import {
  decrementCartItem,
  getCartItemKey,
  incrementCartItem,
  removeCartItem,
} from "../utils/cart-calculations";

const CART_STORAGE_KEY = "msp-customer-cart-v1";
const CART_SESSION_STORAGE_KEY = "msp-customer-cart-session-v1";

export type CartConfiguration = {
  variant: {
    id: string;
    name: string;
    price: number;
  };
  addOns: {
    id: string;
    name: string;
    price: number;
  }[];
  customizations: {
    id: string;
    name: string;
    option: {
      id: string;
      name: string;
      price: number;
    };
  }[];
};

export type FoodItem = {
  id: number;
  name: string;
  price: number;
  image: string;
  quantity: number;
  configurationKey?: string;
  configuration?: CartConfiguration;
  notes?: string;
};

type CartContextType = {
  cartItems: FoodItem[];
  syncError: string | null;
  syncing: boolean;
  addToCart: (item: Omit<FoodItem, "quantity">) => void;
  increaseQuantity: (key: number | string) => void;
  decreaseQuantity: (key: number | string) => void;
  removeFromCart: (key: number | string) => void;
  updateNotes: (key: number | string, notes: string) => void;
  clearCart: () => void;
  retrySync: () => void;
};

type StoredCart = {
  items: FoodItem[];
  error: string | null;
};

const isRecord = (value: unknown): value is Record<string, unknown> =>
  Boolean(value) && typeof value === "object" && !Array.isArray(value);

const getString = (value: unknown): string =>
  typeof value === "string" ? value : "";

const getNumber = (value: unknown): number | null => {
  if (typeof value === "number" && Number.isFinite(value)) return value;
  if (typeof value === "string" && value.trim()) {
    const parsed = Number(value);
    return Number.isFinite(parsed) ? parsed : null;
  }
  return null;
};

const normalizeConfiguration = (
  value: unknown
): CartConfiguration | undefined => {
  if (!isRecord(value) || !isRecord(value.variant)) return undefined;

  const variantId = getString(value.variant.id);
  const variantName = getString(value.variant.name);
  const variantPrice = getNumber(value.variant.price);
  if (!variantId || !variantName || variantPrice === null) return undefined;

  const addOns = Array.isArray(value.add_ons)
    ? value.add_ons
    : Array.isArray(value.addOns)
      ? value.addOns
      : [];

  const normalizedAddOns = addOns
    .filter(isRecord)
    .map((addOn) => {
      const id = getString(addOn.id);
      const name = getString(addOn.name);
      const price = getNumber(addOn.price);

      if (!id || !name || price === null) return null;
      return { id, name, price };
    })
    .filter(
      (addOn): addOn is { id: string; name: string; price: number } =>
        Boolean(addOn)
    );

  const customizations = Array.isArray(value.customizations)
    ? value.customizations
    : [];

  const normalizedCustomizations = customizations
    .filter(isRecord)
    .map((customization) => {
      const id = getString(customization.id);
      const name = getString(customization.name);
      if (!id || !name || !isRecord(customization.option)) return null;

      const optionId = getString(customization.option.id);
      const optionName = getString(customization.option.name);
      const optionPrice = getNumber(customization.option.price);
      if (!optionId || !optionName || optionPrice === null) return null;

      return {
        id,
        name,
        option: {
          id: optionId,
          name: optionName,
          price: optionPrice,
        },
      };
    })
    .filter(
      (
        customization
      ): customization is {
        id: string;
        name: string;
        option: { id: string; name: string; price: number };
      } => Boolean(customization)
    );

  return {
    variant: {
      id: variantId,
      name: variantName,
      price: variantPrice,
    },
    addOns: normalizedAddOns,
    customizations: normalizedCustomizations,
  };
};

const normalizeCartItem = (value: unknown): FoodItem | null => {
  if (!isRecord(value)) return null;

  const id = getNumber(value.id ?? value.menu_id);
  const name = getString(value.name);
  const price = getNumber(value.price);
  const quantity = getNumber(value.quantity);
  if (
    id === null ||
    !name ||
    price === null ||
    quantity === null ||
    quantity < 1
  ) {
    return null;
  }

  const configuration = normalizeConfiguration(value.configuration);
  const configurationKey =
    getString(value.configuration_key) ||
    getString(value.configurationKey) ||
    (configuration
      ? `${id}:${configuration.variant.id}:${configuration.addOns
          .map((addOn) => addOn.id)
          .sort()
          .join(",")}:${configuration.customizations
          .map(
            (customization) =>
              `${customization.id}:${customization.option.id}`
          )
          .sort()
          .join(",")}`
      : undefined);

  return {
    id,
    name,
    price,
    image: getString(value.image),
    quantity,
    configurationKey,
    configuration,
    notes:
      getString(value.notes) ||
      getString(value.special_instructions) ||
      undefined,
  };
};

const normalizeCartItems = (payload: unknown): FoodItem[] => {
  let candidate: unknown[] = [];

  if (Array.isArray(payload)) {
    candidate = payload;
  } else if (isRecord(payload)) {
    const directItems =
      payload.items ??
      payload.cart_items ??
      payload.cartItems ??
      payload.cart;

    if (Array.isArray(directItems)) {
      candidate = directItems;
    } else if (isRecord(directItems) && Array.isArray(directItems.items)) {
      candidate = directItems.items;
    } else if (isRecord(payload.data)) {
      const dataItems =
        payload.data.items ??
        payload.data.cart_items ??
        payload.data.cartItems ??
        payload.data.cart;

      if (Array.isArray(dataItems)) {
        candidate = dataItems;
      } else if (
        isRecord(dataItems) &&
        Array.isArray(dataItems.items)
      ) {
        candidate = dataItems.items;
      }
    } else if (Array.isArray(payload.data)) {
      candidate = payload.data;
    }
  }

  return candidate
    .map(normalizeCartItem)
    .filter((item): item is FoodItem => Boolean(item));
};

const getLocalStorage = (): Storage | null => {
  if (typeof localStorage === "undefined") return null;
  return localStorage;
};

const loadStoredCart = (): StoredCart => {
  const storage = getLocalStorage();
  if (!storage) return { items: [], error: null };

  try {
    const stored = storage.getItem(CART_STORAGE_KEY);
    if (!stored) return { items: [], error: null };

    return {
      items: normalizeCartItems(JSON.parse(stored)),
      error: null,
    };
  } catch {
    return {
      items: [],
      error: "Saved cart data could not be restored.",
    };
  }
};

const persistCart = (items: FoodItem[]): string | null => {
  const storage = getLocalStorage();
  if (!storage) return null;

  try {
    storage.setItem(CART_STORAGE_KEY, JSON.stringify(items));
    return null;
  } catch {
    return "Cart changes could not be saved locally.";
  }
};

const getSessionId = (): string => {
  const storage = getLocalStorage();
  if (storage) {
    try {
      const stored = storage.getItem(CART_SESSION_STORAGE_KEY);
      if (stored) return stored;

      const generated = `cart-${Date.now()}-${Math.random().toString(36).slice(2)}`;
      storage.setItem(CART_SESSION_STORAGE_KEY, generated);
      return generated;
    } catch {
      return `cart-${Date.now()}-${Math.random().toString(36).slice(2)}`;
    }
  }

  return `cart-${Date.now()}-${Math.random().toString(36).slice(2)}`;
};

export const CartContext = createContext<CartContextType | null>(null);

export function CartProvider({ children }: { children: ReactNode }) {
  const [initialCart] = useState(loadStoredCart);
  const [cartItems, setCartItems] = useState<FoodItem[]>(initialCart.items);
  const [syncError, setSyncError] = useState<string | null>(
    initialCart.error
  );
  const [syncing, setSyncing] = useState(false);
  const cartItemsRef = useRef(cartItems);
  const storageErrorRef = useRef(initialCart.error);
  const sessionIdRef = useRef(getSessionId());
  const syncQueueRef = useRef(Promise.resolve());
  const notesTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const hasUserChangedRef = useRef(false);

  const applyCart = useCallback((items: FoodItem[]) => {
    cartItemsRef.current = items;
    setCartItems(items);
    const storageError = persistCart(items);
    storageErrorRef.current = storageError;
    setSyncError(storageError);
  }, []);

  const queueCartSync = useCallback(
    (attemptedItems: FoodItem[]) => {
      setSyncing(true);
      syncQueueRef.current = syncQueueRef.current
        .then(() =>
          saveCartSession(sessionIdRef.current, attemptedItems)
        )
        .then(() => {
          setSyncError(storageErrorRef.current);
        })
        .catch((error: unknown) => {
          setSyncError(
            error instanceof Error
              ? error.message
              : "Cart session could not be synchronized."
          );
        })
        .finally(() => {
          setSyncing(false);
        });
    },
    [applyCart]
  );

  const commitCart = useCallback(
    (nextItems: FoodItem[]) => {
      hasUserChangedRef.current = true;
      applyCart(nextItems);
      queueCartSync(nextItems);
    },
    [applyCart, queueCartSync]
  );

  useEffect(() => {
    let isMounted = true;

    const loadRemoteCart = async () => {
      try {
        const payload = await fetchCartSession(sessionIdRef.current);
        if (!isMounted) return;

        if (payload !== null && !hasUserChangedRef.current) {
          const remoteItems = normalizeCartItems(payload);
          applyCart(remoteItems);
          return;
        }

        queueCartSync(cartItemsRef.current);
      } catch (error) {
        if (!isMounted) return;
        setSyncError(
          error instanceof Error
            ? error.message
            : "Cart session could not be loaded."
        );
      }
    };

    void loadRemoteCart();

    return () => {
      isMounted = false;
    };
  }, [applyCart, queueCartSync]);

  useEffect(() => {
    return () => {
      if (notesTimerRef.current) clearTimeout(notesTimerRef.current);
    };
  }, []);

  const addToCart = useCallback(
    (item: Omit<FoodItem, "quantity">) => {
      const previousItems = cartItemsRef.current;
      const existingItem = previousItems.find(
        (cartItem) =>
          getCartItemKey(cartItem) === getCartItemKey(item)
      );

      const nextItems = existingItem
        ? previousItems.map((cartItem) =>
            getCartItemKey(cartItem) === getCartItemKey(item)
              ? { ...cartItem, quantity: cartItem.quantity + 1 }
              : cartItem
          )
        : [...previousItems, { ...item, quantity: 1 }];

      commitCart(nextItems);
    },
    [commitCart]
  );

  const increaseQuantity = useCallback(
    (key: number | string) => {
      const previousItems = cartItemsRef.current;
      const nextItems = incrementCartItem(previousItems, key);
      commitCart(nextItems);
    },
    [commitCart]
  );

  const decreaseQuantity = useCallback(
    (key: number | string) => {
      const previousItems = cartItemsRef.current;
      const nextItems = decrementCartItem(previousItems, key);
      commitCart(nextItems);
    },
    [commitCart]
  );

  const removeFromCart = useCallback(
    (key: number | string) => {
      const previousItems = cartItemsRef.current;
      const nextItems = removeCartItem(previousItems, key);
      commitCart(nextItems);
    },
    [commitCart]
  );

  const updateNotes = useCallback(
    (key: number | string, notes: string) => {
      const previousItems = cartItemsRef.current;
      const nextItems = previousItems.map((item) =>
        getCartItemKey(item) === String(key) ? { ...item, notes } : item
      );

      hasUserChangedRef.current = true;
      applyCart(nextItems);

      if (notesTimerRef.current) clearTimeout(notesTimerRef.current);
      notesTimerRef.current = setTimeout(() => {
        queueCartSync(nextItems);
      }, 400);
    },
    [applyCart, queueCartSync]
  );

  const clearCart = useCallback(() => {
    commitCart([]);
  }, [commitCart]);

  const retrySync = useCallback(() => {
    const currentItems = cartItemsRef.current;
    queueCartSync(currentItems);
  }, [queueCartSync]);

  return (
    <CartContext.Provider
      value={{
        cartItems,
        syncError,
        syncing,
        addToCart,
        increaseQuantity,
        decreaseQuantity,
        removeFromCart,
        updateNotes,
        clearCart,
        retrySync,
      }}
    >
      {children}
    </CartContext.Provider>
  );
}
